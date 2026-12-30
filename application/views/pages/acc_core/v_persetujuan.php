<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-check-circle"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-check-circle"></i></div>
            <div>
                <h3 class="acc-topbar-title">Persetujuan Transaksi (Approval Workflow)</h3>
                <div class="acc-topbar-sub">Perusahaan &raquo; Persetujuan &bull; Inbox Pengajuan Pending &amp; Aturan Matriks Batas Persetujuan</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-outline" id="btnNewRule"><i class="fas fa-shield-alt"></i> Tambah Aturan</button>
            <button type="button" class="btn-acc-primary" id="btnNewReq"><i class="fas fa-paper-plane"></i> Ajukan Persetujuan</button>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8 mb-3">
            <div class="acc-card">
                <div class="acc-card-header"><strong>Inbox Pengajuan Persetujuan</strong>
                    <select id="fltAprStat" class="form-control form-control-sm" style="width:150px;"><option value="">Semua Status</option><option value="PENDING" selected>PENDING</option><option value="APPROVED">APPROVED</option><option value="REJECTED">REJECTED</option></select>
                </div>
                <div class="acc-table-wrap">
                    <table class="acc-table">
                        <thead><tr><th>No. Pengajuan</th><th>Modul &amp; Ref</th><th>Tanggal</th><th class="text-right">Nominal</th><th>Pengaju</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
                        <tbody id="tbodyAprReq"></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="acc-card">
                <div class="acc-card-header"><strong>Aturan Batas Persetujuan</strong></div>
                <div class="acc-table-wrap">
                    <table class="acc-table">
                        <thead><tr><th>Modul</th><th class="text-right">Min. Nominal</th><th>Approver</th><th class="text-center">Aksi</th></tr></thead>
                        <tbody id="tbodyAprRule"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Rule -->
<div class="modal fade" id="modalRule" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Aturan Persetujuan</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formRule"><input type="hidden" name="id" id="rule_id" value="0"><div class="modal-body">
        <div class="form-group"><label class="acc-form-label">Nama Aturan *</label><input class="form-control" name="nama_aturan" placeholder="Approval Pembayaran > 50 Juta" required></div>
        <div class="form-group"><label class="acc-form-label">Modul Dokumen *</label><select class="form-control" name="modul_dokumen"><option value="FAKTUR_PENJUALAN">Faktur Penjualan</option><option value="FAKTUR_PEMBELIAN">Faktur Pembelian</option><option value="PESANAN_PEMBELIAN">Pesanan Pembelian (PO)</option><option value="PEMBAYARAN_KAS_BANK">Pembayaran Kas &amp; Bank</option><option value="JURNAL_UMUM">Jurnal Umum</option><option value="PENYESUAIAN_STOK">Penyesuaian Stok</option></select></div>
        <div class="form-group"><label class="acc-form-label">Minimal Nominal Wajib Approve (IDR)</label><input type="number" class="form-control" name="min_nominal_idr" value="10000000"></div>
        <div class="form-group"><label class="acc-form-label">Approver</label><select class="form-control" name="approver_user_id"><?php foreach ($users_list as $u): ?><option value="<?= (int) $u->pengguna_id ?>"><?= htmlspecialchars((string) $u->nama) ?></option><?php endforeach; ?></select></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Simpan Aturan</button></div></form>
</div></div></div>

<!-- Modal Request -->
<div class="modal fade" id="modalReq" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header acc-modal-header"><h5 class="modal-title">Ajukan Persetujuan Transaksi</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="formReq"><div class="modal-body">
        <div class="form-group"><label class="acc-form-label">Modul Dokumen</label><select class="form-control" name="modul_dokumen"><option value="FAKTUR_PEMBELIAN">Faktur Pembelian</option><option value="PESANAN_PEMBELIAN">Pesanan Pembelian (PO)</option><option value="PEMBAYARAN_KAS_BANK">Pembayaran Kas &amp; Bank</option><option value="FAKTUR_PENJUALAN">Faktur Penjualan</option><option value="JURNAL_UMUM">Jurnal Umum</option></select></div>
        <div class="form-row"><div class="form-group col-6"><label class="acc-form-label">No. Dokumen Referensi</label><input class="form-control" name="ref_no" placeholder="PB/VYM/..." required></div>
        <div class="form-group col-6"><label class="acc-form-label">Nominal (IDR)</label><input type="number" step="0.01" class="form-control" name="nominal_idr" required></div></div>
        <div class="form-group"><label class="acc-form-label">Keterangan</label><textarea class="form-control" name="keterangan" rows="2"></textarea></div>
    </div><div class="modal-footer bg-light"><button type="submit" class="btn-acc-primary btn-sm">Kirim Pengajuan</button></div></form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }
    function loadAll() {
        $.getJSON(baseUrl + 'acc_persetujuan/ajax_list', { status: $('#fltAprStat').val() }, function(res) {
            var d = (res && res.data) ? res.data : { requests: [], rules: [] };
            var hr = '';
            (d.requests || []).forEach(function(r) {
                var bdg = r.status === 'APPROVED' ? 'acc-badge-open' : (r.status === 'REJECTED' ? 'acc-badge-locked' : 'acc-badge-closed');
                var act = r.status === 'PENDING'
                    ? '<button class="btn btn-xs btn-success btn-dec mr-1" data-id="'+r.id+'" data-dec="APPROVED"><i class="fas fa-check"></i></button><button class="btn btn-xs btn-danger btn-dec" data-id="'+r.id+'" data-dec="REJECTED"><i class="fas fa-times"></i></button>'
                    : '<small class="text-muted">' + esc(r.approved_nama || '-') + '</small>';
                hr += '<tr><td class="acc-code font-weight-bold">' + esc(r.no_pengajuan) + '</td><td><span class="badge badge-light border">' + esc(r.modul_dokumen) + '</span> <strong>' + esc(r.ref_no || '-') + '</strong><div class="small text-muted">' + esc(r.keterangan || '') + '</div></td><td>' + esc(r.tgl_pengajuan) + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.nominal_idr) + '</td><td>' + esc(r.requested_nama) + '</td><td><span class="acc-badge ' + bdg + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyAprReq').html(hr || '<tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada pengajuan persetujuan.</td></tr>');
            var hrl = '';
            (d.rules || []).forEach(function(rl) {
                hrl += '<tr><td><strong>' + esc(rl.nama_aturan) + '</strong><div class="small text-muted">' + esc(rl.modul_dokumen) + '</div></td><td class="acc-num">Rp ' + fmtNum(rl.min_nominal_idr) + '</td><td>' + esc(rl.approver_nama) + '</td><td class="text-center"><button type="button" class="btn btn-xs btn-outline-primary btn-edit-rule" data-rl=\'' + esc(JSON.stringify(rl)) + '\' title="Edit Aturan"><i class="fas fa-edit"></i></button></td></tr>';
            });
            $('#tbodyAprRule').html(hrl || '<tr><td colspan="4" class="text-center py-4 text-muted">Belum ada aturan.</td></tr>');
        });
    }
    $('#btnNewRule').on('click', function(){ $('#formRule')[0].reset(); $('#rule_id').val('0'); $('#modalRule').modal('show'); });
    $(document).on('click', '.btn-edit-rule', function(){
        var rl = JSON.parse($(this).attr('data-rl') || '{}');
        $('#rule_id').val(rl.id || 0);
        $('#formRule input[name="nama_aturan"]').val(rl.nama_aturan || '');
        $('#formRule select[name="modul_dokumen"]').val(rl.modul_dokumen || 'FAKTUR_PENJUALAN');
        $('#formRule input[name="min_nominal_idr"]').val(rl.min_nominal_idr || 0);
        $('#formRule select[name="approver_user_id"]').val(rl.approver_user_id || '');
        $('#modalRule').modal('show');
    });
    $('#btnNewReq').on('click', function(){ $('#formReq')[0].reset(); $('#modalReq').modal('show'); });
    $('#fltAprStat').on('change', loadAll);
    $('#formRule').on('submit', function(e){ e.preventDefault(); $.post(baseUrl + 'acc_persetujuan/ajax_save_rule', $(this).serialize(), function(res){ if (res.status==='success') { $('#modalRule').modal('hide'); loadAll(); } else Swal.fire('Gagal', res.msg, 'error'); }, 'json'); });
    $('#formReq').on('submit', function(e){ e.preventDefault(); $.post(baseUrl + 'acc_persetujuan/ajax_submit_request', $(this).serialize(), function(res){ if (res.status==='success') { $('#modalReq').modal('hide'); Swal.fire('Terkirim', res.msg, 'success'); loadAll(); } else Swal.fire('Gagal', res.msg, 'error'); }, 'json'); });
    $(document).on('click', '.btn-dec', function(){
        var id = $(this).data('id'), dec = $(this).data('dec');
        Swal.fire({ title: dec === 'APPROVED' ? 'Setujui pengajuan?' : 'Tolak pengajuan?', input: 'text', inputPlaceholder: 'Catatan approver (opsional)', showCancelButton: true }).then(function(r){
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_persetujuan/ajax_decide/' + id, { decision: dec, catatan: r.value || '' }, function(res){
                    if (res.status==='success') { Swal.fire('Selesai', res.msg, 'success'); loadAll(); } else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });
    loadAll();
});
</script>
