<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-landmark"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-landmark"></i></div>
            <div>
                <h3 class="acc-topbar-title">Aset Tetap (Daftar, Kategori Pajak, Perubahan &amp; Pindah Aset)</h3>
                <div class="acc-topbar-sub">Aset Tetap &raquo; Sinkron Master Aset Office + Auto-Jurnal Perolehan, Kelompok Fiskal, Revaluasi &amp; Mutasi Lokasi</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_aset_penyusutan') ?>" class="btn-acc-outline"><i class="fas fa-chart-area"></i> Penyusutan &amp; Disposisi</a>
            <button type="button" class="btn-acc-primary" id="btnAddFa"><i class="fas fa-plus"></i> Data Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-tabs" id="faTabs">
            <button type="button" class="acc-tab-btn <?= $active_tab==='daftar'?'active':'' ?>" data-tab="daftar"><i class="fas fa-building"></i> Daftar Aset Tetap</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='kategori'?'active':'' ?>" data-tab="kategori"><i class="fas fa-tags"></i> Kategori Aset &amp; Pajak</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='perubahan'?'active':'' ?>" data-tab="perubahan"><i class="fas fa-sliders-h"></i> Perubahan / Revaluasi Aset</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='pindah'?'active':'' ?>" data-tab="pindah"><i class="fas fa-map-marker-alt"></i> Pindah Aset / Lokasi</button>
        </div>
        <div class="acc-card-body">
            <div class="acc-table-wrap"><table class="acc-table"><thead id="theadFa"></thead><tbody id="tbodyFa"></tbody></table></div>
        </div>
    </div>
</div>

<!-- Modal Aset Baru + Auto-Jurnal -->
<div class="modal fade" id="modalFaBaru" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="modalFaBaruTitle">Catat Perolehan Aset Tetap Baru</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formFaBaru"><input type="hidden" name="id" id="fa_id" value="0"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-md-3"><label class="acc-form-label">Kode Aset</label><input class="form-control" name="kode" placeholder="(Otomatis)"></div>
            <div class="form-group col-md-6"><label class="acc-form-label">Nama Aset Tetap *</label><input class="form-control" name="nama" required></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Tgl Perolehan *</label><input type="date" class="form-control" name="tgl_pembelian" value="<?= date('Y-m-d') ?>" required></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4"><label class="acc-form-label">Kategori Aset</label><select class="form-control" name="kategori"><?php foreach ($kategori_list as $k): ?><option value="<?= htmlspecialchars($k->nama_kategori) ?>"><?= htmlspecialchars($k->kode_kategori . ' - ' . $k->nama_kategori) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Harga Perolehan (IDR) *</label><input type="number" step="0.01" class="form-control" name="nilai" required></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Lokasi / Cabang</label><input class="form-control" name="lokasi_aset" value="Kantor Pusat"></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-3"><label class="acc-form-label">Kelompok Fiskal</label><select class="form-control" name="kelompok_fiskal"><option value="1">Kelompok 1 (4 th)</option><option value="2">Kelompok 2 (8 th)</option><option value="3">Kelompok 3 (16 th)</option><option value="4">Kelompok 4 (20 th)</option></select></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Metode Susut</label><select class="form-control" name="metode_penyusutan"><option value="GARIS_LURUS">Garis Lurus</option><option value="SALDO_MENURUN">Saldo Menurun</option></select></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Umur (Bulan)</label><input type="number" class="form-control" name="umur_bulan" value="48"></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Nilai Residu</label><input type="number" class="form-control" name="nilai_residu" value="0"></div>
        </div>
        <hr>
        <div class="mb-2"><label class="font-weight-semibold"><input type="checkbox" name="post_jurnal" value="1" checked> Posting Auto-Jurnal Perolehan (Dr. Aset Tetap / Cr. Kas-Bank atau Hutang)</label></div>
        <div class="form-row">
            <div class="form-group col-md-6"><label class="acc-form-label">Akun Aset Tetap (Debit)</label><select class="form-control" name="id_coa_aset"><?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-6"><label class="acc-form-label">Akun Sumber Dana / Hutang (Kredit)</label><select class="form-control" name="id_coa_sumber_dana"><?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
        </div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan Aset Tetap</button></div></form>
</div></div></div>

<!-- Modal Kategori Aset -->
<div class="modal fade" id="modalFaKat" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="modalFaKatTitle">Kategori Aset &amp; Kategori Aset Pajak</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formFaKat"><input type="hidden" name="id" id="fak_id" value="0"><div class="modal-body">
        <div class="form-row"><div class="form-group col-4"><label class="acc-form-label">Kode *</label><input class="form-control" name="kode_kategori" required></div><div class="form-group col-8"><label class="acc-form-label">Nama Kategori *</label><input class="form-control" name="nama_kategori" required></div></div>
        <div class="form-row"><div class="form-group col-5"><label class="acc-form-label">Kelompok Pajak</label><select class="form-control" name="kelompok_fiskal"><option value="KELOMPOK_1">Kelompok 1</option><option value="KELOMPOK_2">Kelompok 2</option><option value="KELOMPOK_3">Kelompok 3</option><option value="KELOMPOK_4">Kelompok 4</option><option value="BANGUNAN_PERMANEN">Bangunan Permanen</option><option value="NON_FISKAL">Non-Fiskal / Tanah</option></select></div>
        <div class="form-group col-4"><label class="acc-form-label">Metode</label><select class="form-control" name="metode_penyusutan"><option value="GARIS_LURUS">Garis Lurus</option><option value="SALDO_MENURUN">Saldo Menurun</option></select></div>
        <div class="form-group col-3"><label class="acc-form-label">Umur (Thn)</label><input type="number" class="form-control" name="umur_tahun" value="4"></div></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Simpan Kategori</button></div></form>
</div></div></div>

<!-- Modal Perubahan Aset -->
<div class="modal fade" id="modalFaRev" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Perubahan / Revaluasi Aset Tetap</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formFaRev"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-6"><label class="acc-form-label">Pilih Aset *</label><select class="form-control" name="id_aset" required><?php foreach ($aset_list as $a): ?><option value="<?= (int) $a->id ?>"><?= htmlspecialchars(($a->kode ?: '#'.$a->id) . ' - ' . $a->nama) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-3"><label class="acc-form-label">Tanggal</label><input type="date" class="form-control" name="tgl_perubahan" value="<?= date('Y-m-d') ?>"></div>
            <div class="form-group col-3"><label class="acc-form-label">Jenis</label><select class="form-control" name="jenis_perubahan"><option value="REVALUASI">Revaluasi Nilai</option><option value="PENAMBAHAN_NILAI">Kapitalisasi / Overhaul</option><option value="UBAH_UMUR">Ubah Umur Ekonomis</option></select></div>
        </div>
        <div class="form-row">
            <div class="form-group col-6"><label class="acc-form-label">Nilai Aset Baru (IDR) *</label><input type="number" step="0.01" class="form-control" name="nilai_baru_idr" required></div>
            <div class="form-group col-6"><label class="acc-form-label">Umur Ekonomis Baru (Bulan)</label><input type="number" class="form-control" name="umur_baru_bln" value="48"></div>
        </div>
        <div class="form-row">
            <div class="form-group col-6"><label class="acc-form-label">Akun Aset Tetap (opsional jurnal)</label><select class="form-control" name="id_coa_aset"><option value="">-- Tanpa Jurnal --</option><?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-6"><label class="acc-form-label">Akun Lawan (Surplus Revaluasi / Kas)</label><select class="form-control" name="id_coa_lawan"><option value="">-- Pilih --</option><?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group mb-0"><label class="acc-form-label">Keterangan</label><input class="form-control" name="keterangan"></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Simpan Perubahan</button></div></form>
</div></div></div>

<!-- Modal Pindah Aset -->
<div class="modal fade" id="modalFaMove" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Pindah Lokasi / Cabang Aset Tetap</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formFaMove"><div class="modal-body">
        <div class="form-group"><label class="acc-form-label">Pilih Aset *</label><select class="form-control" name="id_aset" required><?php foreach ($aset_list as $a): ?><option value="<?= (int) $a->id ?>"><?= htmlspecialchars(($a->kode ?: '#'.$a->id) . ' - ' . $a->nama) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><div class="form-group col-5"><label class="acc-form-label">Tanggal Mutasi</label><input type="date" class="form-control" name="tgl_mutasi" value="<?= date('Y-m-d') ?>"></div>
        <div class="form-group col-7"><label class="acc-form-label">Lokasi / Cabang Tujuan *</label><input class="form-control" name="lokasi_tujuan" placeholder="Cabang Surabaya / Gudang B" required></div></div>
        <div class="form-group"><label class="acc-form-label">PIC / Penanggung Jawab Baru</label><input class="form-control" name="pic_baru"></div>
        <div class="form-group mb-0"><label class="acc-form-label">Keterangan</label><input class="form-control" name="keterangan"></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Simpan Mutasi</button></div></form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>', activeTab = '<?= htmlspecialchars($active_tab) ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function loadTab(tab) {
        activeTab = tab;
        $('#faTabs .acc-tab-btn').removeClass('active').filter('[data-tab="'+tab+'"]').addClass('active');
        $.getJSON(baseUrl + 'acc_aset_tetap/ajax_data', { tab: tab }, function(res) {
            var d = (res && res.data) ? res.data : [], th = '', tb = '';
            if (tab === 'daftar') {
                th = '<tr><th>Kode</th><th>Nama Aset</th><th>Kategori</th><th>Lokasi</th><th>Tgl Beli</th><th>Metode / Umur</th><th class="text-right">Harga Perolehan</th><th>Status</th><th class="text-center">Aksi</th></tr>';
                d.forEach(function(r){
                    var act = Number(r.dijual)===2 ? '-' : '<button type="button" class="btn btn-xs btn-outline-primary btn-edit-fa" data-row=\''+esc(JSON.stringify(r))+'\' title="Edit Aset"><i class="fas fa-edit"></i></button>';
                    tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.kode||'-')+'</td><td class="font-weight-semibold">'+esc(r.nama)+'</td><td>'+esc(r.kategori||'-')+'</td><td>'+esc(r.lokasi_aset||'Kantor Pusat')+'</td><td>'+esc(r.tgl_pembelian||'-')+'</td><td class="small">'+esc((r.metode_penyusutan||'GARIS_LURUS')+' ('+(r.umur_bulan||48)+' bln)')+'</td><td class="acc-num font-weight-bold">Rp '+fmtNum(r.nilai_num)+'</td><td><span class="acc-badge '+(Number(r.dijual)===2?'acc-badge-locked':'acc-badge-open')+'">'+(Number(r.dijual)===2?'DISPOSISI':'AKTIF')+'</span></td><td class="text-center">'+act+'</td></tr>';
                });
            } else if (tab === 'kategori') {
                th = '<tr><th>Kode</th><th>Nama Kategori Aset</th><th>Kelompok Fiskal</th><th>Metode</th><th class="text-center">Umur (Thn)</th><th class="text-right">Tarif GL %</th><th class="text-right">Tarif SM %</th><th class="text-center">Aksi</th></tr>';
                d.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.kode_kategori)+'</td><td class="font-weight-semibold">'+esc(r.nama_kategori)+'</td><td><span class="badge badge-info">'+esc(r.kelompok_fiskal)+'</span></td><td>'+esc(r.metode_penyusutan)+'</td><td class="text-center">'+r.umur_tahun+' th</td><td class="acc-num">'+Number(r.tarif_gl_pct).toFixed(2)+'%</td><td class="acc-num">'+Number(r.tarif_sm_pct).toFixed(2)+'%</td><td class="text-center"><button type="button" class="btn btn-xs btn-outline-primary btn-edit-fak" data-row=\''+esc(JSON.stringify(r))+'\' title="Edit Kategori"><i class="fas fa-edit"></i></button></td></tr>'; });
            } else if (tab === 'perubahan') {
                th = '<tr><th>No. Dokumen</th><th>Tanggal</th><th>Nama Aset</th><th>Jenis</th><th class="text-right">Nilai Lama</th><th class="text-right">Selisih</th><th class="text-right">Nilai Baru</th><th>Jurnal</th></tr>';
                d.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_dokumen)+'</td><td>'+esc(r.tgl_perubahan)+'</td><td>'+esc(r.nama_aset)+'</td><td><span class="badge badge-warning">'+esc(r.jenis_perubahan)+'</span></td><td class="acc-num">Rp '+fmtNum(r.nilai_lama_idr)+'</td><td class="acc-num font-weight-bold">Rp '+fmtNum(r.selisih_nilai_idr)+'</td><td class="acc-num text-primary font-weight-bold">Rp '+fmtNum(r.nilai_baru_idr)+'</td><td class="acc-code">'+esc(r.no_jurnal||'-')+'</td></tr>'; });
            } else if (tab === 'pindah') {
                th = '<tr><th>No. Mutasi</th><th>Tanggal</th><th>Nama Aset</th><th>Lokasi Asal</th><th>Lokasi Tujuan</th><th>PIC Baru</th><th>Keterangan</th></tr>';
                d.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_mutasi)+'</td><td>'+esc(r.tgl_mutasi)+'</td><td>'+esc(r.nama_aset)+'</td><td>'+esc(r.lokasi_asal||'-')+'</td><td class="font-weight-bold text-primary">'+esc(r.lokasi_tujuan)+'</td><td>'+esc(r.pic_baru||'-')+'</td><td>'+esc(r.keterangan||'-')+'</td></tr>'; });
            }
            $('#theadFa').html(th);
            $('#tbodyFa').html(tb || '<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data.</td></tr>');
        });
    }

    $('#faTabs').on('click', '.acc-tab-btn', function(){ loadTab($(this).data('tab')); });
    $('#btnAddFa').on('click', function(){
        if (activeTab === 'daftar') { $('#formFaBaru')[0].reset(); $('#fa_id').val('0'); $('#modalFaBaruTitle').text('Catat Perolehan Aset Tetap Baru'); $('#modalFaBaru').modal('show'); }
        else if (activeTab === 'kategori') { $('#formFaKat')[0].reset(); $('#fak_id').val('0'); $('#modalFaKatTitle').text('Kategori Aset & Kategori Aset Pajak'); $('#modalFaKat').modal('show'); }
        else if (activeTab === 'perubahan') { $('#formFaRev')[0].reset(); $('#modalFaRev').modal('show'); }
        else if (activeTab === 'pindah') { $('#formFaMove')[0].reset(); $('#modalFaMove').modal('show'); }
    });
    $(document).on('click', '.btn-edit-fa', function(){
        var r = JSON.parse($(this).attr('data-row') || '{}');
        $('#fa_id').val(r.id || 0);
        $('#formFaBaru input[name="kode"]').val(r.kode || '');
        $('#formFaBaru input[name="nama"]').val(r.nama || '');
        $('#formFaBaru input[name="tgl_pembelian"]').val(r.tgl_pembelian || '');
        $('#formFaBaru select[name="kategori"]').val(r.kategori || '');
        $('#formFaBaru input[name="nilai"]').val(r.nilai_num || r.nilai || 0);
        $('#formFaBaru input[name="lokasi_aset"]').val(r.lokasi_aset || 'Kantor Pusat');
        $('#formFaBaru select[name="kelompok_fiskal"]').val(r.kelompok_fiskal || '1');
        $('#formFaBaru select[name="metode_penyusutan"]').val(r.metode_penyusutan || 'GARIS_LURUS');
        $('#formFaBaru input[name="umur_bulan"]').val(r.umur_bulan || 48);
        $('#formFaBaru input[name="nilai_residu"]').val(r.nilai_residu || 0);
        if (r.id_coa_aset) $('#formFaBaru select[name="id_coa_aset"]').val(r.id_coa_aset);
        $('#formFaBaru input[name="post_jurnal"]').prop('checked', false);
        $('#modalFaBaruTitle').text('Edit Aset Tetap: ' + (r.kode || ('#' + r.id)));
        $('#modalFaBaru').modal('show');
    });
    $(document).on('click', '.btn-edit-fak', function(){
        var r = JSON.parse($(this).attr('data-row') || '{}');
        $('#fak_id').val(r.id || 0);
        $('#formFaKat input[name="kode_kategori"]').val(r.kode_kategori || '');
        $('#formFaKat input[name="nama_kategori"]').val(r.nama_kategori || '');
        $('#formFaKat select[name="kelompok_fiskal"]').val(r.kelompok_fiskal || 'KELOMPOK_1');
        $('#formFaKat select[name="metode_penyusutan"]').val(r.metode_penyusutan || 'GARIS_LURUS');
        $('#formFaKat input[name="umur_tahun"]').val(r.umur_tahun || 4);
        $('#modalFaKatTitle').text('Edit Kategori Aset: ' + (r.kode_kategori || ''));
        $('#modalFaKat').modal('show');
    });
    $('#formFaBaru').on('submit', function(e){ e.preventDefault(); $.post(baseUrl+'acc_aset_tetap/ajax_save_aset', $(this).serialize(), function(res){ if(res.status==='success'){ $('#modalFaBaru').modal('hide'); Swal.fire('Tersimpan',res.msg,'success'); loadTab('daftar'); } else Swal.fire('Gagal',res.msg,'error'); }, 'json'); });
    $('#formFaKat').on('submit', function(e){ e.preventDefault(); $.post(baseUrl+'acc_aset_tetap/ajax_save_kategori', $(this).serialize(), function(res){ if(res.status==='success'){ $('#modalFaKat').modal('hide'); Swal.fire('Tersimpan',res.msg,'success'); loadTab('kategori'); } else Swal.fire('Gagal',res.msg,'error'); }, 'json'); });
    $('#formFaRev').on('submit', function(e){ e.preventDefault(); $.post(baseUrl+'acc_aset_tetap/ajax_save_perubahan', $(this).serialize(), function(res){ if(res.status==='success'){ $('#modalFaRev').modal('hide'); Swal.fire('Tersimpan',res.msg,'success'); loadTab('perubahan'); } else Swal.fire('Gagal',res.msg,'error'); }, 'json'); });
    $('#formFaMove').on('submit', function(e){ e.preventDefault(); $.post(baseUrl+'acc_aset_tetap/ajax_save_mutasi', $(this).serialize(), function(res){ if(res.status==='success'){ $('#modalFaMove').modal('hide'); Swal.fire('Tersimpan',res.msg,'success'); loadTab('pindah'); } else Swal.fire('Gagal',res.msg,'error'); }, 'json'); });
    loadTab(activeTab);
});
</script>
