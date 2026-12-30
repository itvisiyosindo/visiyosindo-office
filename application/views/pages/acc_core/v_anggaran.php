<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-chart-line"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-chart-line"></i></div>
            <div>
                <h3 class="acc-topbar-title">Anggaran (Budgeting) &amp; Realisasi GL</h3>
                <div class="acc-topbar-sub">Buku Besar &raquo; Anggaran &bull; Rencanakan Anggaran Jan–Des per Akun &amp; Bandingkan Realisasi Aktual</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnNewBudget"><i class="fas fa-plus"></i> Buat Anggaran</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-tabs" id="bdgTabs">
            <button type="button" class="acc-tab-btn active" data-tab="tab-form"><i class="fas fa-edit"></i> Input Anggaran</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-list"><i class="fas fa-list"></i> Daftar Anggaran</button>
            <button type="button" class="acc-tab-btn" data-tab="tab-vs"><i class="fas fa-balance-scale"></i> Anggaran vs Aktual (GL)</button>
        </div>

        <div class="acc-card-body">
            <!-- INPUT FORM -->
            <div class="acc-tab-pane active" id="tab-form">
                <form id="formAnggaran">
                    <input type="hidden" name="id" id="bdg_id" value="0">
                    <div class="form-row">
                        <div class="form-group col-md-2"><label class="acc-form-label">Tahun *</label><input type="number" class="form-control" name="tahun" id="bdg_tahun" value="<?= $default_tahun ?>" required></div>
                        <div class="form-group col-md-3"><label class="acc-form-label">Kode Anggaran</label><input class="form-control" name="kode_anggaran" id="bdg_kode" placeholder="(Otomatis)"></div>
                        <div class="form-group col-md-4"><label class="acc-form-label">Nama Anggaran *</label><input class="form-control" name="nama_anggaran" id="bdg_nama" placeholder="RKAP Tahun <?= $default_tahun ?>" required></div>
                        <div class="form-group col-md-3"><label class="acc-form-label">Cabang / Divisi</label>
                            <select class="form-control" name="id_divisi" id="bdg_div">
                                <option value="">-- Konsolidasi --</option>
                                <?php foreach ($divisi_list as $dv): ?><option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->kode_divisi . ' - ' . $dv->nama_divisi) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="small text-muted">Rincian Anggaran Bulanan per Akun Laba/Rugi (IDR)</strong>
                        <button type="button" class="btn-acc-outline btn-sm" id="btnAddBdgLine"><i class="fas fa-plus"></i> Tambah Baris Akun</button>
                    </div>
                    <div class="table-responsive border rounded mb-3">
                        <table class="acc-table" style="min-width:1350px;">
                            <thead>
                                <tr>
                                    <th style="width:220px;">Akun Perkiraan *</th>
                                    <?php foreach (['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'] as $mn): ?><th class="text-right"><?= $mn ?></th><?php endforeach; ?>
                                    <th class="text-right">Total</th><th style="width:36px;"></th>
                                </tr>
                            </thead>
                            <tbody id="tbodyBdgLines"></tbody>
                        </table>
                    </div>
                    <div class="text-right">
                        <button type="submit" class="btn-acc-primary"><i class="fas fa-save"></i> Simpan Anggaran</button>
                    </div>
                </form>
            </div>

            <!-- LIST -->
            <div class="acc-tab-pane" id="tab-list">
                <div class="acc-table-wrap">
                    <table class="acc-table">
                        <thead><tr><th>Kode</th><th>Nama Anggaran</th><th>Tahun</th><th>Cabang</th><th class="text-right">Total Setahun</th><th class="text-center">Aksi</th></tr></thead>
                        <tbody id="tbodyBdgList"></tbody>
                    </table>
                </div>
            </div>

            <!-- BUDGET VS ACTUAL -->
            <div class="acc-tab-pane" id="tab-vs">
                <div class="d-flex flex-wrap align-items-center mb-3" style="gap:8px;">
                    <input type="number" id="vsTahun" class="form-control form-control-sm" style="width:95px;" value="<?= $default_tahun ?>">
                    <select id="vsBlnDari" class="form-control form-control-sm" style="width:120px;"><?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m===1?'selected':'' ?>>Bulan <?= $m ?></option><?php endfor; ?></select>
                    <select id="vsBlnSampai" class="form-control form-control-sm" style="width:120px;"><?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m===12?'selected':'' ?>>Bulan <?= $m ?></option><?php endfor; ?></select>
                    <select id="vsDivisi" class="form-control form-control-sm" style="width:180px;"><option value="0">Semua Cabang</option><?php foreach ($divisi_list as $dv): ?><option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->nama_divisi) ?></option><?php endforeach; ?></select>
                    <button type="button" class="btn-acc-navy btn-sm" id="btnLoadVs"><i class="fas fa-play"></i> Bandingkan</button>
                </div>
                <div class="acc-table-wrap">
                    <table class="acc-table">
                        <thead><tr><th>Kode</th><th>Nama Akun</th><th>Tipe</th><th class="text-right">Anggaran (IDR)</th><th class="text-right">Aktual GL (IDR)</th><th class="text-right">Selisih (IDR)</th><th class="text-right">Realisasi %</th></tr></thead>
                        <tbody id="tbodyBdgVs"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var coas = <?= json_encode(array_map(function($c){ return ['id'=>(int)$c->id,'text'=>$c->kode_akun.' - '.$c->nama_akun]; }, $coa_options)) ?>;
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function coaOpts() {
        var h = '<option value="">-- Pilih Akun --</option>';
        coas.forEach(function(c){ h += '<option value="'+c.id+'">'+esc(c.text)+'</option>'; });
        return h;
    }
    function addLine(d) {
        d = d || {};
        var cols = '';
        for (var m = 1; m <= 12; m++) {
            cols += '<td><input type="number" step="0.01" class="form-control form-control-sm text-right bdg-m" style="min-width:82px;" name="line_bln_' + m + '[]" value="' + (d['bln_' + m] || 0) + '"></td>';
        }
        var $tr = $('<tr><td><select class="form-control form-control-sm bdg-coa" name="line_id_coa[]" required>' + coaOpts() + '</select></td>' + cols + '<td class="acc-num font-weight-bold bdg-row-tot">0,00</td><td><button type="button" class="btn btn-sm btn-outline-danger btn-del-bdg"><i class="fas fa-times"></i></button></td></tr>');
        if (d.id_coa) $tr.find('.bdg-coa').val(d.id_coa);
        $('#tbodyBdgLines').append($tr);
        recalcRow($tr);
    }
    function recalcRow($tr) {
        var s = 0; $tr.find('.bdg-m').each(function(){ s += parseFloat($(this).val() || 0); });
        $tr.find('.bdg-row-tot').text(fmtNum(s));
    }
    function loadList() {
        $.getJSON(baseUrl + 'acc_anggaran/ajax_list', {}, function(res) {
            var rows = (res && res.data) ? res.data : [], h = '';
            rows.forEach(function(r) {
                h += '<tr><td class="acc-code font-weight-bold">' + esc(r.kode_anggaran) + '</td><td>' + esc(r.nama_anggaran) + '</td><td>' + r.tahun + '</td><td>' + esc(r.nama_divisi || 'Konsolidasi') + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.grand_total) + '</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-open-bdg" data-id="' + r.id + '"><i class="fas fa-edit"></i> Edit</button></td></tr>';
            });
            $('#tbodyBdgList').html(h || '<tr><td colspan="6" class="text-center py-4 text-muted">Belum ada anggaran tersimpan.</td></tr>');
        });
    }
    function loadVs() {
        $.getJSON(baseUrl + 'acc_anggaran/ajax_vs_actual', { tahun: $('#vsTahun').val(), bulan_dari: $('#vsBlnDari').val(), bulan_sampai: $('#vsBlnSampai').val(), id_divisi: $('#vsDivisi').val() }, function(res) {
            var d = (res && res.data) ? res.data : { rows: [], totals: {} }, h = '';
            (d.rows || []).forEach(function(r) {
                h += '<tr><td class="acc-code">' + esc(r.kode_akun) + '</td><td>' + esc(r.nama_akun) + '</td><td><span class="badge badge-light border">' + esc(r.tipe_akun) + '</span></td><td class="acc-num">Rp ' + fmtNum(r.budget_idr) + '</td><td class="acc-num font-weight-semibold">Rp ' + fmtNum(r.actual_idr) + '</td><td class="acc-num ' + (r.variance_idr >= 0 ? 'text-primary' : 'text-danger') + '">Rp ' + fmtNum(r.variance_idr) + '</td><td class="acc-num font-weight-bold">' + Number(r.realisasi_pct || 0).toFixed(1) + '%</td></tr>';
            });
            var t = d.totals || {};
            if (h) h += '<tr class="bg-light font-weight-bold"><td colspan="3">TOTAL</td><td class="acc-num">Rp ' + fmtNum(t.budget_idr) + '</td><td class="acc-num">Rp ' + fmtNum(t.actual_idr) + '</td><td class="acc-num">Rp ' + fmtNum(t.variance_idr) + '</td><td></td></tr>';
            $('#tbodyBdgVs').html(h || '<tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data anggaran/aktual pada periode ini.</td></tr>');
        });
    }

    $('#bdgTabs').on('click', '.acc-tab-btn', function() {
        var t = $(this).data('tab');
        $('#bdgTabs .acc-tab-btn').removeClass('active'); $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active'); $('#' + t).addClass('active');
        if (t === 'tab-list') loadList();
        if (t === 'tab-vs') loadVs();
    });
    $('#btnNewBudget').on('click', function() {
        $('#formAnggaran')[0].reset(); $('#bdg_id').val(0); $('#tbodyBdgLines').empty(); addLine();
        $('#bdgTabs .acc-tab-btn[data-tab="tab-form"]').click();
    });
    $('#btnAddBdgLine').on('click', function(){ addLine(); });
    $(document).on('input', '.bdg-m', function(){ recalcRow($(this).closest('tr')); });
    $(document).on('click', '.btn-del-bdg', function(){ if ($('#tbodyBdgLines tr').length > 1) $(this).closest('tr').remove(); });
    $(document).on('click', '.btn-open-bdg', function() {
        $.getJSON(baseUrl + 'acc_anggaran/ajax_detail/' + $(this).data('id'), function(res) {
            if (!res || res.status !== 'success') return;
            var d = res.data;
            $('#bdg_id').val(d.id); $('#bdg_tahun').val(d.tahun); $('#bdg_kode').val(d.kode_anggaran); $('#bdg_nama').val(d.nama_anggaran); $('#bdg_div').val(d.id_divisi || '');
            $('#tbodyBdgLines').empty();
            (d.lines || []).forEach(addLine);
            if (!(d.lines || []).length) addLine();
            $('#bdgTabs .acc-tab-btn[data-tab="tab-form"]').click();
        });
    });
    $('#formAnggaran').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_anggaran/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') { Swal.fire('Tersimpan', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#btnLoadVs').on('click', loadVs);
    addLine();
});
</script>
