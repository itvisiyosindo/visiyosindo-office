<header class="page-header">
    <h2><i class="fas fa-exclamation-triangle text-warning"></i>&nbsp;&nbsp;<?= htmlspecialchars($page_title) ?> <span class="badge badge-warning ml-1" style="font-size:10px;letter-spacing:.5px;vertical-align:middle;padding:3px 6px;background:#f59e0b;color:#fff;font-weight:700;">BETA</span></h2>
</header>

<style>
    .pm-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 1px 3px rgba(15,23,42,.05); }
    .pm-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 18px; }
    .pm-kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; display: flex; flex-direction: column; gap: 4px; }
    .pm-kpi-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: #64748b; }
    .pm-kpi-val { font-size: 20px; font-weight: 800; color: #0f172a; line-height: 1.2; }
    .pm-kpi-sub { font-size: 12px; color: #64748b; }
    .pm-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .3px; background: #f8fafc; color: #475569; border-bottom: 2px solid #e2e8f0; white-space: nowrap; }
    .pm-table td { vertical-align: middle !important; font-size: 13px; }
    .pm-badge-role { font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 999px; background: #e0f2fe; color: #0369a1; }
    .pm-note-snippet { max-width: 260px; white-space: normal; font-size: 12px; color: #334155; }
    .pm-timeline-item { border-left: 3px solid #3b82f6; padding: 8px 12px; background: #f8fafc; border-radius: 0 8px 8px 0; margin-bottom: 10px; }
</style>

<div class="row">
    <div class="col-12">
        <!-- KPI Ringkasan -->
        <div class="pm-kpi-grid">
            <div class="pm-kpi">
                <span class="pm-kpi-label">Customer / Invoice Macet</span>
                <span class="pm-kpi-val text-danger" id="kpiMacetCount">-</span>
                <span class="pm-kpi-sub" id="kpiMacetNominal">Rp 0</span>
            </div>
            <div class="pm-kpi">
                <span class="pm-kpi-label">Kritis (&gt; 90 Hari)</span>
                <span class="pm-kpi-val text-warning" id="kpiKritisCount">-</span>
                <span class="pm-kpi-sub">Prioritas penagihan / legal</span>
            </div>
            <div class="pm-kpi">
                <span class="pm-kpi-label">Bukti Menunggu ACC</span>
                <span class="pm-kpi-val text-primary" id="kpiPendingAcc">-</span>
                <span class="pm-kpi-sub">Menunggu ACC Accounting / Finance</span>
            </div>
            <div class="pm-kpi">
                <span class="pm-kpi-label">Akses Anda</span>
                <span class="pm-kpi-val"><span class="badge badge-info"><?= htmlspecialchars($user_role) ?></span></span>
                <span class="pm-kpi-sub">
                    <?php
                    $perms = [];
                    if ($can_manage) $perms[] = 'Input/Edit Piutang';
                    if ($can_upload) $perms[] = 'Upload Bukti';
                    if ($can_acc) $perms[] = 'ACC Bukti';
                    if ($can_keterangan) $perms[] = 'Input Keterangan';
                    echo htmlspecialchars(implode(' • ', $perms));
                    ?>
                </span>
            </div>
        </div>

        <!-- Filter & Tabel -->
        <div class="pm-card p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
                <div>
                    <strong style="font-size:14px;color:#0f172a;">Daftar Tracking Piutang (Input Manual)</strong>
                    <div class="text-muted" style="font-size:12px;">Data piutang diinput manual oleh CRO, Admin Visilab, Accounting, atau Finance.</div>
                </div>
                <div class="d-flex" style="gap:6px;">
                    <?php if ($can_manage): ?>
                    <button type="button" id="btnTambahPiutang" class="btn btn-success btn-sm">
                        <i class="fas fa-plus"></i> Tambah Piutang
                    </button>
                    <?php endif; ?>
                    <button type="button" id="btnNotifCroAll" class="btn btn-warning btn-sm" title="Kirim notifikasi WA & Inbox Office ke CRO untuk semua piutang jatuh tempo">
                        <i class="fas fa-bell"></i> Notif CRO
                    </button>
                </div>
            </div>

            <ul class="nav nav-tabs mb-3" id="pmMainTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold pm-tab-switch" href="#" data-tab="aktif">
                        <i class="fas fa-exclamation-circle text-danger"></i> Piutang Aktif
                        <span class="badge badge-danger ml-1" id="badgeTabAktif">0</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold pm-tab-switch" href="#" data-tab="lunas">
                        <i class="fas fa-check-circle text-success"></i> Riwayat Lunas
                        <span class="badge badge-success ml-1" id="badgeTabLunas">0</span>
                    </a>
                </li>
            </ul>

            <div class="row align-items-end mb-3">
                <div class="col-md-3 mb-2" id="wrapFilterMode">
                    <label class="mb-1 font-weight-bold" style="font-size:12px;">Filter Status Piutang</label>
                    <select id="fltMode" class="form-control form-control-sm">
                        <option value="semua_piutang" selected>Semua Piutang Belum Lunas</option>
                        <option value="macet">Customer Macet (Lewat Jatuh Tempo)</option>
                        <option value="macet_30">Macet &gt; 30 Hari</option>
                        <option value="macet_60">Macet &gt; 60 Hari</option>
                        <option value="macet_90">Macet &gt; 90 Hari</option>
                        <option value="menunggu_acc">Ada Bukti Menunggu ACC</option>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="mb-1 font-weight-bold" style="font-size:12px;">Customer</label>
                    <select id="fltCustomer" class="form-control form-control-sm">
                        <option value="">-- Semua Customer --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c->id_customer ?>"><?= htmlspecialchars($c->nama_customer) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="mb-1 font-weight-bold" style="font-size:12px;">Cari Invoice / Customer / Marketing / PO</label>
                    <input type="text" id="fltSearch" class="form-control form-control-sm" placeholder="Ketik no. invoice, nama customer, marketing, PO...">
                </div>
                <div class="col-md-2 mb-2">
                    <button type="button" id="btnReload" class="btn btn-primary btn-sm btn-block">
                        <i class="fas fa-sync-alt"></i> Tampilkan
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-bordered pm-table mb-0">
                    <thead>
                        <tr>
                            <th style="width:45px;" class="text-center">#</th>
                            <th>Invoice</th>
                            <th>Customer &amp; Marketing</th>
                            <th>Jadwal Bayar</th>
                            <th class="text-right">Sisa Piutang</th>
                            <th>Bukti Pembayaran &amp; ACC</th>
                            <th>Pernyataan Customer</th>
                            <th class="text-center" style="width:150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyPiutang">
                        <tr><td colspan="8" class="text-center py-4 text-muted">Memuat data piutang...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($can_manage): ?>
<!-- Modal Tambah / Edit Piutang Manual -->
<div class="modal fade" id="modalFormPiutang" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPiutangManual" class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold mb-0" id="mdlFormTitle">Tambah Piutang Manual</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="pm_id" value="0">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">No. Invoice <span class="text-danger">*</span></label>
                        <input type="text" name="no_invoice" id="pm_no_invoice" class="form-control form-control-sm" placeholder="Contoh: INV/2026/001" required>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Tanggal Invoice</label>
                        <input type="date" name="tgl_invoice" id="pm_tgl_invoice" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">No. PO (Opsional)</label>
                        <input type="text" name="no_po" id="pm_no_po" class="form-control form-control-sm" placeholder="Nomor PO terkait">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Customer <span class="text-danger">*</span></label>
                        <select name="id_customer" id="pm_id_customer" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Customer --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int) $c->id_customer ?>"><?= htmlspecialchars($c->nama_customer) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Marketing <span class="text-danger">*</span></label>
                        <select name="id_marketing" id="pm_id_marketing" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Marketing --</option>
                            <?php foreach ($marketings as $m): ?>
                                <option value="<?= (int) $m->pengguna_id ?>"><?= htmlspecialchars($m->nama . (!empty($m->jabatan) ? ' (' . $m->jabatan . ')' : '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Jadwal Bayar / Jatuh Tempo <span class="text-danger">*</span></label>
                        <input type="date" name="jadwal_bayar" id="pm_jadwal_bayar" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Nominal Piutang (Rp) <span class="text-danger">*</span></label>
                        <input type="text" name="nominal_piutang" id="pm_nominal_piutang" class="form-control form-control-sm" placeholder="Contoh: 15000000" required>
                    </div>
                    <div class="col-12 mb-2">
                        <label class="mb-1 font-weight-bold" style="font-size:12px;">Catatan (Opsional)</label>
                        <textarea name="catatan" id="pm_catatan" rows="2" class="form-control form-control-sm" placeholder="Keterangan tambahan piutang..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm" id="btnSavePiutang">
                    <i class="fas fa-save"></i> Simpan Piutang
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Detail & Kelola Piutang Macet -->
<div class="modal fade" id="modalDetailPiutang" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" id="mdlTitle">Detail Piutang</h5>
                    <small class="text-muted" id="mdlSub">-</small>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <!-- Info Ringkas Piutang -->
                <div class="row bg-light border rounded p-2 mb-3 mx-0" style="font-size:13px;">
                    <div class="col-md-3"><strong>Customer &amp; Marketing:</strong><div id="infoCustomer">-</div></div>
                    <div class="col-md-3"><strong>Jadwal Bayar:</strong><div id="infoJadwal">-</div><div id="infoOverdue" class="mt-1">-</div></div>
                    <div class="col-md-3"><strong>Nominal / Terbayar (ACC):</strong><div id="infoNominal">-</div></div>
                    <div class="col-md-3"><strong>Sisa Piutang:</strong><div id="infoSisa" class="font-weight-bold text-danger">-</div><div id="infoStatus" class="mt-1"></div></div>
                </div>

                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#tabBukti" role="tab">
                            <i class="fas fa-receipt"></i> Bukti Pembayaran &amp; ACC <span class="badge badge-secondary ml-1" id="cntBukti">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#tabKeterangan" role="tab">
                            <i class="fas fa-comment-dots"></i> Keterangan Pernyataan Customer <span class="badge badge-secondary ml-1" id="cntKet">0</span>
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- TAB BUKTI PEMBAYARAN -->
                    <div class="tab-pane fade show active" id="tabBukti" role="tabpanel">
                        <?php if ($can_upload): ?>
                        <form id="formUploadBukti" class="border rounded p-3 mb-3 bg-light">
                            <input type="hidden" name="id_piutang" id="bukti_id_piutang">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong style="font-size:13px;"><i class="fas fa-receipt text-primary"></i> Input Bukti Pembayaran</strong>
                                <small class="text-muted">
                                    Semua bukti pembayaran berstatus Menunggu ACC dan akan mengurangi sisa piutang setelah tombol ACC ditekan oleh Accounting/Finance.
                                </small>
                            </div>
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Tanggal Bayar <span class="text-danger">*</span></label>
                                    <input type="date" name="tgl_bayar" id="bukti_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Nominal Bayar (Rp) <span class="text-danger">*</span></label>
                                    <input type="text" name="nominal_bayar" id="bukti_nominal" class="form-control form-control-sm" placeholder="Contoh: 5000000" required>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Link Bukti Google Drive (Opsional)</label>
                                    <input type="url" name="link_bukti" id="bukti_link" class="form-control form-control-sm" placeholder="https://drive.google.com/... (boleh dikosongkan)">
                                </div>
                                <div class="col-md-9 mb-2">
                                    <input type="text" name="keterangan" id="bukti_ket" class="form-control form-control-sm" placeholder="Catatan singkat bukti pembayaran (opsional, misal: transfer tahap 1 BCA)">
                                </div>
                                <div class="col-md-3 mb-2">
                                    <button type="submit" class="btn btn-primary btn-sm btn-block" id="btnSubmitBukti">
                                        <i class="fas fa-paper-plane"></i> Simpan Bukti
                                    </button>
                                </div>
                            </div>
                        </form>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered pm-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Tgl Bayar</th>
                                        <th class="text-right">Nominal</th>
                                        <th>Link Bukti</th>
                                        <th>Diupload Oleh</th>
                                        <th>Status ACC</th>
                                        <?php if ($can_acc): ?><th class="text-center" style="width:140px;">Aksi ACC</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody id="tbodyBuktiModal">
                                    <tr><td colspan="<?= $can_acc ? 6 : 5 ?>" class="text-center text-muted py-3">Belum ada bukti pembayaran.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB KETERANGAN PERNYATAAN CUSTOMER -->
                    <div class="tab-pane fade" id="tabKeterangan" role="tabpanel">
                        <?php if ($can_keterangan): ?>
                        <form id="formAddKeterangan" class="border rounded p-3 mb-3 bg-light">
                            <input type="hidden" name="id_piutang" id="ket_id_piutang">
                            <strong style="font-size:13px;" class="d-block mb-2"><i class="fas fa-edit text-info"></i> Tambah Keterangan Pernyataan Customer</strong>
                            <div class="row">
                                <div class="col-md-9 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Pernyataan Customer <span class="text-danger">*</span></label>
                                    <textarea name="pernyataan_customer" id="ket_pernyataan" rows="2" class="form-control form-control-sm" placeholder="Tuliskan hasil follow-up / pernyataan customer..." required></textarea>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="mb-1" style="font-size:12px;">Tgl Janji Bayar (Opsional)</label>
                                    <input type="date" name="tgl_janji_bayar" id="ket_janji" class="form-control form-control-sm mb-2">
                                    <button type="submit" class="btn btn-info btn-sm btn-block" id="btnSubmitKet">
                                        <i class="fas fa-save"></i> Simpan Keterangan
                                    </button>
                                </div>
                            </div>
                        </form>
                        <?php else: ?>
                        <div class="alert alert-light border py-2 mb-3" style="font-size:12px;">
                            <i class="fas fa-info-circle text-info"></i> Penginputan keterangan pernyataan customer khusus untuk peran <strong>Marketing, Legal, Admin Visilab, dan CRO</strong>.
                        </div>
                        <?php endif; ?>

                        <div id="listKeteranganModal">
                            <div class="text-center text-muted py-3">Belum ada keterangan pernyataan customer.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var BASE = '<?= base_url('piutang_macet') ?>';
    var CAN_MANAGE = <?= $can_manage ? 'true' : 'false' ?>;
    var CAN_ACC = <?= $can_acc ? 'true' : 'false' ?>;
    var activePiutangId = 0;
    var activeTab = 'aktif';
    var rowsById = {};

    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function fmtRp(n) {
        var num = parseFloat(n || 0);
        return 'Rp ' + num.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    function fmtDate(d) {
        if (!d || d === '0000-00-00') return '-';
        var p = String(d).slice(0, 10).split('-');
        return p.length === 3 ? (p[2] + '-' + p[1] + '-' + p[0]) : d;
    }

    function badgeOverdue(days, statusPiutang) {
        if (statusPiutang === 'LUNAS') return '<span class="badge badge-success"><i class="fas fa-check-circle"></i> Lunas</span>';
        var d = parseInt(days || 0, 10);
        if (d > 90) return '<span class="badge badge-danger">Macet ' + d + ' hari</span>';
        if (d > 30) return '<span class="badge badge-warning">Terlambat ' + d + ' hari</span>';
        if (d > 0)  return '<span class="badge badge-info">Lewat ' + d + ' hari</span>';
        if (d === 0) return '<span class="badge badge-warning">Jatuh tempo hari ini</span>';
        return '<span class="badge badge-secondary">Belum jatuh tempo</span>';
    }

    function badgeStatusPiutang(status) {
        if (status === 'LUNAS') return '<span class="badge badge-success">LUNAS</span>';
        if (status === 'CICIL') return '<span class="badge badge-info">CICIL</span>';
        return '<span class="badge badge-danger">BELUM LUNAS</span>';
    }

    function badgeAcc(status) {
        if (status === 'APPROVED') return '<span class="badge badge-success"><i class="fas fa-check"></i> ACC</span>';
        if (status === 'REJECTED') return '<span class="badge badge-danger"><i class="fas fa-times"></i> Ditolak</span>';
        return '<span class="badge badge-warning"><i class="fas fa-clock"></i> Menunggu ACC</span>';
    }

    function renderBuktiLink(b, compact) {
        var val = String((b && b.file_bukti) || '').trim();
        if (!val) {
            return '<span class="text-muted">Tanpa link</span>';
        }
        var isUrl = /^https?:\/\//i.test(val);
        var href = isUrl ? esc(val) : (BASE + '/file/' + b.id);
        if (compact) {
            return '<a href="' + href + '" target="_blank" rel="noopener noreferrer" class="text-primary font-weight-bold"><i class="fas fa-link"></i> ' + (isUrl ? 'Link Drive' : 'Lihat Bukti') + '</a>';
        }
        return '<a href="' + href + '" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-primary"><i class="fas fa-external-link-alt"></i> ' + (isUrl ? 'Buka Link Drive' : esc(b.file_nama_asli || 'Lihat Bukti')) + '</a>';
    }

    function loadList() {
        $('#tbodyPiutang').html('<tr><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin"></i> Memuat data...</td></tr>');
        $.getJSON(BASE + '/ajax_list', {
            mode: activeTab === 'lunas' ? 'lunas' : $('#fltMode').val(),
            id_customer: $('#fltCustomer').val(),
            search: $('#fltSearch').val()
        }, function(res) {
            if (!res || res.status !== 'success') {
                $('#tbodyPiutang').html('<tr><td colspan="8" class="text-center text-danger py-4">' + esc(res ? res.msg : 'Gagal memuat data') + '</td></tr>');
                return;
            }
            var d = res.data || {};
            var s = d.summary || {};
            $('#kpiMacetCount').text((s.total_macet_count || 0) + ' Invoice');
            $('#kpiMacetNominal').text(fmtRp(s.total_macet_nominal || 0));
            $('#kpiKritisCount').text((s.kritis_90_count || 0) + ' Invoice');
            $('#kpiPendingAcc').text((s.pending_acc_count || 0) + ' Bukti');
            $('#badgeTabAktif').text(s.total_piutang_count || 0);
            $('#badgeTabLunas').text(s.lunas_count || 0);

            var rows = d.rows || [];
            rowsById = {};
            if (!rows.length) {
                $('#tbodyPiutang').html('<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data piutang sesuai filter.</td></tr>');
                return;
            }

            var html = '';
            rows.forEach(function(r, idx) {
                rowsById[r.id] = r;
                var isLunas = (r.status_piutang === 'LUNAS');

                var buktiCell = '<span class="text-muted">Belum ada bukti</span>';
                if (r.bukti_latest) {
                    var b = r.bukti_latest;
                    buktiCell = '<div>' + badgeAcc(b.status_acc) +
                        (r.bukti_total > 1 ? ' <small class="text-muted">(+' + (r.bukti_total - 1) + ')</small>' : '') +
                        '</div><div style="font-size:12px;" class="mt-1">' +
                        renderBuktiLink(b, true) +
                        ' &bull; ' + fmtRp(b.nominal_bayar) +
                        '<div class="text-muted" style="font-size:11px;">oleh ' + esc(b.uploaded_by_name) + ' (' + esc(b.uploaded_by_role) + ')</div>' +
                        '</div>';
                }

                var ketCell = '<span class="text-muted">Belum ada keterangan</span>';
                if (r.keterangan_latest) {
                    var k = r.keterangan_latest;
                    var snip = String(k.pernyataan_customer || '');
                    if (snip.length > 95) snip = snip.slice(0, 95) + '...';
                    ketCell = '<div class="pm-note-snippet">' + esc(snip) + '</div>' +
                        '<div class="text-muted mt-1" style="font-size:11px;">' +
                        '<span class="pm-badge-role">' + esc(k.created_by_role) + '</span> ' + esc(k.created_by_name) +
                        (k.tgl_janji_bayar ? ' &bull; Janji: <strong>' + fmtDate(k.tgl_janji_bayar) + '</strong>' : '') +
                        (r.keterangan_total > 1 ? ' (' + r.keterangan_total + ' log)' : '') +
                        '</div>';
                }

                var sisaCell = '<div class="font-weight-bold ' + (isLunas ? 'text-success' : 'text-danger') + '">' + fmtRp(r.sisa_piutang_idr) + '</div>' +
                    '<div class="text-muted" style="font-size:11px;">Total: ' + fmtRp(r.nominal_piutang) +
                    (parseFloat(r.total_terbayar || 0) > 0 ? '<br>Bayar: ' + fmtRp(r.total_terbayar) : '') + '</div>' +
                    '<div class="mt-1">' + badgeStatusPiutang(r.status_piutang) + '</div>';

                var aksiHtml = '<button type="button" class="btn btn-sm btn-outline-primary btn-open-detail" data-id="' + r.id + '" title="Kelola Bukti & Keterangan"><i class="fas fa-folder-open"></i> Kelola</button>';
                if (!isLunas && parseInt(r.overdue_days || 0, 10) >= 0) {
                    aksiHtml += ' <button type="button" class="btn btn-sm btn-outline-warning btn-notif-cro-row" data-id="' + r.id + '" data-inv="' + esc(r.no_invoice) + '" title="Kirim notif jatuh tempo ke CRO"><i class="fas fa-bell"></i></button>';
                }
                if (CAN_MANAGE) {
                    aksiHtml += ' <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-piutang" data-id="' + r.id + '" title="Edit Piutang"><i class="fas fa-edit"></i></button>';
                    aksiHtml += ' <button type="button" class="btn btn-sm btn-outline-danger btn-delete-piutang" data-id="' + r.id + '" data-inv="' + esc(r.no_invoice) + '" title="Hapus Piutang"><i class="fas fa-trash"></i></button>';
                }

                html += '<tr>' +
                    '<td class="text-center">' + (idx + 1) + '</td>' +
                    '<td><strong>' + esc(r.no_invoice) + '</strong><div class="text-muted" style="font-size:11px;">Tgl: ' + fmtDate(r.tgl_invoice) + (r.no_po ? ' &bull; PO: ' + esc(r.no_po) : '') + '</div>' +
                    (r.catatan ? '<div class="text-muted" style="font-size:11px;">' + esc(r.catatan) + '</div>' : '') + '</td>' +
                    '<td><strong>' + esc(r.nama_customer) + '</strong><div class="text-muted" style="font-size:11px;">Mkt: ' + esc(r.nama_marketing) + '</div></td>' +
                    '<td><div class="font-weight-bold">' + fmtDate(r.jadwal_bayar) + '</div><div>' + badgeOverdue(r.overdue_days, r.status_piutang) + '</div></td>' +
                    '<td class="text-right">' + sisaCell + '</td>' +
                    '<td>' + buktiCell + '</td>' +
                    '<td>' + ketCell + '</td>' +
                    '<td class="text-center text-nowrap">' + aksiHtml + '</td>' +
                    '</tr>';
            });
            $('#tbodyPiutang').html(html);
        }).fail(function() {
            $('#tbodyPiutang').html('<tr><td colspan="8" class="text-center text-danger py-4">Terjadi kesalahan jaringan saat memuat data.</td></tr>');
        });
    }

    function loadDetail(idPiutang, openModal) {
        activePiutangId = idPiutang;
        $.getJSON(BASE + '/ajax_detail/' + idPiutang, function(res) {
            if (!res || res.status !== 'success') {
                Swal.fire('Gagal', res ? res.msg : 'Gagal memuat detail piutang', 'error');
                return;
            }
            var pm = res.data.piutang;
            var bukti = res.data.bukti || [];
            var ket = res.data.keterangan || [];

            $('#mdlTitle').text('Invoice ' + pm.no_invoice);
            $('#mdlSub').text('Tgl Invoice: ' + fmtDate(pm.tgl_invoice) + (pm.no_po ? ' • PO: ' + pm.no_po : '') + ' • Diinput oleh: ' + (pm.created_by_name || '-') + ' (' + (pm.created_by_role || '-') + ')');
            $('#infoCustomer').html('<div>' + esc(pm.nama_customer || '-') + '</div><small class="text-muted">Mkt: ' + esc(pm.nama_marketing || '-') + '</small>');
            $('#infoJadwal').text(fmtDate(pm.jadwal_bayar));
            $('#infoOverdue').html(badgeOverdue(pm.overdue_days, pm.status_piutang));
            $('#infoNominal').html('<div>Tagihan: <strong>' + fmtRp(pm.nominal_piutang) + '</strong></div><div class="text-success">Terbayar: ' + fmtRp(pm.total_terbayar) + '</div>');
            $('#infoSisa').text(fmtRp(pm.sisa_piutang_idr)).toggleClass('text-success', pm.status_piutang === 'LUNAS').toggleClass('text-danger', pm.status_piutang !== 'LUNAS');
            $('#infoStatus').html(badgeStatusPiutang(pm.status_piutang));

            $('#bukti_id_piutang').val(pm.id);
            $('#ket_id_piutang').val(pm.id);
            $('#cntBukti').text(bukti.length);
            $('#cntKet').text(ket.length);

            var bHtml = '';
            if (!bukti.length) {
                bHtml = '<tr><td colspan="' + (CAN_ACC ? 6 : 5) + '" class="text-center text-muted py-3">Belum ada bukti pembayaran.</td></tr>';
            } else {
                bukti.forEach(function(b) {
                    var accInfo = badgeAcc(b.status_acc);
                    if (b.acc_by_name) {
                        accInfo += '<div class="text-muted" style="font-size:11px;">oleh ' + esc(b.acc_by_name) + ' (' + esc(b.acc_at || '') + ')</div>';
                    }
                    if (b.acc_note) {
                        accInfo += '<div style="font-size:11px;color:#475569;">Catatan: ' + esc(b.acc_note) + '</div>';
                    }
                    var aksiCol = '';
                    if (CAN_ACC) {
                        if (b.status_acc === 'PENDING') {
                            aksiCol = '<td class="text-center">' +
                                '<button type="button" class="btn btn-xs btn-success mr-1 btn-acc-bukti" data-id="' + b.id + '" data-action="APPROVED"><i class="fas fa-check"></i> ACC</button>' +
                                '<button type="button" class="btn btn-xs btn-danger btn-acc-bukti" data-id="' + b.id + '" data-action="REJECTED"><i class="fas fa-times"></i> Tolak</button>' +
                                '</td>';
                        } else {
                            aksiCol = '<td class="text-center text-muted" style="font-size:11px;">Selesai</td>';
                        }
                    }
                    bHtml += '<tr>' +
                        '<td>' + fmtDate(b.tgl_bayar) + '</td>' +
                        '<td class="text-right font-weight-bold">' + fmtRp(b.nominal_bayar) + '</td>' +
                        '<td>' + renderBuktiLink(b, false) +
                        (b.keterangan ? '<div class="text-muted mt-1" style="font-size:11px;">' + esc(b.keterangan) + '</div>' : '') + '</td>' +
                        '<td>' + esc(b.uploaded_by_name) + ' <span class="pm-badge-role">' + esc(b.uploaded_by_role) + '</span><div class="text-muted" style="font-size:11px;">' + esc(b.created_at) + '</div></td>' +
                        '<td>' + accInfo + '</td>' +
                        aksiCol +
                        '</tr>';
                });
            }
            $('#tbodyBuktiModal').html(bHtml);

            var kHtml = '';
            if (!ket.length) {
                kHtml = '<div class="text-center text-muted py-3">Belum ada keterangan pernyataan customer.</div>';
            } else {
                ket.forEach(function(k) {
                    kHtml += '<div class="pm-timeline-item">' +
                        '<div class="d-flex justify-content-between align-items-center mb-1">' +
                        '<div><strong>' + esc(k.created_by_name) + '</strong> <span class="pm-badge-role">' + esc(k.created_by_role) + '</span></div>' +
                        '<small class="text-muted">' + esc(k.created_at) + '</small>' +
                        '</div>' +
                        '<div style="white-space:pre-line;font-size:13px;">' + esc(k.pernyataan_customer) + '</div>' +
                        (k.tgl_janji_bayar ? '<div class="mt-1" style="font-size:12px;"><span class="badge badge-info">Janji Bayar: ' + fmtDate(k.tgl_janji_bayar) + '</span></div>' : '') +
                        '</div>';
                });
            }
            $('#listKeteranganModal').html(kHtml);

            if (openModal) {
                $('#modalDetailPiutang').modal('show');
            }
        });
    }

    $('#btnReload').on('click', loadList);
    $('#fltMode, #fltCustomer').on('change', loadList);
    $('#fltSearch').on('keyup', function(e) { if (e.key === 'Enter') loadList(); });
    $('.pm-tab-switch').on('click', function(e) {
        e.preventDefault();
        var tab = $(this).data('tab');
        if (!tab || tab === activeTab) return;
        activeTab = tab;
        $('.pm-tab-switch').removeClass('active');
        $(this).addClass('active');
        $('#wrapFilterMode').toggle(activeTab === 'aktif');
        loadList();
    });

    if (CAN_MANAGE) {
        $('#btnTambahPiutang').on('click', function() {
            $('#formPiutangManual')[0].reset();
            $('#pm_id').val(0);
            $('#mdlFormTitle').text('Tambah Piutang Manual');
            $('#modalFormPiutang').modal('show');
        });

        $(document).on('click', '.btn-edit-piutang', function() {
            var r = rowsById[$(this).data('id')];
            if (!r) return;
            $('#pm_id').val(r.id);
            $('#pm_no_invoice').val(r.no_invoice || '');
            $('#pm_tgl_invoice').val(r.tgl_invoice ? String(r.tgl_invoice).slice(0, 10) : '');
            $('#pm_no_po').val(r.no_po || '');
            $('#pm_id_customer').val(r.id_customer || '');
            $('#pm_id_marketing').val(r.id_marketing || '');
            $('#pm_jadwal_bayar').val(r.jadwal_bayar ? String(r.jadwal_bayar).slice(0, 10) : '');
            $('#pm_nominal_piutang').val(r.nominal_piutang || '');
            $('#pm_catatan').val(r.catatan || '');
            $('#mdlFormTitle').text('Edit Piutang Manual');
            $('#modalFormPiutang').modal('show');
        });

        $('#formPiutangManual').on('submit', function(e) {
            e.preventDefault();
            var btn = $('#btnSavePiutang').prop('disabled', true);
            $.post(BASE + '/ajax_save_piutang', $(this).serialize(), function(res) {
                btn.prop('disabled', false);
                if (res && res.status === 'success') {
                    $('#modalFormPiutang').modal('hide');
                    Swal.fire('Berhasil', res.msg, 'success');
                    loadList();
                } else {
                    Swal.fire('Gagal', res ? res.msg : 'Gagal menyimpan data piutang', 'error');
                }
            }, 'json').fail(function() {
                btn.prop('disabled', false);
                Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
            });
        });

        $(document).on('click', '.btn-delete-piutang', function() {
            var id = $(this).data('id');
            var inv = $(this).data('inv');
            Swal.fire({
                title: 'Hapus Data Piutang?',
                text: 'Piutang invoice ' + inv + ' akan dihapus dari daftar tracking.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                confirmButtonColor: '#ef4444',
                cancelButtonText: 'Batal'
            }).then(function(r) {
                if (!r.isConfirmed && !r.value) return;
                $.post(BASE + '/ajax_delete_piutang', { id: id }, function(res) {
                    if (res && res.status === 'success') {
                        Swal.fire('Terhapus', res.msg, 'success');
                        loadList();
                    } else {
                        Swal.fire('Gagal', res ? res.msg : 'Gagal menghapus piutang', 'error');
                    }
                }, 'json');
            });
        });
    }

    function kirimNotifCro(idPiutang, label) {
        Swal.fire({
            title: 'Kirim Notifikasi ke CRO?',
            text: label,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Kirim Notif',
            confirmButtonColor: '#f59e0b',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed && !r.value) return;
            $.post(BASE + '/ajax_kirim_notif_cro', { id_piutang: idPiutang || 0 }, function(res) {
                if (res && res.status === 'success') {
                    Swal.fire('Terkirim', res.msg, 'success');
                } else {
                    Swal.fire('Gagal', res ? res.msg : 'Gagal mengirim notifikasi ke CRO', 'error');
                }
            }, 'json').fail(function() {
                Swal.fire('Error', 'Terjadi kesalahan jaringan saat mengirim notifikasi.', 'error');
            });
        });
    }

    $('#btnNotifCroAll').on('click', function() {
        kirimNotifCro(0, 'Notifikasi WA & Inbox Office akan dikirim ke seluruh CRO untuk semua piutang yang sudah/sedang jatuh tempo.');
    });

    $(document).on('click', '.btn-notif-cro-row', function() {
        var id = $(this).data('id');
        var inv = $(this).data('inv');
        kirimNotifCro(id, 'Kirim notifikasi jatuh tempo invoice ' + inv + ' ke CRO (WA & Inbox Office)?');
    });

    $(document).on('click', '.btn-open-detail', function() {
        loadDetail($(this).data('id'), true);
    });

    $('#formUploadBukti').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSubmitBukti').prop('disabled', true);
        $.post(BASE + '/ajax_upload_bukti', $(this).serialize(), function(res) {
            btn.prop('disabled', false);
            if (res && res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                $('#formUploadBukti')[0].reset();
                $('#bukti_id_piutang').val(activePiutangId);
                $('#bukti_tgl').val('<?= date('Y-m-d') ?>');
                loadDetail(activePiutangId, false);
                loadList();
            } else {
                Swal.fire('Gagal', res ? res.msg : 'Gagal menyimpan bukti', 'error');
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false);
            Swal.fire('Error', 'Terjadi kesalahan jaringan saat menyimpan bukti.', 'error');
        });
    });

    $(document).on('click', '.btn-acc-bukti', function() {
        var id = $(this).data('id');
        var action = $(this).data('action');
        var isApprove = (action === 'APPROVED');
        Swal.fire({
            title: isApprove ? 'ACC Bukti Pembayaran?' : 'Tolak Bukti Pembayaran?',
            input: 'text',
            inputLabel: isApprove ? 'Catatan Accounting/Finance (opsional)' : 'Alasan Penolakan (wajib)',
            inputPlaceholder: isApprove ? 'Contoh: Dana sudah masuk rekening BCA' : 'Contoh: Nominal tidak sesuai mutasi',
            icon: isApprove ? 'question' : 'warning',
            showCancelButton: true,
            confirmButtonText: isApprove ? 'Ya, ACC' : 'Ya, Tolak',
            confirmButtonColor: isApprove ? '#10b981' : '#ef4444',
            cancelButtonText: 'Batal',
            preConfirm: function(val) {
                if (!isApprove && (!val || !val.trim())) {
                    Swal.showValidationMessage('Alasan penolakan wajib diisi.');
                }
                return val || '';
            }
        }).then(function(r) {
            if (!r.isConfirmed && r.value === undefined) return;
            $.post(BASE + '/ajax_acc_bukti', { id: id, action: action, acc_note: r.value || '' }, function(res) {
                if (res && res.status === 'success') {
                    Swal.fire('Berhasil', res.msg, 'success');
                    loadDetail(activePiutangId, false);
                    loadList();
                } else {
                    Swal.fire('Gagal', res ? res.msg : 'Proses ACC gagal', 'error');
                }
            }, 'json');
        });
    });

    $('#formAddKeterangan').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSubmitKet').prop('disabled', true);
        $.post(BASE + '/ajax_add_keterangan', $(this).serialize(), function(res) {
            btn.prop('disabled', false);
            if (res && res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                $('#ket_pernyataan').val('');
                $('#ket_janji').val('');
                loadDetail(activePiutangId, false);
                loadList();
            } else {
                Swal.fire('Gagal', res ? res.msg : 'Gagal menyimpan keterangan', 'error');
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false);
            Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
        });
    });

    loadList();
});
</script>
