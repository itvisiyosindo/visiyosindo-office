<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-hand-holding-usd"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-hand-holding-usd"></i></div>
            <div>
                <h3 class="acc-topbar-title">Penerimaan Penjualan & Aging Piutang Usaha (AR)</h3>
                <div class="acc-topbar-sub">Penjualan &raquo; Penerimaan Penjualan &bull; Pelunasan Multi-Invoice, Potong PPh 22/23 / PPN, Biaya Bank & Selisih Kurs</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_penjualan') ?>" class="btn-acc-outline"><i class="fas fa-file-invoice"></i> Faktur Penjualan</a>
            <a href="<?= base_url('acc_piutang/export_aging_excel') ?>" id="btnExportAging" class="btn-acc-success"><i class="fas fa-file-excel"></i> Export Aging Excel</a>
        </div>
    </div>

    <div class="acc-card" style="overflow:visible;">
        <!-- Accurate Online Top Document Bar (Green List Button + Doc Tabs) -->
        <div class="aol-doc-bar" id="arTabs">
            <div class="aol-doc-bar-left">
                <button type="button" class="aol-green-list-btn acc-tab-btn" data-tab="tab-ar-list" title="Daftar Penerimaan Penjualan"><i class="fas fa-bars"></i></button>
                <button type="button" class="aol-doc-tab acc-tab-btn active" id="arFormTabBtn" data-tab="tab-ar-form" style="cursor:pointer;"><i class="fas fa-hand-holding-usd text-danger"></i> <span id="arFormTabLabel">Data Baru</span></button>
                <button type="button" class="aol-doc-tab acc-tab-btn" data-tab="tab-ar-aging" style="cursor:pointer;background:#f8fafc;color:#475569;"><i class="fas fa-hourglass-half text-warning"></i> Aging Piutang</button>
            </div>
        </div>

        <div class="acc-card-body p-0">
            <!-- TAB 1: DAFTAR PENERIMAAN -->
            <div class="acc-tab-pane p-3" id="tab-ar-list">
                <div class="acc-filter-bar px-0 pt-0 border-0 mb-2">
                    <div style="width:140px;"><input type="date" id="fltArDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
                    <div style="width:140px;"><input type="date" id="fltArSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
                    <div style="width:130px;">
                        <select id="fltArStatus" class="form-control"><option value="">Semua</option><option value="POSTED">POSTED</option><option value="VOID">VOID</option></select>
                    </div>
                    <button type="button" class="btn-acc-navy" id="btnFilterAr"><i class="fas fa-search"></i> Tampilkan</button>
                </div>
                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead>
                            <tr><th>Tanggal</th><th>No. Bukti</th><th>Customer</th><th>Masuk Ke Rekening</th><th class="text-right">Diterima (IDR)</th><th class="text-right">Potongan PPh/PPN</th><th>Jurnal</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr>
                        </thead>
                        <tbody id="tbodyArList"><tr><td colspan="9" class="text-center py-4 text-muted">Memuat...</td></tr></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: FORM TERIMA PEMBAYARAN -->
            <div class="acc-tab-pane active" id="tab-ar-form">
                <form id="formArPay">
                    <input type="hidden" name="id" id="ar_id" value="0">
                    <div class="aol-form-shell">
                    <div class="aol-form-main">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="acc-form-label">Pelanggan (Customer) <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_customer" id="ar_customer" required>
                                <option value="">-- Pilih Customer --</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= htmlspecialchars((string) $c->id_customer) ?>"><?= htmlspecialchars($c->nama_customer) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Setor Ke Kas / Bank <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_coa_kas_bank" required>
                                <?php foreach ($kas_bank_coas as $kb): ?>
                                    <option value="<?= (int) $kb->id ?>"><?= htmlspecialchars($kb->kode_akun . ' - ' . $kb->nama_akun) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Tgl Bayar <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tgl_pembayaran" id="ar_tgl" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Metode & No. Referensi</label>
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
                                <input type="text" class="form-control" name="no_referensi" placeholder="Ref / Bukti">
                            </div>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Mata Uang</label>
                            <select class="form-control" name="currency_code" id="ar_curr">
                                <?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 mb-3"><label class="acc-form-label">Kurs (IDR)</label><input type="number" step="0.01" class="form-control text-right" name="kurs" id="ar_kurs" value="1"></div>
                        <div class="col-md-2 mb-3">
                            <label class="acc-form-label">Potongan PPh/PPN</label>
                            <select class="form-control" name="jenis_pph" id="ar_jenis_pph"><option value="">-- Tanpa PPh/PPN --</option><option value="PPH22">PPh 22</option><option value="PPH23">PPh 23</option><option value="PPN">PPN</option></select>
                        </div>
                        <div class="col-md-2 mb-3"><label class="acc-form-label">Nominal PPh/PPN (IDR)</label><input type="number" step="0.01" min="0" class="form-control text-right ar-ded bg-light" name="total_potongan_pph_idr" id="ar_pph" value="0" readonly></div>
                        <div class="col-md-2 mb-3"><label class="acc-form-label">Biaya Bank (IDR)</label><input type="number" step="0.01" min="0" class="form-control text-right ar-ded" name="biaya_bank_idr" id="ar_bankfee" value="0"></div>
                        <div class="col-md-2 mb-3"><label class="acc-form-label">Potongan Penjualan (IDR)</label><input type="number" step="0.01" min="0" class="form-control text-right ar-ded" name="potongan_penjualan_idr" id="ar_potongan" value="0"></div>
                        <div class="col-md-12 mb-3"><label class="acc-form-label">Keterangan</label><input type="text" class="form-control" name="keterangan" placeholder="Catatan"></div>
                    </div>

                    <h6 class="acc-section-title"><i class="fas fa-file-invoice"></i> Pilih Invoice yang Dilunasi</h6>
                    <div class="table-responsive border rounded mb-3">
                        <table class="acc-table">
                            <thead><tr><th>No. Invoice</th><th>Tgl Invoice</th><th>Jatuh Tempo</th><th class="text-right">Tagihan</th><th class="text-right">Sisa Piutang</th><th class="text-right" style="width:185px;">Jumlah Dibayar</th><th class="text-center" style="width:90px;">Lunas</th></tr></thead>
                            <tbody id="tbodyUnpaidInv"><tr><td colspan="7" class="text-center py-4 text-muted">Pilih customer untuk menampilkan invoice belum lunas.</td></tr></tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center p-3 bg-light border rounded">
                        <div style="font-size:13px;">
                            Total Alokasi Piutang: <strong id="arTotAloc" class="text-primary">0,00</strong> &bull;
                            Kas/Bank Net Diterima (IDR): <strong id="arNetCash" class="text-success">Rp 0,00</strong>
                        </div>
                        <span class="text-muted small">Klik tombol biru <strong>Simpan</strong> di panel kanan untuk posting</span>
                    </div>
                    </div>
                    <!-- Accurate Online Right Vertical Action Rail -->
                    <div class="aol-action-rail">
                        <button type="submit" class="aol-rail-btn aol-rail-save" title="Simpan &amp; Posting Penerimaan"><i class="fas fa-save"></i></button>
                        <div class="aol-rail-cap">Simpan</div>

                        <button type="button" class="aol-rail-btn aol-rail-new" id="btnResetArForm" title="Reset Form Baru"><i class="fas fa-plus"></i></button>
                        <div class="aol-rail-cap">Baru</div>
                    </div>
                    </div>
                </form>
            </div>

            <!-- TAB 3: AGING PIUTANG -->
            <div class="acc-tab-pane p-3" id="tab-ar-aging">
                <div class="acc-filter-bar px-0 pt-0 border-0 mb-3">
                    <div style="width:160px;"><input type="date" id="agAsOf" class="form-control" value="<?= date('Y-m-d') ?>"></div>
                    <button type="button" class="btn-acc-primary" id="btnLoadAging"><i class="fas fa-sync"></i> Hitung Aging</button>
                </div>
                <div class="acc-kpi-strip mb-3">
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Belum Jatuh Tempo</div><div class="acc-kpi-mini-val text-success" style="font-size:14px;" id="ag0">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">1 - 30 Hari</div><div class="acc-kpi-mini-val" style="font-size:14px;" id="ag30">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">31 - 60 Hari</div><div class="acc-kpi-mini-val text-warning" style="font-size:14px;" id="ag60">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">&gt; 60 Hari</div><div class="acc-kpi-mini-val text-danger" style="font-size:14px;" id="ag90">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Piutang</div><div class="acc-kpi-mini-val" style="font-size:15px;" id="agTot">Rp 0</div></div></div>
                </div>
                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead><tr><th>Customer</th><th>No. Invoice</th><th>Tgl Invoice</th><th>Jatuh Tempo</th><th class="text-center">Umur Lewat</th><th class="text-right">Sisa Piutang (IDR)</th><th class="text-center">Kategori</th></tr></thead>
                        <tbody id="tbodyAging"><tr><td colspan="7" class="text-center py-4 text-muted">Memuat aging...</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    if ($.fn.select2) $('#ar_customer').select2({ width: '100%' });

    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function syncPphField() {
        var hasPph = ($('#ar_jenis_pph').val() || '') !== '';
        if (!hasPph) {
            $('#ar_pph').val('0').prop('readonly', true).addClass('bg-light');
        } else {
            $('#ar_pph').prop('readonly', false).removeClass('bg-light');
        }
        recalcArPay();
    }

    function recalcArPay() {
        var tot = 0;
        $('.ar-alloc-amt').each(function() { tot += parseFloat($(this).val() || 0); });
        var kurs = parseFloat($('#ar_kurs').val() || 1) || 1;
        var pph = ($('#ar_jenis_pph').val() || '') ? parseFloat($('#ar_pph').val() || 0) : 0;
        var fee = parseFloat($('#ar_bankfee').val() || 0);
        var pot = parseFloat($('#ar_potongan').val() || 0);
        $('#arTotAloc').text(fmtNum(tot));
        $('#arNetCash').text('Rp ' + fmtNum(Math.max(0, (tot * kurs) - pph - fee - pot)));
    }

    function loadArList() {
        $.getJSON(baseUrl + 'acc_piutang/ajax_list', { tgl_dari: $('#fltArDari').val(), tgl_sampai: $('#fltArSampai').val(), status: $('#fltArStatus').val() }, function(res) {
            if (res.status !== 'success') return;
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyArList').html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada penerimaan piutang.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var jrn = r.id_jurnal ? '<a href="' + baseUrl + 'acc_jurnal?view_id=' + r.id_jurnal + '" class="acc-code">' + esc(r.no_jurnal || 'Jurnal') + '</a>' : '-';
                var act = '<a href="' + baseUrl + 'acc_piutang/print_kwitansi/' + r.id + '" target="_blank" class="btn btn-sm btn-outline-success mr-1" title="Cetak Kwitansi Resmi"><i class="fas fa-receipt"></i></a>' +
                    '<a href="' + baseUrl + 'acc_piutang/print_voucher/' + r.id + '" target="_blank" class="btn btn-sm btn-outline-secondary mr-1" title="Cetak Voucher Internal"><i class="fas fa-print"></i></a>';
                if (r.status === 'POSTED') {
                    act += '<button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-edit-ar" data-id="' + r.id + '" title="Edit / Revisi"><i class="fas fa-edit"></i></button>';
                    act += '<button type="button" class="btn btn-sm btn-outline-danger btn-void-ar" data-id="' + r.id + '" data-no="' + esc(r.no_pembayaran) + '"><i class="fas fa-ban"></i></button>';
                }
                var pphTxt = 'Rp ' + fmtNum(r.total_potongan_pph_idr) + (r.jenis_pph && parseFloat(r.total_potongan_pph_idr || 0) > 0 ? ' <span class="badge badge-light border">' + esc(r.jenis_pph) + '</span>' : '');
                html += '<tr><td>' + esc(r.tgl_pembayaran.split('-').reverse().join('/')) + '</td><td class="acc-code">' + esc(r.no_pembayaran) + '</td><td>' + esc(r.nama_customer) + '</td><td>' + esc((r.kode_akun || '') + ' ' + (r.nama_kas_bank || '')) + '</td><td class="acc-num font-weight-bold text-success">Rp ' + fmtNum(r.total_diterima_idr) + '</td><td class="acc-num">' + pphTxt + '</td><td>' + jrn + '</td><td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyArList').html(html);
        });
    }

    function loadAging() {
        var asOf = $('#agAsOf').val();
        $('#btnExportAging').attr('href', baseUrl + 'acc_piutang/export_aging_excel?as_of=' + encodeURIComponent(asOf));
        $.getJSON(baseUrl + 'acc_piutang/ajax_aging', { as_of: asOf }, function(res) {
            if (res.status !== 'success') return;
            var s = res.data.summary;
            $('#ag0').text('Rp ' + fmtNum(s.not_due));
            $('#ag30').text('Rp ' + fmtNum(s.d1_30));
            $('#ag60').text('Rp ' + fmtNum(s.d31_60));
            $('#ag90').text('Rp ' + fmtNum((s.d61_90 || 0) + (s.d90_plus || 0)));
            $('#agTot').text('Rp ' + fmtNum(s.total));
            var rows = res.data.rows || [];
            if (!rows.length) { $('#tbodyAging').html('<tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada piutang beredar per tanggal ini.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                html += '<tr><td class="font-weight-semibold">' + esc(r.nama_customer) + '</td><td class="acc-code">' + esc(r.no_invoice) + '</td><td>' + esc(r.tgl_invoice) + '</td><td>' + esc(r.tgl_jatuh_tempo || '-') + '</td><td class="text-center">' + (r.overdue_days > 0 ? '<span class="text-danger font-weight-bold">' + r.overdue_days + ' hr</span>' : 'Belum JT') + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.sisa_idr) + '</td><td class="text-center"><span class="acc-badge acc-badge-system">' + esc(r.bucket) + '</span></td></tr>';
            });
            $('#tbodyAging').html(html);
        });
    }

    $('#arTabs .acc-tab-btn').on('click', function() {
        var t = $(this).data('tab');
        $('#arTabs .acc-tab-btn').removeClass('active'); $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active'); $('#' + t).addClass('active');
        if (t === 'tab-ar-list') loadArList();
        else if (t === 'tab-ar-aging') loadAging();
    });

    var preselectInvId = 0;
    function loadUnpaidInvoicesForCustomer(cid, includePayId) {
        if (!cid) { $('#tbodyUnpaidInv').html('<tr><td colspan="7" class="text-center py-4 text-muted">Pilih customer.</td></tr>'); return; }
        var url = baseUrl + 'acc_piutang/ajax_unpaid_invoices/' + cid + (includePayId > 0 ? ('?include_payment_id=' + includePayId) : '');
        $.getJSON(url, function(res) {
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyUnpaidInv').html('<tr><td colspan="7" class="text-center py-4 text-muted">Customer ini tidak memiliki invoice belum lunas (Posted).</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var initVal = (r.allocated_orig !== undefined && parseFloat(r.allocated_orig) > 0)
                    ? r.allocated_orig
                    : ((preselectInvId > 0 && parseInt(r.id_invoice, 10) === preselectInvId) ? r.sisa_piutang_dec : 0);
                html += '<tr><td class="acc-code">' + esc(r.no_invoice) + '<input type="hidden" name="alloc_id_invoice[]" value="' + r.id_invoice + '"></td><td>' + esc(r.tgl_invoice) + '</td><td>' + esc(r.tgl_jatuh_tempo || '-') + '</td><td class="acc-num">' + esc(r.currency_code) + ' ' + fmtNum(r.piutang_tagih_dec) + '</td><td class="acc-num font-weight-bold text-danger">' + esc(r.currency_code) + ' ' + fmtNum(r.sisa_piutang_dec) + '</td><td><input type="number" step="0.01" min="0" max="' + r.sisa_piutang_dec + '" class="form-control form-control-sm text-right ar-alloc-amt" name="alloc_jumlah_bayar[]" value="' + initVal + '"></td><td class="text-center"><button type="button" class="btn btn-sm btn-outline-success btn-fill-full" data-sisa="' + r.sisa_piutang_dec + '">Full</button></td></tr>';
            });
            preselectInvId = 0;
            $('#tbodyUnpaidInv').html(html);
            recalcArPay();
        });
    }
    $('#ar_customer').on('change', function() {
        loadUnpaidInvoicesForCustomer($(this).val(), parseInt($('#ar_id').val() || '0', 10));
    });

    $(document).on('click', '.btn-fill-full', function() {
        $(this).closest('tr').find('.ar-alloc-amt').val($(this).data('sisa'));
        recalcArPay();
    });
    $(document).on('input', '.ar-alloc-amt, .ar-ded, #ar_kurs', recalcArPay);
    $('#ar_jenis_pph').on('change', syncPphField);
    $('#ar_curr').on('change', function() {
        var c = $(this).val();
        if (c === 'IDR') { $('#ar_kurs').val('1'); recalcArPay(); return; }
        $.getJSON(baseUrl + 'acc_jurnal/ajax_get_kurs', { currency_code: c, tgl: $('#ar_tgl').val() }, function(res) {
            if (res.status === 'success') { $('#ar_kurs').val(res.data.kurs); recalcArPay(); }
        });
    });

    function resetArForm() {
        $('#formArPay')[0].reset();
        $('#ar_id').val('0');
        $('#ar_tgl').val('<?= date('Y-m-d') ?>');
        $('#ar_kurs').val('1');
        $('#ar_potongan').val('0');
        $('#arFormTabLabel').text('Data Baru');
        syncPphField();
        $('#ar_customer').val('').trigger('change');
        recalcArPay();
    }

    $(document).on('click', '.btn-edit-ar', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_piutang/ajax_get/' + id, function(res) {
            if (!res || res.status !== 'success' || !res.data) { Swal.fire('Gagal', (res && res.msg) || 'Data tidak ditemukan.', 'error'); return; }
            var r = res.data;
            $('#ar_id').val(r.id);
            $('#formArPay select[name="id_coa_kas_bank"]').val(r.id_coa_kas_bank);
            $('#ar_tgl').val(r.tgl_pembayaran);
            $('#formArPay select[name="metode_bayar"]').val(r.metode_bayar || 'TRANSFER');
            $('#formArPay input[name="no_referensi"]').val(r.no_referensi || '');
            $('#ar_curr').val(r.currency_code || 'IDR');
            $('#ar_kurs').val(r.kurs || 1);
            $('#ar_jenis_pph').val(r.jenis_pph || '');
            $('#ar_pph').val(r.total_potongan_pph_idr || 0);
            $('#ar_bankfee').val(r.biaya_bank_idr || 0);
            $('#ar_potongan').val(r.potongan_penjualan_idr || 0);
            $('#formArPay input[name="keterangan"]').val(r.keterangan || '');
            $('#arFormTabLabel').text('Revisi: ' + r.no_pembayaran);
            syncPphField();
            $('#ar_customer').val(String(r.id_customer)).trigger('change');
            $('#arTabs .acc-tab-btn[data-tab="tab-ar-form"]').click();
        });
    });

    $('#formArPay').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_piutang/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                resetArForm();
                $('#arTabs .acc-tab-btn[data-tab="tab-ar-list"]').click();
            } else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-void-ar', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_piutang/ajax_void/' + id, { reason: r.value || 'Void AR' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadArList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $('#btnResetArForm').on('click', resetArForm);
    $('#btnFilterAr').on('click', loadArList);
    $('#btnLoadAging').on('click', loadAging);

    var arParams = new URLSearchParams(window.location.search);
    if (arParams.get('id_customer')) {
        preselectInvId = parseInt(arParams.get('id_invoice') || '0', 10);
        $('#ar_customer').val(arParams.get('id_customer')).trigger('change');
    }

    var lastArRefresh = Date.now();
    window.addEventListener('message', function(ev) {
        if (ev.origin === window.location.origin && ev.data && ev.data.type === 'acc:tab-activated') {
            var now = Date.now();
            if (now - lastArRefresh >= 800) {
                if ($('#tab-ar-list').hasClass('active')) { lastArRefresh = now; loadArList(); }
                else if ($('#tab-ar-aging').hasClass('active')) { lastArRefresh = now; loadAging(); }
            }
        }
    });
});
</script>
