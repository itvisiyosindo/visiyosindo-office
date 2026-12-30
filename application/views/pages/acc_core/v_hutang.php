<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-money-check-alt"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-money-check-alt"></i></div>
            <div>
                <h3 class="acc-topbar-title">Pembayaran Pembelian &amp; Aging Hutang Usaha (AP)</h3>
                <div class="acc-topbar-sub">Pembelian &raquo; Pembayaran Pembelian &bull; Pelunasan Multi-Bill, Biaya Bank, Selisih Kurs Otomatis &amp; Umur Hutang</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_pembelian') ?>" class="btn-acc-outline"><i class="fas fa-file-invoice-dollar"></i> Faktur Pembelian</a>
            <a href="<?= base_url('acc_hutang/export_aging_excel') ?>" id="btnExportApAging" class="btn-acc-success"><i class="fas fa-file-excel"></i> Export Aging Hutang</a>
        </div>
    </div>

    <div class="acc-card" style="overflow:visible;">
        <!-- Accurate Online Top Document Bar (Green List Button + Doc Tabs) -->
        <div class="aol-doc-bar" id="apTabs">
            <div class="aol-doc-bar-left">
                <button type="button" class="aol-green-list-btn acc-tab-btn" data-tab="tab-ap-list" title="Daftar Pembayaran Pembelian"><i class="fas fa-bars"></i></button>
                <button type="button" class="aol-doc-tab acc-tab-btn active" data-tab="tab-ap-form" style="cursor:pointer;"><i class="fas fa-money-check-alt text-danger"></i> <span id="apFormTabLabel">Data Baru</span></button>
                <button type="button" class="aol-doc-tab acc-tab-btn" data-tab="tab-ap-aging" style="cursor:pointer;background:#f8fafc;color:#475569;"><i class="fas fa-hourglass-half text-warning"></i> Aging Hutang (AP)</button>
            </div>
        </div>

        <div class="acc-card-body p-0">
            <!-- TAB 1: LIST -->
            <div class="acc-tab-pane p-3" id="tab-ap-list">
                <div class="acc-filter-bar px-0 pt-0 border-0 mb-2">
                    <div style="width:140px;"><input type="date" id="fltApDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
                    <div style="width:140px;"><input type="date" id="fltApSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
                    <div style="width:130px;"><select id="fltApStatus" class="form-control"><option value="">Semua</option><option value="POSTED">POSTED</option><option value="VOID">VOID</option></select></div>
                    <button type="button" class="btn-acc-navy" id="btnFilterAp"><i class="fas fa-search"></i> Tampilkan</button>
                </div>
                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead><tr><th>Tanggal</th><th>No. Bukti</th><th>Pemasok / Forwarder</th><th>Bayar Dari</th><th class="text-right">Total Bayar</th><th class="text-right">Selisih Kurs</th><th>Jurnal</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
                        <tbody id="tbodyApList"><tr><td colspan="9" class="text-center py-4 text-muted">Memuat data...</td></tr></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: FORM -->
            <div class="acc-tab-pane active" id="tab-ap-form">
                <form id="formApPay">
                    <input type="hidden" name="id" id="ap_id" value="0">
                    <input type="hidden" name="nama_pemasok" id="ap_nama_sup">
                    <div class="aol-form-shell">
                    <div class="aol-form-main">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="acc-form-label">Filter Pemasok (Opsional - kosong = semua)</label>
                            <select class="form-control" name="supplier_key" id="ap_supplier">
                                <option value="">-- Tampilkan Semua Hutang Beredar --</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= htmlspecialchars($s->key) ?>" data-nama="<?= htmlspecialchars($s->nama_pemasok) ?>" data-curr="<?= htmlspecialchars($s->default_currency) ?>"><?= htmlspecialchars($s->label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Bayar Dari Kas / Bank <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_coa_kas_bank" required>
                                <?php foreach ($kas_bank_coas as $kb): ?><option value="<?= (int) $kb->id ?>"><?= htmlspecialchars($kb->kode_akun . ' - ' . $kb->nama_akun) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 mb-3"><label class="acc-form-label">Tgl Bayar <span class="text-danger">*</span></label><input type="date" class="form-control" name="tgl_pembayaran" id="ap_tgl" value="<?= date('Y-m-d') ?>" required></div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Metode &amp; No. Referensi</label>
                            <div class="input-group">
                                <select class="form-control" name="metode_bayar" style="max-width:130px;">
                                    <option value="TRANSFER">Transfer Bank</option>
                                    <option value="TUNAI">Tunai</option>
                                    <option value="GIRO">Cek / Giro</option>
                                    <option value="VA">Virtual Account</option>
                                    <option value="EDC">EDC</option>
                                    <option value="QRIS">QRIS</option>
                                    <option value="KARTU_DEBIT">Kartu Debit</option>
                                    <option value="KARTU_KREDIT">Kartu Kredit</option>
                                    <option value="DOMPET_DIGITAL">Dompet Digital</option>
                                </select>
                                <input type="text" class="form-control" name="no_referensi" placeholder="Ref Transfer">
                            </div>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Mata Uang</label>
                            <select class="form-control" name="currency_code" id="ap_curr"><?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="col-md-2 mb-3"><label class="acc-form-label">Kurs Bayar (IDR)</label><input type="number" step="0.01" class="form-control text-right ap-calc" name="kurs_bayar" id="ap_kurs" value="1"></div>
                        <div class="col-md-3 mb-3"><label class="acc-form-label">Biaya Admin Bank (IDR)</label><input type="number" step="0.01" class="form-control text-right ap-calc" name="biaya_bank_idr" id="ap_bankfee" value="0"></div>
                        <div class="col-md-5 mb-3"><label class="acc-form-label">Catatan</label><input type="text" class="form-control" name="catatan" placeholder="Keterangan pelunasan"></div>
                    </div>

                    <h6 class="acc-section-title"><i class="fas fa-file-invoice-dollar"></i> Pilih Faktur Pembelian yang Dibayar</h6>
                    <div class="table-responsive border rounded mb-3">
                        <table class="acc-table">
                            <thead><tr><th>No. Bill</th><th>Pemasok</th><th>Jatuh Tempo</th><th class="text-right">Kurs Bill</th><th class="text-right">Sisa Hutang</th><th class="text-right" style="width:180px;">Jumlah Bayar</th><th class="text-center" style="width:80px;">Lunas</th></tr></thead>
                            <tbody id="tbodyUnpaidBills"><tr><td colspan="7" class="text-center py-4 text-muted">Memuat faktur belum lunas...</td></tr></tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center p-3 bg-light border rounded">
                        <div style="font-size:13px;">
                            Total Dialokasikan: <strong id="apTotOrig">0,00</strong> &bull;
                            Kas/Bank Keluar (IDR): <strong id="apTotCashIdr" class="text-danger">Rp 0,00</strong>
                        </div>
                        <span class="text-muted small">Klik tombol biru <strong>Simpan</strong> di panel kanan untuk posting</span>
                    </div>
                    </div>
                    <!-- Accurate Online Right Vertical Action Rail -->
                    <div class="aol-action-rail">
                        <button type="submit" class="aol-rail-btn aol-rail-save" title="Simpan &amp; Posting Pembayaran AP"><i class="fas fa-save"></i></button>
                        <div class="aol-rail-cap">Simpan</div>

                        <button type="button" class="aol-rail-btn aol-rail-new" id="btnResetApForm" title="Reset Form Baru"><i class="fas fa-plus"></i></button>
                        <div class="aol-rail-cap">Baru</div>
                    </div>
                    </div>
                </form>
            </div>

            <!-- TAB 3: AGING -->
            <div class="acc-tab-pane p-3" id="tab-ap-aging">
                <div class="acc-filter-bar px-0 pt-0 border-0 mb-3">
                    <div style="width:160px;"><input type="date" id="agApAsOf" class="form-control" value="<?= date('Y-m-d') ?>"></div>
                    <button type="button" class="btn-acc-primary" id="btnLoadApAging"><i class="fas fa-sync"></i> Hitung Aging</button>
                </div>
                <div class="acc-kpi-strip mb-3">
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Belum Jatuh Tempo</div><div class="acc-kpi-mini-val text-success" style="font-size:14px;" id="apAg0">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">1 - 30 Hari</div><div class="acc-kpi-mini-val" style="font-size:14px;" id="apAg30">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">31 - 60 Hari</div><div class="acc-kpi-mini-val text-warning" style="font-size:14px;" id="apAg60">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">&gt; 60 Hari</div><div class="acc-kpi-mini-val text-danger" style="font-size:14px;" id="apAg90">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Hutang (IDR)</div><div class="acc-kpi-mini-val" style="font-size:15px;" id="apAgTot">Rp 0</div></div></div>
                </div>
                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead><tr><th>Pemasok / Forwarder</th><th>No. Bill</th><th>Tgl Bill</th><th>Jatuh Tempo</th><th class="text-center">Umur Lewat</th><th class="text-right">Sisa Hutang (IDR)</th><th class="text-center">Kategori</th></tr></thead>
                        <tbody id="tbodyApAging"><tr><td colspan="7" class="text-center py-4 text-muted">Memuat aging hutang...</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalJurnalAp" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header bg-dark text-white"><h5 class="modal-title">Rincian Jurnal Pembayaran Hutang</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div><div class="modal-body" id="bodyJurnalAp">Memuat...</div></div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function recalcAp() {
        var tot = 0;
        $('.ap-alloc-amt').each(function() { tot += parseFloat($(this).val() || 0); });
        var kurs = parseFloat($('#ap_kurs').val() || 1) || 1;
        var fee = parseFloat($('#ap_bankfee').val() || 0);
        $('#apTotOrig').text(fmtNum(tot));
        $('#apTotCashIdr').text('Rp ' + fmtNum((tot * kurs) + fee));
    }

    function loadList() {
        $.getJSON(baseUrl + 'acc_hutang/ajax_list_payments', { tgl_dari: $('#fltApDari').val(), tgl_sampai: $('#fltApSampai').val(), status: $('#fltApStatus').val() }, function(res) {
            if (res.status !== 'success') return;
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyApList').html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada pembayaran hutang.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var jrn = r.id_jurnal ? '<button type="button" class="btn btn-sm btn-link acc-code p-0 btn-jrn-ap" data-jid="' + r.id_jurnal + '">' + esc(r.no_jurnal || 'Jurnal') + '</button>' : '-';
                var act = '<a href="' + baseUrl + 'acc_hutang/print_voucher/' + r.id + '" target="_blank" class="btn btn-sm btn-outline-secondary mr-1" title="Cetak Voucher A4"><i class="fas fa-print"></i></a>';
                if (r.status === 'POSTED') {
                    act += '<button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-edit-ap" data-id="' + r.id + '" title="Edit / Revisi"><i class="fas fa-edit"></i></button>';
                    act += '<button type="button" class="btn btn-sm btn-outline-danger btn-void-ap" data-id="' + r.id + '" data-no="' + esc(r.no_pembayaran) + '"><i class="fas fa-ban"></i></button>';
                }
                html += '<tr><td>' + esc(r.tgl_pembayaran) + '</td><td class="acc-code">' + esc(r.no_pembayaran) + '</td><td class="font-weight-semibold">' + esc(r.nama_pemasok) + '</td><td>' + esc((r.kode_akun || '') + ' ' + (r.nama_kas_bank || '')) + '</td><td class="acc-num font-weight-bold text-danger">Rp ' + fmtNum(r.total_bayar_idr) + '</td><td class="acc-num">Rp ' + fmtNum(r.selisih_kurs_idr) + '</td><td>' + jrn + '</td><td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyApList').html(html);
        });
    }

    var preselectBillId = 0;
    function loadOpenBills() {
        var key = $('#ap_supplier').val();
        var opt = $('#ap_supplier option:selected');
        if (opt.val()) $('#ap_nama_sup').val(opt.data('nama'));
        var payId = parseInt($('#ap_id').val() || '0', 10);
        $.getJSON(baseUrl + 'acc_hutang/ajax_open_bills', { supplier_key: key, include_payment_id: payId }, function(res) {
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyUnpaidBills').html('<tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada tagihan hutang yang belum lunas.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var initAmt = (r.allocated_orig !== undefined && parseFloat(r.allocated_orig) > 0)
                    ? r.allocated_orig
                    : ((preselectBillId > 0 && parseInt(r.id, 10) === preselectBillId) ? r.sisa_hutang_orig : 0);
                html += '<tr><td class="acc-code">' + esc(r.no_bill) + '<input type="hidden" name="alloc_id_pembelian[]" value="' + r.id + '"></td><td>' + esc(r.nama_pemasok) + '</td><td>' + esc(r.tgl_jatuh_tempo || '-') + '</td><td class="acc-num">' + esc(r.currency_code) + ' @ ' + fmtNum(r.kurs) + '</td><td class="acc-num font-weight-bold text-danger">' + esc(r.currency_code) + ' ' + fmtNum(r.sisa_hutang_orig) + '</td><td><input type="number" step="0.01" min="0" max="' + r.sisa_hutang_orig + '" class="form-control form-control-sm text-right ap-alloc-amt ap-calc" name="alloc_jumlah_bayar[]" value="' + initAmt + '"></td><td class="text-center"><button type="button" class="btn btn-sm btn-outline-success btn-fill-ap" data-sisa="' + r.sisa_hutang_orig + '">Full</button></td></tr>';
            });
            preselectBillId = 0;
            $('#tbodyUnpaidBills').html(html);
            recalcAp();
        });
    }

    function loadAging() {
        var asOf = $('#agApAsOf').val();
        $('#btnExportApAging').attr('href', baseUrl + 'acc_hutang/export_aging_excel?as_of=' + encodeURIComponent(asOf));
        $.getJSON(baseUrl + 'acc_hutang/ajax_aging', { as_of: asOf }, function(res) {
            if (res.status !== 'success') return;
            var s = res.data.summary;
            $('#apAg0').text('Rp ' + fmtNum(s.not_due)); $('#apAg30').text('Rp ' + fmtNum(s.d1_30));
            $('#apAg60').text('Rp ' + fmtNum(s.d31_60)); $('#apAg90').text('Rp ' + fmtNum((s.d61_90 || 0) + (s.d90_plus || 0)));
            $('#apAgTot').text('Rp ' + fmtNum(s.total));
            var rows = res.data.rows || [];
            if (!rows.length) { $('#tbodyApAging').html('<tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada hutang beredar.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                html += '<tr><td class="font-weight-semibold">' + esc(r.nama_pemasok) + '</td><td class="acc-code">' + esc(r.no_bill) + '</td><td>' + esc(r.tgl_bill) + '</td><td>' + esc(r.tgl_jatuh_tempo || '-') + '</td><td class="text-center">' + (r.overdue_days > 0 ? '<span class="text-danger font-weight-bold">' + r.overdue_days + ' hr</span>' : 'Belum JT') + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.sisa_idr) + '</td><td class="text-center"><span class="acc-badge acc-badge-system">' + esc(r.bucket) + '</span></td></tr>';
            });
            $('#tbodyApAging').html(html);
        });
    }

    $('#apTabs .acc-tab-btn').on('click', function() {
        var t = $(this).data('tab');
        $('#apTabs .acc-tab-btn').removeClass('active'); $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active'); $('#' + t).addClass('active');
        if (t === 'tab-ap-list') loadList();
        else if (t === 'tab-ap-form') loadOpenBills();
        else if (t === 'tab-ap-aging') loadAging();
    });

    $('#ap_supplier').on('change', loadOpenBills);
    $('#ap_curr').on('change', function() {
        var c = $(this).val();
        if (c === 'IDR') { $('#ap_kurs').val('1'); recalcAp(); return; }
        $.getJSON(baseUrl + 'acc_jurnal/ajax_get_kurs', { currency_code: c, tgl: $('#ap_tgl').val() }, function(res) {
            if (res.status === 'success') { $('#ap_kurs').val(res.data.kurs); recalcAp(); }
        });
    });
    $(document).on('click', '.btn-fill-ap', function() { $(this).closest('tr').find('.ap-alloc-amt').val($(this).data('sisa')); recalcAp(); });
    $(document).on('input', '.ap-calc', recalcAp);

    function resetApForm() {
        $('#formApPay')[0].reset();
        $('#ap_id').val('0');
        $('#ap_nama_sup').val('');
        $('#ap_tgl').val('<?= date('Y-m-d') ?>');
        $('#ap_kurs').val('1');
        $('#apFormTabLabel').text('Data Baru');
        loadOpenBills();
    }

    $(document).on('click', '.btn-edit-ap', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_hutang/ajax_detail_payment/' + id, function(res) {
            if (!res || res.status !== 'success' || !res.data) { Swal.fire('Gagal', (res && res.msg) || 'Data tidak ditemukan.', 'error'); return; }
            var r = res.data;
            $('#ap_id').val(r.id);
            var supKey = (r.sumber_pemasok && parseInt(r.id_pemasok || 0, 10) > 0) ? (r.sumber_pemasok + ':' + r.id_pemasok) : '';
            $('#ap_supplier').val(supKey);
            $('#ap_nama_sup').val(r.nama_pemasok || '');
            $('#formApPay select[name="id_coa_kas_bank"]').val(r.id_coa_kas_bank);
            $('#ap_tgl').val(r.tgl_pembayaran);
            $('#formApPay select[name="metode_bayar"]').val(r.metode_bayar || 'TRANSFER');
            $('#formApPay input[name="no_referensi"]').val(r.no_referensi || '');
            $('#ap_curr').val(r.currency_code || 'IDR');
            $('#ap_kurs').val(r.kurs_bayar || 1);
            $('#ap_bankfee').val(r.biaya_bank_idr || 0);
            $('#formApPay input[name="catatan"]').val(r.catatan || '');
            $('#apFormTabLabel').text('Revisi: ' + r.no_pembayaran);
            $('#apTabs .acc-tab-btn[data-tab="tab-ap-form"]').click();
        });
    });

    $('#formApPay').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_hutang/ajax_post_payment', $(this).serialize(), function(res) {
            if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); resetApForm(); $('#apTabs .acc-tab-btn[data-tab="tab-ap-list"]').click(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-void-ap', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_hutang/ajax_void_payment/' + id, { reason: r.value || 'Void AP' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-jrn-ap', function() {
        var jid = $(this).data('jid'); $('#modalJurnalAp').modal('show');
        $.getJSON(baseUrl + 'acc_hutang/ajax_jurnal/' + jid, function(res) {
            if (res.status !== 'success') return;
            var j = res.data, h = '<div class="mb-2"><strong>' + esc(j.no_jurnal) + '</strong> &bull; ' + esc(j.tgl_jurnal) + '</div><table class="acc-table"><thead><tr><th>Kode</th><th>Nama Akun</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th></tr></thead><tbody>';
            (j.details || []).forEach(function(d) { h += '<tr><td class="acc-code">' + esc(d.kode_akun) + '</td><td>' + esc(d.nama_akun) + '</td><td>' + esc(d.keterangan || '') + '</td><td class="acc-num">' + fmtNum(d.debit_idr) + '</td><td class="acc-num">' + fmtNum(d.kredit_idr) + '</td></tr>'; });
            $('#bodyJurnalAp').html(h + '</tbody></table>');
        });
    });

    $('#btnResetApForm').on('click', resetApForm);
    $('#btnFilterAp').on('click', loadList);
    $('#btnLoadApAging').on('click', loadAging);
    var apParams = new URLSearchParams(window.location.search);
    if (apParams.get('supplier_key')) {
        preselectBillId = parseInt(apParams.get('id_bill') || '0', 10);
        $('#ap_supplier').val(apParams.get('supplier_key'));
    }
    loadOpenBills();
});
</script>
