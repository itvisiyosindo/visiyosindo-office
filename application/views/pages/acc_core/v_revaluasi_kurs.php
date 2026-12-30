<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-coins"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-coins"></i></div>
            <div>
                <h3 class="acc-topbar-title">Revaluasi Kurs Valas Akhir Bulan (PSAK 10)</h3>
                <div class="acc-topbar-sub">Buku Besar &raquo; Revaluasi Kurs &bull; Sesuaikan Nilai Kas/Bank, Piutang &amp; Hutang Valas ke Kurs Tutup Buku + Auto-Reverse Tgl 1</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_mata_uang') ?>" class="btn-acc-outline"><i class="fas fa-exchange-alt"></i> Master Kurs Mata Uang</a>
        </div>
    </div>

    <div class="acc-card mb-3">
        <div class="acc-filter-bar">
            <div style="width:145px;"><select id="revBulan" class="form-control"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m === $default_bulan ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option><?php endfor; ?></select></div>
            <div style="width:95px;"><input type="number" id="revTahun" class="form-control" value="<?= $default_tahun ?>"></div>
            <?php foreach ($currencies as $cu): if ($cu->kode === 'IDR') continue; ?>
                <div style="width:140px;">
                    <div class="input-group input-group-sm">
                        <div class="input-group-prepend"><span class="input-group-text"><?= htmlspecialchars($cu->kode) ?></span></div>
                        <input type="number" step="0.01" class="form-control text-right rev-kurs" data-curr="<?= htmlspecialchars($cu->kode) ?>" value="<?= (float) $cu->kurs_terakhir ?>">
                    </div>
                </div>
            <?php endforeach; ?>
            <button type="button" class="btn-acc-navy" id="btnPrevRev"><i class="fas fa-sync"></i> Hitung Preview</button>
        </div>

        <div class="acc-card-body">
            <div class="table-responsive border rounded mb-3">
                <table class="acc-table">
                    <thead><tr><th>Kategori</th><th>Akun / Posisi Valas</th><th>Curr</th><th class="text-right">Saldo Valas</th><th class="text-right">Nilai Buku (IDR)</th><th class="text-right">Kurs Tutup</th><th class="text-right">Nilai Baru (IDR)</th><th class="text-right">Laba/(Rugi) Unrealized</th></tr></thead>
                    <tbody id="tbodyRevPrev"><tr><td colspan="8" class="text-center py-4 text-muted">Menghitung posisi valas...</td></tr></tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center p-3 bg-light border rounded">
                <div>
                    Laba Kurs: <strong id="lblRevLaba" class="text-success">Rp 0</strong> &bull;
                    Rugi Kurs: <strong id="lblRevRugi" class="text-danger">Rp 0</strong> &bull;
                    Netto: <strong id="lblRevNet">Rp 0</strong>
                </div>
                <div class="d-flex align-items-center">
                    <div class="custom-control custom-checkbox mr-3">
                        <input type="checkbox" class="custom-control-input" id="revAutoReverse" checked>
                        <label class="custom-control-label" for="revAutoReverse">Auto-Reverse Tgl 1 Bulan Berikutnya</label>
                    </div>
                    <button type="button" class="btn-acc-primary" id="btnPostRev"><i class="fas fa-check-double"></i> Posting Jurnal Revaluasi</button>
                </div>
            </div>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-card-header"><span><i class="fas fa-history mr-2"></i>Riwayat Revaluasi Kurs Valas</span></div>
        <div class="acc-card-body p-0">
            <table class="acc-table">
                <thead><tr><th>No. Dokumen</th><th>Tgl Revaluasi</th><th>Tgl Auto-Reverse</th><th class="text-right">Net Selisih Kurs</th><th>Jurnal</th><th>Jurnal Reverse</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
                <tbody id="tbodyRevList"><tr><td colspan="8" class="text-center py-4 text-muted">Memuat riwayat...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function collectKurs() {
        var o = {}; $('.rev-kurs').each(function() { o[$(this).data('curr')] = $(this).val(); });
        return o;
    }

    function loadPrev() {
        $.post(baseUrl + 'acc_revaluasi_kurs/ajax_preview', { bulan: $('#revBulan').val(), tahun: $('#revTahun').val(), kurs_override: collectKurs() }, function(res) {
            if (res.status !== 'success') return;
            var d = res.data;
            $('#lblRevLaba').text('Rp ' + fmtNum(d.total_laba_unreal));
            $('#lblRevRugi').text('Rp ' + fmtNum(d.total_rugi_unreal));
            $('#lblRevNet').text('Rp ' + fmtNum(d.net_selisih));
            var rows = d.items || [];
            if (!rows.length) { $('#tbodyRevPrev').html('<tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada saldo kas/piutang/hutang valas dengan selisih kurs pada periode ini.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(it) {
                var cls = it.selisih_idr >= 0 ? 'text-success' : 'text-danger';
                html += '<tr><td><span class="acc-badge acc-badge-system">' + esc(it.kategori) + '</span></td><td>' + esc(it.label) + '</td><td>' + esc(it.currency_code) + '</td><td class="acc-num">' + fmtNum(it.saldo_orig) + '</td><td class="acc-num">Rp ' + fmtNum(it.saldo_buku_idr) + '</td><td class="acc-num">' + fmtNum(it.kurs_tutup) + '</td><td class="acc-num">Rp ' + fmtNum(it.nilai_baru_idr) + '</td><td class="acc-num font-weight-bold ' + cls + '">Rp ' + fmtNum(it.selisih_idr) + '</td></tr>';
            });
            $('#tbodyRevPrev').html(html);
        }, 'json');
    }

    function loadList() {
        $.getJSON(baseUrl + 'acc_revaluasi_kurs/ajax_list', function(res) {
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyRevList').html('<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada riwayat revaluasi kurs.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var b = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var act = r.status === 'POSTED' ? '<button type="button" class="btn btn-sm btn-outline-danger btn-void-rev" data-id="' + r.id + '"><i class="fas fa-ban"></i></button>' : '-';
                html += '<tr><td class="acc-code">' + esc(r.no_dokumen) + '</td><td>' + esc(r.tgl_revaluasi) + '</td><td>' + esc(r.tgl_auto_reverse || '-') + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.net_selisih_idr) + '</td><td class="acc-code">' + esc(r.no_jurnal || '-') + '</td><td class="acc-code">' + esc(r.no_jurnal_reverse || '-') + '</td><td class="text-center"><span class="acc-badge ' + b + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyRevList').html(html);
        });
    }

    $('#btnPostRev').on('click', function() {
        $.post(baseUrl + 'acc_revaluasi_kurs/ajax_post', {
            bulan: $('#revBulan').val(), tahun: $('#revTahun').val(),
            kurs_override: collectKurs(), auto_reverse: $('#revAutoReverse').is(':checked') ? '1' : '0'
        }, function(res) {
            if (res.status === 'success') { Swal.fire('Posted', res.msg, 'success'); loadList(); }
            else Swal.fire('Info', res.msg, 'warning');
        }, 'json');
    });

    $(document).on('click', '.btn-void-rev', function() {
        var id = $(this).data('id');
        Swal.fire({ title: 'Void Revaluasi Kurs?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_revaluasi_kurs/ajax_void/' + id, { reason: r.value || 'Void revaluasi' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $('#btnPrevRev').on('click', loadPrev);
    loadPrev(); loadList();
});
</script>
