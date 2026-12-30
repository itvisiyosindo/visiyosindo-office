<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<header class="page-header"><h2><i class="fas fa-building"></i>&nbsp;&nbsp;<?= $page_title ?></h2></header>
<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-building"></i></div>
            <div>
                <h3 class="acc-topbar-title">Master Perusahaan &amp; Pengaturan Accurate</h3>
                <div class="acc-topbar-sub">Perusahaan &raquo; Cabang, Departemen, Syarat Pembayaran, Pengiriman &amp; FOB, Tarif Pajak, Karyawan/Sales, NSFP &amp; Log Aktivitas</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_preferensi') ?>" class="btn-acc-outline"><i class="fas fa-sliders-h"></i> Preferensi &amp; HPP</a>
            <a href="<?= base_url('acc_proyek') ?>" class="btn-acc-outline"><i class="fas fa-project-diagram"></i> Proyek</a>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-tabs" id="prsTabs">
            <?php
            $tabDefs = [
                'cabang'     => ['fas fa-code-branch', 'Cabang / Divisi'],
                'departemen' => ['fas fa-sitemap', 'Departemen'],
                'syarat'     => ['fas fa-clock', 'Syarat Pembayaran'],
                'pengiriman' => ['fas fa-shipping-fast', 'Pengiriman / Ekspedisi'],
                'fob'        => ['fas fa-anchor', 'FOB'],
                'pajak'      => ['fas fa-percent', 'Kode & Tarif Pajak'],
                'karyawan'   => ['fas fa-user-tie', 'Karyawan & Sales'],
                'nsfp'       => ['fas fa-hashtag', 'Penomoran Faktur Pajak (NSFP)'],
                'log'        => ['fas fa-history', 'Log Aktivitas'],
            ];
            foreach ($tabDefs as $tk => $tm): ?>
                <button type="button" class="acc-tab-btn <?= $active_tab === $tk ? 'active' : '' ?>" data-tab="<?= $tk ?>">
                    <i class="<?= $tm[0] ?>"></i> <?= $tm[1] ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="acc-card-body">
            <div id="prsToolbar" class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap:8px;">
                <div id="prsLogFilter" style="display:none;" class="d-flex align-items-center" style="gap:6px;">
                    <input type="date" id="logDari" class="form-control form-control-sm mr-1" value="<?= htmlspecialchars($default_dari) ?>">
                    <input type="date" id="logSampai" class="form-control form-control-sm mr-1" value="<?= htmlspecialchars($default_sampai) ?>">
                    <input type="text" id="logKw" class="form-control form-control-sm mr-1" placeholder="Cari user / no jurnal / aksi...">
                    <button type="button" class="btn-acc-navy btn-sm" id="btnRunLog"><i class="fas fa-search"></i></button>
                </div>
                <div class="ml-auto">
                    <button type="button" class="btn-acc-primary btn-sm" id="btnAddMaster"><i class="fas fa-plus"></i> Tambah Data</button>
                </div>
            </div>
            <div class="acc-table-wrap">
                <table class="acc-table" id="tblPerusahaan">
                    <thead id="theadPrs"></thead>
                    <tbody id="tbodyPrs"><tr><td class="text-center py-4 text-muted">Memuat data...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Dynamic Master Modal -->
<div class="modal fade" id="modalPrs" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header acc-modal-header">
            <h5 class="modal-title" id="modalPrsTitle">Tambah Data</h5>
            <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <form id="formPrs">
            <div class="modal-body" id="modalPrsBody"></div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn-acc-primary btn-sm"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var activeTab = '<?= htmlspecialchars($active_tab) ?>';
    var divisiMaster = <?= json_encode($divisi_list ?? [], JSON_UNESCAPED_UNICODE) ?>;
    var cachedRows = [];
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function loadTab(tab) {
        activeTab = tab;
        $('#prsTabs .acc-tab-btn').removeClass('active').filter('[data-tab="' + tab + '"]').addClass('active');
        $('#prsLogFilter').toggle(tab === 'log');
        $('#btnAddMaster').toggle(tab !== 'log' && tab !== 'karyawan');
        $('#tbodyPrs').html('<tr><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>');

        var params = { tab: tab };
        if (tab === 'log') {
            params.tgl_dari = $('#logDari').val();
            params.tgl_sampai = $('#logSampai').val();
            params.keyword = $('#logKw').val();
        }
        $.getJSON(baseUrl + 'acc_perusahaan/ajax_data', params, function(res) {
            cachedRows = (res && res.data) ? res.data : [];
            renderTable(tab, cachedRows);
        });
    }

    function renderTable(tab, rows) {
        var th = '', tb = '';
        if (tab === 'cabang') {
            th = '<tr><th>Kode</th><th>Nama Cabang / Divisi</th><th>Kota</th><th>Alamat</th><th>Status</th><th class="text-center">Aksi</th></tr>';
            rows.forEach(function(r, i) {
                tb += '<tr><td class="acc-code font-weight-bold">' + esc(r.kode_divisi) + '</td><td>' + esc(r.nama_divisi) + '</td><td>' + esc(r.kota || '-') + '</td><td>' + esc(r.alamat || r.keterangan || '-') + '</td><td><span class="acc-badge ' + (Number(r.is_active) ? 'acc-badge-open' : 'acc-badge-locked') + '">' + (Number(r.is_active) ? 'AKTIF' : 'NONAKTIF') + '</span></td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-prs" data-idx="' + i + '"><i class="fas fa-edit"></i></button></td></tr>';
            });
        } else if (tab === 'departemen') {
            th = '<tr><th>Kode</th><th>Nama Departemen</th><th>Kepala Departemen</th><th>Keterangan</th><th>Status</th><th class="text-center">Aksi</th></tr>';
            rows.forEach(function(r, i) {
                tb += '<tr><td class="acc-code font-weight-bold">' + esc(r.kode_departemen) + '</td><td>' + esc(r.nama_departemen) + '</td><td>' + esc(r.kepala_departemen || '-') + '</td><td>' + esc(r.keterangan || '-') + '</td><td><span class="acc-badge ' + (Number(r.is_active) ? 'acc-badge-open' : 'acc-badge-locked') + '">' + (Number(r.is_active) ? 'AKTIF' : 'NONAKTIF') + '</span></td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-prs" data-idx="' + i + '"><i class="fas fa-edit"></i></button></td></tr>';
            });
        } else if (tab === 'syarat') {
            th = '<tr><th>ID</th><th>Syarat Pembayaran (Sync Office)</th><th>Termin / Keterangan</th><th class="text-center">Aksi</th></tr>';
            rows.forEach(function(r, i) {
                var nm = r.nama_syarat_pembayaran || r.syarat_pembayaran || r.nama_syarat || r.nama || '-';
                var hr = r.lama_hari || r.jumlah_hari || r.hari || r.termin_hari || '-';
                tb += '<tr><td>' + r.id_syarat_pembayaran + '</td><td class="font-weight-semibold">' + esc(nm) + '</td><td>' + esc(hr) + ' hari</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-prs mr-1" data-idx="' + i + '"><i class="fas fa-edit"></i></button><button class="btn btn-sm btn-outline-danger btn-del-syarat" data-id="' + r.id_syarat_pembayaran + '"><i class="fas fa-trash"></i></button></td></tr>';
            });
        } else if (tab === 'pengiriman') {
            th = '<tr><th>ID</th><th>Nama Ekspedisi / Pengiriman (Sync Office)</th><th>Alamat</th><th>Telp</th><th>PPh 23</th><th class="text-center">Aksi</th></tr>';
            rows.forEach(function(r, i) {
                tb += '<tr><td>' + r.id_ekspedisi + '</td><td class="font-weight-semibold">' + esc(r.nama_ekspedisi) + '</td><td>' + esc(r.alamat || '-') + '</td><td>' + esc(r.no_telp || '-') + '</td><td>' + esc(r.pph23 || '-') + '</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-prs" data-idx="' + i + '"><i class="fas fa-edit"></i></button></td></tr>';
            });
        } else if (tab === 'fob') {
            th = '<tr><th>Kode FOB</th><th>Nama FOB</th><th>Keterangan</th><th>Status</th><th class="text-center">Aksi</th></tr>';
            rows.forEach(function(r, i) {
                tb += '<tr><td class="acc-code font-weight-bold">' + esc(r.kode_fob) + '</td><td>' + esc(r.nama_fob) + '</td><td>' + esc(r.keterangan || '-') + '</td><td><span class="acc-badge ' + (Number(r.is_active) ? 'acc-badge-open' : 'acc-badge-locked') + '">' + (Number(r.is_active) ? 'AKTIF' : 'NONAKTIF') + '</span></td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-prs" data-idx="' + i + '"><i class="fas fa-edit"></i></button></td></tr>';
            });
        } else if (tab === 'pajak') {
            th = '<tr><th>ID</th><th>Nama Tarif Pajak (Sync Office)</th><th class="text-right">Tarif (%)</th><th class="text-center">Aksi</th></tr>';
            rows.forEach(function(r, i) {
                var nm = r.nama_tarif_pajak || r.nama_pajak || r.nama || r.tarif_pajak || '-';
                var rt = r.persentase || r.tarif || r.nilai || r.rate || 0;
                tb += '<tr><td>' + r.id_tarif_pajak + '</td><td class="font-weight-semibold">' + esc(nm) + '</td><td class="acc-num">' + esc(rt) + '%</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-prs" data-idx="' + i + '"><i class="fas fa-edit"></i></button></td></tr>';
            });
        } else if (tab === 'karyawan') {
            th = '<tr><th>Nama Karyawan / Sales</th><th>Kode Sales</th><th>Cabang</th><th>Dasar Komisi</th><th class="text-right">Komisi %</th><th class="text-right">Target Bulanan</th><th class="text-center">Atur</th></tr>';
            rows.forEach(function(r, i) {
                tb += '<tr><td class="font-weight-semibold">' + esc(r.nama) + '<div class="small text-muted">' + esc(r.email || '') + '</div></td><td class="acc-code">' + esc(r.kode_sales || '-') + '</td><td>' + esc(r.nama_divisi || 'Pusat') + '</td><td>' + esc(r.komisi_dasar || 'OMSET') + '</td><td class="acc-num">' + fmtNum(r.komisi_persen || 0) + '%</td><td class="acc-num">Rp ' + fmtNum(r.target_bulanan_idr || 0) + '</td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-prs" data-idx="' + i + '"><i class="fas fa-sliders-h"></i></button></td></tr>';
            });
        } else if (tab === 'nsfp') {
            th = '<tr><th>Tahun</th><th>No. Surat DJP</th><th>Nomor Awal</th><th>Nomor Akhir</th><th class="text-right">Kuota</th><th class="text-right">Terpakai</th><th class="text-right">Sisa</th><th>Status</th><th class="text-center">Aksi</th></tr>';
            rows.forEach(function(r, i) {
                var sisa = Math.max(0, Number(r.jumlah_kuota || 0) - Number(r.jumlah_terpakai || 0));
                tb += '<tr><td>' + esc(r.tahun_pajak) + '</td><td>' + esc(r.no_surat_djp || '-') + '</td><td class="acc-code">' + esc(r.nomor_awal) + '</td><td class="acc-code">' + esc(r.nomor_akhir) + '</td><td class="acc-num">' + fmtNum(r.jumlah_kuota) + '</td><td class="acc-num">' + fmtNum(r.jumlah_terpakai) + '</td><td class="acc-num font-weight-bold text-primary">' + fmtNum(sisa) + '</td><td><span class="acc-badge ' + (r.status === 'AKTIF' ? 'acc-badge-open' : 'acc-badge-locked') + '">' + esc(r.status) + '</span></td><td class="text-center"><button class="btn btn-sm btn-outline-primary btn-edit-prs" data-idx="' + i + '" title="Edit NSFP"><i class="fas fa-edit"></i></button></td></tr>';
            });
        } else if (tab === 'log') {
            th = '<tr><th style="width:155px;">Waktu</th><th style="width:150px;">Pengguna</th><th style="width:180px;">Modul / Aksi</th><th>Keterangan Audit Trail</th></tr>';
            rows.forEach(function(r) {
                tb += '<tr><td class="small">' + esc(r.waktu) + '</td><td class="font-weight-semibold">' + esc(r.user_nama) + '</td><td><span class="badge badge-light border">' + esc(r.modul) + '</span></td><td>' + esc(r.keterangan) + '</td></tr>';
            });
        }
        $('#theadPrs').html(th);
        $('#tbodyPrs').html(tb || '<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data.</td></tr>');
    }

    function openModal(tab, row) {
        row = row || {};
        var h = '<input type="hidden" name="entity" value="' + esc(tab) + '">';
        if (tab === 'cabang') {
            $('#modalPrsTitle').text(row.id ? 'Edit Cabang / Divisi' : 'Tambah Cabang / Divisi');
            h += '<input type="hidden" name="id" value="' + (row.id || 0) + '">' +
                '<div class="form-group"><label class="acc-form-label">Kode Cabang *</label><input class="form-control" name="kode_divisi" value="' + esc(row.kode_divisi || '') + '" required></div>' +
                '<div class="form-group"><label class="acc-form-label">Nama Cabang / Divisi *</label><input class="form-control" name="nama_divisi" value="' + esc(row.nama_divisi || '') + '" required></div>' +
                '<div class="form-group"><label class="acc-form-label">Kota</label><input class="form-control" name="kota" value="' + esc(row.kota || '') + '"></div>' +
                '<div class="form-group"><label class="acc-form-label">Alamat / Keterangan</label><input class="form-control" name="alamat" value="' + esc(row.alamat || row.keterangan || '') + '"></div>';
        } else if (tab === 'departemen') {
            $('#modalPrsTitle').text(row.id ? 'Edit Departemen' : 'Tambah Departemen');
            h += '<input type="hidden" name="id" value="' + (row.id || 0) + '">' +
                '<div class="form-group"><label class="acc-form-label">Kode Departemen *</label><input class="form-control" name="kode_departemen" value="' + esc(row.kode_departemen || '') + '" required></div>' +
                '<div class="form-group"><label class="acc-form-label">Nama Departemen *</label><input class="form-control" name="nama_departemen" value="' + esc(row.nama_departemen || '') + '" required></div>' +
                '<div class="form-group"><label class="acc-form-label">Kepala Departemen</label><input class="form-control" name="kepala_departemen" value="' + esc(row.kepala_departemen || '') + '"></div>' +
                '<div class="form-group"><label class="acc-form-label">Keterangan</label><input class="form-control" name="keterangan" value="' + esc(row.keterangan || '') + '"></div>';
        } else if (tab === 'syarat') {
            $('#modalPrsTitle').text(row.id_syarat_pembayaran ? 'Edit Syarat Pembayaran' : 'Tambah Syarat Pembayaran');
            h += '<input type="hidden" name="id_syarat_pembayaran" value="' + (row.id_syarat_pembayaran || 0) + '">' +
                '<div class="form-group"><label class="acc-form-label">Nama Syarat (misal: Net 30 / COD) *</label><input class="form-control" name="nama_syarat" value="' + esc(row.nama_syarat_pembayaran || row.syarat_pembayaran || row.nama_syarat || row.nama || '') + '" required></div>' +
                '<div class="form-group"><label class="acc-form-label">Lama Hari Jatuh Tempo</label><input type="number" min="0" class="form-control" name="lama_hari" value="' + esc(row.lama_hari || row.jumlah_hari || row.hari || 30) + '"></div>';
        } else if (tab === 'pengiriman') {
            $('#modalPrsTitle').text(row.id_ekspedisi ? 'Edit Pengiriman / Ekspedisi' : 'Tambah Pengiriman / Ekspedisi');
            h += '<input type="hidden" name="id_ekspedisi" value="' + (row.id_ekspedisi || 0) + '">' +
                '<div class="form-group"><label class="acc-form-label">Nama Jasa Pengiriman *</label><input class="form-control" name="nama_ekspedisi" value="' + esc(row.nama_ekspedisi || '') + '" required></div>' +
                '<div class="form-group"><label class="acc-form-label">Alamat</label><input class="form-control" name="alamat" value="' + esc(row.alamat || '') + '"></div>' +
                '<div class="form-group"><label class="acc-form-label">No. Telepon</label><input class="form-control" name="no_telp" value="' + esc(row.no_telp || '') + '"></div>';
        } else if (tab === 'fob') {
            $('#modalPrsTitle').text(row.id ? 'Edit FOB' : 'Tambah FOB');
            h += '<input type="hidden" name="id" value="' + (row.id || 0) + '">' +
                '<div class="form-group"><label class="acc-form-label">Kode FOB *</label><input class="form-control" name="kode_fob" value="' + esc(row.kode_fob || '') + '" required></div>' +
                '<div class="form-group"><label class="acc-form-label">Nama FOB *</label><input class="form-control" name="nama_fob" value="' + esc(row.nama_fob || '') + '" required></div>' +
                '<div class="form-group"><label class="acc-form-label">Keterangan</label><input class="form-control" name="keterangan" value="' + esc(row.keterangan || '') + '"></div>';
        } else if (tab === 'pajak') {
            $('#modalPrsTitle').text(row.id_tarif_pajak ? 'Edit Tarif Pajak' : 'Tambah Tarif Pajak');
            h += '<input type="hidden" name="id_tarif_pajak" value="' + (row.id_tarif_pajak || 0) + '">' +
                '<div class="form-group"><label class="acc-form-label">Nama Pajak (misal: PPN 11%, PPh 23 2%) *</label><input class="form-control" name="nama_pajak" value="' + esc(row.nama_tarif_pajak || row.nama_pajak || row.nama || '') + '" required></div>' +
                '<div class="form-group"><label class="acc-form-label">Tarif (%)</label><input type="number" step="0.01" class="form-control" name="tarif" value="' + esc(row.persentase || row.tarif || row.nilai || 11) + '"></div>';
        } else if (tab === 'karyawan') {
            $('#modalPrsTitle').text('Pengaturan Sales & Komisi — ' + (row.nama || ''));
            var dOpts = '<option value="">-- Pusat --</option>';
            divisiMaster.forEach(function(dv) { dOpts += '<option value="' + dv.id + '"' + (Number(row.id_divisi) === Number(dv.id) ? ' selected' : '') + '>' + esc(dv.kode_divisi + ' - ' + dv.nama_divisi) + '</option>'; });
            h += '<input type="hidden" name="id_pengguna" value="' + (row.pengguna_id || 0) + '">' +
                '<div class="form-group"><label class="acc-form-label">Kode Sales</label><input class="form-control" name="kode_sales" value="' + esc(row.kode_sales || ('SLS-' + (row.pengguna_id || ''))) + '"></div>' +
                '<div class="form-group"><label class="acc-form-label">Cabang / Divisi</label><select class="form-control" name="id_divisi">' + dOpts + '</select></div>' +
                '<div class="form-row"><div class="form-group col-6"><label class="acc-form-label">Dasar Komisi</label><select class="form-control" name="komisi_dasar"><option value="OMSET"' + (row.komisi_dasar === 'OMSET' ? ' selected' : '') + '>Omset Penjualan</option><option value="LABA_KOTOR"' + (row.komisi_dasar === 'LABA_KOTOR' ? ' selected' : '') + '>Laba Kotor</option><option value="PELUNASAN"' + (row.komisi_dasar === 'PELUNASAN' ? ' selected' : '') + '>Pelunasan Lunas</option></select></div>' +
                '<div class="form-group col-6"><label class="acc-form-label">Komisi (%)</label><input type="number" step="0.01" class="form-control" name="komisi_persen" value="' + esc(row.komisi_persen || 0) + '"></div></div>' +
                '<div class="form-group"><label class="acc-form-label">Target Penjualan Bulanan (IDR)</label><input type="number" step="1000" class="form-control" name="target_bulanan_idr" value="' + esc(row.target_bulanan_idr || 0) + '"></div>';
        } else if (tab === 'nsfp') {
            $('#modalPrsTitle').text(row.id ? 'Edit Jatah NSFP' : 'Tambah Jatah Nomor Seri Faktur Pajak (NSFP)');
            var stNsfp = row.status || 'AKTIF';
            h += '<input type="hidden" name="id" value="' + (row.id || 0) + '">' +
                '<div class="form-row"><div class="form-group col-4"><label class="acc-form-label">Tahun Pajak</label><input type="number" class="form-control" name="tahun_pajak" value="' + esc(row.tahun_pajak || '<?= date('Y') ?>') + '"></div>' +
                '<div class="form-group col-8"><label class="acc-form-label">No. Surat DJP / e-Nofa</label><input class="form-control" name="no_surat_djp" value="' + esc(row.no_surat_djp || '') + '" placeholder="S-..."></div></div>' +
                '<div class="form-row"><div class="form-group col-6"><label class="acc-form-label">Nomor Awal *</label><input class="form-control" name="nomor_awal" value="' + esc(row.nomor_awal || '') + '" placeholder="000-26.00000001" required></div>' +
                '<div class="form-group col-6"><label class="acc-form-label">Nomor Akhir *</label><input class="form-control" name="nomor_akhir" value="' + esc(row.nomor_akhir || '') + '" placeholder="000-26.00000500" required></div></div>' +
                '<div class="form-row"><div class="form-group col-5"><label class="acc-form-label">Status</label><select class="form-control" name="status"><option value="AKTIF"' + (stNsfp === 'AKTIF' ? ' selected' : '') + '>AKTIF</option><option value="HABIS"' + (stNsfp === 'HABIS' ? ' selected' : '') + '>HABIS</option><option value="NONAKTIF"' + (stNsfp === 'NONAKTIF' ? ' selected' : '') + '>NONAKTIF</option></select></div>' +
                '<div class="form-group col-7"><label class="acc-form-label">Catatan</label><input class="form-control" name="catatan" value="' + esc(row.catatan || '') + '"></div></div>';
        }
        $('#modalPrsBody').html(h);
        $('#modalPrs').modal('show');
    }

    $('#prsTabs').on('click', '.acc-tab-btn', function() { loadTab($(this).data('tab')); });
    $('#btnRunLog').on('click', function() { loadTab('log'); });
    $('#btnAddMaster').on('click', function() { openModal(activeTab, {}); });
    $(document).on('click', '.btn-edit-prs', function() { openModal(activeTab, cachedRows[Number($(this).data('idx'))] || {}); });
    $(document).on('click', '.btn-del-syarat', function() {
        var id = $(this).data('id');
        Swal.fire({ title: 'Nonaktifkan syarat pembayaran?', icon: 'warning', showCancelButton: true }).then(function(r) {
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_perusahaan/ajax_delete_syarat/' + id, {}, function() { loadTab('syarat'); }, 'json');
            }
        });
    });

    $('#formPrs').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_perusahaan/ajax_save', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                $('#modalPrs').modal('hide');
                Swal.fire('Tersimpan', res.msg, 'success');
                loadTab(activeTab);
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json');
    });

    loadTab(activeTab);
});
</script>
