<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-balance-scale"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-chart-pie"></i></div>
            <div>
                <h3 class="acc-topbar-title">Daftar Laporan Keuangan (PT. Visi Yosindo Medika)</h3>
                <div class="acc-topbar-sub">Daftar Laporan &raquo; Laba Rugi, Neraca (Balance Check), Arus Kas, Perubahan Ekuitas &amp; Analisa Laba Kotor</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_laporan_keuangan') ?>" class="btn-acc-outline"><i class="fas fa-archive"></i> Arsip PDF</a>
            <a href="<?= base_url('export_persetujuan?from=accounting') ?>" class="btn-acc-outline"><i class="fas fa-file-excel"></i> Export Persetujuan</a>
            <button type="button" class="btn-acc-navy" id="btnPrintLap"><i class="fas fa-print"></i> Cetak A4 / PDF</button>
            <button type="button" class="btn-acc-success" id="btnXlsLap"><i class="fas fa-file-excel"></i> Export Excel</button>
            <button type="button" class="btn-acc-primary" id="btnYearClose"><i class="fas fa-lock"></i> Tutup Buku Tahunan</button>
        </div>
    </div>

    <?php include __DIR__ . '/_accurate_laporan_catalog.php'; ?>

    <div id="viewClassicTabs" style="display:none;">
    <div class="mb-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnBackToAccurateCatalog"><i class="fas fa-arrow-left mr-1"></i> Kembali ke Katalog Daftar Laporan</button>
    </div>
    <div class="acc-card">
        <div class="acc-tabs" id="lapTabs">
            <button type="button" class="acc-tab-btn active" data-tab="tab-lr"><i class="fas fa-file-invoice-dollar"></i> Laba Rugi</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-lr12"><i class="fas fa-calendar-alt"></i> Laba Rugi 12 Bulan</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-neraca"><i class="fas fa-balance-scale"></i> Neraca</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-aruskas"><i class="fas fa-water"></i> Arus Kas</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-ekuitas"><i class="fas fa-landmark"></i> Perubahan Ekuitas</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-gm"><i class="fas fa-chart-bar"></i> Analisa Laba Kotor</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-realppn"><i class="fas fa-receipt"></i> Real Omset, PPN &amp; Cost</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-rasio"><i class="fas fa-heartbeat"></i> Rasio &amp; Kesehatan</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-audit"><i class="fas fa-shield-alt"></i> Audit &amp; Health Check</button>
        </div>

        <div class="acc-filter-bar">
            <div style="width:145px;"><input type="date" id="lapDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
            <div style="width:145px;"><input type="date" id="lapSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
            <div style="width:95px;"><input type="number" id="lapTahun" class="form-control" value="<?= $default_tahun ?>"></div>
            <div style="width:190px;">
                <select id="lapCompare" class="form-control" title="Bandingkan Laba Rugi / Neraca dengan periode pembanding">
                    <option value="NONE">Tanpa Perbandingan</option>
                    <option value="YOY">Bandingkan: Tahun Lalu (YoY)</option>
                    <option value="PREV_PERIOD">Bandingkan: Periode Lalu</option>
                </select>
            </div>
            <div class="input-group" style="width:220px;">
                <select id="lapDivisi" class="form-control">
                    <option value="0">Semua Divisi (Konsolidasi)</option>
                    <?php foreach (($divisi_list ?? []) as $dv): ?>
                        <option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->kode_divisi . ' - ' . $dv->nama_divisi) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="input-group-append">
                    <button type="button" class="btn btn-outline-secondary" id="btnAddDivisi" title="Tambah Divisi / Cost Center"><i class="fas fa-plus"></i></button>
                </div>
            </div>
            <button type="button" class="btn-acc-primary" id="btnRunLap"><i class="fas fa-play"></i> Tampilkan</button>
        </div>

        <div class="acc-card-body">
            <div class="acc-tab-pane active" id="tab-lr"><div id="boxLr" class="text-muted text-center py-4">Memuat Laporan Laba Rugi...</div></div>
            <div class="acc-tab-pane" id="tab-lr12"><div id="boxLr12" class="text-muted text-center py-4">Klik tab untuk memuat.</div></div>
            <div class="acc-tab-pane" id="tab-neraca"><div id="boxNeraca" class="text-muted text-center py-4">Klik tab untuk memuat.</div></div>
            <div class="acc-tab-pane" id="tab-aruskas"><div id="boxArusKas" class="text-muted text-center py-4">Klik tab untuk memuat.</div></div>
            <div class="acc-tab-pane" id="tab-ekuitas"><div id="boxEkuitas" class="text-muted text-center py-4">Klik tab untuk memuat.</div></div>
            <div class="acc-tab-pane" id="tab-gm">
                <div class="mb-2 d-flex align-items-center">
                    <span class="mr-2 font-weight-bold">Kelompokkan Menurut:</span>
                    <select id="gmGroup" class="form-control form-control-sm" style="width:200px;"><option value="PRODUK">Per Produk (Barang Alkes)</option><option value="CUSTOMER">Per Pelanggan (Rumah Sakit)</option><option value="MARKETING">Per Sales / Marketing</option></select>
                </div>
                <div id="boxGm" class="text-muted text-center py-4">Klik tab untuk memuat.</div>
            </div>
            <div class="acc-tab-pane" id="tab-realppn"><div id="boxRealPpn" class="text-muted text-center py-4">Klik tab untuk memuat Laporan Real Omset, Real PPN &amp; Pemisahan Cost Pajak.</div></div>
            <div class="acc-tab-pane" id="tab-rasio"><div id="boxRasio" class="text-muted text-center py-4">Klik tab untuk memuat Analisa Rasio Keuangan.</div></div>
            <div class="acc-tab-pane" id="tab-audit"><div id="boxAudit" class="text-muted text-center py-4">Klik tab untuk menjalankan Audit Otomatis &amp; Pre-Closing Health Check.</div></div>
        </div>
    </div>
    </div>
</div>

<!-- Modal Tambah Divisi / Cost Center -->
<div class="modal fade" id="modalAddDivisi" tabindex="-1">
    <div class="modal-dialog modal-sm"><div class="modal-content">
        <div class="modal-header acc-modal-header"><h5 class="modal-title">Tambah Divisi</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <form id="formAddDivisi">
            <div class="modal-body">
                <div class="form-group"><label class="acc-form-label">Kode Divisi</label><input type="text" name="kode_divisi" class="form-control form-control-sm" placeholder="Contoh: LAB-JKT" required></div>
                <div class="form-group mb-0"><label class="acc-form-label">Nama Divisi</label><input type="text" name="nama_divisi" class="form-control form-control-sm" placeholder="Contoh: Divisi Lab Jakarta" required></div>
            </div>
            <div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Simpan</button></div>
        </form>
    </div></div>
</div>

<!-- Modal Drill-Down Buku Besar -->
<div class="modal fade" id="modalDrilldown" tabindex="-1">
    <div class="modal-dialog modal-xl"><div class="modal-content">
        <div class="modal-header acc-modal-header">
            <h5 class="modal-title"><i class="fas fa-search-dollar mr-1"></i> Drill-Down Buku Besar: <span id="ddTitle">-</span></h5>
            <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                <div class="text-muted small" id="ddRangeInfo">-</div>
                <a href="#" id="ddFullLink" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-external-link-alt mr-1"></i> Buka Penuh di Buku Besar</a>
            </div>
            <div id="ddBody" class="text-center text-muted py-4">Memuat mutasi akun...</div>
        </div>
    </div></div>
</div>

<style>
.acc-drill-row { cursor: pointer; transition: background .12s; }
.acc-drill-row:hover { background: #eff6ff !important; }
.acc-drill-row .dd-hint { opacity: .35; font-size: 11px; margin-left: 6px; transition: opacity .12s; }
.acc-drill-row:hover .dd-hint { opacity: 1; color: #2563eb; }
.acc-ratio-card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; background: #fff; height: 100%; }
.acc-ratio-val { font-size: 22px; font-weight: 700; color: #0f172a; }
.acc-score-ring { width: 76px; height: 76px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-direction: column; font-weight: 800; border: 5px solid #2563eb; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var activeTab = 'tab-lr';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function fmtDelta(selisih, pct, invertGood) {
        var s = Number(selisih || 0), p = Number(pct || 0);
        if (Math.abs(s) <= 0.009) return '<span class="text-muted">0,00 (0%)</span>';
        var isUp = s > 0;
        var good = invertGood ? !isUp : isUp;
        var cls = good ? 'text-success' : 'text-danger';
        var arrow = isUp ? '&#9650;' : '&#9660;';
        return '<span class="' + cls + ' font-weight-semibold">' + arrow + ' ' + fmtNum(Math.abs(s)) + ' <small>(' + (isUp ? '+' : '') + p.toFixed(1) + '%)</small></span>';
    }

    function renderSec(title, rows, totalLbl, totalVal, cls, cmpMode, sumObj, invertGood) {
        var cols = cmpMode ? 5 : 3;
        var h = '<tr class="bg-light font-weight-bold"><td colspan="' + cols + '">' + title + '</td></tr>';
        if (!rows || !rows.length) h += '<tr><td colspan="' + cols + '" class="text-muted pl-4"><em>(Tidak ada mutasi)</em></td></tr>';
        (rows || []).forEach(function(r) {
            var canDrill = Number(r.id_coa || 0) > 0;
            var trAttr = canDrill
                ? ' class="acc-drill-row" data-id-coa="' + Number(r.id_coa) + '" data-kode="' + esc(r.kode_akun) + '" data-nama="' + esc(r.nama_akun) + '" title="Klik untuk Drill-Down ke Buku Besar"'
                : '';
            var hint = canDrill ? '<i class="fas fa-search-plus dd-hint"></i>' : '';
            if (cmpMode) {
                h += '<tr' + trAttr + '><td class="acc-code pl-3">' + esc(r.kode_akun) + '</td><td>' + esc(r.nama_akun) + hint + '</td><td class="acc-num">' + fmtNum(r.nilai) + '</td><td class="acc-num text-muted">' + fmtNum(r.nilai_prev) + '</td><td class="acc-num">' + fmtDelta(r.selisih, r.pct, invertGood) + '</td></tr>';
            } else {
                h += '<tr' + trAttr + '><td class="acc-code pl-3">' + esc(r.kode_akun) + '</td><td>' + esc(r.nama_akun) + hint + '</td><td class="acc-num">' + fmtNum(r.nilai) + '</td></tr>';
            }
        });
        if (cmpMode && sumObj) {
            h += '<tr class="font-weight-bold ' + (cls || '') + '"><td></td><td>' + totalLbl + '</td><td class="acc-num">Rp ' + fmtNum(sumObj.curr) + '</td><td class="acc-num text-muted">Rp ' + fmtNum(sumObj.prev) + '</td><td class="acc-num">' + fmtDelta(sumObj.selisih, sumObj.pct, invertGood) + '</td></tr>';
        } else {
            h += '<tr class="font-weight-bold ' + (cls || '') + '"><td></td><td>' + totalLbl + '</td><td class="acc-num">Rp ' + fmtNum(totalVal) + '</td></tr>';
        }
        return h;
    }

    function openDrilldown(idCoa, kode, nama, mode) {
        var dari = mode === 'neraca' ? ($('#lapSampai').val().substring(0, 4) + '-01-01') : $('#lapDari').val();
        var sampai = $('#lapSampai').val();
        $('#ddTitle').text(kode + ' - ' + nama);
        $('#ddRangeInfo').text('Periode mutasi: ' + dari + ' s/d ' + sampai);
        $('#ddFullLink').attr('href', baseUrl + 'acc_buku_besar?id_coa=' + idCoa + '&dari=' + encodeURIComponent(dari) + '&sampai=' + encodeURIComponent(sampai));
        $('#ddBody').html('<div class="py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat Buku Besar...</div>');
        $('#modalDrilldown').modal('show');

        $.getJSON(baseUrl + 'acc_buku_besar/ajax_ledger', { id_coa: idCoa, tgl_dari: dari, tgl_sampai: sampai }, function(res) {
            if (res.status !== 'success' || !res.data) {
                $('#ddBody').html('<div class="alert alert-danger mb-0">' + esc(res.msg || 'Gagal memuat buku besar.') + '</div>');
                return;
            }
            var d = res.data;
            var h = '<div class="row mb-3 text-left">' +
                '<div class="col-md-3"><div class="p-2 border rounded bg-light"><div class="small text-muted">Saldo Awal</div><div class="font-weight-bold">Rp ' + fmtNum(d.saldo_awal) + '</div></div></div>' +
                '<div class="col-md-3"><div class="p-2 border rounded bg-light"><div class="small text-muted">Total Debit</div><div class="font-weight-bold text-primary">Rp ' + fmtNum(d.total_debit) + '</div></div></div>' +
                '<div class="col-md-3"><div class="p-2 border rounded bg-light"><div class="small text-muted">Total Kredit</div><div class="font-weight-bold text-danger">Rp ' + fmtNum(d.total_kredit) + '</div></div></div>' +
                '<div class="col-md-3"><div class="p-2 border rounded bg-light"><div class="small text-muted">Saldo Akhir</div><div class="font-weight-bold text-success">Rp ' + fmtNum(d.saldo_akhir) + '</div></div></div>' +
                '</div>';
            h += '<div class="table-responsive" style="max-height:420px;overflow:auto;"><table class="acc-table border rounded text-left"><thead><tr><th style="width:95px;">Tanggal</th><th style="width:165px;">No. Jurnal</th><th style="width:110px;">Sumber</th><th>Keterangan</th><th class="text-right" style="width:130px;">Debit</th><th class="text-right" style="width:130px;">Kredit</th><th class="text-right" style="width:140px;">Saldo</th></tr></thead><tbody>';
            if (!d.rows || !d.rows.length) {
                h += '<tr><td colspan="7" class="text-center text-muted py-3">Tidak ada mutasi jurnal pada rentang tanggal ini (saldo berasal dari Saldo Awal).</td></tr>';
            } else {
                d.rows.forEach(function(r) {
                    var jLink = r.id_jurnal ? '<a href="' + baseUrl + 'acc_jurnal/print_voucher/' + Number(r.id_jurnal) + '" target="_blank" class="font-weight-bold text-primary">' + esc(r.no_jurnal) + '</a>' : esc(r.no_jurnal);
                    h += '<tr><td>' + esc(r.tgl_jurnal) + '</td><td>' + jLink + '</td><td><span class="badge badge-light border">' + esc(r.sumber_modul || '-') + '</span></td><td>' + esc(r.keterangan || r.header_deskripsi || '-') + '</td><td class="acc-num">' + fmtNum(r.debit_idr) + '</td><td class="acc-num">' + fmtNum(r.kredit_idr) + '</td><td class="acc-num font-weight-bold">' + fmtNum(r.saldo_berjalan) + '</td></tr>';
                });
            }
            h += '</tbody></table></div>';
            $('#ddBody').html(h);
        }).fail(function() {
            $('#ddBody').html('<div class="alert alert-danger mb-0">Gagal terhubung ke server Buku Besar.</div>');
        });
    }

    $(document).on('click', '#boxLr .acc-drill-row', function() {
        openDrilldown($(this).data('id-coa'), $(this).data('kode'), $(this).data('nama'), 'lr');
    });
    $(document).on('click', '#aolPaper .acc-drill-row', function() {
        $('#lapDari').val($('#paramDari').val());
        $('#lapSampai').val($('#paramSampai').val());
        openDrilldown($(this).data('id-coa'), $(this).data('kode'), $(this).data('nama'), 'lr');
    });
    $(document).on('click', '#boxNeraca .acc-drill-row', function() {
        openDrilldown($(this).data('id-coa'), $(this).data('kode'), $(this).data('nama'), 'neraca');
    });

    function loadLr() {
        var cmp = $('#lapCompare').val() || 'NONE';
        $.getJSON(baseUrl + 'acc_laporan/ajax_laba_rugi', { tgl_dari: $('#lapDari').val(), tgl_sampai: $('#lapSampai').val(), id_divisi: $('#lapDivisi').val() || 0, compare: cmp }, function(res) {
            var d = res.data, s = d.sections, isCmp = !!d.is_comparative, sm = d.summary || {};
            var h = '<div class="d-flex justify-content-between align-items-center mb-2"><span class="small text-muted"><i class="fas fa-mouse-pointer mr-1"></i> Klik baris akun mana saja untuk Drill-Down ke Buku Besar</span>' +
                (isCmp ? '<span class="badge badge-info">Pembanding: ' + esc(d.compare_label) + '</span>' : '') + '</div>';
            h += '<table class="acc-table border rounded"><thead><tr><th style="width:110px;">Kode</th><th>Nama Akun Perkiraan</th><th class="text-right" style="width:185px;">Periode Ini (IDR)</th>' +
                (isCmp ? '<th class="text-right" style="width:185px;">Pembanding (IDR)</th><th class="text-right" style="width:205px;">Selisih (Rp &amp; %)</th>' : '') +
                '</tr></thead><tbody>';
            h += renderSec('PENDAPATAN USAHA', s.pendapatan, 'Total Pendapatan Usaha', d.total_pendapatan, 'text-primary', isCmp, sm.total_pendapatan, false);
            h += renderSec('HARGA POKOK PENJUALAN (HPP)', s.hpp, 'Total HPP', d.total_hpp, 'text-danger', isCmp, sm.total_hpp, true);
            h += '<tr style="background:#eff6ff;font-size:14px;" class="font-weight-bold"><td colspan="2">LABA KOTOR (Gross Margin: ' + d.gross_margin_pct + '%)</td><td class="acc-num text-primary">Rp ' + fmtNum(d.laba_kotor) + '</td>' +
                (isCmp ? '<td class="acc-num text-muted">Rp ' + fmtNum(sm.laba_kotor.prev) + '</td><td class="acc-num">' + fmtDelta(sm.laba_kotor.selisih, sm.laba_kotor.pct, false) + '</td>' : '') + '</tr>';
            h += renderSec('BEBAN OPERASIONAL', s.beban_operasional, 'Total Beban Operasional', d.total_beban_ops, 'text-danger', isCmp, sm.total_beban_ops, true);
            h += '<tr class="bg-light font-weight-bold"><td colspan="2">LABA OPERASIONAL (EBIT)</td><td class="acc-num">Rp ' + fmtNum(d.laba_operasional) + '</td>' +
                (isCmp ? '<td class="acc-num text-muted">Rp ' + fmtNum(sm.laba_operasional.prev) + '</td><td class="acc-num">' + fmtDelta(sm.laba_operasional.selisih, sm.laba_operasional.pct, false) + '</td>' : '') + '</tr>';
            h += renderSec('PENDAPATAN LAIN-LAIN', s.pendapatan_lain, 'Total Pendapatan Lain', d.total_pend_lain, 'text-success', isCmp, sm.total_pend_lain, false);
            h += renderSec('BEBAN LAIN-LAIN', s.beban_lain, 'Total Beban Lain', d.total_beban_lain, 'text-danger', isCmp, sm.total_beban_lain, true);
            h += '<tr style="background:#fef2f2;font-size:16px;" class="font-weight-bold"><td colspan="2">LABA / (RUGI) BERSIH</td><td class="acc-num ' + (d.laba_bersih >= 0 ? 'text-success' : 'text-danger') + '">Rp ' + fmtNum(d.laba_bersih) + '</td>' +
                (isCmp ? '<td class="acc-num text-muted">Rp ' + fmtNum(sm.laba_bersih.prev) + '</td><td class="acc-num">' + fmtDelta(sm.laba_bersih.selisih, sm.laba_bersih.pct, false) + '</td>' : '') + '</tr></tbody></table>';
            $('#boxLr').html(h);
        });
    }

    function loadLr12() {
        $.getJSON(baseUrl + 'acc_laporan/ajax_laba_rugi_bulanan', { tahun: $('#lapTahun').val() }, function(res) {
            var d = res.data, mNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
            var h = '<div class="table-responsive"><table class="acc-table border rounded"><thead><tr><th>Komponen (' + d.tahun + ')</th>';
            mNames.forEach(function(mn) { h += '<th class="text-right">' + mn + '</th>'; });
            h += '<th class="text-right">TOTAL YTD</th></tr></thead><tbody>';
            [['pendapatan','Pendapatan'],['hpp','HPP'],['laba_kotor','Laba Kotor'],['beban','Beban Ops'],['laba_bersih','Laba Bersih']].forEach(function(row) {
                h += '<tr class="' + (row[0] === 'laba_bersih' ? 'font-weight-bold bg-light' : '') + '"><td>' + row[1] + '</td>';
                for (var i = 1; i <= 12; i++) h += '<td class="acc-num">' + fmtNum(d.months[i][row[0]]) + '</td>';
                h += '<td class="acc-num font-weight-bold">' + fmtNum(d.ytd[row[0]]) + '</td></tr>';
            });
            $('#boxLr12').html(h + '</tbody></table></div>');
        });
    }

    function loadNeraca() {
        var cmp = $('#lapCompare').val() || 'NONE';
        $.getJSON(baseUrl + 'acc_laporan/ajax_neraca', { as_of: $('#lapSampai').val(), compare: cmp }, function(res) {
            var d = res.data, s = d.sections, isCmp = !!d.is_comparative, sm = d.summary || {};
            var badge = d.is_balanced ? '<span class="acc-badge acc-badge-open">BALANCE CHECK: SEIMBANG</span>' : '<span class="acc-badge acc-badge-locked">SELISIH: Rp ' + fmtNum(d.selisih) + '</span>';
            var h = '<div class="mb-2 d-flex justify-content-between align-items-center flex-wrap"><div><strong>Posisi Keuangan Per ' + esc(d.as_of) + '</strong> <span class="small text-muted ml-2"><i class="fas fa-mouse-pointer"></i> Klik akun untuk Drill-Down</span></div><div>' +
                (isCmp ? '<span class="badge badge-info mr-2">Pembanding: ' + esc(d.compare_label) + '</span>' : '') + badge + '</div></div>';
            if (isCmp) {
                h += '<table class="acc-table border rounded"><thead><tr><th style="width:110px;">Kode</th><th>Akun Neraca</th><th class="text-right" style="width:185px;">Per ' + esc(d.as_of) + '</th><th class="text-right" style="width:185px;">Per ' + esc(d.prev_as_of) + '</th><th class="text-right" style="width:205px;">Selisih (Rp &amp; %)</th></tr></thead><tbody>';
                h += renderSec('ASET LANCAR', s.aset_lancar, 'Total Aset Lancar', d.total_aset_lancar, '', true, sm.total_aset_lancar, false);
                h += renderSec('ASET TIDAK LANCAR', s.aset_tidak_lancar, 'Total Aset Tidak Lancar', d.total_aset_tidak_lancar, '', true, sm.total_aset_tidak_lancar, false);
                h += '<tr style="background:#eff6ff;font-size:15px;" class="font-weight-bold"><td colspan="2">TOTAL ASET</td><td class="acc-num text-primary">Rp ' + fmtNum(d.total_aset) + '</td><td class="acc-num text-muted">Rp ' + fmtNum(sm.total_aset.prev) + '</td><td class="acc-num">' + fmtDelta(sm.total_aset.selisih, sm.total_aset.pct, false) + '</td></tr>';
                h += renderSec('LIABILITAS JANGKA PENDEK', s.liabilitas_pendek, 'Total Liabilitas Pendek', d.total_liabilitas_pendek, '', true, sm.total_liabilitas_pendek, true);
                h += renderSec('LIABILITAS JANGKA PANJANG', s.liabilitas_panjang, 'Total Liabilitas Panjang', d.total_liabilitas_panjang, '', true, sm.total_liabilitas_panjang, true);
                h += renderSec('EKUITAS / MODAL', s.ekuitas, 'Total Ekuitas', d.total_ekuitas, '', true, sm.total_ekuitas, false);
                h += '<tr style="background:#fef2f2;font-size:15px;" class="font-weight-bold"><td colspan="2">TOTAL LIABILITAS + EKUITAS</td><td class="acc-num text-danger">Rp ' + fmtNum(d.total_liabilitas_ekuitas) + '</td><td class="acc-num text-muted">Rp ' + fmtNum(sm.total_liabilitas_ekuitas.prev) + '</td><td class="acc-num">' + fmtDelta(sm.total_liabilitas_ekuitas.selisih, sm.total_liabilitas_ekuitas.pct, false) + '</td></tr></tbody></table>';
            } else {
                h += '<div class="row"><div class="col-md-6"><table class="acc-table border rounded"><thead><tr><th colspan="3" class="bg-dark text-white">ASET (AKTIVA)</th></tr></thead><tbody>';
                h += renderSec('ASET LANCAR', s.aset_lancar, 'Total Aset Lancar', d.total_aset_lancar);
                h += renderSec('ASET TIDAK LANCAR', s.aset_tidak_lancar, 'Total Aset Tidak Lancar', d.total_aset_tidak_lancar);
                h += '<tr style="background:#eff6ff;font-size:15px;" class="font-weight-bold"><td colspan="2">TOTAL ASET</td><td class="acc-num text-primary">Rp ' + fmtNum(d.total_aset) + '</td></tr></tbody></table></div>';
                h += '<div class="col-md-6"><table class="acc-table border rounded"><thead><tr><th colspan="3" class="bg-dark text-white">LIABILITAS &amp; EKUITAS</th></tr></thead><tbody>';
                h += renderSec('LIABILITAS JANGKA PENDEK', s.liabilitas_pendek, 'Total Liabilitas Jangka Pendek', d.total_liabilitas_pendek);
                h += renderSec('LIABILITAS JANGKA PANJANG', s.liabilitas_panjang, 'Total Liabilitas Jangka Panjang', d.total_liabilitas_panjang);
                h += renderSec('EKUITAS / MODAL', s.ekuitas, 'Total Ekuitas', d.total_ekuitas);
                h += '<tr style="background:#fef2f2;font-size:15px;" class="font-weight-bold"><td colspan="2">TOTAL LIABILITAS + EKUITAS</td><td class="acc-num text-danger">Rp ' + fmtNum(d.total_liabilitas_ekuitas) + '</td></tr></tbody></table></div></div>';
            }
            $('#boxNeraca').html(h);
        });
    }

    function loadArusKas() {
        $.getJSON(baseUrl + 'acc_laporan/ajax_arus_kas', { tgl_dari: $('#lapDari').val(), tgl_sampai: $('#lapSampai').val() }, function(res) {
            var d = res.data, s = d.sections;
            var h = '<table class="acc-table border rounded"><thead><tr><th>Uraian Aktivitas Arus Kas</th><th class="text-right" style="width:220px;">Jumlah (IDR)</th></tr></thead><tbody>';
            [['operasi','I. AKTIVITAS OPERASIONAL',d.net_operasi],['investasi','II. AKTIVITAS INVESTASI',d.net_investasi],['pendanaan','III. AKTIVITAS PENDANAAN',d.net_pendanaan]].forEach(function(grp) {
                h += '<tr class="bg-light font-weight-bold"><td colspan="2">' + grp[1] + '</td></tr>';
                (s[grp[0]] || []).forEach(function(it) { h += '<tr><td class="pl-3">' + esc(it.label) + '</td><td class="acc-num">' + fmtNum(it.nilai) + '</td></tr>'; });
                h += '<tr class="font-weight-bold"><td>Arus Kas Bersih ' + grp[1] + '</td><td class="acc-num">Rp ' + fmtNum(grp[2]) + '</td></tr>';
            });
            h += '<tr><td>Kenaikan / (Penurunan) Bersih Kas &amp; Bank</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(d.net_change) + '</td></tr>';
            h += '<tr><td>Saldo Kas &amp; Setara Kas Awal Periode</td><td class="acc-num">Rp ' + fmtNum(d.opening_cash) + '</td></tr>';
            h += '<tr style="background:#ecfdf5;font-size:15px;" class="font-weight-bold"><td>Saldo Kas &amp; Setara Kas Akhir Periode</td><td class="acc-num text-success">Rp ' + fmtNum(d.closing_cash) + '</td></tr></tbody></table>';
            $('#boxArusKas').html(h);
        });
    }

    function loadEkuitas() {
        $.getJSON(baseUrl + 'acc_laporan/ajax_ekuitas', { tahun: $('#lapTahun').val() }, function(res) {
            var d = res.data;
            var h = '<table class="acc-table border rounded" style="max-width:650px;"><thead><tr><th>Komponen Perubahan Ekuitas Tahun ' + d.tahun + '</th><th class="text-right">Nilai (IDR)</th></tr></thead><tbody>' +
                '<tr><td>Saldo Ekuitas Awal Tahun (per 1 Jan ' + d.tahun + ')</td><td class="acc-num">Rp ' + fmtNum(d.saldo_awal) + '</td></tr>' +
                '<tr><td>Setoran / Penarikan Modal Tahun Berjalan</td><td class="acc-num">Rp ' + fmtNum(d.mutasi_modal) + '</td></tr>' +
                '<tr><td>Laba / (Rugi) Bersih Tahun Berjalan</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(d.laba_bersih) + '</td></tr>' +
                '<tr style="background:#eff6ff;font-size:15px;" class="font-weight-bold"><td>Saldo Ekuitas Akhir Tahun</td><td class="acc-num text-primary">Rp ' + fmtNum(d.saldo_akhir) + '</td></tr></tbody></table>';
            $('#boxEkuitas').html(h);
        });
    }

    function loadGm() {
        $.getJSON(baseUrl + 'acc_laporan/ajax_laba_kotor', { tgl_dari: $('#lapDari').val(), tgl_sampai: $('#lapSampai').val(), group_by: $('#gmGroup').val() }, function(res) {
            var rows = res.data || [];
            if (!rows.length) { $('#boxGm').html('<div class="text-muted py-4">Belum ada invoice Penjualan Posted pada rentang tanggal ini.</div>'); return; }
            var h = '<table class="acc-table border rounded"><thead><tr><th>Kelompok</th><th class="text-right">Qty</th><th class="text-right">Penjualan</th><th class="text-right">HPP</th><th class="text-right">Laba Kotor</th><th class="text-right">Margin %</th></tr></thead><tbody>';
            rows.forEach(function(r) {
                h += '<tr><td class="font-weight-semibold">' + esc(r.label) + '</td><td class="acc-num">' + fmtNum(r.qty) + '</td><td class="acc-num">Rp ' + fmtNum(r.penjualan) + '</td><td class="acc-num text-danger">Rp ' + fmtNum(r.hpp) + '</td><td class="acc-num font-weight-bold text-success">Rp ' + fmtNum(r.laba_kotor) + '</td><td class="acc-num">' + r.margin_pct + '%</td></tr>';
            });
            $('#boxGm').html(h + '</tbody></table>');
        });
    }

    function loadRealPpn() {
        $('#boxRealPpn').html('<div class="py-4 text-muted text-center"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat Laporan Real Omset, Real PPN &amp; Cost Fiskal...</div>');
        $.getJSON(baseUrl + 'acc_laporan/ajax_real_omset_ppn_cost', { tgl_dari: $('#lapDari').val(), tgl_sampai: $('#lapSampai').val(), id_divisi: $('#lapDivisi').val() || 0 }, function(res) {
            var d = res.data, o = d.omset, p = d.ppn, b = d.pembelian, c = d.cost, rek = d.rekonsiliasi;
            var ppnBadge = p.status_ppn === 'KURANG_BAYAR'
                ? '<span class="badge badge-danger">Kurang Bayar PPN</span>'
                : (p.status_ppn === 'LEBIH_BAYAR' ? '<span class="badge badge-success">Lebih Bayar PPN</span>' : '<span class="badge badge-secondary">Nihil</span>');

            var h = '<div class="row mb-3">' +
                '<div class="col-md-3 mb-2"><div class="acc-ratio-card" style="border-left:4px solid #2563eb;"><div class="small text-muted font-weight-bold">REAL OMSET TOTAL</div><div class="acc-ratio-val text-primary" style="font-size:19px;">Rp ' + fmtNum(o.real_omset_idr) + '</div><div class="small text-muted">PPN: Rp ' + fmtNum(o.omset_ppn_idr) + ' &bull; Non-PPN: Rp ' + fmtNum(o.omset_non_ppn_idr) + '</div></div></div>' +
                '<div class="col-md-3 mb-2"><div class="acc-ratio-card" style="border-left:4px solid #7c3aed;"><div class="d-flex justify-content-between"><span class="small text-muted font-weight-bold">REAL PPN NET</span>' + ppnBadge + '</div><div class="acc-ratio-val" style="font-size:19px;color:#6d28d9;">Rp ' + fmtNum(p.ppn_net_idr) + '</div><div class="small text-muted">Keluaran: Rp ' + fmtNum(p.ppn_keluaran_idr) + ' &bull; Masukan: Rp ' + fmtNum(p.ppn_masukan_idr) + '</div></div></div>' +
                '<div class="col-md-3 mb-2"><div class="acc-ratio-card" style="border-left:4px solid #059669;"><div class="small text-muted font-weight-bold">COST DIAKUI PAJAK / PPN</div><div class="acc-ratio-val text-success" style="font-size:19px;">Rp ' + fmtNum(c.total_cost_fiskal_idr) + '</div><div class="small text-muted">Diakui PPN: Rp ' + fmtNum(c.diakui_ppn_idr) + ' &bull; Fiskal Non-PPN: Rp ' + fmtNum(c.diakui_pajak_idr) + '</div></div></div>' +
                '<div class="col-md-3 mb-2"><div class="acc-ratio-card" style="border-left:4px solid #dc2626;"><div class="small text-muted font-weight-bold">COST TIDAK DIAKUI PAJAK</div><div class="acc-ratio-val text-danger" style="font-size:19px;">Rp ' + fmtNum(c.tidak_diakui_pajak_idr) + '</div><div class="small text-muted">Koreksi Fiskal Positif &bull; Total Real Cost: Rp ' + fmtNum(c.total_real_cost_idr) + '</div></div></div>' +
                '</div>';

            h += '<div class="row mb-3">' +
                '<div class="col-md-6 mb-2"><table class="acc-table border rounded"><thead><tr><th colspan="3" class="bg-dark text-white">A. REAL OMSET &amp; REAL PPN (' + esc(d.tgl_dari) + ' s/d ' + esc(d.tgl_sampai) + ')</th></tr></thead><tbody>' +
                '<tr><td>Omset Kena PPN (DPP Invoice Posted)</td><td class="text-muted small text-right">' + o.cnt_inv_ppn + ' Inv</td><td class="acc-num">Rp ' + fmtNum(o.omset_ppn_idr) + '</td></tr>' +
                '<tr><td>Omset Non-PPN (Invoice Posted)</td><td class="text-muted small text-right">' + o.cnt_inv_non_ppn + ' Inv</td><td class="acc-num">Rp ' + fmtNum(o.omset_non_ppn_idr) + '</td></tr>' +
                '<tr class="font-weight-bold bg-light"><td colspan="2">Total Omset Invoice (PPN + Non-PPN)</td><td class="acc-num">Rp ' + fmtNum(o.omset_invoice_idr) + '</td></tr>' +
                '<tr class="font-weight-bold" style="background:#eff6ff;"><td colspan="2">Total Real Omset Buku Besar (GL Komersial)</td><td class="acc-num text-primary">Rp ' + fmtNum(o.omset_gl_idr) + '</td></tr>' +
                '<tr><td colspan="2">Real PPN Keluaran (Penjualan)</td><td class="acc-num text-danger">Rp ' + fmtNum(p.ppn_keluaran_idr) + '</td></tr>' +
                '<tr><td colspan="2">Real PPN Masukan (Pembelian PKP)</td><td class="acc-num text-success">Rp ' + fmtNum(p.ppn_masukan_idr) + '</td></tr>' +
                '<tr class="font-weight-bold" style="background:#f5f3ff;"><td colspan="2">Posisi Real PPN Net (' + esc(p.status_ppn.replace('_', ' ')) + ')</td><td class="acc-num" style="color:#6d28d9;">Rp ' + fmtNum(p.ppn_net_idr) + '</td></tr>' +
                '</tbody></table></div>' +
                '<div class="col-md-6 mb-2"><table class="acc-table border rounded"><thead><tr><th colspan="3" class="bg-dark text-white">B. PEMBELIAN PPN vs NON-PPN &amp; REKONSILIASI FISKAL</th></tr></thead><tbody>' +
                '<tr><td>Pembelian Diakui PPN (DPP Faktur Pembelian)</td><td class="text-muted small text-right">' + b.cnt_beli_ppn + ' Bill</td><td class="acc-num text-success">Rp ' + fmtNum(b.beli_ppn_idr) + '</td></tr>' +
                '<tr><td>Pembelian Non-PPN (Faktur Pembelian)</td><td class="text-muted small text-right">' + b.cnt_beli_non_ppn + ' Bill</td><td class="acc-num">Rp ' + fmtNum(b.beli_non_ppn_idr) + '</td></tr>' +
                '<tr class="font-weight-bold bg-light"><td colspan="2">Total Pembelian Posted</td><td class="acc-num">Rp ' + fmtNum(b.total_beli_idr) + '</td></tr>' +
                '<tr><td colspan="2">Laba Komersial (Real Omset - Total Real Cost)</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(rek.laba_komersial_idr) + '</td></tr>' +
                '<tr><td colspan="2">(+) Koreksi Fiskal Positif (Cost Tidak Diakui Pajak)</td><td class="acc-num text-danger">+ Rp ' + fmtNum(rek.koreksi_fiskal_positif_idr) + '</td></tr>' +
                '<tr class="font-weight-bold" style="background:#ecfdf5;font-size:14px;"><td colspan="2">Estimasi Laba Fiskal (Dasar PPh Badan)</td><td class="acc-num text-success">Rp ' + fmtNum(rek.laba_fiskal_idr) + '</td></tr>' +
                '</tbody></table></div></div>';

            h += '<div class="small text-muted mb-2"><i class="fas fa-info-circle text-primary mr-1"></i> Anda dapat langsung mengubah klasifikasi pajak tiap akun biaya lewat dropdown di kanan tabel — angka Cost Diakui PPN vs Tidak Diakui Pajak langsung ter-update otomatis. Klik kode/nama akun untuk Drill-Down ke Buku Besar.</div>';
            h += '<table class="acc-table border rounded"><thead><tr><th style="width:110px;">Kode</th><th>Nama Akun Biaya / HPP</th><th style="width:110px;">Tipe</th><th class="text-right" style="width:180px;">Real Cost (IDR)</th><th style="width:235px;">Klasifikasi Pajak (Ubah Cepat)</th></tr></thead><tbody>';

            var secMeta = [
                { key: 'DIAKUI_PPN', title: 'C1. COST REAL DIAKUI PPN (HPP / Biaya Ber-PPN)', total: c.diakui_ppn_idr, cls: 'text-success' },
                { key: 'DIAKUI_PAJAK', title: 'C2. COST DIAKUI PAJAK — DEDUCTIBLE NON-PPN (Gaji, Listrik, PPh, Penyusutan)', total: c.diakui_pajak_idr, cls: 'text-primary' },
                { key: 'TIDAK_DIAKUI_PAJAK', title: 'C3. COST TIDAK DIAKUI PAJAK (Non-Deductible / Koreksi Fiskal Positif)', total: c.tidak_diakui_pajak_idr, cls: 'text-danger' }
            ];
            secMeta.forEach(function(sm) {
                var list = (c.sections && c.sections[sm.key]) ? c.sections[sm.key] : [];
                h += '<tr class="bg-light font-weight-bold"><td colspan="5">' + sm.title + '</td></tr>';
                if (!list.length) {
                    h += '<tr><td colspan="5" class="text-muted pl-4"><em>(Tidak ada mutasi biaya pada kategori ini)</em></td></tr>';
                } else {
                    list.forEach(function(it) {
                        h += '<tr>' +
                            '<td class="acc-code pl-3 acc-drill-row" data-id-coa="' + Number(it.id_coa) + '" data-kode="' + esc(it.kode_akun) + '" data-nama="' + esc(it.nama_akun) + '">' + esc(it.kode_akun) + '</td>' +
                            '<td class="acc-drill-row" data-id-coa="' + Number(it.id_coa) + '" data-kode="' + esc(it.kode_akun) + '" data-nama="' + esc(it.nama_akun) + '">' + esc(it.nama_akun) + '<i class="fas fa-search-plus dd-hint"></i></td>' +
                            '<td><span class="badge badge-light border">' + esc(it.tipe_akun) + '</span></td>' +
                            '<td class="acc-num font-weight-semibold">Rp ' + fmtNum(it.nilai) + '</td>' +
                            '<td><select class="form-control form-control-sm sel-coa-pajak" data-id-coa="' + Number(it.id_coa) + '">' +
                                '<option value="DIAKUI_PPN"' + (it.klasifikasi_pajak === 'DIAKUI_PPN' ? ' selected' : '') + '>Diakui PPN</option>' +
                                '<option value="DIAKUI_PAJAK"' + (it.klasifikasi_pajak === 'DIAKUI_PAJAK' ? ' selected' : '') + '>Diakui Pajak (Non-PPN)</option>' +
                                '<option value="TIDAK_DIAKUI_PAJAK"' + (it.klasifikasi_pajak === 'TIDAK_DIAKUI_PAJAK' ? ' selected' : '') + '>Tidak Diakui Pajak</option>' +
                            '</select></td></tr>';
                    });
                }
                h += '<tr class="font-weight-bold ' + sm.cls + '"><td colspan="3" class="text-right">Subtotal ' + sm.title.split(' ')[0] + '</td><td class="acc-num">Rp ' + fmtNum(sm.total) + '</td><td></td></tr>';
            });
            h += '<tr style="background:#fef2f2;font-size:15px;" class="font-weight-bold"><td colspan="3" class="text-right">TOTAL REAL COST (KOMERSIAL)</td><td class="acc-num">Rp ' + fmtNum(c.total_real_cost_idr) + '</td><td></td></tr></tbody></table>';
            $('#boxRealPpn').html(h);
        });
    }

    $(document).on('click', '#boxRealPpn .acc-drill-row', function() {
        openDrilldown($(this).data('id-coa'), $(this).data('kode'), $(this).data('nama'), 'lr');
    });
    $(document).on('change', '.sel-coa-pajak', function() {
        var $el = $(this);
        $el.prop('disabled', true);
        $.post(baseUrl + 'acc_laporan/ajax_update_coa_pajak', { id_coa: $el.data('id-coa'), klasifikasi_pajak: $el.val() }, function(res) {
            if (res.status === 'success') loadRealPpn();
            else { $el.prop('disabled', false); Swal.fire('Gagal', res.msg, 'error'); }
        }, 'json').fail(function() { $el.prop('disabled', false); });
    });

    function loadRasio() {
        $('#boxRasio').html('<div class="py-4 text-muted text-center"><i class="fas fa-spinner fa-spin mr-1"></i> Menghitung rasio keuangan dari Buku Besar...</div>');
        $.getJSON(baseUrl + 'acc_laporan/ajax_rasio_keuangan', { tgl_dari: $('#lapDari').val(), tgl_sampai: $('#lapSampai').val(), id_divisi: $('#lapDivisi').val() || 0 }, function(res) {
            var d = res.data;
            var ringColor = d.health_score >= 85 ? '#059669' : (d.health_score >= 65 ? '#2563eb' : (d.health_score >= 45 ? '#d97706' : '#dc2626'));
            var h = '<div class="d-flex align-items-center justify-content-between flex-wrap p-3 mb-3 border rounded" style="background:#f8fafc;">' +
                '<div class="d-flex align-items-center"><div class="acc-score-ring mr-3" style="border-color:' + ringColor + ';color:' + ringColor + ';"><div style="font-size:22px;line-height:1;">' + d.health_score + '</div><div style="font-size:10px;">GRADE ' + esc(d.grade) + '</div></div>' +
                '<div><h5 class="mb-1 font-weight-bold">Financial Health Score</h5><div class="text-muted small">Periode ' + esc(d.tgl_dari) + ' s/d ' + esc(d.tgl_sampai) + ' &bull; ' + d.evaluated + ' indikator terevaluasi otomatis dari GL</div></div></div>' +
                '<div class="d-flex flex-wrap" style="gap:16px;">' +
                '<div><div class="small text-muted">Kas &amp; Bank</div><div class="font-weight-bold">Rp ' + fmtNum(d.snapshot.kas_bank) + '</div></div>' +
                '<div><div class="small text-muted">Piutang Usaha</div><div class="font-weight-bold">Rp ' + fmtNum(d.snapshot.piutang) + '</div></div>' +
                '<div><div class="small text-muted">Persediaan</div><div class="font-weight-bold">Rp ' + fmtNum(d.snapshot.persediaan) + '</div></div>' +
                '<div><div class="small text-muted">Hutang Usaha</div><div class="font-weight-bold">Rp ' + fmtNum(d.snapshot.hutang) + '</div></div>' +
                '</div></div>';

            var groups = ['Likuiditas', 'Profitabilitas', 'Solvabilitas', 'Modal Kerja'];
            groups.forEach(function(g) {
                var items = (d.ratios || []).filter(function(r) { return r.kategori === g; });
                if (!items.length) return;
                h += '<h6 class="font-weight-bold text-uppercase text-muted mt-3 mb-2" style="font-size:12px;letter-spacing:.5px;">' + esc(g) + '</h6><div class="row">';
                items.forEach(function(r) {
                    var badgeCls = r.status === 'SEHAT' ? 'badge-success' : (r.status === 'WASPADA' ? 'badge-warning' : (r.status === 'KRITIS' ? 'badge-danger' : 'badge-secondary'));
                    var valTxt = '-';
                    if (r.nilai !== null && r.nilai !== undefined) {
                        if (r.format === 'x') valTxt = Number(r.nilai).toFixed(2) + 'x';
                        else if (r.format === '%') valTxt = Number(r.nilai).toFixed(2) + '%';
                        else if (r.format === 'hari') valTxt = Math.round(r.nilai) + ' hari';
                        else if (r.format === 'rp') valTxt = 'Rp ' + fmtNum(r.nilai);
                    }
                    h += '<div class="col-md-4 mb-3"><div class="acc-ratio-card">' +
                        '<div class="d-flex justify-content-between align-items-start mb-1"><span class="font-weight-semibold" style="font-size:13px;">' + esc(r.nama) + '</span><span class="badge ' + badgeCls + '">' + esc(r.status) + '</span></div>' +
                        '<div class="acc-ratio-val my-1">' + valTxt + '</div>' +
                        '<div class="small text-muted">' + esc(r.keterangan) + '</div>' +
                        '<div class="mt-1" style="font-size:11px;color:#64748b;"><code>' + esc(r.rumus) + '</code></div>' +
                        '</div></div>';
                });
                h += '</div>';
            });
            $('#boxRasio').html(h);
        });
    }

    function loadAudit() {
        $('#boxAudit').html('<div class="py-4 text-muted text-center"><i class="fas fa-spinner fa-spin mr-1"></i> Menjalankan Audit Otomatis &amp; Pre-Closing Health Check...</div>');
        $.getJSON(baseUrl + 'acc_laporan/ajax_health_check', { as_of: $('#lapSampai').val() }, function(res) {
            var d = res.data, c = d.counts || {};
            var readyBadge = d.ready_to_close
                ? '<span class="badge badge-success px-3 py-2" style="font-size:13px;"><i class="fas fa-check-circle mr-1"></i> SIAP TUTUP BUKU (0 Kritis)</span>'
                : '<span class="badge badge-danger px-3 py-2" style="font-size:13px;"><i class="fas fa-exclamation-triangle mr-1"></i> PERLU PERBAIKAN KRITIS</span>';
            var h = '<div class="d-flex justify-content-between align-items-center flex-wrap p-3 mb-3 border rounded" style="background:#f8fafc;">' +
                '<div><h5 class="mb-1 font-weight-bold">Pre-Closing Audit Readiness: <span class="text-primary">' + d.readiness_score + ' / 100</span></h5>' +
                '<div class="small text-muted">Posisi per ' + esc(d.as_of) + ' &bull; Lolos: <strong>' + (c.OK || 0) + '</strong> &bull; Info: <strong>' + (c.INFO || 0) + '</strong> &bull; Peringatan: <strong class="text-warning">' + (c.WARNING || 0) + '</strong> &bull; Kritis: <strong class="text-danger">' + (c.CRITICAL || 0) + '</strong></div></div>' +
                '<div>' + readyBadge + '</div></div>';
            h += '<table class="acc-table border rounded"><thead><tr><th style="width:110px;">Status</th><th style="width:140px;">Kategori</th><th>Pemeriksaan &amp; Temuan</th><th class="text-right" style="width:165px;">Nominal Terkait</th><th style="width:145px;" class="text-right">Tindakan</th></tr></thead><tbody>';
            (d.checks || []).forEach(function(it) {
                var sevMap = {
                    OK: '<span class="badge badge-success"><i class="fas fa-check mr-1"></i>LOLOS</span>',
                    INFO: '<span class="badge badge-info"><i class="fas fa-info-circle mr-1"></i>INFO (' + it.count + ')</span>',
                    WARNING: '<span class="badge badge-warning"><i class="fas fa-exclamation-circle mr-1"></i>PERINGATAN (' + it.count + ')</span>',
                    CRITICAL: '<span class="badge badge-danger"><i class="fas fa-times-circle mr-1"></i>KRITIS (' + it.count + ')</span>'
                };
                h += '<tr><td>' + (sevMap[it.severity] || esc(it.severity)) + '</td>' +
                    '<td class="small font-weight-semibold text-muted">' + esc(it.kategori) + '</td>' +
                    '<td><div class="font-weight-bold">' + esc(it.judul) + '</div><div class="small text-muted">' + esc(it.pesan) + '</div></td>' +
                    '<td class="acc-num">' + (Number(it.nilai_idr || 0) > 0 ? 'Rp ' + fmtNum(it.nilai_idr) : '<span class="text-muted">-</span>') + '</td>' +
                    '<td class="text-right"><a href="' + baseUrl + esc(it.action_url) + '" class="btn btn-xs btn-outline-primary">' + esc(it.action_label) + ' <i class="fas fa-arrow-right ml-1"></i></a></td></tr>';
            });
            h += '</tbody></table>';
            $('#boxAudit').html(h);
        });
    }

    function runCurrent() {
        if (activeTab === 'tab-lr') loadLr();
        else if (activeTab === 'tab-lr12') loadLr12();
        else if (activeTab === 'tab-neraca') loadNeraca();
        else if (activeTab === 'tab-aruskas') loadArusKas();
        else if (activeTab === 'tab-ekuitas') loadEkuitas();
        else if (activeTab === 'tab-gm') loadGm();
        else if (activeTab === 'tab-realppn') loadRealPpn();
        else if (activeTab === 'tab-rasio') loadRasio();
        else if (activeTab === 'tab-audit') loadAudit();
    }

    $('#lapTabs .acc-tab-btn').on('click', function() {
        activeTab = $(this).data('tab');
        $('#lapTabs .acc-tab-btn').removeClass('active'); $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active'); $('#' + activeTab).addClass('active');
        runCurrent();
    });
    $('#btnRunLap, #gmGroup, #lapDivisi, #lapCompare').on('click change', runCurrent);

    function currentTypeSlug() {
        if (activeTab === 'tab-neraca') return 'neraca';
        if (activeTab === 'tab-aruskas') return 'arus_kas';
        if (activeTab === 'tab-ekuitas') return 'ekuitas';
        if (activeTab === 'tab-realppn') return 'real_ppn_cost';
        return 'laba_rugi';
    }
    $('#btnPrintLap').on('click', function() {
        window.open(baseUrl + 'acc_laporan/print_report?type=' + currentTypeSlug() + '&tgl_dari=' + $('#lapDari').val() + '&tgl_sampai=' + $('#lapSampai').val() + '&tahun=' + $('#lapTahun').val() + '&id_divisi=' + ($('#lapDivisi').val() || 0), '_blank');
    });
    $('#btnXlsLap').on('click', function() {
        window.location.href = baseUrl + 'acc_laporan/export_excel?type=' + currentTypeSlug() + '&tgl_dari=' + $('#lapDari').val() + '&tgl_sampai=' + $('#lapSampai').val() + '&tahun=' + $('#lapTahun').val() + '&id_divisi=' + ($('#lapDivisi').val() || 0);
    });
    $('#btnYearClose').on('click', function() {
        var y = $('#lapTahun').val();
        Swal.fire({ title: 'Tutup Buku Tahunan ' + y + '?', text: 'Sistem akan memposting Jurnal Penutup per 31 Des ' + y + ' untuk memindahkan Laba/Rugi Bersih ke Laba Ditahan (3-2001).', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Tutup Buku' }).then(function(r) {
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_laporan/ajax_tutup_buku_tahunan', { tahun: y }, function(res) {
                    if (res.status === 'success') { Swal.fire('Selesai', res.msg, 'success'); runCurrent(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $('#btnAddDivisi').on('click', function() { $('#formAddDivisi')[0].reset(); $('#modalAddDivisi').modal('show'); });
    $('#formAddDivisi').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_laporan/ajax_save_divisi', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                $('#modalAddDivisi').modal('hide');
                var opt = '<option value="0">Semua Divisi (Konsolidasi)</option>';
                (res.data || []).forEach(function(dv) { opt += '<option value="' + dv.id + '">' + esc(dv.kode_divisi + ' - ' + dv.nama_divisi) + '</option>'; });
                $('#lapDivisi').html(opt);
                Swal.fire('Berhasil', res.msg, 'success');
            } else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    loadLr();
});
</script>
