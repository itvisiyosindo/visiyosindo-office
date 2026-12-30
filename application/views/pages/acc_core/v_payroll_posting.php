<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-users"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-money-bill-wave"></i></div>
            <div>
                <h3 class="acc-topbar-title">Auto-Jurnal Payroll Bulanan (Sinkron `salary_history`)</h3>
                <div class="acc-topbar-sub">Buku Besar &raquo; Auto-Jurnal Gaji &bull; Beban Gaji (6-1001) vs Hutang PPh 21 (2-1303), BPJS (2-1202) &amp; Gaji Bersih</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('salary') ?>" class="btn-acc-outline"><i class="fas fa-external-link-alt"></i> Buka Modul Salary HRD</a>
            <a href="<?= base_url('acc_pph') ?>" class="btn-acc-navy"><i class="fas fa-percentage"></i> Bukti Potong PPh 21</a>
        </div>
    </div>

    <div class="acc-card mb-3">
        <div class="acc-filter-bar">
            <div style="width:155px;"><select id="payBulan" class="form-control"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m === $default_bulan ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option><?php endfor; ?></select></div>
            <div style="width:105px;"><input type="number" id="payTahun" class="form-control" value="<?= $default_tahun ?>"></div>
            <button type="button" class="btn-acc-navy" id="btnPrevPay"><i class="fas fa-sync"></i> Tarik Preview Salary</button>
        </div>

        <div class="acc-card-body">
            <div class="acc-kpi-strip mb-3">
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Jumlah Karyawan</div><div class="acc-kpi-mini-val" id="pvEmp">0</div></div></div>
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Bruto (Debit 6-1001)</div><div class="acc-kpi-mini-val text-primary" style="font-size:14px;" id="pvBruto">Rp 0</div></div></div>
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Potongan PPh 21 (2-1303)</div><div class="acc-kpi-mini-val text-danger" style="font-size:14px;" id="pvPph">Rp 0</div></div></div>
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Iuran BPJS (2-1202)</div><div class="acc-kpi-mini-val text-warning" style="font-size:14px;" id="pvBpjs">Rp 0</div></div></div>
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Gaji Bersih Dibayar</div><div class="acc-kpi-mini-val text-success" style="font-size:14px;" id="pvNet">Rp 0</div></div></div>
            </div>

            <form id="formPostPay" class="p-3 bg-light border rounded">
                <div class="row align-items-end">
                    <div class="col-md-4 mb-2">
                        <label class="acc-form-label">Akun Beban Gaji (Debit)</label>
                        <select class="form-control" name="id_coa_beban_gaji">
                            <?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>" <?= $c->kode_akun === '6-1001' ? 'selected' : '' ?>><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="acc-form-label">Akun Kredit (Hutang Gaji 2-1201 / Langsung Bank)</label>
                        <select class="form-control" name="id_coa_kredit_bayar">
                            <?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>" <?= $c->kode_akun === '2-1201' ? 'selected' : '' ?>><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2 text-right">
                        <button type="submit" class="btn-acc-primary" id="btnPostPay"><i class="fas fa-check-double"></i> Posting Jurnal Gaji Bulanan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-card-header"><span><i class="fas fa-history mr-2"></i>Riwayat Posting Jurnal Payroll</span></div>
        <div class="acc-card-body p-0">
            <table class="acc-table">
                <thead><tr><th>Periode</th><th>Tgl Jurnal</th><th class="text-center">Pegawai</th><th class="text-right">Bruto</th><th class="text-right">PPh 21</th><th class="text-right">Gaji Bersih</th><th>Jurnal</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
                <tbody id="tbodyPayHist"><tr><td colspan="9" class="text-center py-4 text-muted">Memuat riwayat...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function loadPreview() {
        $.getJSON(baseUrl + 'acc_payroll_posting/ajax_preview', { bulan: $('#payBulan').val(), tahun: $('#payTahun').val() }, function(res) {
            if (res.status !== 'success') return;
            var d = res.data;
            $('#pvEmp').text(d.jumlah_karyawan); $('#pvBruto').text('Rp ' + fmtNum(d.total_bruto));
            $('#pvPph').text('Rp ' + fmtNum(d.total_pph21)); $('#pvBpjs').text('Rp ' + fmtNum(d.total_bpjs));
            $('#pvNet').text('Rp ' + fmtNum(d.total_net_pay));
            $('#btnPostPay').prop('disabled', !!d.already_posted).text(d.already_posted ? 'Sudah Diposting' : 'Posting Jurnal Gaji Bulanan');
        });
    }

    function loadHist() {
        $.getJSON(baseUrl + 'acc_payroll_posting/ajax_list', function(res) {
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyPayHist').html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada posting jurnal payroll.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var b = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var act = r.status === 'POSTED' ? '<button type="button" class="btn btn-sm btn-outline-danger btn-void-pay" data-id="' + r.id + '"><i class="fas fa-ban"></i></button>' : '-';
                html += '<tr><td class="acc-code">' + String(r.bulan).padStart(2, '0') + '/' + r.tahun + '</td><td>' + esc(r.tgl_posting) + '</td><td class="text-center">' + r.jumlah_karyawan + '</td><td class="acc-num">Rp ' + fmtNum(r.total_bruto_idr) + '</td><td class="acc-num">Rp ' + fmtNum(r.total_pph21_idr) + '</td><td class="acc-num font-weight-bold text-success">Rp ' + fmtNum(r.total_gaji_bersih_idr) + '</td><td class="acc-code">' + esc(r.no_jurnal || '-') + '</td><td class="text-center"><span class="acc-badge ' + b + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyPayHist').html(html);
        });
    }

    $('#formPostPay').on('submit', function(e) {
        e.preventDefault();
        var data = $(this).serialize() + '&bulan=' + $('#payBulan').val() + '&tahun=' + $('#payTahun').val();
        $.post(baseUrl + 'acc_payroll_posting/ajax_post', data, function(res) {
            if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); loadPreview(); loadHist(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-void-pay', function() {
        var id = $(this).data('id');
        Swal.fire({ title: 'Void Posting Payroll?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_payroll_posting/ajax_void/' + id, { reason: r.value || 'Void payroll' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadPreview(); loadHist(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $('#btnPrevPay').on('click', loadPreview);
    loadPreview(); loadHist();
});
</script>
