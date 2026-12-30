<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-project-diagram"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-project-diagram"></i></div>
            <div>
                <h3 class="acc-topbar-title">Proyek (Project Cost &amp; Profit Center)</h3>
                <div class="acc-topbar-sub">Perusahaan &raquo; Proyek &bull; Pantau Nilai Kontrak, Anggaran Biaya, Realisasi Pendapatan &amp; Laba/Rugi per Proyek</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnNewProyek"><i class="fas fa-plus"></i> Proyek Baru</button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-filter-bar">
            <select id="fltPrStatus" class="form-control" style="width:160px;">
                <option value="">Semua Status</option>
                <option value="AKTIF">AKTIF</option>
                <option value="SELESAI">SELESAI</option>
                <option value="DITUNDA">DITUNDA</option>
            </select>
            <button type="button" class="btn-acc-navy" id="btnFltPr"><i class="fas fa-search"></i> Tampilkan</button>
        </div>
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>Kode</th><th>Nama Proyek</th><th>Pelanggan</th><th>Cabang</th><th>Periode</th>
                        <th class="text-right">Nilai Kontrak</th><th class="text-right">Realisasi Pendapatan</th>
                        <th class="text-right">Realisasi Biaya</th><th class="text-right">Laba Proyek</th>
                        <th class="text-center">Status</th><th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyProyek"><tr><td colspan="11" class="text-center py-4 text-muted">Memuat daftar proyek...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalProyek" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header acc-modal-header"><h5 class="modal-title" id="mdlPrTitle">Proyek Baru</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <form id="formProyek">
            <input type="hidden" name="id" id="pr_id" value="0">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-4"><label class="acc-form-label">Kode Proyek *</label><input class="form-control" name="kode_proyek" id="pr_kode" placeholder="PRJ-2026-001" required></div>
                    <div class="form-group col-md-8"><label class="acc-form-label">Nama Proyek *</label><input class="form-control" name="nama_proyek" id="pr_nama" placeholder="Pengadaan & Instalasi Alkes RSUD..." required></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label class="acc-form-label">Pelanggan</label>
                        <select class="form-control" name="id_customer" id="pr_cust">
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php foreach ($customers as $c): ?><option value="<?= htmlspecialchars((string) $c->id_customer) ?>"><?= htmlspecialchars((string) $c->nama_customer) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3"><label class="acc-form-label">Cabang / Divisi</label>
                        <select class="form-control" name="id_divisi" id="pr_div">
                            <option value="">-- Pusat --</option>
                            <?php foreach ($divisi_list as $dv): ?><option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->kode_divisi . ' - ' . $dv->nama_divisi) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3"><label class="acc-form-label">Status</label>
                        <select class="form-control" name="status" id="pr_status"><option value="AKTIF">AKTIF</option><option value="SELESAI">SELESAI</option><option value="DITUNDA">DITUNDA</option><option value="BATAL">BATAL</option></select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-3"><label class="acc-form-label">Tgl Mulai</label><input type="date" class="form-control" name="tgl_mulai" id="pr_mulai" value="<?= date('Y-m-d') ?>"></div>
                    <div class="form-group col-md-3"><label class="acc-form-label">Tgl Target Selesai</label><input type="date" class="form-control" name="tgl_selesai" id="pr_selesai"></div>
                    <div class="form-group col-md-3"><label class="acc-form-label">Nilai Kontrak (IDR)</label><input type="number" step="0.01" class="form-control" name="nilai_kontrak_idr" id="pr_kontrak" value="0"></div>
                    <div class="form-group col-md-3"><label class="acc-form-label">Anggaran Biaya (IDR)</label><input type="number" step="0.01" class="form-control" name="anggaran_biaya_idr" id="pr_budget" value="0"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4"><label class="acc-form-label">Manajer Proyek</label><input class="form-control" name="manajer_proyek" id="pr_pm"></div>
                    <div class="form-group col-md-8"><label class="acc-form-label">Keterangan</label><input class="form-control" name="keterangan" id="pr_ket"></div>
                </div>
            </div>
            <div class="modal-footer bg-light"><button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan Proyek</button></div>
        </form>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var rowsCache = [];
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function loadList() {
        $.getJSON(baseUrl + 'acc_proyek/ajax_list', { status: $('#fltPrStatus').val() }, function(res) {
            rowsCache = (res && res.data) ? res.data : [];
            var h = '';
            rowsCache.forEach(function(r, i) {
                var bdg = r.status === 'AKTIF' ? 'acc-badge-open' : (r.status === 'SELESAI' ? 'acc-badge-system' : 'acc-badge-locked');
                h += '<tr><td class="acc-code font-weight-bold">' + esc(r.kode_proyek) + '</td><td class="font-weight-semibold">' + esc(r.nama_proyek) + '</td><td>' + esc(r.nama_pelanggan || '-') + '</td><td>' + esc(r.nama_divisi || 'Pusat') + '</td><td class="small">' + esc((r.tgl_mulai || '-') + ' s/d ' + (r.tgl_selesai || '-')) + '</td>' +
                    '<td class="acc-num">Rp ' + fmtNum(r.nilai_kontrak_idr) + '</td><td class="acc-num text-primary">Rp ' + fmtNum(r.realisasi_pendapatan) + '</td><td class="acc-num text-danger">Rp ' + fmtNum(r.realisasi_biaya) + '</td><td class="acc-num font-weight-bold ' + (Number(r.laba_proyek) >= 0 ? 'text-success' : 'text-danger') + '">Rp ' + fmtNum(r.laba_proyek) + '</td>' +
                    '<td class="text-center"><span class="acc-badge ' + bdg + '">' + esc(r.status) + '</span></td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-pr" data-idx="' + i + '"><i class="fas fa-edit"></i></button></td></tr>';
            });
            $('#tbodyProyek').html(h || '<tr><td colspan="11" class="text-center py-4 text-muted">Belum ada data proyek.</td></tr>');
        });
    }

    $('#btnNewProyek').on('click', function() {
        $('#formProyek')[0].reset(); $('#pr_id').val(0); $('#mdlPrTitle').text('Proyek Baru'); $('#modalProyek').modal('show');
    });
    $(document).on('click', '.btn-edit-pr', function() {
        var r = rowsCache[Number($(this).data('idx'))]; if (!r) return;
        $('#pr_id').val(r.id); $('#pr_kode').val(r.kode_proyek); $('#pr_nama').val(r.nama_proyek);
        $('#pr_cust').val(r.id_customer || ''); $('#pr_div').val(r.id_divisi || ''); $('#pr_status').val(r.status || 'AKTIF');
        $('#pr_mulai').val(r.tgl_mulai || ''); $('#pr_selesai').val(r.tgl_selesai || '');
        $('#pr_kontrak').val(r.nilai_kontrak_idr || 0); $('#pr_budget').val(r.anggaran_biaya_idr || 0);
        $('#pr_pm').val(r.manajer_proyek || ''); $('#pr_ket').val(r.keterangan || '');
        $('#mdlPrTitle').text('Edit Proyek — ' + r.kode_proyek); $('#modalProyek').modal('show');
    });
    $('#formProyek').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_proyek/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') { $('#modalProyek').modal('hide'); Swal.fire('Berhasil', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#btnFltPr').on('click', loadList);
    loadList();
});
</script>
