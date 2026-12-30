<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-percentage"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-percentage"></i></div>
            <div>
                <h3 class="acc-topbar-title">Bukti Potong PPh (21 / 22 / 23 / 4(2)) &amp; XML e-Bupot</h3>
                <div class="acc-topbar-sub">Perpajakan (Coretax) &raquo; Bukti Potong PPh &bull; Tarik dari Salary, PIB Impor, AP Ekspedisi &amp; AR + Export .XML e-Bupot</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-navy" id="btnSyncPph"><i class="fas fa-sync-alt"></i> Tarik Otomatis (Salary/AP/AR/PIB)</button>
            <button type="button" class="btn-acc-outline" id="btnAddPph"><i class="fas fa-plus"></i> Input Manual</button>
            <a href="<?= base_url('acc_pph/export_bpu_xml') ?>" id="btnXmlBpu" class="btn-acc-primary"><i class="fas fa-file-code"></i> XML e-Bupot Unifikasi</a>
            <a href="<?= base_url('acc_pph/export_bp21_xml') ?>" id="btnXmlBp21" class="btn-acc-primary"><i class="fas fa-file-code"></i> XML e-Bupot PPh 21</a>
            <a href="<?= base_url('acc_pph/export_excel') ?>" id="btnXlsPph" class="btn-acc-success"><i class="fas fa-file-excel"></i> Excel</a>
        </div>
    </div>

    <div class="acc-kpi-strip">
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">PPh Pasal 21 (Salary)</div><div class="acc-kpi-mini-val" style="font-size:14px;" id="kpiPph21">Rp 0</div></div><i class="fas fa-users text-muted"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">PPh Pasal 22 (PIB/Bendh)</div><div class="acc-kpi-mini-val text-info" style="font-size:14px;" id="kpiPph22">Rp 0</div></div><i class="fas fa-ship text-info"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">PPh Pasal 23 (Jasa/Eksp)</div><div class="acc-kpi-mini-val text-danger" style="font-size:14px;" id="kpiPph23">Rp 0</div></div><i class="fas fa-truck text-danger"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">PPh Pasal 4(2) Final</div><div class="acc-kpi-mini-val text-warning" style="font-size:14px;" id="kpiPph42">Rp 0</div></div><i class="fas fa-building text-warning"></i></div>
    </div>

    <div class="acc-card">
        <div class="acc-filter-bar">
            <div style="width:145px;"><select id="fltPphMasa" class="form-control"><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m === $default_masa ? 'selected' : '' ?>>Masa <?= sprintf('%02d', $m) ?> (<?= date('M', mktime(0, 0, 0, $m, 1)) ?>)</option><?php endfor; ?></select></div>
            <div style="width:100px;"><input type="number" id="fltPphTahun" class="form-control" value="<?= $default_tahun ?>"></div>
            <div style="width:140px;"><select id="fltPphJenis" class="form-control"><option value="">Semua PPh</option><option value="PPH21">PPh 21</option><option value="PPH22">PPh 22</option><option value="PPH23">PPh 23</option><option value="PPH42">PPh 4(2)</option></select></div>
            <button type="button" class="btn-acc-navy" id="btnFilterPph"><i class="fas fa-search"></i> Tampilkan</button>
        </div>

        <div class="acc-card-body p-0">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead><tr><th>Tanggal</th><th>Pasal</th><th>Arah</th><th>Kode Objek</th><th>No. Ref</th><th>Lawan Transaksi / Karyawan</th><th class="text-right">Bruto (IDR)</th><th class="text-right">PPh (IDR)</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
                    <tbody id="tbodyPph"><tr><td colspan="10" class="text-center py-4 text-muted">Memuat data bukti potong PPh...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Input Manual PPh -->
<div class="modal fade" id="modalPph" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header bg-dark text-white"><h5 class="modal-title" id="modalPphTitle">Input Bukti Potong PPh Manual</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
        <form id="formPph">
            <input type="hidden" name="id" id="pph_id" value="0">
            <div class="modal-body">
                <div class="row">
                    <div class="col-4 form-group"><label class="acc-form-label">Pasal PPh</label><select class="form-control" name="jenis_pph"><option value="PPH23">PPh 23</option><option value="PPH42">PPh 4(2)</option><option value="PPH21">PPh 21</option><option value="PPH22">PPh 22</option></select></div>
                    <div class="col-4 form-group"><label class="acc-form-label">Arah</label><select class="form-control" name="arah"><option value="POTONG_SENDIRI">Kita Potong</option><option value="DIPOTONG_LAWAN">Dipotong Lawan</option></select></div>
                    <div class="col-4 form-group"><label class="acc-form-label">Tgl Potong</label><input type="date" class="form-control" name="tgl_potong" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-6 form-group"><label class="acc-form-label">Kode Objek Pajak</label><input type="text" class="form-control" name="kode_objek_pajak" value="24-104-01" required></div>
                    <div class="col-6 form-group"><label class="acc-form-label">No. Dokumen Ref</label><input type="text" class="form-control" name="no_dokumen_ref"></div>
                    <div class="col-7 form-group"><label class="acc-form-label">Nama Lawan Transaksi</label><input type="text" class="form-control" name="nama_lawan" required></div>
                    <div class="col-5 form-group"><label class="acc-form-label">NPWP/NIK 16 Digit</label><input type="text" class="form-control" name="npwp_lawan"></div>
                    <div class="col-5 form-group"><label class="acc-form-label">DPP / Bruto (IDR)</label><input type="number" step="0.01" class="form-control text-right" name="dpp_bruto_idr" required></div>
                    <div class="col-3 form-group"><label class="acc-form-label">Tarif %</label><input type="number" step="0.1" class="form-control text-right" name="tarif_persen" value="2"></div>
                    <div class="col-4 form-group"><label class="acc-form-label">PPh (IDR)</label><input type="number" step="0.01" class="form-control text-right" name="pph_idr" placeholder="Auto"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn-acc-primary">Simpan Bukti Potong</button></div>
        </form>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function loadList() {
        var m = $('#fltPphMasa').val(), y = $('#fltPphTahun').val();
        $('#btnXmlBpu').attr('href', baseUrl + 'acc_pph/export_bpu_xml?masa=' + m + '&tahun=' + y);
        $('#btnXmlBp21').attr('href', baseUrl + 'acc_pph/export_bp21_xml?masa=' + m + '&tahun=' + y);
        $('#btnXlsPph').attr('href', baseUrl + 'acc_pph/export_excel?masa=' + m + '&tahun=' + y);
        $.getJSON(baseUrl + 'acc_pph/ajax_list', { masa: m, tahun: y, jenis_pph: $('#fltPphJenis').val() }, function(res) {
            if (res.status !== 'success') return;
            var s = res.data.stats;
            $('#kpiPph21').text('Rp ' + fmtNum(s.pph21)); $('#kpiPph22').text('Rp ' + fmtNum(s.pph22));
            $('#kpiPph23').text('Rp ' + fmtNum(s.pph23)); $('#kpiPph42').text('Rp ' + fmtNum(s.pph42));
            var rows = res.data.rows || [];
            if (!rows.length) { $('#tbodyPph').html('<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada transaksi PPh. Klik <strong>Tarik Otomatis</strong>.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var b = r.status_lapor === 'REPORTED' ? 'acc-badge-open' : (r.status_lapor === 'EXPORTED' ? 'acc-badge-system' : 'acc-badge-closed');
                var act = r.status_lapor !== 'REPORTED'
                    ? '<button type="button" class="btn btn-xs btn-outline-primary mr-1 btn-edit-pph" data-row=\'' + esc(JSON.stringify(r)) + '\' title="Edit"><i class="fas fa-edit"></i></button><button type="button" class="btn btn-xs btn-outline-success btn-lapor-pph" data-id="' + r.id + '">Tandai Lapor</button>'
                    : esc(r.no_bukti_potong || 'OK');
                html += '<tr><td>' + esc(r.tgl_potong) + '</td><td class="acc-code font-weight-bold">' + esc(r.jenis_pph) + '</td><td><small>' + esc(r.arah) + '</small></td><td class="acc-code">' + esc(r.kode_objek_pajak) + '</td><td class="acc-code">' + esc(r.no_dokumen_ref || '-') + '</td><td>' + esc(r.nama_lawan) + '</td><td class="acc-num">Rp ' + fmtNum(r.dpp_bruto_idr) + '</td><td class="acc-num font-weight-bold text-danger">Rp ' + fmtNum(r.pph_idr) + '</td><td class="text-center"><span class="acc-badge ' + b + '">' + esc(r.status_lapor) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyPph').html(html);
        });
    }

    $('#btnSyncPph').on('click', function() {
        $.post(baseUrl + 'acc_pph/ajax_sync', { masa: $('#fltPphMasa').val(), tahun: $('#fltPphTahun').val() }, function(res) {
            if (res.status === 'success') { Swal.fire('Selesai', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#btnAddPph').on('click', function() { $('#formPph')[0].reset(); $('#pph_id').val('0'); $('#modalPphTitle').text('Input Bukti Potong PPh Manual'); $('#modalPph').modal('show'); });
    $(document).on('click', '.btn-edit-pph', function() {
        var r = JSON.parse($(this).attr('data-row') || '{}');
        $('#pph_id').val(r.id || 0);
        $('#formPph select[name="jenis_pph"]').val(r.jenis_pph || 'PPH23');
        $('#formPph select[name="arah"]').val(r.arah || 'POTONG_SENDIRI');
        $('#formPph input[name="tgl_potong"]').val(r.tgl_potong || '');
        $('#formPph input[name="kode_objek_pajak"]').val(r.kode_objek_pajak || '');
        $('#formPph input[name="no_dokumen_ref"]').val(r.no_dokumen_ref || '');
        $('#formPph input[name="nama_lawan"]').val(r.nama_lawan || '');
        $('#formPph input[name="npwp_lawan"]').val(r.npwp_lawan || '');
        $('#formPph input[name="dpp_bruto_idr"]').val(r.dpp_bruto_idr || 0);
        $('#formPph input[name="tarif_persen"]').val(r.tarif_persen || 0);
        $('#formPph input[name="pph_idr"]').val(r.pph_idr || 0);
        $('#modalPphTitle').text('Edit Bukti Potong PPh');
        $('#modalPph').modal('show');
    });
    $('#formPph').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_pph/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') { $('#modalPph').modal('hide'); Swal.fire('Berhasil', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $(document).on('click', '.btn-lapor-pph', function() {
        var id = $(this).data('id');
        Swal.fire({ title: 'Nomor Bukti Potong Coretax', input: 'text', inputPlaceholder: 'Opsional', showCancelButton: true }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_pph/ajax_mark_lapor/' + id, { no_bukti_potong: r.value || '' }, function() { loadList(); }, 'json');
            }
        });
    });

    $('#btnFilterPph').on('click', loadList);
    loadList();
});
</script>
