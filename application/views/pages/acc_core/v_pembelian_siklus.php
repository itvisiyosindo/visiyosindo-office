<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-shopping-bag"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-shopping-bag"></i></div>
            <div>
                <h3 class="acc-topbar-title">Siklus Pembelian Lengkap (Accurate Online)</h3>
                <div class="acc-topbar-sub">Pembelian &raquo; Permintaan (PR + Sync Forecast), Pesanan (PO + Sync Office), Penerimaan Barang (GRN + Jurnal), Harga &amp; Klaim Pemasok</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_pembelian') ?>" class="btn-acc-outline"><i class="fas fa-file-invoice"></i> Faktur Pembelian</a>
            <button type="button" class="btn-acc-primary" id="btnAddPurchCycle"><i class="fas fa-plus"></i> Data Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-tabs" id="pcTabs">
            <button type="button" class="acc-tab-btn <?= $active_tab==='permintaan'?'active':'' ?>" data-tab="permintaan"><i class="fas fa-clipboard-check"></i> Permintaan Beli (PR)</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='pesanan'?'active':'' ?>" data-tab="pesanan"><i class="fas fa-file-contract"></i> Pesanan Pembelian (PO)</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='penerimaan'?'active':'' ?>" data-tab="penerimaan"><i class="fas fa-dolly"></i> Penerimaan Barang (GRN)</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='harga_pemasok'?'active':'' ?>" data-tab="harga_pemasok"><i class="fas fa-tag"></i> Harga Pemasok</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='klaim'?'active':'' ?>" data-tab="klaim"><i class="fas fa-exclamation-triangle"></i> Klaim Pemasok</button>
        </div>
        <div class="acc-filter-bar">
            <input type="date" id="pcDari" class="form-control" style="width:140px;" value="<?= htmlspecialchars($default_dari) ?>">
            <input type="date" id="pcSampai" class="form-control" style="width:140px;" value="<?= htmlspecialchars($default_sampai) ?>">
            <button type="button" class="btn-acc-navy" id="btnPcFilter"><i class="fas fa-search"></i> Tampilkan</button>
        </div>
        <div class="acc-card-body">
            <div class="acc-table-wrap"><table class="acc-table"><thead id="theadPc"></thead><tbody id="tbodyPc"></tbody></table></div>
        </div>
    </div>
</div>

<!-- Modal PR / PO -->
<div class="modal fade" id="modalPrPo"><div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="mdlPrPoTitle">Dokumen Pembelian</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formPrPo"><input type="hidden" name="id" id="prpo_id" value="0"><div class="modal-body">
        <div class="form-row" id="prPoHeadFields"></div>
        <div class="d-flex justify-content-between mb-2"><strong class="small">Daftar Item</strong><button type="button" class="btn btn-xs btn-outline-primary" id="btnAddPrPoLine"><i class="fas fa-plus"></i> Tambah Baris</button></div>
        <table class="acc-table border rounded"><thead><tr><th>Barang / Uraian</th><th style="width:90px;">Qty</th><th style="width:90px;">Satuan</th><th class="text-right" style="width:160px;">Harga</th><th></th></tr></thead><tbody id="tbodyPrPoLines"></tbody></table>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan</button></div></form>
</div></div></div>

<!-- Modal Harga Pemasok -->
<div class="modal fade" id="modalHpSup"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="modalHpSupTitle">Harga Pemasok (Vendor Price List)</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formHpSup"><input type="hidden" name="id" id="hps_id" value="0"><div class="modal-body">
        <div class="form-group"><label class="acc-form-label">Nama Pemasok *</label><select class="form-control pc-sup-select" name="nama_pemasok" id="hps_pemasok" required><option value="">-- Pilih / Ketik Pemasok --</option><?php foreach ($suppliers as $sp): $spNm = (string) ($sp->nama_pemasok ?? ($sp->nama ?? '')); if ($spNm === '') continue; ?><option value="<?= htmlspecialchars($spNm) ?>"><?= htmlspecialchars((string) ($sp->label ?? $spNm)) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label class="acc-form-label">Barang *</label><select class="form-control" name="id_barang" id="hps_barang" required><option value="">-- Cari / Pilih Barang --</option><?php foreach ($barang_list as $b): ?><option value="<?= (int) $b->id_barang ?>"><?= htmlspecialchars($b->kode_barang . ' - ' . $b->nama_barang) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><div class="form-group col-4"><label class="acc-form-label">Mata Uang</label><select class="form-control" name="currency_code"><?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?></select></div>
        <div class="form-group col-5"><label class="acc-form-label">Harga Beli *</label><input type="number" step="0.01" class="form-control" name="harga_beli" required></div>
        <div class="form-group col-3"><label class="acc-form-label">Lead Time (hr)</label><input type="number" class="form-control" name="lead_time_hari" value="7"></div></div>
        <div class="form-group mb-0"><label class="acc-form-label">Catatan</label><input class="form-control" name="catatan"></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Simpan Harga</button></div></form>
</div></div></div>

<!-- Modal Klaim Pemasok -->
<div class="modal fade" id="modalKlV"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="modalKlVTitle">Klaim Pemasok (Vendor Claim)</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formKlV"><input type="hidden" name="id" id="klv_id" value="0"><div class="modal-body">
        <div class="form-group"><label class="acc-form-label">Nama Pemasok / Principal *</label><select class="form-control pc-sup-select" name="nama_pemasok" id="klv_pemasok" required><option value="">-- Pilih / Ketik Pemasok --</option><?php foreach ($suppliers as $sp): $spNm = (string) ($sp->nama_pemasok ?? ($sp->nama ?? '')); if ($spNm === '') continue; ?><option value="<?= htmlspecialchars($spNm) ?>"><?= htmlspecialchars((string) ($sp->label ?? $spNm)) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><div class="form-group col-6"><label class="acc-form-label">Tgl Klaim</label><input type="date" class="form-control" name="tgl_klaim" value="<?= date('Y-m-d') ?>"></div>
        <div class="form-group col-6"><label class="acc-form-label">Status</label><select class="form-control" name="status"><option value="DIKIRIM">DIKIRIM</option><option value="DIPROSES">DIPROSES</option><option value="DIGANTI">DIGANTI</option><option value="SELESAI">SELESAI</option></select></div></div>
        <div class="form-group"><label class="acc-form-label">Nama Barang *</label><input class="form-control" name="nama_barang" required></div>
        <div class="form-row"><div class="form-group col-4"><label class="acc-form-label">Qty</label><input type="number" class="form-control" name="qty" value="1"></div>
        <div class="form-group col-8"><label class="acc-form-label">No. Seri / Ref Faktur</label><input class="form-control" name="no_seri"></div></div>
        <div class="form-group mb-0"><label class="acc-form-label">Alasan Klaim</label><input class="form-control" name="alasan" placeholder="Unit rusak / cacat pabrik"></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Simpan Klaim</button></div></form>
</div></div></div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>', activeTab = '<?= htmlspecialchars($active_tab) ?>', prPoMode = 'PR';
    var barangs = <?= json_encode(array_map(function($b){ return ['id'=>(int)$b->id_barang,'nama'=>$b->nama_barang,'kode'=>$b->kode_barang,'sat'=>$b->nama_satuan?:'Unit','cost'=>(float)($b->harga_beli_terakhir?:$b->avg_cost_idr?:0)]; }, $barang_list)) ?>;
    var gudangs = <?= json_encode(array_map(function($g){ return ['id'=>(int)$g->id_gudang,'nama'=>$g->nama_gudang]; }, $gudang_list)) ?>;
    var shipPresets = <?= json_encode($ship_presets ?? [], JSON_UNESCAPED_UNICODE) ?>;
    var suppliers = <?= json_encode(array_values(array_filter(array_map(function($sp){
        $nm = trim((string) ($sp->nama_pemasok ?? ($sp->nama ?? '')));
        if ($nm === '') return null;
        return ['nama' => $nm, 'label' => (string) ($sp->label ?? $nm), 'curr' => (string) ($sp->default_currency ?? 'IDR'), 'impor' => (int) ($sp->is_impor ?? 0)];
    }, $suppliers)))) ?>;
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function initSelect2InModal($el, $modal, allowTags, placeholder) {
        if (!$.fn.select2 || !$el.length) return;
        if ($el.hasClass('select2-hidden-accessible')) $el.select2('destroy');
        $el.select2({
            width: '100%',
            dropdownParent: $modal,
            tags: !!allowTags,
            allowClear: true,
            placeholder: placeholder || '-- Pilih --'
        });
    }
    function setSelectVal($el, val) {
        var v = val === null || val === undefined ? '' : String(val);
        if (v !== '' && !$el.find('option').filter(function(){ return $(this).val() === v; }).length) {
            $el.append($('<option>', { value: v, text: v }));
        }
        $el.val(v).trigger('change');
    }
    initSelect2InModal($('#hps_pemasok'), $('#modalHpSup'), true, '-- Pilih / Ketik Pemasok --');
    initSelect2InModal($('#hps_barang'), $('#modalHpSup'), false, '-- Cari / Pilih Barang --');
    initSelect2InModal($('#klv_pemasok'), $('#modalKlV'), true, '-- Pilih / Ketik Pemasok --');

    function addLine(it) {
        it = it || {};
        var bOpt = '<option value="">-- Cari / Pilih Barang --</option>';
        barangs.forEach(function(b){ bOpt += '<option value="'+b.id+'" data-nama="'+esc(b.nama)+'" data-sat="'+esc(b.sat)+'" data-cost="'+b.cost+'">'+esc(b.kode+' - '+b.nama)+'</option>'; });
        var hrg = it.harga_satuan !== undefined ? it.harga_satuan : (it.estimasi_harga !== undefined ? it.estimasi_harga : 0);
        var $tr = $('<tr><td><select class="form-control form-control-sm pp-brg mb-1" name="line_id_barang[]">'+bOpt+'</select><input class="form-control form-control-sm pp-nm mt-1" name="line_nama_item[]" value="'+esc(it.nama_item||'')+'" placeholder="Uraian barang (atau ketik manual)" required></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="line_qty[]" value="'+(it.qty||1)+'"></td><td><input class="form-control form-control-sm pp-sat" name="line_satuan[]" value="'+esc(it.satuan||'Unit')+'"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right pp-hrg" name="line_harga[]" value="'+hrg+'"></td><td><button type="button" class="btn btn-sm btn-outline-danger btn-rm-pp">&times;</button></td></tr>');
        if (it.id_barang) $tr.find('.pp-brg').val(it.id_barang);
        $('#tbodyPrPoLines').append($tr);
        initSelect2InModal($tr.find('.pp-brg'), $('#modalPrPo'), false, '-- Cari / Pilih Barang --');
    }
    $(document).on('change', '.pp-brg', function(){
        var op = $(this).find(':selected'), $tr = $(this).closest('tr');
        if (op.data('nama')) $tr.find('.pp-nm').val(op.data('nama'));
        if (op.data('sat')) $tr.find('.pp-sat').val(op.data('sat'));
        if (op.data('cost')) $tr.find('.pp-hrg').val(op.data('cost'));
    });

    function loadTab(tab) {
        activeTab = tab;
        $('#pcTabs .acc-tab-btn').removeClass('active').filter('[data-tab="'+tab+'"]').addClass('active');
        $('#btnAddPurchCycle').toggle(tab !== 'penerimaan');
        $.getJSON(baseUrl + 'acc_pembelian_siklus/ajax_data', { tab: tab, tgl_dari: $('#pcDari').val(), tgl_sampai: $('#pcSampai').val() }, function(res) {
            var d = (res && res.data) ? res.data : [], th = '', tb = '';
            if (tab === 'permintaan') {
                th = '<tr><th>Sumber</th><th>No. PR / Forecast</th><th>Tanggal</th><th>Pemohon</th><th>Gudang / Kategori</th><th class="text-center">Item</th><th class="text-right">Estimasi</th><th>Status</th><th class="text-center">Detail</th></tr>';
                d.forEach(function(r){
                    var src = r.sumber || 'ACC';
                    var srcBadge = src === 'FORECAST' ? '<span class="badge badge-info">FORECAST</span>' : '<span class="badge badge-primary">ACC</span>';
                    var poTag = r.kode_po_supplier ? ' <div class="small text-primary mt-1">' + esc(r.kode_po_supplier) + '</div>' : '';
                    var detLink = (src === 'FORECAST' && r.forecast_id)
                        ? '<a href="' + baseUrl + 'forecast/show/detail_data/' + encodeURIComponent(r.id_kategori||0) + '/' + encodeURIComponent(r.forecast_id) + '" target="_blank" class="btn btn-xs btn-outline-info">Buka Forecast</a>'
                        : '<button type="button" class="btn btn-xs btn-outline-primary btn-edit-pr" data-id="' + r.id + '" title="Edit PR"><i class="fas fa-edit"></i></button>';
                    tb += '<tr><td>' + srcBadge + '</td><td class="acc-code font-weight-bold">'+esc(r.no_pr)+'</td><td>'+esc(r.tgl_pr||'-')+'</td><td>'+esc(r.pemohon||'-')+'</td><td>'+esc(r.nama_gudang||'-')+'</td><td class="text-center">'+(r.jml_item||0)+'</td><td class="acc-num">Rp '+fmtNum(r.est_total)+'</td><td><span class="acc-badge acc-badge-open">'+esc(r.status)+'</span>'+poTag+'</td><td class="text-center">'+detLink+'</td></tr>';
                });
            } else if (tab === 'pesanan') {
                th = '<tr><th>Sumber</th><th>No. PO</th><th>Tanggal</th><th>Pemasok</th><th>Valuta</th><th class="text-right">Total (IDR)</th><th>Status</th><th class="text-center">Proses</th></tr>';
                d.forEach(function(r){
                    var printUrl = (r.sumber === 'ACC')
                        ? (baseUrl + 'acc_pembelian_siklus/print_po/' + r.id)
                        : (baseUrl + 'purchase_order/print_page/purchase_order/' + r.id);
                    var poAct = '<a href="' + printUrl + '" target="_blank" class="btn btn-xs btn-outline-secondary mr-1" title="Cetak PO"><i class="fas fa-print"></i></a>' +
                        (r.sumber === 'ACC' ? '<button type="button" class="btn btn-xs btn-outline-primary mr-1 btn-edit-po" data-id="'+r.id+'" title="Edit PO"><i class="fas fa-edit"></i></button>' : '') +
                        '<a href="'+baseUrl+'acc_pembelian" class="btn btn-xs btn-success">Buat Faktur</a>';
                    tb += '<tr><td><span class="badge '+(r.sumber==='ACC'?'badge-primary':'badge-secondary')+'">'+esc(r.sumber)+'</span></td><td class="acc-code font-weight-bold">'+esc(r.no_po)+'</td><td>'+esc(r.tgl_po||'-')+'</td><td>'+esc(r.nama_pemasok||'-')+'</td><td>'+esc(r.currency_code||'IDR')+'</td><td class="acc-num font-weight-bold">Rp '+fmtNum(r.grand_total_idr)+'</td><td><span class="acc-badge acc-badge-open">'+esc(r.status)+'</span></td><td class="text-center text-nowrap">'+poAct+'</td></tr>';
                });
            } else if (tab === 'penerimaan') {
                th = '<tr><th>No. Terima (GRN)</th><th>Tgl Masuk</th><th>No. PO</th><th>Pemasok</th><th>Gudang</th><th>Jurnal Hutang Belum Ditagih</th><th>Status Faktur</th></tr>';
                d.forEach(function(r){
                    var jrn = r.no_jurnal ? '<span class="acc-badge acc-badge-open">'+esc(r.no_jurnal)+' (Rp '+fmtNum(r.total_nilai_idr)+')</span>' : '<button class="btn btn-xs btn-primary btn-post-grn" data-id="'+r.id_penerimaan_barang+'"><i class="fas fa-book mr-1"></i>Posting Jurnal GRN</button>';
                    var bill = r.no_bill ? '<span class="badge badge-success">'+esc(r.no_bill)+'</span>' : '<a href="'+baseUrl+'acc_pembelian" class="btn btn-xs btn-outline-success">Buat Faktur Beli</a>';
                    tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_terima)+'</td><td>'+esc(r.tgl_masuk||'-')+'</td><td>'+esc(r.no_po||'-')+'</td><td>'+esc(r.nama_pemasok||'-')+'</td><td>'+esc(r.nama_gudang||'-')+'</td><td>'+jrn+'</td><td>'+bill+'</td></tr>';
                });
            } else if (tab === 'harga_pemasok') {
                th = '<tr><th>Pemasok</th><th>Barang</th><th>Valuta</th><th class="text-right">Harga Beli</th><th class="text-center">Lead Time</th><th>Tgl Berlaku</th><th>Catatan</th><th class="text-center">Aksi</th></tr>';
                d.forEach(function(r){ tb += '<tr><td class="font-weight-semibold">'+esc(r.nama_pemasok)+'</td><td>'+esc((r.kode_barang||'')+' - '+(r.nama_barang||''))+'</td><td>'+esc(r.currency_code)+'</td><td class="acc-num font-weight-bold">'+fmtNum(r.harga_beli)+'</td><td class="text-center">'+r.lead_time_hari+' hr</td><td>'+esc(r.tgl_berlaku)+'</td><td>'+esc(r.catatan||'-')+'</td><td class="text-center"><button type="button" class="btn btn-xs btn-outline-primary btn-edit-hps" data-row=\''+esc(JSON.stringify(r))+'\' title="Edit Harga"><i class="fas fa-edit"></i></button></td></tr>'; });
            } else if (tab === 'klaim') {
                th = '<tr><th>No. Klaim</th><th>Tanggal</th><th>Pemasok</th><th>Barang / SN</th><th class="text-center">Qty</th><th>Alasan</th><th>Status</th><th class="text-center">Aksi</th></tr>';
                d.forEach(function(r){ tb += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_klaim)+'</td><td>'+esc(r.tgl_klaim)+'</td><td>'+esc(r.nama_pemasok)+'</td><td>'+esc(r.nama_barang)+(r.no_seri?' <small class="text-muted">'+esc(r.no_seri)+'</small>':'')+'</td><td class="text-center">'+r.qty+'</td><td>'+esc(r.alasan||'-')+'</td><td><span class="acc-badge acc-badge-open">'+esc(r.status)+'</span></td><td class="text-center"><button type="button" class="btn btn-xs btn-outline-primary btn-edit-klv" data-row=\''+esc(JSON.stringify(r))+'\' title="Edit Klaim"><i class="fas fa-edit"></i></button></td></tr>'; });
            }
            $('#theadPc').html(th);
            $('#tbodyPc').html(tb || '<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data pada tab ini.</td></tr>');
        });
    }

    $('#pcTabs').on('click', '.acc-tab-btn', function(){ loadTab($(this).data('tab')); });
    $('#btnPcFilter').on('click', function(){ loadTab(activeTab); });
    function renderPrPoHead(mode, d) {
        d = d || {};
        if (mode === 'PR') {
            var gOpt = '<option value="">-- Pilih Gudang --</option>'; gudangs.forEach(function(g){ gOpt += '<option value="'+g.id+'" '+(parseInt(d.id_gudang||0,10)===g.id?'selected':'')+'>'+esc(g.nama)+'</option>'; });
            $('#prPoHeadFields').html('<div class="form-group col-md-3"><label class="acc-form-label">Tgl PR</label><input type="date" class="form-control" name="tgl_pr" value="'+esc(d.tgl_pr||'<?= date('Y-m-d') ?>')+'"></div><div class="form-group col-md-3"><label class="acc-form-label">Tgl Dibutuhkan</label><input type="date" class="form-control" name="tgl_dibutuhkan" value="'+esc(d.tgl_dibutuhkan||'<?= date('Y-m-d', strtotime('+7 days')) ?>')+'"></div><div class="form-group col-md-3"><label class="acc-form-label">Pemohon</label><input class="form-control" name="pemohon" value="'+esc(d.pemohon||'<?= htmlspecialchars((string) ($this->session->userdata('nama') ?: 'Gudang')) ?>')+'"></div><div class="form-group col-md-3"><label class="acc-form-label">Gudang</label><select class="form-control" name="id_gudang">'+gOpt+'</select></div>');
        } else {
            var cur = d.currency_code || 'IDR';
            var ppnChk = (d.id ? (parseFloat(d.ppn_orig||0) > 0) : true) ? 'checked' : '';
            var sOpt = '<option value="">-- Pilih / Ketik Pemasok --</option>';
            var hasMatch = false;
            suppliers.forEach(function(sp){
                var sel = (d.nama_pemasok && d.nama_pemasok === sp.nama) ? 'selected' : '';
                if (sel) hasMatch = true;
                sOpt += '<option value="'+esc(sp.nama)+'" data-curr="'+esc(sp.curr)+'" data-impor="'+(sp.impor?1:0)+'" '+sel+'>'+esc(sp.label)+'</option>';
            });
            if (d.nama_pemasok && !hasMatch) {
                sOpt += '<option value="'+esc(d.nama_pemasok)+'" selected>'+esc(d.nama_pemasok)+'</option>';
            }
            var estVal = (d.tgl_estimasi_tiba && d.tgl_estimasi_tiba !== '0000-00-00') ? d.tgl_estimasi_tiba : '';
            var curShip = d.tujuan_pengiriman || '';
            var shipOpt = '<option value="">-- Pilih Tujuan Pengiriman --</option>';
            shipPresets.forEach(function(sp){
                shipOpt += '<option value="'+esc(sp.key)+'" data-alamat="'+esc(sp.alamat||'')+'" '+(curShip===sp.key?'selected':'')+'>'+esc(sp.label)+'</option>';
            });
            $('#prPoHeadFields').html(
                '<div class="form-group col-md-4"><label class="acc-form-label">Pemasok *</label><select class="form-control" name="nama_pemasok" id="po_nama_pemasok" required>'+sOpt+'</select></div>' +
                '<div class="form-group col-md-2"><label class="acc-form-label">Tgl PO</label><input type="date" class="form-control" name="tgl_po" value="'+esc(d.tgl_po||'<?= date('Y-m-d') ?>')+'"></div>' +
                '<div class="form-group col-md-2"><label class="acc-form-label">Estimasi Tiba <small class="text-muted">(opsional)</small></label><input type="date" class="form-control" name="tgl_estimasi_tiba" value="'+esc(estVal)+'"></div>' +
                '<div class="form-group col-md-1"><label class="acc-form-label">Valuta</label><select class="form-control" name="currency_code" id="po_currency"><option value="IDR" '+(cur==='IDR'?'selected':'')+'>IDR</option><option value="USD" '+(cur==='USD'?'selected':'')+'>USD</option><option value="EUR" '+(cur==='EUR'?'selected':'')+'>EUR</option><option value="SGD" '+(cur==='SGD'?'selected':'')+'>SGD</option></select></div>' +
                '<div class="form-group col-md-2"><label class="acc-form-label">Kurs</label><input type="number" step="0.01" class="form-control" name="kurs" value="'+(d.kurs||1)+'"></div>' +
                '<div class="form-group col-md-1 d-flex align-items-end"><label class="mb-2 text-nowrap"><input type="checkbox" name="kena_ppn" value="1" '+ppnChk+'> PPN 11%</label></div>' +
                '<div class="form-group col-md-4"><label class="acc-form-label">Tujuan Pengiriman</label><select class="form-control" name="tujuan_pengiriman" id="po_tujuan_kirim">'+shipOpt+'</select></div>' +
                '<div class="form-group col-md-8"><label class="acc-form-label">Alamat Pengiriman <small class="text-muted">(otomatis terisi atau ketik manual)</small></label><input type="text" class="form-control" name="alamat_pengiriman" id="po_alamat_kirim" value="'+esc(d.alamat_pengiriman||'')+'" placeholder="Pilih tujuan pengiriman atau ketik alamat lengkap..."></div>' +
                '<div class="form-group col-md-12"><label class="acc-form-label">Catatan PO <small class="text-muted">(opsional, tampil di cetakan PO)</small></label><input type="text" class="form-control" name="catatan" value="'+esc(d.catatan||'')+'" placeholder="Syarat pengiriman / catatan tambahan untuk pemasok..."></div>'
            );
            $('#po_tujuan_kirim').on('change', function(){
                var val = $(this).val();
                var adr = $(this).find(':selected').attr('data-alamat') || '';
                if (val === 'Manual') {
                    $('#po_alamat_kirim').val('').focus();
                } else if (adr !== '') {
                    $('#po_alamat_kirim').val(adr);
                }
            });
            initSelect2InModal($('#po_nama_pemasok'), $('#modalPrPo'), true, '-- Pilih / Ketik Pemasok --');
            $('#po_nama_pemasok').on('change', function(){
                var $op = $(this).find(':selected');
                var c = $op.data('curr');
                var isImp = Number($op.data('impor') || 0) === 1;
                if (!d.id) {
                    if (c) $('#po_currency').val(c);
                    $('#formPrPo input[name="kena_ppn"]').prop('checked', !isImp && (!c || c === 'IDR'));
                }
            });
        }
    }
    $('#btnAddPurchCycle').on('click', function(){
        if (activeTab === 'permintaan' || activeTab === 'pesanan') {
            prPoMode = activeTab === 'permintaan' ? 'PR' : 'PO';
            $('#prpo_id').val('0');
            $('#mdlPrPoTitle').text(prPoMode === 'PR' ? 'Permintaan Pembelian Baru (PR)' : 'Pesanan Pembelian Baru (PO)');
            renderPrPoHead(prPoMode, {});
            $('#tbodyPrPoLines').empty(); addLine(); $('#modalPrPo').modal('show');
        } else if (activeTab === 'harga_pemasok') { $('#formHpSup')[0].reset(); $('#hps_id').val('0'); setSelectVal($('#hps_pemasok'), ''); setSelectVal($('#hps_barang'), ''); $('#modalHpSupTitle').text('Harga Pemasok (Vendor Price List)'); $('#modalHpSup').modal('show'); }
        else if (activeTab === 'klaim') { $('#formKlV')[0].reset(); $('#klv_id').val('0'); setSelectVal($('#klv_pemasok'), ''); $('#modalKlVTitle').text('Klaim Pemasok (Vendor Claim)'); $('#modalKlV').modal('show'); }
    });
    $(document).on('click', '.btn-edit-pr', function(){
        $.getJSON(baseUrl + 'acc_pembelian_siklus/ajax_detail_pr/' + $(this).data('id'), function(res){
            if (!res || res.status !== 'success' || !res.data) return;
            var r = res.data;
            prPoMode = 'PR';
            $('#prpo_id').val(r.id);
            $('#mdlPrPoTitle').text('Edit PR: ' + (r.no_pr || ''));
            renderPrPoHead('PR', r);
            $('#tbodyPrPoLines').empty();
            (r.items || []).forEach(function(it){ addLine(it); });
            if (!(r.items || []).length) addLine();
            $('#modalPrPo').modal('show');
        });
    });
    $(document).on('click', '.btn-edit-po', function(){
        $.getJSON(baseUrl + 'acc_pembelian_siklus/ajax_detail_po/' + $(this).data('id'), function(res){
            if (!res || res.status !== 'success' || !res.data) return;
            var r = res.data;
            prPoMode = 'PO';
            $('#prpo_id').val(r.id);
            $('#mdlPrPoTitle').text('Edit PO: ' + (r.no_po || ''));
            renderPrPoHead('PO', r);
            $('#tbodyPrPoLines').empty();
            (r.items || []).forEach(function(it){ addLine(it); });
            if (!(r.items || []).length) addLine();
            $('#modalPrPo').modal('show');
        });
    });
    $(document).on('click', '.btn-edit-hps', function(){
        var r = JSON.parse($(this).attr('data-row') || '{}');
        $('#hps_id').val(r.id || 0);
        setSelectVal($('#hps_pemasok'), r.nama_pemasok || '');
        setSelectVal($('#hps_barang'), r.id_barang || '');
        $('#formHpSup select[name="currency_code"]').val(r.currency_code || 'IDR');
        $('#formHpSup input[name="harga_beli"]').val(r.harga_beli || 0);
        $('#formHpSup input[name="lead_time_hari"]').val(r.lead_time_hari || 7);
        $('#formHpSup input[name="catatan"]').val(r.catatan || '');
        $('#modalHpSupTitle').text('Edit Harga Pemasok');
        $('#modalHpSup').modal('show');
    });
    $(document).on('click', '.btn-edit-klv', function(){
        var r = JSON.parse($(this).attr('data-row') || '{}');
        $('#klv_id').val(r.id || 0);
        setSelectVal($('#klv_pemasok'), r.nama_pemasok || '');
        $('#formKlV input[name="tgl_klaim"]').val(r.tgl_klaim || '');
        $('#formKlV select[name="status"]').val(r.status || 'DIKIRIM');
        $('#formKlV input[name="nama_barang"]').val(r.nama_barang || '');
        $('#formKlV input[name="qty"]').val(r.qty || 1);
        $('#formKlV input[name="no_seri"]').val(r.no_seri || '');
        $('#formKlV input[name="alasan"]').val(r.alasan || '');
        $('#modalKlVTitle').text('Edit Klaim Pemasok: ' + (r.no_klaim || ''));
        $('#modalKlV').modal('show');
    });
    $('#btnAddPrPoLine').on('click', function(){ addLine(); });
    $(document).on('click', '.btn-rm-pp', function(){ if ($('#tbodyPrPoLines tr').length > 1) $(this).closest('tr').remove(); });
    $('#formPrPo').on('submit', function(e){
        e.preventDefault();
        var ep = prPoMode === 'PR' ? 'acc_pembelian_siklus/ajax_save_pr' : 'acc_pembelian_siklus/ajax_save_po';
        $.post(baseUrl + ep, $(this).serialize(), function(res){
            if (res.status === 'success') { $('#modalPrPo').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadTab(activeTab); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $(document).on('click', '.btn-post-grn', function(){
        $.post(baseUrl + 'acc_pembelian_siklus/ajax_post_grn/' + $(this).data('id'), {}, function(res){
            if (res.status === 'success') { Swal.fire('Diposting', res.msg, 'success'); loadTab('penerimaan'); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#formHpSup').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_pembelian_siklus/ajax_save_harga_pemasok', $(this).serialize(), function(res){
            if (res.status === 'success') { $('#modalHpSup').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadTab('harga_pemasok'); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#formKlV').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_pembelian_siklus/ajax_save_klaim', $(this).serialize(), function(res){
            if (res.status === 'success') { $('#modalKlV').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadTab('klaim'); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    loadTab(activeTab);
});
</script>
