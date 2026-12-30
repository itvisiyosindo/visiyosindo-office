<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-balance-scale"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-calculator"></i></div>
            <div>
                <h3 class="acc-topbar-title">Rekapitulasi SPT Masa PPN (1111 / Coretax)</h3>
                <div class="acc-topbar-sub">Perpajakan (Coretax) &raquo; Rekap SPT Masa PPN &bull; PPN Keluaran vs PPN Masukan (Lokal + PIB Impor) + Jurnal Netting Masa</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_bukti_lapor_pajak') ?>" class="btn-acc-outline"><i class="fas fa-folder-open"></i> Arsip Bukti Lapor</a>
            <button type="button" class="btn-acc-primary" id="btnPostNetting"><i class="fas fa-book"></i> Buat Jurnal Netting PPN Masa</button>
            <a href="<?= base_url('acc_spt_ppn/export_spt_excel') ?>" id="btnExportSpt" class="btn-acc-success"><i class="fas fa-file-excel"></i> Export Rekap Excel</a>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-filter-bar">
            <div style="width:160px;">
                <select id="sptMasa" class="form-control"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m === $default_masa ? 'selected' : '' ?>>Masa <?= sprintf('%02d', $m) ?> (<?= date('F', mktime(0, 0, 0, $m, 1)) ?>)</option><?php endfor; ?></select>
            </div>
            <div style="width:110px;"><input type="number" id="sptTahun" class="form-control" value="<?= $default_tahun ?>"></div>
            <button type="button" class="btn-acc-navy" id="btnLoadSpt"><i class="fas fa-sync"></i> Hitung Ulang SPT</button>
        </div>

        <div class="acc-card-body">
            <div class="row">
                <div class="col-md-8">
                    <table class="acc-table border rounded">
                        <thead>
                            <tr><th>Uraian Bagian SPT Masa PPN</th><th class="text-right" style="width:180px;">DPP (IDR)</th><th class="text-right" style="width:180px;">PPN (IDR)</th></tr>
                        </thead>
                        <tbody id="tbodySptSummary"><tr><td colspan="3" class="text-center py-4 text-muted">Menghitung SPT Masa PPN...</td></tr></tbody>
                    </table>
                </div>
                <div class="col-md-4">
                    <div class="p-3 border rounded bg-light mb-3">
                        <h6 class="acc-section-title"><i class="fas fa-check-double"></i> Status PPN Masa Ini</h6>
                        <div class="text-center py-2">
                            <span class="acc-badge acc-badge-system" id="sptStatusBadge" style="font-size:13px;">-</span>
                            <div class="font-weight-bold text-danger mt-2" style="font-size:22px;" id="sptKurangLebih">Rp 0,00</div>
                            <small class="text-muted">(PPN Keluaran Sendiri Netto &minus; PPN Masukan Kredit)</small>
                        </div>
                    </div>
                    <div class="p-3 border rounded bg-white">
                        <h6 class="acc-section-title"><i class="fas fa-book"></i> Rekonsiliasi Saldo Buku Besar (GL)</h6>
                        <table class="table table-sm mb-0" style="font-size:12.5px;">
                            <tr><td>2-1301 PPN Keluaran (Kredit)</td><td class="text-right font-weight-bold" id="glOut">Rp 0</td></tr>
                            <tr><td>1-1501 PPN Masukan Lokal (Debit)</td><td class="text-right font-weight-bold" id="glInLok">Rp 0</td></tr>
                            <tr><td>1-1502 PPN Masukan Impor (Debit)</td><td class="text-right font-weight-bold" id="glInImp">Rp 0</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function loadSpt() {
        var m = $('#sptMasa').val(), y = $('#sptTahun').val();
        $('#btnExportSpt').attr('href', baseUrl + 'acc_spt_ppn/export_spt_excel?masa=' + m + '&tahun=' + y);
        $.getJSON(baseUrl + 'acc_spt_ppn/ajax_summary', { masa: m, tahun: y }, function(res) {
            if (res.status !== 'success') return;
            var s = res.data.spt, k = s.keluaran, mx = s.masukan, gl = res.data.gl;
            var rows = [
                '<tr class="bg-light font-weight-bold"><td colspan="3">I. PENYERAHAN BARANG / JASA &amp; PAJAK KELUARAN</td></tr>',
                '<tr><td>A. Penyerahan PPN Dipungut Sendiri (01/04/05/06/09)</td><td class="acc-num">Rp ' + fmtNum(k.sendiri_dpp) + '</td><td class="acc-num">Rp ' + fmtNum(k.sendiri_ppn) + '</td></tr>',
                '<tr><td>B. Penyerahan ke Pemungut Bendaharawan/RS Negeri (02/03) &mdash; <em>Tidak disetor sendiri</em></td><td class="acc-num">Rp ' + fmtNum(k.pemungut_dpp) + '</td><td class="acc-num text-muted">Rp ' + fmtNum(k.pemungut_ppn) + '</td></tr>',
                '<tr><td>C. Penyerahan Tidak Dipungut / Dibebaskan (07/08)</td><td class="acc-num">Rp ' + fmtNum(k.bebas_dpp) + '</td><td class="acc-num text-muted">Rp ' + fmtNum(k.bebas_ppn) + '</td></tr>',
                '<tr><td class="text-danger">D. Dikurangi: Nota Retur Penjualan</td><td class="acc-num text-danger">(Rp ' + fmtNum(k.retur_jual_dpp) + ')</td><td class="acc-num text-danger">(Rp ' + fmtNum(k.retur_jual_ppn) + ')</td></tr>',
                '<tr class="font-weight-bold"><td>TOTAL PAJAK KELUARAN DIPUNGUT SENDIRI (NETTO)</td><td></td><td class="acc-num text-danger">Rp ' + fmtNum(k.net_keluaran_ppn) + '</td></tr>',
                '<tr class="bg-light font-weight-bold"><td colspan="3">II. PEROLEHAN BKP/JKP &amp; PAJAK MASUKAN</td></tr>',
                '<tr><td>A. Pajak Masukan Pembelian Lokal (Dapat Dikreditkan)</td><td class="acc-num">Rp ' + fmtNum(mx.lokal_dpp) + '</td><td class="acc-num">Rp ' + fmtNum(mx.lokal_ppn) + '</td></tr>',
                '<tr><td>B. Pajak Masukan PIB Impor (Dapat Dikreditkan)</td><td class="acc-num">Rp ' + fmtNum(mx.impor_dpp) + '</td><td class="acc-num">Rp ' + fmtNum(mx.impor_ppn) + '</td></tr>',
                '<tr><td class="text-danger">C. Dikurangi: Nota Retur Pembelian</td><td class="acc-num text-danger">(Rp ' + fmtNum(mx.retur_beli_dpp) + ')</td><td class="acc-num text-danger">(Rp ' + fmtNum(mx.retur_beli_ppn) + ')</td></tr>',
                '<tr><td class="text-muted">D. Pajak Masukan Tidak Dapat Dikreditkan (Info)</td><td class="acc-num text-muted">Rp ' + fmtNum(mx.non_kredit_dpp) + '</td><td class="acc-num text-muted">Rp ' + fmtNum(mx.non_kredit_ppn) + '</td></tr>',
                '<tr class="font-weight-bold"><td>TOTAL PAJAK MASUKAN DAPAT DIPERHITUNGKAN</td><td></td><td class="acc-num text-success">Rp ' + fmtNum(mx.net_masukan_kredit) + '</td></tr>'
            ];
            $('#tbodySptSummary').html(rows.join(''));
            $('#sptStatusBadge').text(s.status.replace('_', ' '));
            $('#sptKurangLebih').text('Rp ' + fmtNum(Math.abs(s.kurang_lebih_bayar)));
            $('#glOut').text('Rp ' + fmtNum(gl.ppn_keluaran_cr));
            $('#glInLok').text('Rp ' + fmtNum(gl.ppn_masukan_lokal_dr));
            $('#glInImp').text('Rp ' + fmtNum(gl.ppn_masukan_impor_dr));
        });
    }

    $('#btnPostNetting').on('click', function() {
        var m = $('#sptMasa').val(), y = $('#sptTahun').val();
        Swal.fire({ title: 'Buat Jurnal Netting PPN Masa ' + m + '/' + y + '?', text: 'Sistem akan membalik PPN Masukan (1-1501/1-1502) ke PPN Keluaran (2-1301) secara otomatis.', icon: 'question', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Posting Jurnal' }).then(function(r) {
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_spt_ppn/ajax_post_netting', { masa: m, tahun: y }, function(res) {
                    if (res.status === 'success') { Swal.fire('Posted', res.msg, 'success'); loadSpt(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $('#btnLoadSpt').on('click', loadSpt);
    loadSpt();
});
</script>
