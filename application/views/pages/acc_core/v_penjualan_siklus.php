<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-file-signature"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-file-signature"></i></div>
            <div>
                <h3 class="acc-topbar-title">Siklus Penjualan Lengkap (Accurate Online)</h3>
                <div class="acc-topbar-sub">Penjualan &raquo; Penawaran (Sync SPH CRO), Pesanan (Sync PO Masuk), Pengiriman/DO (Sync SJ + Jurnal), Tukar Faktur, Komisi &amp; Klaim</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_penjualan') ?>" class="btn-acc-outline"><i class="fas fa-file-invoice-dollar"></i> Faktur Penjualan</a>
            <button type="button" class="btn-acc-primary" id="btnAddSalesCycle"><i class="fas fa-plus"></i> Data Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-tabs" id="scTabs">
            <button type="button" class="acc-tab-btn <?= $active_tab==='penawaran'?'active':'' ?>" data-tab="penawaran"><i class="fas fa-file-alt"></i> Penawaran (SQ)</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='pesanan'?'active':'' ?>" data-tab="pesanan"><i class="fas fa-clipboard-list"></i> Pesanan (SO / PO Masuk)</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='pengiriman'?'active':'' ?>" data-tab="pengiriman"><i class="fas fa-truck"></i> Pengiriman (DO / SJ)</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='tukar_faktur'?'active':'' ?>" data-tab="tukar_faktur"><i class="fas fa-exchange-alt"></i> Tukar Faktur</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='komisi'?'active':'' ?>" data-tab="komisi"><i class="fas fa-percentage"></i> Komisi Penjual</button>
            <button type="button" class="acc-tab-btn <?= $active_tab==='klaim'?'active':'' ?>" data-tab="klaim"><i class="fas fa-tools"></i> Klaim Pelanggan</button>
        </div>
        <div class="acc-filter-bar">
            <input type="date" id="scDari" class="form-control" style="width:140px;" value="<?= htmlspecialchars($default_dari) ?>">
            <input type="date" id="scSampai" class="form-control" style="width:140px;" value="<?= htmlspecialchars($default_sampai) ?>">
            <button type="button" class="btn-acc-navy" id="btnScFilter"><i class="fas fa-search"></i> Tampilkan</button>
        </div>
        <div class="acc-card-body">
            <div class="acc-table-wrap">
                <table class="acc-table"><thead id="theadSc"></thead><tbody id="tbodySc"></tbody></table>
            </div>
            <div id="scExtraBox" class="mt-3"></div>
        </div>
    </div>
</div>

<!-- Modal Penawaran (SQ) -->
<div class="modal fade" id="modalSq" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="modalSqTitle">Penawaran Penjualan (Sales Quotation)</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formSq"><input type="hidden" name="id" id="sq_id" value="0"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-md-4"><label class="acc-form-label">Pelanggan *</label><select class="form-control" name="id_customer" required><option value="">-- Pilih Pelanggan --</option><?php foreach ($customers as $c): ?><option value="<?= htmlspecialchars((string) $c->id_customer) ?>"><?= htmlspecialchars((string) $c->nama_customer) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-2"><label class="acc-form-label">Tanggal *</label><input type="date" class="form-control" name="tgl_penawaran" value="<?= date('Y-m-d') ?>" required></div>
            <div class="form-group col-md-2"><label class="acc-form-label">Berlaku s/d</label><input type="date" class="form-control" name="tgl_berlaku" value="<?= date('Y-m-d', strtotime('+14 days')) ?>"></div>
            <div class="form-group col-md-2"><label class="acc-form-label">Sales</label><select class="form-control" name="id_marketing"><option value="">-- Pilih --</option><?php foreach ($marketing_list as $m): ?><option value="<?= (int) $m->pengguna_id ?>"><?= htmlspecialchars((string) $m->nama) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-2 d-flex align-items-end"><label class="mb-2"><input type="checkbox" name="kena_ppn" value="1" checked> PPN 11%</label></div>
        </div>
        <div class="d-flex justify-content-between mb-2"><strong class="small">Item Penawaran</strong><button type="button" class="btn btn-xs btn-outline-primary" id="btnAddSqLine"><i class="fas fa-plus"></i> Tambah Item</button></div>
        <table class="acc-table border rounded"><thead><tr><th>Barang / Uraian</th><th style="width:90px;">Qty</th><th style="width:90px;">Satuan</th><th class="text-right" style="width:150px;">Harga Satuan</th><th class="text-right" style="width:120px;">Diskon</th><th></th></tr></thead><tbody id="tbodySqLines"></tbody></table>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan Penawaran</button></div></form>
</div></div></div>

<!-- Modal Tukar Faktur -->
<div class="modal fade" id="modalTf" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="modalTfTitle">Tanda Terima Tukar Faktur</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formTf"><input type="hidden" name="id" id="tf_id" value="0"><div class="modal-body">
        <div class="form-row">
            <div class="form-group col-md-5"><label class="acc-form-label">Pelanggan *</label><select class="form-control" name="id_customer" id="tf_cust" required><option value="">-- Pilih Pelanggan --</option><?php foreach ($customers as $c): ?><option value="<?= htmlspecialchars((string) $c->id_customer) ?>"><?= htmlspecialchars((string) $c->nama_customer) ?></option><?php endforeach; ?></select></div>
            <div class="form-group col-md-3"><label class="acc-form-label">Tgl Tukar Faktur *</label><input type="date" class="form-control" name="tgl_tukar" value="<?= date('Y-m-d') ?>" required></div>
            <div class="form-group col-md-4"><label class="acc-form-label">Penerima di RS/Customer</label><input class="form-control" name="penerima_dokumen" placeholder="Nama penerima loket keuangan"></div>
        </div>
        <div class="mb-2"><label class="small"><input type="checkbox" name="update_jatuh_tempo" value="1" checked> Otomatis perbarui Tanggal Jatuh Tempo faktur mengikuti Tgl Tukar + Termin</label></div>
        <div id="tfInvBox" class="border rounded p-2" style="max-height:240px;overflow:auto;"><em class="text-muted small">Pilih pelanggan untuk menampilkan faktur belum lunas...</em></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Buat Tukar Faktur</button></div></form>
</div></div></div>

<!-- Modal Klaim Pelanggan -->
<div class="modal fade" id="modalKlP" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title" id="modalKlPTitle">Klaim Pelanggan (Garansi / Tukar Unit)</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formKlP"><input type="hidden" name="id" id="klp_id" value="0"><div class="modal-body">
        <div class="form-group"><label class="acc-form-label">Pelanggan *</label><select class="form-control" name="id_customer" required><option value="">-- Pilih --</option><?php foreach ($customers as $c): ?><option value="<?= htmlspecialchars((string) $c->id_customer) ?>"><?= htmlspecialchars((string) $c->nama_customer) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><div class="form-group col-6"><label class="acc-form-label">Tgl Klaim</label><input type="date" class="form-control" name="tgl_klaim" value="<?= date('Y-m-d') ?>"></div>
        <div class="form-group col-6"><label class="acc-form-label">Tipe</label><select class="form-control" name="tipe_klaim"><option value="TERIMA_KLAIM">Terima Unit Klaim</option><option value="KIRIM_GANTI">Kirim Unit Pengganti</option></select></div></div>
        <div class="form-group"><label class="acc-form-label">Nama Barang / Alkes *</label><input class="form-control" name="nama_barang" required></div>
        <div class="form-row"><div class="form-group col-4"><label class="acc-form-label">Qty</label><input type="number" class="form-control" name="qty" value="1"></div>
        <div class="form-group col-4"><label class="acc-form-label">No. Seri / SN</label><input class="form-control" name="no_seri"></div>
        <div class="form-group col-4"><label class="acc-form-label">Status</label><select class="form-control" name="status"><option value="DITERIMA">DITERIMA</option><option value="DIPERBAIKI">DIPERBAIKI</option><option value="DIGANTI">DIGANTI</option><option value="SELESAI">SELESAI</option></select></div></div>
        <div class="form-group mb-0"><label class="acc-form-label">Keluhan / Tindakan</label><input class="form-control" name="keluhan" placeholder="Uraian kerusakan / garansi"></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Simpan Klaim</button></div></form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var activeTab = '<?= htmlspecialchars($active_tab) ?>';
    var barangs = <?= json_encode(array_map(function($b){ return ['id'=>(int)$b->id_barang,'nama'=>$b->nama_barang,'kode'=>$b->kode_barang,'sat'=>$b->nama_satuan?:'Unit']; }, $barang_list)) ?>;
    var coas = <?= json_encode(array_map(function($c){ return ['id'=>(int)$c->id,'text'=>$c->kode_akun.' - '.$c->nama_akun]; }, $coa_options)) ?>;
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function addSqLine(it) {
        it = it || {};
        var bOpt = '<option value="">-- Pilih Barang --</option>';
        barangs.forEach(function(b){ bOpt += '<option value="'+b.id+'" data-nama="'+esc(b.nama)+'" data-sat="'+esc(b.sat)+'">'+esc(b.kode+' - '+b.nama)+'</option>'; });
        var $tr = $('<tr><td><select class="form-control form-control-sm sq-brg mb-1" name="line_id_barang[]">'+bOpt+'</select><input class="form-control form-control-sm sq-nm" name="line_nama_item[]" value="'+esc(it.nama_item||'')+'" placeholder="Uraian item" required></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="line_qty[]" value="'+(it.qty||1)+'"></td><td><input class="form-control form-control-sm sq-sat" name="line_satuan[]" value="'+esc(it.satuan||'Unit')+'"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="line_harga[]" value="'+(it.harga_satuan||0)+'"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right" name="line_diskon[]" value="'+(it.diskon_idr||0)+'"></td><td><button type="button" class="btn btn-sm btn-outline-danger btn-rm-sq">&times;</button></td></tr>');
        if (it.id_barang) $tr.find('.sq-brg').val(it.id_barang);
        $('#tbodySqLines').append($tr);
    }
    $(document).on('change', '.sq-brg', function(){
        var op = $(this).find(':selected');
        if (op.data('nama')) $(this).closest('tr').find('.sq-nm').val(op.data('nama'));
        if (op.data('sat')) $(this).closest('tr').find('.sq-sat').val(op.data('sat'));
    });

    function loadTab(tab) {
        activeTab = tab;
        $('#scTabs .acc-tab-btn').removeClass('active').filter('[data-tab="' + tab + '"]').addClass('active');
        $('#btnAddSalesCycle').toggle(tab === 'penawaran' || tab === 'tukar_faktur' || tab === 'klaim');
        $('#scExtraBox').empty();
        $.getJSON(baseUrl + 'acc_penjualan_siklus/ajax_data', { tab: tab, tgl_dari: $('#scDari').val(), tgl_sampai: $('#scSampai').val() }, function(res) {
            var d = (res && res.data) ? res.data : [];
            var th = '', tb = '';
            if (tab === 'penawaran') {
                th = '<tr><th>Sumber</th><th>No. Penawaran / SPH</th><th>Tanggal</th><th>Berlaku s/d</th><th>Pelanggan</th><th>Sales / PIC</th><th class="text-right">Grand Total</th><th>Status</th><th class="text-center">Lanjut</th></tr>';
                d.forEach(function(r) {
                    var src = r.sumber || 'ACC';
                    var srcBadge = src === 'SPH_CRO' ? '<span class="badge badge-info">SPH CRO</span>' : (src === 'SPH_VISILAB' ? '<span class="badge badge-purple" style="background:#7c3aed;color:#fff;">SPH Visilab</span>' : '<span class="badge badge-primary">ACC</span>');
                    var actBtn = (r.sph_id && r.sph_enc_id)
                        ? '<a href="' + baseUrl + 'sph/detail/' + encodeURIComponent(r.sph_enc_id) + '" target="_blank" class="btn btn-xs btn-outline-info mr-1">Buka SPH</a><a href="' + baseUrl + 'acc_penjualan" class="btn btn-xs btn-outline-success">Faktur</a>'
                        : '<button type="button" class="btn btn-xs btn-outline-primary mr-1 btn-edit-sq" data-id="' + r.id + '" title="Edit Penawaran"><i class="fas fa-edit"></i></button><a href="' + baseUrl + 'acc_penjualan" class="btn btn-xs btn-outline-success">Buat Faktur</a>';
                    tb += '<tr><td>' + srcBadge + '</td><td class="acc-code font-weight-bold">' + esc(r.no_penawaran) + '</td><td>' + esc(r.tgl_penawaran) + '</td><td>' + esc(r.tgl_berlaku||'-') + '</td><td>' + esc(r.nama_customer) + '</td><td>' + esc(r.nama_sales||'-') + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.grand_total_idr) + '</td><td><span class="acc-badge acc-badge-open">' + esc(r.status) + '</span></td><td class="text-center">' + actBtn + '</td></tr>';
                });
            } else if (tab === 'pesanan') {
                th = '<tr><th>No. PO Masuk (SO)</th><th>Tanggal</th><th>Pelanggan</th><th class="text-right">Nominal PO</th><th class="text-center">Invoice</th><th>Status Office</th><th class="text-center">Proses</th></tr>';
                d.forEach(function(r) {
                    var nom = Number(r.nominal_total_akhir || r.nominal_po || 0);
                    var invHtml = '<span class="text-muted">0 Inv</span>';
                    if (r.inv_refs) {
                        var parts = String(r.inv_refs).split(';;').filter(Boolean);
                        invHtml = parts.map(function(p) {
                            var seg = p.split('|');
                            var iid = parseInt(seg[0] || 0, 10);
                            var ino = seg[1] || ('INV #' + iid);
                            var ijf = (seg[2] || 'REGULER').toUpperCase();
                            var url = baseUrl + (ijf === 'PROFORMA' ? 'acc_penjualan/proforma?open_id=' : 'acc_penjualan?open_id=') + iid;
                            var bCls = ijf === 'PROFORMA' ? 'badge-info' : 'badge-success';
                            return '<a href="' + url + '" class="badge ' + bCls + ' mr-1 mb-1" title="Buka ' + esc(ino) + '">' + esc(ino) + '</a>';
                        }).join('');
                    } else if (Number(r.jml_invoice || 0) > 0) {
                        invHtml = '<span class="badge badge-success">' + r.jml_invoice + ' Inv</span>';
                    }
                    tb += '<tr><td class="acc-code font-weight-bold">' + esc(r.no_po) + '</td><td>' + esc(r.tanggal_po||'-') + '</td><td>' + esc(r.nama_customer) + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(nom) + '</td><td class="text-center">' + invHtml + '</td><td><span class="badge badge-info">' + esc(r.status||'-') + '</span></td><td class="text-center text-nowrap"><a href="' + baseUrl + 'acc_penjualan/proforma?from_po=' + r.id_po + '" class="btn btn-xs btn-outline-info mr-1" title="Buat Proforma Invoice dari PO ini">Proforma</a><a href="' + baseUrl + 'acc_penjualan?from_po=' + r.id_po + '" class="btn btn-xs btn-success" title="Buat Faktur Penjualan langsung dari PO ini">Proses Faktur</a></td></tr>';
                });
            } else if (tab === 'pengiriman') {
                th = '<tr><th>No. Surat Jalan (DO)</th><th>Tgl Keluar</th><th>No. PO</th><th>Pelanggan</th><th>Gudang</th><th>Jurnal Barang Terkirim</th><th class="text-center">Aksi</th></tr>';
                d.forEach(function(r) {
                    var jrn = r.no_jurnal ? '<span class="acc-badge acc-badge-open">' + esc(r.no_jurnal) + ' (Rp ' + fmtNum(r.total_hpp_idr) + ')</span>' : '<button class="btn btn-xs btn-primary btn-post-do" data-id="' + r.id_pengeluaran_barang + '"><i class="fas fa-book mr-1"></i>Jurnal Barang Terkirim</button>';
                    tb += '<tr><td class="acc-code font-weight-bold">' + esc(r.no_pengiriman) + '</td><td>' + esc(r.tgl_keluar||'-') + '</td><td>' + esc(r.no_po||'-') + '</td><td>' + esc(r.nama_customer||'-') + '</td><td>' + esc(r.nama_gudang||'-') + '</td><td>' + jrn + '</td><td class="text-center">' + (r.id_invoice ? '<span class="badge badge-success">Sudah Difaktur</span>' : '<a href="' + baseUrl + 'acc_penjualan" class="btn btn-xs btn-outline-success">Buat Faktur</a>') + '</td></tr>';
                });
            } else if (tab === 'tukar_faktur') {
                th = '<tr><th>No. Tukar Faktur</th><th>Tgl Tukar</th><th>Jatuh Tempo Baru</th><th>Pelanggan</th><th>Penerima</th><th class="text-center">Jml Faktur</th><th class="text-right">Total Nilai</th><th>Status</th><th class="text-center">Aksi</th></tr>';
                d.forEach(function(r) {
                    tb += '<tr><td class="acc-code font-weight-bold">' + esc(r.no_tukar_faktur) + '</td><td>' + esc(r.tgl_tukar) + '</td><td class="font-weight-bold text-danger">' + esc(r.tgl_jatuh_tempo||'-') + '</td><td>' + esc(r.nama_customer) + '</td><td>' + esc(r.penerima_dokumen||'-') + '</td><td class="text-center">' + r.jumlah_faktur + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.total_idr) + '</td><td><span class="acc-badge acc-badge-open">' + esc(r.status) + '</span></td><td class="text-center"><button type="button" class="btn btn-xs btn-outline-primary btn-edit-tf" data-id="' + r.id + '" title="Edit Tukar Faktur"><i class="fas fa-edit"></i></button></td></tr>';
                });
            } else if (tab === 'komisi') {
                th = '<tr><th>Tenaga Penjual</th><th>Dasar Komisi</th><th class="text-center">Faktur</th><th class="text-right">Nilai Dasar</th><th class="text-right">Tarif %</th><th class="text-right">Estimasi Komisi</th><th class="text-center">Posting Jurnal</th></tr>';
                (d.preview || []).forEach(function(r) {
                    tb += '<tr><td class="font-weight-semibold">' + esc(r.nama_sales) + '</td><td>' + esc(r.komisi_dasar) + '</td><td class="text-center">' + r.jml_faktur + '</td><td class="acc-num">Rp ' + fmtNum(r.nilai_dasar_idr) + '</td><td class="acc-num">' + Number(r.komisi_persen||0).toFixed(2) + '%</td><td class="acc-num font-weight-bold text-success">Rp ' + fmtNum(r.nilai_komisi_idr) + '</td><td class="text-center"><button class="btn btn-xs btn-success btn-post-kom" data-sales="' + r.id_sales + '" data-nama="' + esc(r.nama_sales) + '" data-dasar="' + esc(r.komisi_dasar) + '" data-base="' + r.nilai_dasar_idr + '" data-pct="' + r.komisi_persen + '" data-val="' + r.nilai_komisi_idr + '">Posting</button></td></tr>';
                });
                var hh = '<h6 class="acc-section-title">Riwayat Komisi Diposting</h6><table class="acc-table border rounded"><thead><tr><th>No. Dok</th><th>Periode</th><th>Sales</th><th class="text-right">Komisi</th><th>Jurnal</th></tr></thead><tbody>';
                (d.history || []).forEach(function(h){ hh += '<tr><td class="acc-code">'+esc(h.no_dokumen)+'</td><td>'+esc(h.periode_dari+' s/d '+h.periode_sampai)+'</td><td>'+esc(h.nama_sales)+'</td><td class="acc-num font-weight-bold">Rp '+fmtNum(h.nilai_komisi_idr)+'</td><td class="acc-code">'+esc(h.no_jurnal||'-')+'</td></tr>'; });
                hh += '</tbody></table>';
                $('#scExtraBox').html(hh);
            } else if (tab === 'klaim') {
                th = '<tr><th>No. Klaim</th><th>Tanggal</th><th>Tipe</th><th>Pelanggan</th><th>Barang / SN</th><th class="text-center">Qty</th><th>Keluhan</th><th>Status</th><th class="text-center">Aksi</th></tr>';
                d.forEach(function(r) {
                    tb += '<tr><td class="acc-code font-weight-bold">' + esc(r.no_klaim) + '</td><td>' + esc(r.tgl_klaim) + '</td><td><span class="badge badge-info">' + esc(r.tipe_klaim) + '</span></td><td>' + esc(r.nama_customer) + '</td><td>' + esc(r.nama_barang) + (r.no_seri ? ' <small class="text-muted">SN:' + esc(r.no_seri) + '</small>' : '') + '</td><td class="text-center">' + r.qty + '</td><td>' + esc(r.keluhan||'-') + '</td><td><span class="acc-badge acc-badge-open">' + esc(r.status) + '</span></td><td class="text-center"><button type="button" class="btn btn-xs btn-outline-primary btn-edit-klp" data-row=\'' + esc(JSON.stringify(r)) + '\' title="Edit Klaim"><i class="fas fa-edit"></i></button></td></tr>';
                });
            }
            $('#theadSc').html(th);
            $('#tbodySc').html(tb || '<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada data pada tab ini.</td></tr>');
        });
    }

    $('#scTabs').on('click', '.acc-tab-btn', function(){ loadTab($(this).data('tab')); });
    $('#btnScFilter').on('click', function(){ loadTab(activeTab); });
    var pendingTfInvIds = null;
    $('#btnAddSalesCycle').on('click', function(){
        if (activeTab === 'penawaran') { $('#formSq')[0].reset(); $('#sq_id').val('0'); $('#modalSqTitle').text('Penawaran Penjualan (Sales Quotation)'); $('#tbodySqLines').empty(); addSqLine(); $('#modalSq').modal('show'); }
        else if (activeTab === 'tukar_faktur') { $('#formTf')[0].reset(); $('#tf_id').val('0'); pendingTfInvIds = null; $('#modalTfTitle').text('Tanda Terima Tukar Faktur'); $('#tfInvBox').html('<em class="text-muted small">Pilih pelanggan...</em>'); $('#modalTf').modal('show'); }
        else if (activeTab === 'klaim') { $('#formKlP')[0].reset(); $('#klp_id').val('0'); $('#modalKlPTitle').text('Klaim Pelanggan (Garansi / Tukar Unit)'); $('#modalKlP').modal('show'); }
    });
    $(document).on('click', '.btn-edit-sq', function(){
        $.getJSON(baseUrl + 'acc_penjualan_siklus/ajax_detail_penawaran/' + $(this).data('id'), function(res){
            if (!res || res.status !== 'success' || !res.data) return;
            var r = res.data;
            $('#sq_id').val(r.id);
            $('#formSq select[name="id_customer"]').val(String(r.id_customer || ''));
            $('#formSq input[name="tgl_penawaran"]').val(r.tgl_penawaran || '');
            $('#formSq input[name="tgl_berlaku"]').val(r.tgl_berlaku || '');
            $('#formSq select[name="id_marketing"]').val(r.id_marketing || '');
            $('#formSq input[name="kena_ppn"]').prop('checked', parseFloat(r.ppn_idr || 0) > 0);
            $('#modalSqTitle').text('Edit Penawaran: ' + (r.no_penawaran || ''));
            $('#tbodySqLines').empty();
            (r.items || []).forEach(function(it){ addSqLine(it); });
            if (!(r.items || []).length) addSqLine();
            $('#modalSq').modal('show');
        });
    });
    $(document).on('click', '.btn-edit-tf', function(){
        $.getJSON(baseUrl + 'acc_penjualan_siklus/ajax_detail_tukar_faktur/' + $(this).data('id'), function(res){
            if (!res || res.status !== 'success' || !res.data) return;
            var r = res.data;
            $('#tf_id').val(r.id);
            $('#formTf input[name="tgl_tukar"]').val(r.tgl_tukar || '');
            $('#formTf input[name="penerima_dokumen"]').val(r.penerima_dokumen || '');
            $('#modalTfTitle').text('Edit Tukar Faktur: ' + (r.no_tukar_faktur || ''));
            pendingTfInvIds = (r.details || []).map(function(x){ return parseInt(x.id_invoice, 10); });
            $('#tf_cust').val(String(r.id_customer || '')).trigger('change');
            $('#modalTf').modal('show');
        });
    });
    $(document).on('click', '.btn-edit-klp', function(){
        var r = JSON.parse($(this).attr('data-row') || '{}');
        $('#klp_id').val(r.id || 0);
        $('#formKlP select[name="id_customer"]').val(String(r.id_customer || ''));
        $('#formKlP input[name="tgl_klaim"]').val(r.tgl_klaim || '');
        $('#formKlP select[name="tipe_klaim"]').val(r.tipe_klaim || 'TERIMA_KLAIM');
        $('#formKlP input[name="nama_barang"]').val(r.nama_barang || '');
        $('#formKlP input[name="qty"]').val(r.qty || 1);
        $('#formKlP input[name="no_seri"]').val(r.no_seri || '');
        $('#formKlP select[name="status"]').val(r.status || 'DITERIMA');
        $('#formKlP input[name="keluhan"]').val(r.keluhan || '');
        $('#modalKlPTitle').text('Edit Klaim: ' + (r.no_klaim || ''));
        $('#modalKlP').modal('show');
    });
    $('#btnAddSqLine').on('click', addSqLine);
    $(document).on('click', '.btn-rm-sq', function(){ if ($('#tbodySqLines tr').length > 1) $(this).closest('tr').remove(); });
    $('#formSq').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_penjualan_siklus/ajax_save_penawaran', $(this).serialize(), function(res){
            if (res.status === 'success') { $('#modalSq').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadTab('penawaran'); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $(document).on('click', '.btn-post-do', function(){
        var id = $(this).data('id');
        $.post(baseUrl + 'acc_penjualan_siklus/ajax_post_do/' + id, {}, function(res){
            if (res.status === 'success') { Swal.fire('Diposting', res.msg, 'success'); loadTab('pengiriman'); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#tf_cust').on('change', function(){
        var cid = $(this).val(); if (!cid) return;
        $.getJSON(baseUrl + 'acc_penjualan_siklus/ajax_open_invoices', { id_customer: cid }, function(res){
            var rows = (res && res.data) ? res.data : [], h = '';
            rows.forEach(function(iv){
                var chk = (pendingTfInvIds && pendingTfInvIds.indexOf(parseInt(iv.id_invoice, 10)) !== -1) ? 'checked' : '';
                h += '<label class="d-flex justify-content-between border-bottom py-1 mb-0 small"><span><input type="checkbox" name="invoice_ids[]" value="'+iv.id_invoice+'" class="mr-1" '+chk+'><strong>'+esc(iv.no_invoice)+'</strong> ('+esc(iv.tgl_invoice)+')</span><strong>Rp '+fmtNum(iv.sisa_piutang_dec || iv.grand_total_dec)+'</strong></label>';
            });
            pendingTfInvIds = null;
            $('#tfInvBox').html(h || '<em class="text-muted small">Tidak ada faktur belum lunas untuk pelanggan ini.</em>');
        });
    });
    $('#formTf').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_penjualan_siklus/ajax_save_tukar_faktur', $(this).serialize(), function(res){
            if (res.status === 'success') { $('#modalTf').modal('hide'); Swal.fire('Berhasil', res.msg, 'success'); loadTab('tukar_faktur'); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $(document).on('click', '.btn-post-kom', function(){
        var $b = $(this), opt = '';
        coas.forEach(function(c){ opt += '<option value="'+c.id+'">'+esc(c.text)+'</option>'; });
        Swal.fire({
            title: 'Posting Komisi ' + $b.data('nama'),
            html: '<div class="text-left small"><label>Nilai Komisi (IDR)</label><input id="swKomVal" type="number" class="form-control mb-2" value="'+$b.data('val')+'"><label>Akun Beban Komisi (Debit)</label><select id="swKomBbn" class="form-control mb-2">'+opt+'</select><label>Akun Hutang/Kas (Kredit)</label><select id="swKomHtg" class="form-control">'+opt+'</select></div>',
            showCancelButton: true, confirmButtonText: 'Posting Jurnal'
        }).then(function(r){
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_penjualan_siklus/ajax_post_komisi', {
                    id_sales: $b.data('sales'), nama_sales: $b.data('nama'), dasar_komisi: $b.data('dasar'),
                    nilai_dasar_idr: $b.data('base'), persen_komisi: $b.data('pct'), nilai_komisi_idr: $('#swKomVal').val(),
                    id_coa_beban: $('#swKomBbn').val(), id_coa_hutang: $('#swKomHtg').val(),
                    periode_dari: $('#scDari').val(), periode_sampai: $('#scSampai').val()
                }, function(res){
                    if (res.status === 'success') { Swal.fire('Diposting', res.msg, 'success'); loadTab('komisi'); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });
    $('#formKlP').on('submit', function(e){
        e.preventDefault();
        $.post(baseUrl + 'acc_penjualan_siklus/ajax_save_klaim', $(this).serialize(), function(res){
            if (res.status === 'success') { $('#modalKlP').modal('hide'); Swal.fire('Tersimpan', res.msg, 'success'); loadTab('klaim'); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    loadTab(activeTab);
});
</script>
