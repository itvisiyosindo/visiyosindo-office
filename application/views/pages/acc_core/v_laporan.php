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

    <div class="acc-card">
        <div class="acc-tabs" id="lapTabs">
            <button type="button" class="acc-tab-btn active" data-tab="tab-lr"><i class="fas fa-file-invoice-dollar"></i> Laba Rugi</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-lr12"><i class="fas fa-calendar-alt"></i> Laba Rugi 12 Bulan</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-neraca"><i class="fas fa-balance-scale"></i> Neraca</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-aruskas"><i class="fas fa-water"></i> Arus Kas</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-ekuitas"><i class="fas fa-landmark"></i> Perubahan Ekuitas</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-gm"><i class="fas fa-chart-bar"></i> Analisa Laba Kotor</button>
        </div>

        <div class="acc-filter-bar">
            <div style="width:145px;"><input type="date" id="lapDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
            <div style="width:145px;"><input type="date" id="lapSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
            <div style="width:95px;"><input type="number" id="lapTahun" class="form-control" value="<?= $default_tahun ?>"></div>
            <div class="input-group" style="width:230px;">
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
            <button type="button" class="btn-acc-primary" id="btnRunLap"><i class="fas fa-play"></i> Tampilkan Laporan</button>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var activeTab = 'tab-lr';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Number(v || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

    function renderSec(title, rows, totalLbl, totalVal, cls) {
        var h = '<tr class="bg-light font-weight-bold"><td colspan="3">' + title + '</td></tr>';
        if (!rows.length) h += '<tr><td colspan="3" class="text-muted pl-4"><em>(Tidak ada mutasi)</em></td></tr>';
        rows.forEach(function(r) {
            h += '<tr><td class="acc-code pl-3">' + esc(r.kode_akun) + '</td><td>' + esc(r.nama_akun) + '</td><td class="acc-num">' + fmtNum(r.nilai) + '</td></tr>';
        });
        h += '<tr class="font-weight-bold ' + (cls || '') + '"><td></td><td>' + totalLbl + '</td><td class="acc-num">Rp ' + fmtNum(totalVal) + '</td></tr>';
        return h;
    }

    function loadLr() {
        $.getJSON(baseUrl + 'acc_laporan/ajax_laba_rugi', { tgl_dari: $('#lapDari').val(), tgl_sampai: $('#lapSampai').val(), id_divisi: $('#lapDivisi').val() || 0 }, function(res) {
            var d = res.data, s = d.sections;
            var h = '<table class="acc-table border rounded"><thead><tr><th style="width:120px;">Kode</th><th>Nama Akun Perkiraan</th><th class="text-right" style="width:220px;">Jumlah (IDR)</th></tr></thead><tbody>';
            h += renderSec('PENDAPATAN USAHA', s.pendapatan, 'Total Pendapatan Usaha', d.total_pendapatan, 'text-primary');
            h += renderSec('HARGA POKOK PENJUALAN (HPP)', s.hpp, 'Total HPP', d.total_hpp, 'text-danger');
            h += '<tr style="background:#eff6ff;font-size:14px;" class="font-weight-bold"><td colspan="2">LABA KOTOR (Gross Margin: ' + d.gross_margin_pct + '%)</td><td class="acc-num text-primary">Rp ' + fmtNum(d.laba_kotor) + '</td></tr>';
            h += renderSec('BEBAN OPERASIONAL', s.beban_operasional, 'Total Beban Operasional', d.total_beban_ops, 'text-danger');
            h += '<tr class="bg-light font-weight-bold"><td colspan="2">LABA OPERASIONAL (EBIT)</td><td class="acc-num">Rp ' + fmtNum(d.laba_operasional) + '</td></tr>';
            h += renderSec('PENDAPATAN LAIN-LAIN', s.pendapatan_lain, 'Total Pendapatan Lain', d.total_pend_lain, 'text-success');
            h += renderSec('BEBAN LAIN-LAIN', s.beban_lain, 'Total Beban Lain', d.total_beban_lain, 'text-danger');
            h += '<tr style="background:#fef2f2;font-size:16px;" class="font-weight-bold"><td colspan="2">LABA / (RUGI) BERSIH</td><td class="acc-num ' + (d.laba_bersih >= 0 ? 'text-success' : 'text-danger') + '">Rp ' + fmtNum(d.laba_bersih) + '</td></tr></tbody></table>';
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
        $.getJSON(baseUrl + 'acc_laporan/ajax_neraca', { as_of: $('#lapSampai').val() }, function(res) {
            var d = res.data, s = d.sections;
            var badge = d.is_balanced ? '<span class="acc-badge acc-badge-open">BALANCE CHECK: SEIMBANG</span>' : '<span class="acc-badge acc-badge-locked">SELISIH: Rp ' + fmtNum(d.selisih) + '</span>';
            var h = '<div class="mb-2 d-flex justify-content-between"><strong>Posisi Keuangan Per ' + esc(d.as_of) + '</strong>' + badge + '</div>';
            h += '<div class="row"><div class="col-md-6"><table class="acc-table border rounded"><thead><tr><th colspan="3" class="bg-dark text-white">ASET (AKTIVA)</th></tr></thead><tbody>';
            h += renderSec('ASET LANCAR', s.aset_lancar, 'Total Aset Lancar', d.total_aset_lancar);
            h += renderSec('ASET TIDAK LANCAR', s.aset_tidak_lancar, 'Total Aset Tidak Lancar', d.total_aset_tidak_lancar);
            h += '<tr style="background:#eff6ff;font-size:15px;" class="font-weight-bold"><td colspan="2">TOTAL ASET</td><td class="acc-num text-primary">Rp ' + fmtNum(d.total_aset) + '</td></tr></tbody></table></div>';
            h += '<div class="col-md-6"><table class="acc-table border rounded"><thead><tr><th colspan="3" class="bg-dark text-white">LIABILITAS &amp; EKUITAS</th></tr></thead><tbody>';
            h += renderSec('LIABILITAS JANGKA PENDEK', s.liabilitas_pendek, 'Total Liabilitas Jangka Pendek', d.total_liabilitas_pendek);
            h += renderSec('LIABILITAS JANGKA PANJANG', s.liabilitas_panjang, 'Total Liabilitas Jangka Panjang', d.total_liabilitas_panjang);
            h += renderSec('EKUITAS / MODAL', s.ekuitas, 'Total Ekuitas', d.total_ekuitas);
            h += '<tr style="background:#fef2f2;font-size:15px;" class="font-weight-bold"><td colspan="2">TOTAL LIABILITAS + EKUITAS</td><td class="acc-num text-danger">Rp ' + fmtNum(d.total_liabilitas_ekuitas) + '</td></tr></tbody></table></div></div>';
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

    function runCurrent() {
        if (activeTab === 'tab-lr') loadLr();
        else if (activeTab === 'tab-lr12') loadLr12();
        else if (activeTab === 'tab-neraca') loadNeraca();
        else if (activeTab === 'tab-aruskas') loadArusKas();
        else if (activeTab === 'tab-ekuitas') loadEkuitas();
        else if (activeTab === 'tab-gm') loadGm();
    }

    $('#lapTabs .acc-tab-btn').on('click', function() {
        activeTab = $(this).data('tab');
        $('#lapTabs .acc-tab-btn').removeClass('active'); $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active'); $('#' + activeTab).addClass('active');
        runCurrent();
    });
    $('#btnRunLap, #gmGroup, #lapDivisi').on('click change', runCurrent);

    function currentTypeSlug() {
        if (activeTab === 'tab-neraca') return 'neraca';
        if (activeTab === 'tab-aruskas') return 'arus_kas';
        if (activeTab === 'tab-ekuitas') return 'ekuitas';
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
