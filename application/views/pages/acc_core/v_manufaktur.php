<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-industry"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-industry"></i></div>
            <div>
                <h3 class="acc-topbar-title">Manufaktur Lengkap (Accurate Online Add-on)</h3>
                <div class="acc-topbar-sub">Manufaktur &raquo; Formula Produksi (BOM), Tahapan, Rencana Produksi, Perintah Kerja (WO), Ambil/Kembali Bahan &amp; Penyelesaian Barang Jadi</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnAddMfg"><i class="fas fa-plus"></i> Data Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-tabs" id="mfgTabs">
            <button type="button" class="acc-tab-btn <?= $active_tab==='bom'?'active':'' ?>" data-tab="bom"><i class="fas fa-list-ol"></i> Formula Produksi (BOM)</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='tahapan'?'active':'' ?>" data-tab="tahapan"><i class="fas fa-tasks"></i> Tahapan &amp; Standar Biaya</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='rencana'?'active':'' ?>" data-tab="rencana"><i class="fas fa-calendar-alt"></i> Rencana Produksi</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='wo'?'active':'' ?>" data-tab="wo"><i class="fas fa-cogs"></i> Perintah Kerja (WO)</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='bahan'?'active':'' ?>" data-tab="bahan"><i class="fas fa-dolly"></i> Ambil/Kembali Bahan</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='hasil'?'active':'' ?>" data-tab="hasil"><i class="fas fa-box-open"></i> Penyelesaian Barang Jadi</button>
        </div>
        <div class="acc-card-body">
            <div class="acc-table-wrap"><table class="acc-table"><thead id="theadMfg"></thead><tbody id="tbodyMfg"></tbody></table></div>
        </div>
    </div>
</div>

<!-- Modal BOM -->
<div class="modal fade" id="modalBom" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Formula Produksi (Bill of Materials)</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formBom"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-md-4"><label class="acc-form-label">Nama Formula BOM *</label><input class="form-control" name="nama_bom" required></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Produk Jadi *</label><select class="form-control" name="id_barang_jadi" required><option value="">-- Pilih Produk --</option><?php foreach ($barang_list as $b): ?><option value="<?= (int) $b->id_barang ?>"><?= htmlspecialchars($b->kode_barang . ' - ' . $b->nama_barang) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Qty Hasil per Batch</label><input type="number" step="0.01" class="form-control" name="qty_hasil" value="1"></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6"><label class="acc-form-label">Standar Biaya Tenaga Kerja (IDR)</label><input type="number" step="0.01" class="form-control" name="biaya_tenaga_kerja" value="0"></div>
            <div class="form-group col-md-6"><label class="acc-form-label">Standar Biaya Overhead Pabrik (IDR)</label><input type="number" step="0.01" class="form-control" name="biaya_overhead" value="0"></div>
        </div>
        <div class="d-flex justify-content-between mb-1"><strong class="small">Komposisi Bahan Baku</strong><button type="button" class="btn btn-xs btn-outline-primary" id="btnAddBomLine"><i class="fas fa-plus"></i> Tambah Bahan</button></div>
        <table class="acc-table border rounded"><thead><tr><th>Bahan Baku</th><th style="width:100px;">Qty</th><th class="text-right" style="width:160px;">Est. Harga/Unit</th><th style="width:36px;"></th></tr></thead><tbody id="tbodyBomLines"></tbody></table>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Simpan BOM</button></div></form>
</div></div></div>

<!-- Modal Stage / Plan / WO / Bahan / Hasil -->
<div class="modal fade" id="modalMfgSimple" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="mdlMfgTitle">Manufaktur</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formMfgSimple"><div class="modal-body" id="mdlMfgBody"></div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan</button></div></form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>', activeTab = '<?= htmlspecialchars($active_tab) ?>', simpleEp = '';
    var brgs = <?= json_encode(array_map(function($b){ return ['id'=>(int)$b->id_barang,'txt'=>$b->kode_barang.' - '.$b->nama_barang,'cost'=>(float)($b->avg_cost_idr?:$b->harga_beli_terakhir?:0)]; }, $barang_list)) ?>;
    var gdgs = <?= json_encode(array_map(function($g){ return ['id'=>(int)$g->id_gudang,'nama'=>$g->nama_gudang]; }, $gudang_list)) ?>;
    var coas = <?= json_encode(array_map(function($c){ return ['id'=>(int)$c->id,'txt'=>$c->kode_akun.' - '.$c->nama_akun]; }, $coa_options)) ?>;
    var boms = <?= json_encode($bom_list ?? [], JSON_UNESCAPED_UNICODE) ?>;
    var wos  = <?= json_encode($wo_list ?? [], JSON_UNESCAPED_UNICODE) ?>;
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function addBomLine() {
        var o = '<option value="">-- Pilih Bahan --</option>'; brgs.forEach(function(b){ o += '<option value="'+b.id+'" data-cost="'+b.cost+'">'+esc(b.txt)+'</option>'; });
        $('#tbodyBomLines').append('<tr><td><select class="form-control form-control-sm bm-b" name="bom_id_barang[]" required>'+o+'</select></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="bom_qty[]" value="1"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right bm-c" name="bom_cost[]" value="0"></td><td><button type="button" class="btn btn-sm btn-outline-danger" onclick="$(this).closest(\'tr\').remove()">&times;</button></td></tr>');
    }
    $(document).on('change', '.bm-b', function(){ var c = $(this).find(':selected').data('cost'); if (c) $(this).closest('tr').find('.bm-c').val(c); });

    function loadTab(tab) {
        activeTab = tab;
        $('#mfgTabs .acc-tab-btn').removeClass('active').filter('[data-tab="'+tab+'"]').addClass('active');
        $.getJSON(baseUrl + 'acc_manufaktur/ajax_data', { tab: tab }, function(res) {
            var d = (res && res.data) ? res.data : [], th = '', tb = '';
            if (tab === 'bom') {
                boms = d;
                th = '<tr><th>Kode BOM</th><th>Nama Formula</th><th>Produk Jadi</th><th class="text-center">Qty Hasil</th><th class="text-center">Jml Bahan</th><th class="text-right">BTK + Overhead</th><th class="text-right">Est. Total HPP</th></tr>';
                d.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.kode_bom)+'</td><td class="font-weight-semibold">'+esc(r.nama_bom)+'</td><td>'+esc((r.kode_barang||'')+' - '+(r.nama_produk||''))+'</td><td class="text-center">'+r.qty_hasil+'</td><td class="text-center">'+r.jml_bahan+'</td><td class="acc-num">Rp '+fmtNum(Number(r.biaya_tenaga_kerja)+Number(r.biaya_overhead))+'</td><td class="acc-num font-weight-bold text-primary">Rp '+fmtNum(r.total_estimasi_hpp)+'</td></tr>'; });
            } else if (tab === 'tahapan') {
                th = '<tr><th>Kode</th><th>Nama Tahapan Produksi</th><th class="text-right">Standar Biaya / Jam</th><th>Keterangan</th></tr>';
                d.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.kode_tahapan)+'</td><td class="font-weight-semibold">'+esc(r.nama_tahapan)+'</td><td class="acc-num">Rp '+fmtNum(r.standar_biaya_jam)+'</td><td>'+esc(r.keterangan||'-')+'</td></tr>'; });
            } else if (tab === 'rencana') {
                th = '<tr><th>No. Rencana</th><th>Tgl Rencana</th><th>Target Selesai</th><th>Formula BOM</th><th>Produk</th><th class="text-right">Qty Target</th><th>Status</th></tr>';
                d.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_rencana)+'</td><td>'+esc(r.tgl_rencana)+'</td><td>'+esc(r.target_selesai||'-')+'</td><td>'+esc(r.nama_bom||'-')+'</td><td>'+esc(r.nama_produk||'-')+'</td><td class="acc-num font-weight-bold">'+r.qty_target+'</td><td><span class="acc-badge acc-badge-open">'+esc(r.status)+'</span></td></tr>'; });
            } else if (tab === 'wo') {
                wos = d;
                th = '<tr><th>No. WO</th><th>Tanggal</th><th>Produk Jadi</th><th class="text-center">Rencana / Selesai</th><th class="text-right">Biaya Standar</th><th class="text-right">Biaya Aktual</th><th class="text-right">Varians</th><th>Status</th></tr>';
                d.forEach(function(r){
                    var act = Number(r.biaya_bahan_aktual||0) + Number(r.biaya_konversi_aktual||0);
                    tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_wo)+'</td><td>'+esc(r.tgl_wo)+'</td><td class="font-weight-semibold">'+esc(r.nama_produk||'-')+'</td><td class="text-center">'+r.qty_rencana+' / <strong>'+r.qty_selesai+'</strong></td><td class="acc-num">Rp '+fmtNum(r.biaya_standar_total)+'</td><td class="acc-num">Rp '+fmtNum(act)+'</td><td class="acc-num font-weight-bold '+(Number(r.varians_idr)>0?'text-danger':'text-success')+'">Rp '+fmtNum(r.varians_idr)+'</td><td><span class="acc-badge '+(r.status==='SELESAI'?'acc-badge-open':'acc-badge-closed')+'">'+esc(r.status)+'</span></td></tr>';
                });
            } else if (tab === 'bahan') {
                th = '<tr><th>No. Trx</th><th>Tanggal</th><th>No. WO</th><th>Jenis</th><th>Bahan Baku</th><th class="text-right">Qty</th><th class="text-right">Total Nilai</th><th>Jurnal</th></tr>';
                d.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_trx)+'</td><td>'+esc(r.tgl_trx)+'</td><td class="acc-code">'+esc(r.no_wo)+'</td><td><span class="badge '+(r.jenis==='AMBIL'?'badge-warning':'badge-info')+'">'+esc(r.jenis)+'</span></td><td>'+esc(r.nama_barang)+'</td><td class="acc-num">'+r.qty+'</td><td class="acc-num font-weight-bold">Rp '+fmtNum(r.total_idr)+'</td><td class="acc-code">'+esc(r.no_jurnal||'-')+'</td></tr>'; });
            } else if (tab === 'hasil') {
                th = '<tr><th>No. Selesai</th><th>Tanggal</th><th>No. WO</th><th>Produk Jadi</th><th>Gudang</th><th class="text-right">Qty Hasil</th><th class="text-right">HPP / Unit</th><th class="text-right">Total HPP</th><th>Jurnal</th></tr>';
                d.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_selesai)+'</td><td>'+esc(r.tgl_selesai)+'</td><td class="acc-code">'+esc(r.no_wo)+'</td><td class="font-weight-semibold">'+esc(r.nama_produk)+'</td><td>'+esc(r.nama_gudang||'-')+'</td><td class="acc-num font-weight-bold">'+r.qty_hasil+'</td><td class="acc-num">Rp '+fmtNum(r.hpp_per_unit)+'</td><td class="acc-num font-weight-bold text-success">Rp '+fmtNum(r.total_hpp_idr)+'</td><td class="acc-code">'+esc(r.no_jurnal||'-')+'</td></tr>'; });
            }
            $('#theadMfg').html(th);
            $('#tbodyMfg').html(tb || '<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada data manufaktur pada tab ini.</td></tr>');
        });
    }

    $('#mfgTabs').on('click', '.acc-tab-btn', function(){ loadTab($(this).data('tab')); });
    $('#btnAddBomLine').on('click', addBomLine);
    $('#btnAddMfg').on('click', function(){
        if (activeTab === 'bom') { $('#formBom')[0].reset(); $('#tbodyBomLines').empty(); addBomLine(); $('#modalBom').modal('show'); return; }
        var bomOpts = boms.map(function(b){ return '<option value="'+b.id+'">'+esc(b.kode_bom+' - '+b.nama_bom)+'</option>'; }).join('');
        var woOpts  = wos.map(function(w){ return '<option value="'+w.id+'">'+esc(w.no_wo+' - '+(w.nama_produk||''))+'</option>'; }).join('');
        var gdgOpts = gdgs.map(function(g){ return '<option value="'+g.id+'">'+esc(g.nama)+'</option>'; }).join('');
        var brgOpts = brgs.map(function(b){ return '<option value="'+b.id+'">'+esc(b.txt)+'</option>'; }).join('');
        var coaOpts = '<option value="">-- Tanpa Jurnal WIP --</option>' + coas.map(function(c){ return '<option value="'+c.id+'">'+esc(c.txt)+'</option>'; }).join('');
        var h = '';
        if (activeTab === 'tahapan') {
            simpleEp = 'acc_manufaktur/ajax_save_stage'; $('#mdlMfgTitle').text('Tambah Tahapan Produksi');
            h = '<div class="form-group"><label class="acc-form-label">Kode Tahapan *</label><input class="form-control" name="kode_tahapan" required></div><div class="form-group"><label class="acc-form-label">Nama Tahapan *</label><input class="form-control" name="nama_tahapan" required></div><div class="form-group"><label class="acc-form-label">Standar Biaya / Jam (IDR)</label><input type="number" class="form-control" name="standar_biaya_jam" value="50000"></div>';
        } else if (activeTab === 'rencana') {
            simpleEp = 'acc_manufaktur/ajax_save_plan'; $('#mdlMfgTitle').text('Rencana Produksi Baru');
            h = '<div class="form-group"><label class="acc-form-label">Formula BOM *</label><select class="form-control" name="id_bom" required>'+bomOpts+'</select></div><div class="form-row"><div class="form-group col-6"><label class="acc-form-label">Tgl Rencana</label><input type="date" class="form-control" name="tgl_rencana" value="<?= date('Y-m-d') ?>"></div><div class="form-group col-6"><label class="acc-form-label">Qty Target</label><input type="number" class="form-control" name="qty_target" value="10"></div></div>';
        } else if (activeTab === 'wo') {
            simpleEp = 'acc_manufaktur/ajax_create_wo'; $('#mdlMfgTitle').text('Perintah Kerja (Work Order)');
            h = '<div class="form-group"><label class="acc-form-label">Formula BOM *</label><select class="form-control" name="id_bom" required>'+bomOpts+'</select></div><div class="form-row"><div class="form-group col-4"><label class="acc-form-label">Tanggal</label><input type="date" class="form-control" name="tgl_wo" value="<?= date('Y-m-d') ?>"></div><div class="form-group col-4"><label class="acc-form-label">Qty Rencana</label><input type="number" class="form-control" name="qty_rencana" value="1"></div><div class="form-group col-4"><label class="acc-form-label">Gudang</label><select class="form-control" name="id_gudang">'+gdgOpts+'</select></div></div>';
        } else if (activeTab === 'bahan') {
            simpleEp = 'acc_manufaktur/ajax_material_trx'; $('#mdlMfgTitle').text('Pengambilan / Pengembalian Bahan Baku');
            h = '<div class="form-group"><label class="acc-form-label">Perintah Kerja (WO) *</label><select class="form-control" name="id_wo" required>'+woOpts+'</select></div><div class="form-row"><div class="form-group col-6"><label class="acc-form-label">Jenis</label><select class="form-control" name="jenis"><option value="AMBIL">Pengambilan Bahan</option><option value="KEMBALI">Pengembalian Bahan</option></select></div><div class="form-group col-6"><label class="acc-form-label">Tanggal</label><input type="date" class="form-control" name="tgl_trx" value="<?= date('Y-m-d') ?>"></div></div><div class="form-group"><label class="acc-form-label">Bahan Baku *</label><select class="form-control" name="id_barang" required>'+brgOpts+'</select></div><div class="form-row"><div class="form-group col-6"><label class="acc-form-label">Qty *</label><input type="number" step="0.01" class="form-control" name="qty" value="1"></div><div class="form-group col-6"><label class="acc-form-label">Akun WIP (opsional)</label><select class="form-control" name="id_coa_wip">'+coaOpts+'</select></div></div>';
        } else if (activeTab === 'hasil') {
            simpleEp = 'acc_manufaktur/ajax_finish_goods'; $('#mdlMfgTitle').text('Penyelesaian Barang Jadi');
            h = '<div class="form-group"><label class="acc-form-label">Perintah Kerja (WO) *</label><select class="form-control" name="id_wo" required>'+woOpts+'</select></div><div class="form-row"><div class="form-group col-4"><label class="acc-form-label">Tanggal</label><input type="date" class="form-control" name="tgl_selesai" value="<?= date('Y-m-d') ?>"></div><div class="form-group col-4"><label class="acc-form-label">Qty Jadi</label><input type="number" step="0.01" class="form-control" name="qty_hasil" value="1"></div><div class="form-group col-4"><label class="acc-form-label">Gudang Hasil</label><select class="form-control" name="id_gudang">'+gdgOpts+'</select></div></div><div class="form-group"><label class="acc-form-label">Akun WIP (opsional jurnal)</label><select class="form-control" name="id_coa_wip">'+coaOpts+'</select></div>';
        }
        $('#mdlMfgBody').html(h); $('#modalMfgSimple').modal('show');
    });
    $('#formBom').on('submit', function(e){ e.preventDefault(); $.post(baseUrl+'acc_manufaktur/ajax_save_bom', $(this).serialize(), function(res){ if(res.status==='success'){ $('#modalBom').modal('hide'); Swal.fire('Tersimpan',res.msg,'success'); loadTab('bom'); } else Swal.fire('Gagal',res.msg,'error'); }, 'json'); });
    $('#formMfgSimple').on('submit', function(e){ e.preventDefault(); $.post(baseUrl+simpleEp, $(this).serialize(), function(res){ if(res.status==='success'){ $('#modalMfgSimple').modal('hide'); Swal.fire('Berhasil',res.msg,'success'); loadTab(activeTab); } else Swal.fire('Gagal',res.msg,'error'); }, 'json'); });
    loadTab(activeTab);
});
</script>
