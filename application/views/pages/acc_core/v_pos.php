<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-cash-register"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-cash-register"></i></div>
            <div>
                <h3 class="acc-topbar-title">Accurate POS — Kasir Cepat &amp; Shift</h3>
                <div class="acc-topbar-sub">
                    <?php if (!empty($active_shift)): ?>
                        <span class="badge badge-success mr-1">SHIFT AKTIF: <?= htmlspecialchars($active_shift->no_shift) ?></span> Dibuka <?= htmlspecialchars($active_shift->waktu_buka) ?> &bull; Modal Rp <?= number_format((float) $active_shift->modal_awal_idr, 0, ',', '.') ?>
                    <?php else: ?>
                        <span class="badge badge-warning">SHIFT BELUM DIBUKA</span> Buka shift kasir terlebih dahulu atau langsung transaksi cepat
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <?php if (empty($active_shift)): ?>
                <button type="button" class="btn-acc-success" id="btnOpenShift"><i class="fas fa-play-circle"></i> Buka Shift Kasir</button>
            <?php else: ?>
                <button type="button" class="btn-acc-outline" id="btnCloseShift" data-id="<?= (int) $active_shift->id ?>"><i class="fas fa-stop-circle text-danger"></i> Tutup Shift</button>
            <?php endif; ?>
            <button type="button" class="btn-acc-navy" id="btnPosHist"><i class="fas fa-history"></i> Riwayat Struk</button>
        </div>
    </div>

    <div class="row" id="posMainGrid">
        <!-- LEFT: PRODUCT CATALOG -->
        <div class="col-md-7 mb-3">
            <div class="acc-card h-100">
                <div class="acc-card-header">
                    <input type="text" id="posSearch" class="form-control form-control-sm" placeholder="Cari kode / nama barang atau scan barcode...">
                </div>
                <div class="acc-card-body" style="max-height:540px;overflow-y:auto;">
                    <div class="row" id="posProdGrid"></div>
                </div>
            </div>
        </div>

        <!-- RIGHT: CART & PAYMENT -->
        <div class="col-md-5 mb-3">
            <div class="acc-card h-100">
                <div class="acc-card-header"><strong><i class="fas fa-shopping-basket mr-1"></i> Keranjang Kasir</strong><button type="button" class="btn btn-xs btn-outline-danger" id="btnClearCart">Kosongkan</button></div>
                <div class="acc-card-body">
                    <div class="form-row mb-2">
                        <div class="col-6"><input class="form-control form-control-sm" id="posPelanggan" value="Pelanggan Umum" placeholder="Nama Pelanggan"></div>
                        <div class="col-6"><select id="posGudang" class="form-control form-control-sm"><?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?></select></div>
                    </div>
                    <div class="table-responsive border rounded mb-2" style="max-height:230px;overflow:auto;">
                        <table class="acc-table mb-0"><thead><tr><th>Item</th><th style="width:65px;">Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th><th></th></tr></thead><tbody id="posCartBody"><tr><td colspan="5" class="text-center text-muted py-3">Klik barang di kiri untuk menambah</td></tr></tbody></table>
                    </div>
                    <div class="p-2 bg-light border rounded mb-2 small">
                        <div class="d-flex justify-content-between"><span>Subtotal</span><strong id="posSub">Rp 0</strong></div>
                        <div class="d-flex justify-content-between align-items-center my-1"><span>Diskon (Rp)</span><input type="number" id="posDisc" class="form-control form-control-sm text-right" style="width:120px;" value="0"></div>
                        <div class="d-flex justify-content-between align-items-center my-1"><label class="mb-0"><input type="checkbox" id="posPpn"> PPN 11%</label><strong id="posPpnVal">Rp 0</strong></div>
                        <hr class="my-1">
                        <div class="d-flex justify-content-between" style="font-size:16px;"><strong>TOTAL BAYAR</strong><strong class="text-primary" id="posGrand">Rp 0</strong></div>
                    </div>
                    <div class="form-row mb-2">
                        <div class="col-5"><label class="acc-form-label">Metode Bayar</label><select id="posMetode" class="form-control form-control-sm"><option value="TUNAI">TUNAI</option><option value="QRIS">QRIS</option><option value="TRANSFER">TRANSFER</option><option value="DEBIT_KREDIT">KARTU EDC</option></select></div>
                        <div class="col-7"><label class="acc-form-label">Akun Kas / Bank</label><select id="posCoaKas" class="form-control form-control-sm"><?php foreach ($kas_coas as $c): ?><option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?></select></div>
                    </div>
                    <div class="form-row mb-3">
                        <div class="col-6"><label class="acc-form-label">Uang Diterima (Rp)</label><input type="number" id="posBayar" class="form-control font-weight-bold text-right" value="0"></div>
                        <div class="col-6"><label class="acc-form-label">Kembalian</label><input type="text" id="posKembali" class="form-control font-weight-bold text-right text-success" readonly value="Rp 0"></div>
                    </div>
                    <button type="button" class="btn-acc-primary btn-block py-2" id="btnCheckoutPos" style="font-size:14px;"><i class="fas fa-check-circle mr-1"></i> BAYAR &amp; CETAK STRUK (AUTO-JURNAL)</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat POS -->
    <div class="acc-card mt-2" id="posHistWrap" style="display:none;">
        <div class="acc-card-header"><strong>Riwayat Transaksi POS Kasir</strong><button type="button" class="btn btn-xs btn-outline-secondary" id="btnCloseHist">Tutup</button></div>
        <div class="acc-table-wrap">
            <table class="acc-table"><thead><tr><th>No. Struk</th><th>Waktu</th><th>Pelanggan</th><th>Metode</th><th class="text-right">Total</th><th>Jurnal GL</th><th class="text-center">Struk</th></tr></thead><tbody id="tbodyPosHist"></tbody></table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var activeShiftId = <?= !empty($active_shift) ? (int) $active_shift->id : 0 ?>;
    var products = <?= json_encode(array_map(function($b){ return ['id'=>(int)$b->id_barang,'kode'=>$b->kode_barang,'nama'=>$b->nama_barang,'harga'=>(float)($b->harga_jual_default ?: $b->avg_cost_idr ?: 0),'stok'=>(float)($b->qty_stok ?: 0)]; }, $barang_list ?? []), JSON_UNESCAPED_UNICODE) ?>;
    var cart = [];
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
    function fmtRp(v) { return 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID'); }

    function renderProducts() {
        var kw = ($('#posSearch').val() || '').trim().toLowerCase(), h = '', cnt = 0;
        products.forEach(function(p) {
            if (kw && p.nama.toLowerCase().indexOf(kw) === -1 && p.kode.toLowerCase().indexOf(kw) === -1) return;
            if (cnt >= 48) return; cnt++;
            h += '<div class="col-md-4 col-sm-6 mb-2"><div class="p-2 border rounded bg-white pos-item-card" data-id="'+p.id+'" style="cursor:pointer;transition:.12s;" onmouseover="this.style.borderColor=\'#1d4ed8\'" onmouseout="this.style.borderColor=\'#dee2e6\'">' +
                '<div class="small text-muted acc-code">' + esc(p.kode) + '</div>' +
                '<div class="font-weight-semibold text-truncate" title="'+esc(p.nama)+'" style="font-size:12.5px;">' + esc(p.nama) + '</div>' +
                '<div class="d-flex justify-content-between align-items-center mt-1"><strong class="text-primary small">' + fmtRp(p.harga) + '</strong><span class="badge badge-light border">Stok: ' + Math.round(p.stok) + '</span></div></div></div>';
        });
        $('#posProdGrid').html(h || '<div class="col-12 text-center text-muted py-4">Barang tidak ditemukan.</div>');
    }

    function renderCart() {
        var h = '', sub = 0;
        cart.forEach(function(it, idx) {
            var st = Math.max(0, it.qty * it.harga_satuan); sub += st;
            h += '<tr><td class="small font-weight-semibold">'+esc(it.nama_barang)+'</td><td><input type="number" min="1" class="form-control form-control-sm text-center pos-qty" data-idx="'+idx+'" value="'+it.qty+'"></td><td><input type="number" class="form-control form-control-sm text-right pos-hrg" data-idx="'+idx+'" value="'+it.harga_satuan+'"></td><td class="acc-num small font-weight-bold">'+fmtRp(st)+'</td><td><button type="button" class="btn btn-xs btn-outline-danger pos-rm" data-idx="'+idx+'">&times;</button></td></tr>';
        });
        $('#posCartBody').html(h || '<tr><td colspan="5" class="text-center text-muted py-3">Klik barang di kiri untuk menambah</td></tr>');
        var disc = parseFloat($('#posDisc').val() || 0);
        var dpp  = Math.max(0, sub - disc);
        var ppn  = $('#posPpn').is(':checked') ? Math.round(dpp * 0.11) : 0;
        var gt   = dpp + ppn;
        $('#posSub').text(fmtRp(sub)); $('#posPpnVal').text(fmtRp(ppn)); $('#posGrand').text(fmtRp(gt));
        if (parseFloat($('#posBayar').val() || 0) < gt) $('#posBayar').val(gt);
        var byr = parseFloat($('#posBayar').val() || 0);
        $('#posKembali').val(fmtRp(Math.max(0, byr - gt)));
    }

    $(document).on('click', '.pos-item-card', function(){
        var id = Number($(this).data('id')), p = products.find(function(x){ return x.id === id; }); if (!p) return;
        var ex = cart.find(function(c){ return c.id_barang === id; });
        if (ex) ex.qty += 1; else cart.push({ id_barang: p.id, kode_barang: p.kode, nama_barang: p.nama, qty: 1, harga_satuan: p.harga, diskon_idr: 0 });
        renderCart();
    });
    $(document).on('input', '.pos-qty', function(){ cart[Number($(this).data('idx'))].qty = Math.max(1, parseFloat($(this).val()||1)); renderCart(); });
    $(document).on('input', '.pos-hrg', function(){ cart[Number($(this).data('idx'))].harga_satuan = Math.max(0, parseFloat($(this).val()||0)); renderCart(); });
    $(document).on('click', '.pos-rm', function(){ cart.splice(Number($(this).data('idx')), 1); renderCart(); });
    $('#posDisc, #posPpn, #posBayar').on('input change', renderCart);
    $('#posSearch').on('input', renderProducts);
    $('#btnClearCart').on('click', function(){ cart = []; renderCart(); });

    $('#btnOpenShift').on('click', function(){
        Swal.fire({ title: 'Buka Shift Kasir', input: 'number', inputLabel: 'Modal Awal Kas Laci (Rp)', inputValue: 500000, showCancelButton: true }).then(function(r){
            if (r.isConfirmed || r.value !== undefined && !r.dismiss) {
                $.post(baseUrl + 'acc_pos/ajax_open_shift', { modal_awal_idr: r.value || 0, id_gudang: $('#posGudang').val(), id_coa_kas: $('#posCoaKas').val() }, function(res){
                    if (res.status==='success') { Swal.fire('Dibuka', res.msg, 'success').then(function(){ location.reload(); }); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });
    $('#btnCloseShift').on('click', function(){
        var sid = $(this).data('id');
        Swal.fire({ title: 'Tutup Shift Kasir', input: 'number', inputLabel: 'Hitung Kas Fisik di Laci (Rp)', showCancelButton: true }).then(function(r){
            if (r.isConfirmed || r.value !== undefined && !r.dismiss) {
                $.post(baseUrl + 'acc_pos/ajax_close_shift', { id_shift: sid, kas_fisik_akhir_idr: r.value || 0 }, function(res){
                    if (res.status==='success') { Swal.fire('Shift Ditutup', res.msg, 'success').then(function(){ location.reload(); }); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $('#btnCheckoutPos').on('click', function(){
        if (!cart.length) { Swal.fire('Kosong', 'Tambahkan barang ke keranjang terlebih dahulu.', 'warning'); return; }
        $.post(baseUrl + 'acc_pos/ajax_checkout', {
            id_shift: activeShiftId, nama_pelanggan: $('#posPelanggan').val(), id_gudang: $('#posGudang').val(),
            metode_bayar: $('#posMetode').val(), id_coa_kas_bank: $('#posCoaKas').val(),
            diskon_idr: $('#posDisc').val() || 0,
            kena_ppn: $('#posPpn').is(':checked') ? '1' : '0', bayar_idr: $('#posBayar').val(),
            items_json: JSON.stringify(cart)
        }, function(res){
            if (res.status === 'success') {
                var d = res.data || {};
                cart = []; renderCart();
                Swal.fire({ icon: 'success', title: 'Pembayaran Berhasil', text: res.msg + ' | Kembalian: ' + fmtRp(d.kembalian_idr), showCancelButton: true, confirmButtonText: 'Cetak Struk', cancelButtonText: 'Transaksi Baru' }).then(function(r){
                    if (r.isConfirmed && d.id) window.open(baseUrl + 'acc_pos/print_struk/' + d.id, '_blank');
                });
            } else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $('#btnPosHist').on('click', function(){
        $('#posHistWrap').show();
        $.getJSON(baseUrl + 'acc_pos/ajax_history', {}, function(res){
            var rows = (res && res.data) ? res.data : [], h = '';
            rows.forEach(function(r){ h += '<tr><td class="acc-code font-weight-bold">'+esc(r.no_struk)+'</td><td>'+esc(r.tgl_transaksi)+'</td><td>'+esc(r.nama_pelanggan)+'</td><td><span class="badge badge-info">'+esc(r.metode_bayar)+'</span></td><td class="acc-num font-weight-bold">'+fmtRp(r.grand_total_idr)+'</td><td class="acc-code">'+esc(r.no_jurnal||'-')+'</td><td class="text-center"><a href="'+baseUrl+'acc_pos/print_struk/'+r.id+'" target="_blank" class="btn btn-xs btn-outline-primary"><i class="fas fa-print"></i></a></td></tr>'; });
            $('#tbodyPosHist').html(h || '<tr><td colspan="7" class="text-center py-3 text-muted">Belum ada transaksi POS.</td></tr>');
        });
    });
    $('#btnCloseHist').on('click', function(){ $('#posHistWrap').hide(); });

    renderProducts();
});
</script>
