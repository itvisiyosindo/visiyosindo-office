<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css">
<style>
    .ji-badge-legend span { display:inline-block; margin-right:10px; font-size:12px; }
    .ji-dot { display:inline-block; width:10px; height:10px; border-radius:50%; margin-right:4px; }
    .ji-rec-table th, .ji-rec-table td { font-size:12px; vertical-align:middle !important; padding:6px 8px !important; }
    .ji-step-box { border:1px solid #e5e7eb; border-radius:6px; padding:12px; margin-bottom:12px; background:#fafafa; }
    .ji-step-box h6 { font-weight:700; margin-bottom:8px; }
</style>

<section class="card">
    <header class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h2 class="card-title mb-0"><i class="fas fa-calendar-check mr-2"></i>Jadwal Instalasi Unit</h2>
            <small class="text-muted">Penjadwalan PO Mesin / PO Ukes &amp; Upar / PO Kalibrasi — Pengajuan maksimal H-3</small>
        </div>
        <div class="mt-2 mt-md-0">
            <?php if ($roles['is_visilab_cro'] || $roles['is_teknisi']): ?>
                <button type="button" class="btn btn-primary btn-sm" id="btnTambahJadwal">
                    <i class="fas fa-plus mr-1"></i> Input PO / Jadwal Baru
                </button>
            <?php endif; ?>
        </div>
    </header>

    <div class="card-body">
        <ul class="nav nav-tabs mb-3" id="jiTabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-toggle="tab" href="#tabKalender" role="tab">
                    <i class="fas fa-calendar-alt mr-1"></i> Kalender Jadwal
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-toggle="tab" href="#tabDaftar" role="tab" id="linkTabDaftar">
                    <i class="fas fa-list mr-1"></i> Daftar &amp; Proses
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-toggle="tab" href="#tabRekap" role="tab" id="linkTabRekap">
                    <i class="fas fa-file-excel mr-1"></i> Rekap Bulanan
                </a>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: KALENDER -->
            <div class="tab-pane fade show active" id="tabKalender" role="tabpanel">
                <div class="ji-badge-legend mb-2">
                    <span><i class="ji-dot" style="background:#ffc107"></i>Rencana</span>
                    <span><i class="ji-dot" style="background:#007bff"></i>Terkunci (Verified)</span>
                    <span><i class="ji-dot" style="background:#28a745"></i>Selesai</span>
                    <span><i class="ji-dot" style="background:#6f42c1"></i>Jadwal Visilab Lain (Slot Terpakai)</span>
                    <span class="text-muted ml-2"><i class="fas fa-info-circle"></i> Klik tanggal kosong (min. <?= date('d/m/Y', strtotime($min_date_h3)) ?>) untuk menjadwalkan.</span>
                </div>
                <div id="jiCalendar"></div>
            </div>

            <!-- TAB 2: DAFTAR & PROSES -->
            <div class="tab-pane fade" id="tabDaftar" role="tabpanel">
                <div class="form-row mb-3">
                    <div class="col-md-3 mb-2">
                        <select id="filterStatus" class="form-control form-control-sm">
                            <option value="">-- Semua Status --</option>
                            <option value="draft">Draft</option>
                            <option value="rencana">Rencana</option>
                            <option value="terkunci">Terkunci</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <select id="filterTeknisi" class="form-control form-control-sm">
                            <option value="">-- Semua Teknisi --</option>
                            <?php foreach ($teknisi_list as $t): ?>
                                <option value="<?= (int) $t->pengguna_id ?>"><?= htmlspecialchars($t->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <button type="button" class="btn btn-sm btn-secondary" id="btnFilterDaftar">Filter</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-sm" id="tblDaftar">
                        <thead class="thead-light">
                            <tr>
                                <th>Kode &amp; PO</th>
                                <th>Customer &amp; Lokasi</th>
                                <th>Unit</th>
                                <th>Tanggal &amp; Teknisi</th>
                                <th>Status</th>
                                <th>GA / Accounting</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: REKAP BULANAN -->
            <div class="tab-pane fade" id="tabRekap" role="tabpanel">
                <div class="form-row align-items-end mb-3">
                    <div class="col-md-2 mb-2">
                        <label class="small mb-1">Bulan</label>
                        <select id="rekapMonth" class="form-control form-control-sm">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= $m == (int) date('m') ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="small mb-1">Tahun</label>
                        <select id="rekapYear" class="form-control form-control-sm">
                            <?php for ($y = (int) date('Y') - 1; $y <= (int) date('Y') + 1; $y++): ?>
                                <option value="<?= $y ?>" <?= $y == (int) date('Y') ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="small mb-1">Teknisi</label>
                        <select id="rekapTeknisi" class="form-control form-control-sm">
                            <option value="">-- Semua Teknisi --</option>
                            <?php foreach ($teknisi_list as $t): ?>
                                <option value="<?= (int) $t->pengguna_id ?>"><?= htmlspecialchars($t->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5 mb-2">
                        <button type="button" class="btn btn-sm btn-primary" id="btnLoadRekap"><i class="fas fa-search mr-1"></i> Tampilkan</button>
                        <button type="button" class="btn btn-sm btn-success" id="btnExportRekap"><i class="fas fa-file-excel mr-1"></i> Export Excel</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="tblRekap">
                        <thead class="thead-light">
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Teknisi</th>
                                <th>Nama Customer</th>
                                <th>Alamat Customer</th>
                                <th>Unit Instalasi</th>
                                <th>Status</th>
                                <th>Dokumentasi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- MODAL INPUT / EDIT JADWAL -->
<div class="modal fade" id="modalFormJadwal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formJadwal" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalFormTitle">Input Jadwal Instalasi Unit</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="f_id">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Jenis PO *</label>
                        <select name="jenis_po" id="f_jenis_po" class="form-control form-control-sm" required>
                            <option value="PO Mesin">PO Mesin</option>
                            <option value="PO Ukes & Upar">PO Ukes &amp; Upar</option>
                            <option value="PO Kalibrasi">PO Kalibrasi</option>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>No. PO</label>
                        <input type="text" name="no_po" id="f_no_po" class="form-control form-control-sm" placeholder="Opsional">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Unit yang Diinstalasi *</label>
                        <input type="text" name="unit_instalasi" id="f_unit_instalasi" class="form-control form-control-sm" required placeholder="Nama / tipe unit">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Pilih Customer (Master)</label>
                        <select name="id_pelanggan" id="f_id_pelanggan" class="form-control form-control-sm">
                            <option value="">-- Pilih atau ketik manual di kanan --</option>
                            <?php foreach ($pelanggan_list as $p): ?>
                                <option value="<?= (int) $p->id_pelanggan ?>"
                                    data-nama="<?= htmlspecialchars($p->identitas_pelanggan) ?>"
                                    data-alamat="<?= htmlspecialchars((string) $p->alamat) ?>"
                                    data-kota="<?= htmlspecialchars((string) $p->kota) ?>"
                                    data-provinsi="<?= htmlspecialchars((string) $p->provinsi) ?>">
                                    <?= htmlspecialchars($p->identitas_pelanggan) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Nama Customer *</label>
                        <input type="text" name="nama_customer" id="f_nama_customer" class="form-control form-control-sm" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Kota Tujuan</label>
                        <input type="text" name="kota" id="f_kota" class="form-control form-control-sm" placeholder="Contoh: Yogyakarta">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Provinsi</label>
                        <input type="text" name="provinsi" id="f_provinsi" class="form-control form-control-sm" placeholder="Contoh: DI Yogyakarta">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Alamat Lengkap</label>
                        <input type="text" name="alamat_customer" id="f_alamat_customer" class="form-control form-control-sm">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Tanggal Mulai <small class="text-danger">(Min H-3)</small></label>
                        <input type="date" name="tanggal_mulai" id="f_tanggal_mulai" class="form-control form-control-sm" min="<?= $min_date_h3 ?>">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" id="f_tanggal_selesai" class="form-control form-control-sm" min="<?= $min_date_h3 ?>">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Teknisi</label>
                        <select name="teknisi_id" id="f_teknisi_id" class="form-control form-control-sm">
                            <option value="">-- Pilih Teknisi --</option>
                            <?php foreach ($teknisi_list as $t): ?>
                                <option value="<?= (int) $t->pengguna_id ?>"><?= htmlspecialchars($t->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <input type="hidden" name="estimasi_biaya" id="f_estimasi_biaya">

                <!-- PANEL REKOMENDASI TEKNISI (EFISIENSI BIAYA & WAKTU) -->
                <div class="ji-step-box">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="mb-0"><i class="fas fa-route text-primary mr-1"></i> Rekomendasi Teknisi (Efisiensi Dana &amp; Waktu)</h6>
                        <button type="button" class="btn btn-xs btn-outline-primary" id="btnRefreshRec">Hitung Ulang</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0 ji-rec-table" id="tblRekomendasi">
                            <thead class="thead-light">
                                <tr>
                                    <th>Teknisi</th>
                                    <th>Posisi Terakhir</th>
                                    <th>Jarak &amp; Moda</th>
                                    <th>Est. Biaya</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="6" class="text-center text-muted">Isi Kota Tujuan &amp; Tanggal untuk melihat rekomendasi teknisi paling efisien.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label>Catatan</label>
                    <textarea name="catatan" id="f_catatan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DETAIL & WORKFLOW -->
<div class="modal fade" id="modalDetail" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="d_title">Detail Jadwal Instalasi</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="detailBody">
                <div class="text-center py-4 text-muted">Memuat...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script>
(function() {
    var BASE = '<?= rtrim(base_url(), '/') ?>/';
    var FORM_URL = <?= json_encode($form_customer_url) ?>;
    var MIN_H3 = <?= json_encode($min_date_h3) ?>;
    var ROLES = <?= json_encode([
        'is_admin' => $roles['is_admin'],
        'is_visilab_cro' => $roles['is_visilab_cro'],
        'is_teknisi' => $roles['is_teknisi'],
        'is_ga' => $roles['is_ga'],
        'is_accounting' => $roles['is_accounting'],
    ]) ?>;

    var calendar = null;
    var currentDetail = null;

    function fmtRp(n) {
        if (!n) return '-';
        return 'Rp ' + Number(n).toLocaleString('id-ID');
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function(m) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
        });
    }

    function statusBadge(st) {
        var map = { draft:'secondary', rencana:'warning', terkunci:'primary', selesai:'success', batal:'danger' };
        return '<span class="badge badge-' + (map[st] || 'secondary') + '">' + esc((st || '').toUpperCase()) + '</span>';
    }

    function initCalendar() {
        var el = document.getElementById('jiCalendar');
        if (!el || typeof FullCalendar === 'undefined') return;
        calendar = new FullCalendar.Calendar(el, {
            initialView: 'dayGridMonth',
            locale: 'id',
            height: 600,
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listMonth' },
            events: function(info, successCb, failureCb) {
                var year = info.start.getFullYear();
                $.getJSON(BASE + 'jadwal_instalasi/get_events?year=' + year, successCb).fail(failureCb);
            },
            dateClick: function(info) {
                if (!ROLES.is_visilab_cro && !ROLES.is_teknisi) return;
                if (info.dateStr < MIN_H3) {
                    alert('Pengajuan jadwal instalasi maksimal H-3 hari (minimal tanggal ' + MIN_H3 + ').');
                    return;
                }
                openFormModal({ tanggal_mulai: info.dateStr, tanggal_selesai: info.dateStr });
            },
            eventClick: function(info) {
                var props = info.event.extendedProps || {};
                if (props.source === 'instalasi' && props.record_id) {
                    openDetailModal(props.record_id);
                } else {
                    alert('Slot terpakai dari Kalender Visilab: ' + info.event.title);
                }
            }
        });
        calendar.render();
    }

    function openFormModal(prefill) {
        prefill = prefill || {};
        $('#formJadwal')[0].reset();
        $('#f_id').val(prefill.id || '');
        $('#modalFormTitle').text(prefill.id ? 'Ubah Jadwal Instalasi (' + (prefill.kode_jadwal || '') + ')' : 'Input Jadwal Instalasi Unit');
        if (prefill.jenis_po) $('#f_jenis_po').val(prefill.jenis_po);
        if (prefill.no_po) $('#f_no_po').val(prefill.no_po);
        if (prefill.id_pelanggan) $('#f_id_pelanggan').val(prefill.id_pelanggan);
        if (prefill.nama_customer) $('#f_nama_customer').val(prefill.nama_customer);
        if (prefill.alamat_customer) $('#f_alamat_customer').val(prefill.alamat_customer);
        if (prefill.kota) $('#f_kota').val(prefill.kota);
        if (prefill.provinsi) $('#f_provinsi').val(prefill.provinsi);
        if (prefill.unit_instalasi) $('#f_unit_instalasi').val(prefill.unit_instalasi);
        if (prefill.tanggal_mulai) $('#f_tanggal_mulai').val(prefill.tanggal_mulai);
        if (prefill.tanggal_selesai) $('#f_tanggal_selesai').val(prefill.tanggal_selesai);
        if (prefill.teknisi_id) $('#f_teknisi_id').val(prefill.teknisi_id);
        if (prefill.estimasi_biaya) $('#f_estimasi_biaya').val(prefill.estimasi_biaya);
        if (prefill.catatan) $('#f_catatan').val(prefill.catatan);

        // Jika sudah terkunci & diedit oleh teknisi, hilangkan batas min H-3 agar teknisi fleksibel reschedule
        if (prefill.is_locked == 1) {
            $('#f_tanggal_mulai, #f_tanggal_selesai').removeAttr('min');
        } else {
            $('#f_tanggal_mulai, #f_tanggal_selesai').attr('min', MIN_H3);
        }

        $('#modalFormJadwal').modal('show');
        loadRecommendations();
    }

    function loadRecommendations() {
        var kota = $('#f_kota').val();
        var prov = $('#f_provinsi').val();
        var tgl1 = $('#f_tanggal_mulai').val();
        var tgl2 = $('#f_tanggal_selesai').val() || tgl1;
        var excludeId = $('#f_id').val();
        if (!kota && !prov && !tgl1) return;

        $('#tblRekomendasi tbody').html('<tr><td colspan="6" class="text-center text-muted">Menghitung rekomendasi...</td></tr>');
        $.getJSON(BASE + 'jadwal_instalasi/recommend_teknisi', {
            kota: kota, provinsi: prov, tanggal_mulai: tgl1, tanggal_selesai: tgl2, exclude_id: excludeId
        }, function(res) {
            if (!res.status || !res.data || !res.data.length) {
                $('#tblRekomendasi tbody').html('<tr><td colspan="6" class="text-center text-muted">Belum ada data teknisi aktif.</td></tr>');
                return;
            }
            var html = '';
            res.data.forEach(function(r) {
                var badge = r.is_recommended ? ' <span class="badge badge-success">Paling Efisien</span>' : '';
                var st = r.tersedia
                    ? '<span class="badge badge-success">Tersedia</span>'
                    : '<span class="badge badge-danger" title="' + esc(r.conflict_info) + '">Bentrok</span>';
                var btn = r.tersedia
                    ? '<button type="button" class="btn btn-xs btn-primary btnPickTeknisi" data-id="' + r.teknisi_id + '" data-biaya="' + r.estimasi_biaya + '">Pilih</button>'
                    : '-';
                html += '<tr class="' + (r.is_recommended ? 'table-success' : '') + '">'
                    + '<td><strong>' + esc(r.nama) + '</strong>' + badge + '</td>'
                    + '<td>' + esc(r.lokasi_terakhir) + '<br><small class="text-muted">' + esc(r.lokasi_sumber) + '</small></td>'
                    + '<td>~' + r.jarak_km + ' km<br><small>' + esc(r.moda) + ' (~' + r.jam_tempuh + ' jam)</small></td>'
                    + '<td><strong>' + fmtRp(r.estimasi_biaya) + '</strong></td>'
                    + '<td>' + st + '</td>'
                    + '<td>' + btn + '</td>'
                    + '</tr>';
            });
            $('#tblRekomendasi tbody').html(html);
        });
    }

    function openDetailModal(id) {
        $('#modalDetail').modal('show');
        $('#detailBody').html('<div class="text-center py-4 text-muted">Memuat detail...</div>');
        $.getJSON(BASE + 'jadwal_instalasi/detail/' + id, function(res) {
            if (!res.status) {
                $('#detailBody').html('<div class="alert alert-danger">' + esc(res.message) + '</div>');
                return;
            }
            var d = res.data;
            currentDetail = d;
            $('#d_title').text(d.kode_jadwal + ' — ' + d.nama_customer);

            var canEdit = (d.is_locked == 1) ? (ROLES.is_teknisi || ROLES.is_admin) : (ROLES.is_visilab_cro || ROLES.is_teknisi);
            var h = '<div class="d-flex justify-content-between align-items-center mb-3">'
                + '<div>' + statusBadge(d.status)
                + (d.is_locked == 1 ? ' <span class="badge badge-dark"><i class="fas fa-lock mr-1"></i>TERKUNCI (Hanya Teknisi bisa ubah)</span>' : '')
                + '</div>'
                + (canEdit ? '<button type="button" class="btn btn-xs btn-outline-primary" id="btnEditFromDetail"><i class="fas fa-edit mr-1"></i>Ubah Jadwal</button>' : '')
                + '</div>';

            h += '<table class="table table-sm table-bordered mb-3">'
                + '<tr><th width="25%">Jenis / No PO</th><td>' + esc(d.jenis_po) + ' / ' + esc(d.no_po || '-') + '</td></tr>'
                + '<tr><th>Customer &amp; Alamat</th><td><strong>' + esc(d.nama_customer) + '</strong><br>' + esc(d.alamat_customer || '-') + ' (' + esc(d.kota || '-') + ', ' + esc(d.provinsi || '-') + ')</td></tr>'
                + '<tr><th>Unit Instalasi</th><td>' + esc(d.unit_instalasi) + '</td></tr>'
                + '<tr><th>Tanggal &amp; Teknisi</th><td>' + esc(d.tanggal_mulai || 'Belum dijadwalkan') + (d.tanggal_selesai && d.tanggal_selesai !== d.tanggal_mulai ? ' s/d ' + esc(d.tanggal_selesai) : '') + ' — <strong>' + esc(d.teknisi_nama || 'Belum dipilih') + '</strong></td></tr>'
                + '<tr><th>Estimasi Biaya</th><td>' + fmtRp(d.estimasi_biaya) + '</td></tr>'
                + '</table>';

            // 1. Form Customer
            h += '<div class="ji-step-box"><h6>1. Form Kelayakan Customer</h6>'
                + '<div class="d-flex flex-wrap align-items-center">'
                + '<button type="button" class="btn btn-xs btn-outline-info mr-2" id="btnCopyForm"><i class="fas fa-copy mr-1"></i>Salin Link Google Form</button>'
                + '<a href="' + FORM_URL + '" target="_blank" class="btn btn-xs btn-outline-secondary mr-2">Buka Form</a>'
                + '<small class="text-muted">' + (d.form_customer_sent_at ? 'Dikirim: ' + esc(d.form_customer_sent_at) : 'Belum ditandai terkirim') + '</small>'
                + '</div></div>';

            // 2. Verifikasi Ganda (Visilab + Teknisi)
            h += '<div class="ji-step-box"><h6>2. Verifikasi Kelayakan (Visilab &amp; Teknisi)</h6><div class="row">'
                + '<div class="col-md-6">Admin Visilab: ' + (d.verif_visilab_at ? '<span class="text-success font-weight-bold">Terverifikasi</span> (' + esc(d.verif_visilab_nama || '') + ')' : '<span class="text-warning">Belum</span>')
                + (!d.verif_visilab_at && ROLES.is_visilab_cro ? ' <button type="button" class="btn btn-xs btn-success ml-2 btnVerify" data-side="visilab">Verifikasi Visilab</button>' : '')
                + '</div>'
                + '<div class="col-md-6">Teknisi: ' + (d.verif_teknisi_at ? '<span class="text-success font-weight-bold">Terverifikasi</span> (' + esc(d.verif_teknisi_nama || '') + ')' : '<span class="text-warning">Belum</span>')
                + (!d.verif_teknisi_at && (ROLES.is_teknisi || ROLES.is_admin) ? ' <button type="button" class="btn btn-xs btn-success ml-2 btnVerify" data-side="teknisi">Verifikasi Teknisi</button>' : '')
                + '</div></div></div>';

            // 3. GA (Surat Dinas & Opsi Pesawat) + Accounting (Akomodasi)
            if (d.is_locked == 1) {
                h += '<div class="ji-step-box"><h6>3. Pengajuan Surat Dinas (GA) &amp; Opsi Pesawat</h6>'
                    + '<p class="small mb-2">Status Surat Dinas: <strong>' + esc(d.surat_dinas_status.toUpperCase()) + '</strong>'
                    + (d.surat_dinas_nomor ? ' | No: ' + esc(d.surat_dinas_nomor) : '')
                    + (d.perlu_pesawat == 1 ? ' | <span class="badge badge-info">Perlu Pesawat</span> ' + esc(d.opsi_jadwal_pesawat || '') : '') + '</p>';
                if (d.surat_dinas_status === 'belum') {
                    h += '<form id="formSuratDinas" class="form-row align-items-end">'
                        + '<div class="col-md-3"><div class="form-check"><input type="checkbox" class="form-check-input" id="sd_pesawat" name="perlu_pesawat" value="1"><label class="form-check-label small" for="sd_pesawat">Perlu Pesawat</label></div></div>'
                        + '<div class="col-md-6"><input type="text" name="opsi_jadwal_pesawat" class="form-control form-control-sm" placeholder="Opsi jadwal pesawat (maskapai/jam)"></div>'
                        + '<div class="col-md-3"><button type="submit" class="btn btn-xs btn-primary btn-block">Ajukan ke GA</button></div>'
                        + '</form>';
                } else if (ROLES.is_ga) {
                    h += '<form id="formUpdateGA" class="form-row align-items-end">'
                        + '<div class="col-md-4"><select name="surat_dinas_status" class="form-control form-control-sm">'
                        + '<option value="diajukan"' + (d.surat_dinas_status==='diajukan'?' selected':'') + '>Diajukan</option>'
                        + '<option value="diproses"' + (d.surat_dinas_status==='diproses'?' selected':'') + '>Diproses</option>'
                        + '<option value="selesai"' + (d.surat_dinas_status==='selesai'?' selected':'') + '>Selesai</option></select></div>'
                        + '<div class="col-md-5"><input type="text" name="surat_dinas_nomor" class="form-control form-control-sm" value="' + esc(d.surat_dinas_nomor || '') + '" placeholder="Nomor Surat Dinas"></div>'
                        + '<div class="col-md-3"><button type="submit" class="btn btn-xs btn-success btn-block">Update GA</button></div></form>';
                }
                h += '</div>';

                h += '<div class="ji-step-box"><h6>4. Akomodasi &amp; Verifikasi Pembiayaan (Accounting)</h6>'
                    + '<p class="small mb-2">Status: <strong>' + esc(d.akomodasi_status.toUpperCase()) + '</strong> | Estimasi: ' + fmtRp(d.estimasi_biaya)
                    + (d.akomodasi_catatan ? '<br>Catatan: ' + esc(d.akomodasi_catatan) : '') + '</p>';
                if (ROLES.is_accounting) {
                    h += '<form id="formUpdateAcc" class="form-row align-items-end">'
                        + '<div class="col-md-3"><select name="akomodasi_status" class="form-control form-control-sm">'
                        + '<option value="menunggu"' + (d.akomodasi_status==='menunggu'?' selected':'') + '>Menunggu</option>'
                        + '<option value="diproses"' + (d.akomodasi_status==='diproses'?' selected':'') + '>Diproses</option>'
                        + '<option value="disetujui"' + (d.akomodasi_status==='disetujui'?' selected':'') + '>Disetujui</option></select></div>'
                        + '<div class="col-md-3"><input type="number" name="estimasi_biaya" class="form-control form-control-sm" value="' + esc(d.estimasi_biaya || '') + '" placeholder="Biaya (Rp)"></div>'
                        + '<div class="col-md-4"><input type="text" name="akomodasi_catatan" class="form-control form-control-sm" value="' + esc(d.akomodasi_catatan || '') + '" placeholder="Catatan akomodasi/tiket"></div>'
                        + '<div class="col-md-2"><button type="submit" class="btn btn-xs btn-success btn-block">Simpan</button></div></form>';
                }
                h += '</div>';
            }

            // 5. Dokumentasi
            h += '<div class="ji-step-box mb-0"><h6>5. Dokumentasi Instalasi</h6>'
                + (d.dokumentasi ? '<p class="small mb-2"><a href="' + BASE + esc(d.dokumentasi) + '" target="_blank" class="btn btn-xs btn-outline-success"><i class="fas fa-file mr-1"></i>Lihat Dokumentasi</a></p>' : '<p class="small text-muted mb-2">Belum ada dokumentasi.</p>')
                + '<form id="formDokumentasi" enctype="multipart/form-data" class="form-row align-items-center">'
                + '<div class="col-md-6"><input type="file" name="dokumentasi" class="form-control-file form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required></div>'
                + '<div class="col-md-3"><div class="form-check"><input type="checkbox" class="form-check-input" id="chkSelesai" name="tandai_selesai" value="1" checked><label class="form-check-label small" for="chkSelesai">Tandai Selesai</label></div></div>'
                + '<div class="col-md-3"><button type="submit" class="btn btn-xs btn-primary btn-block">Upload</button></div>'
                + '</form></div>';

            $('#detailBody').html(h);
        });
    }

    function loadDaftar() {
        $.getJSON(BASE + 'jadwal_instalasi/list_json', {
            status: $('#filterStatus').val(),
            teknisi_id: $('#filterTeknisi').val()
        }, function(res) {
            var html = '';
            (res.data || []).forEach(function(r) {
                html += '<tr>'
                    + '<td><strong>' + esc(r.kode_jadwal) + '</strong><br><small>' + esc(r.jenis_po) + (r.no_po ? ' (' + esc(r.no_po) + ')' : '') + '</small></td>'
                    + '<td>' + esc(r.nama_customer) + '<br><small class="text-muted">' + esc(r.kota || '-') + '</small></td>'
                    + '<td>' + esc(r.unit_instalasi) + '</td>'
                    + '<td>' + esc(r.tanggal_mulai || '-') + '<br><small>' + esc(r.teknisi_nama || '-') + '</small></td>'
                    + '<td>' + statusBadge(r.status) + (r.is_locked == 1 ? ' <i class="fas fa-lock text-dark" title="Terkunci"></i>' : '') + '</td>'
                    + '<td><small>GA: ' + esc(r.surat_dinas_status) + '<br>Acc: ' + esc(r.akomodasi_status) + '</small></td>'
                    + '<td><button type="button" class="btn btn-xs btn-info btnDetail" data-id="' + r.id + '">Detail</button></td>'
                    + '</tr>';
            });
            $('#tblDaftar tbody').html(html || '<tr><td colspan="7" class="text-center text-muted">Belum ada data.</td></tr>');
        });
    }

    function loadRekap() {
        $.getJSON(BASE + 'jadwal_instalasi/list_json', {
            month: $('#rekapMonth').val(),
            year: $('#rekapYear').val(),
            teknisi_id: $('#rekapTeknisi').val()
        }, function(res) {
            var html = '';
            (res.data || []).forEach(function(r, i) {
                var dok = r.dokumentasi ? '<a href="' + BASE + esc(r.dokumentasi) + '" target="_blank">Lihat</a>' : '<span class="text-muted">-</span>';
                html += '<tr>'
                    + '<td>' + (i + 1) + '</td>'
                    + '<td>' + esc(r.tanggal_mulai || '-') + '</td>'
                    + '<td>' + esc(r.teknisi_nama || '-') + '</td>'
                    + '<td>' + esc(r.nama_customer) + '</td>'
                    + '<td>' + esc(r.alamat_customer || '-') + '</td>'
                    + '<td>' + esc(r.unit_instalasi) + '</td>'
                    + '<td>' + statusBadge(r.status) + '</td>'
                    + '<td>' + dok + '</td>'
                    + '</tr>';
            });
            $('#tblRekap tbody').html(html || '<tr><td colspan="8" class="text-center text-muted">Tidak ada data pada bulan ini.</td></tr>');
        });
    }

    function refreshAll() {
        if (calendar) calendar.refetchEvents();
        loadDaftar();
        loadRekap();
    }

    $(function() {
        initCalendar();

        $('#btnTambahJadwal').on('click', function() { openFormModal({}); });
        $('#linkTabDaftar').on('shown.bs.tab', loadDaftar);
        $('#linkTabRekap').on('shown.bs.tab', loadRekap);
        $('#btnFilterDaftar').on('click', loadDaftar);
        $('#btnLoadRekap').on('click', loadRekap);
        $('#btnExportRekap').on('click', function() {
            window.location.href = BASE + 'jadwal_instalasi/export_rekap?month=' + $('#rekapMonth').val()
                + '&year=' + $('#rekapYear').val() + '&teknisi_id=' + $('#rekapTeknisi').val();
        });

        $('#f_id_pelanggan').on('change', function() {
            var opt = $(this).find(':selected');
            if (opt.val()) {
                $('#f_nama_customer').val(opt.data('nama') || '');
                $('#f_alamat_customer').val(opt.data('alamat') || '');
                $('#f_kota').val(opt.data('kota') || '');
                $('#f_provinsi').val(opt.data('provinsi') || '');
                loadRecommendations();
            }
        });

        $('#f_kota, #f_provinsi, #f_tanggal_mulai, #f_tanggal_selesai').on('change', loadRecommendations);
        $('#btnRefreshRec').on('click', loadRecommendations);

        $(document).on('click', '.btnPickTeknisi', function() {
            $('#f_teknisi_id').val($(this).data('id'));
            $('#f_estimasi_biaya').val($(this).data('biaya'));
        });

        $('#formJadwal').on('submit', function(e) {
            e.preventDefault();
            $.post(BASE + 'jadwal_instalasi/save', $(this).serialize(), function(res) {
                alert(res.message);
                if (res.status) {
                    $('#modalFormJadwal').modal('hide');
                    refreshAll();
                }
            }, 'json').fail(function(xhr) {
                var r = xhr.responseJSON;
                alert(r && r.message ? r.message : 'Gagal menyimpan jadwal.');
            });
        });

        $(document).on('click', '.btnDetail', function() { openDetailModal($(this).data('id')); });
        $(document).on('click', '#btnEditFromDetail', function() {
            if (!currentDetail) return;
            $('#modalDetail').modal('hide');
            openFormModal(currentDetail);
        });

        $(document).on('click', '#btnCopyForm', function() {
            if (navigator.clipboard) navigator.clipboard.writeText(FORM_URL);
            $.post(BASE + 'jadwal_instalasi/mark_form_sent/' + currentDetail.id, {}, function() {
                alert('Link Google Form disalin ke clipboard:\n' + FORM_URL);
                openDetailModal(currentDetail.id);
            }, 'json');
        });

        $(document).on('click', '.btnVerify', function() {
            var side = $(this).data('side');
            if (!confirm('Yakin verifikasi kelayakan instalasi ini?')) return;
            $.post(BASE + 'jadwal_instalasi/verify/' + currentDetail.id, { side: side }, function(res) {
                alert(res.message);
                if (res.status) {
                    openDetailModal(currentDetail.id);
                    refreshAll();
                }
            }, 'json').fail(function(xhr) {
                var r = xhr.responseJSON;
                alert(r && r.message ? r.message : 'Gagal verifikasi.');
            });
        });

        $(document).on('submit', '#formSuratDinas', function(e) {
            e.preventDefault();
            $.post(BASE + 'jadwal_instalasi/ajukan_surat_dinas/' + currentDetail.id, $(this).serialize(), function(res) {
                alert(res.message);
                openDetailModal(currentDetail.id);
                refreshAll();
            }, 'json');
        });

        $(document).on('submit', '#formUpdateGA', function(e) {
            e.preventDefault();
            $.post(BASE + 'jadwal_instalasi/update_ga/' + currentDetail.id, $(this).serialize(), function(res) {
                alert(res.message);
                openDetailModal(currentDetail.id);
                refreshAll();
            }, 'json');
        });

        $(document).on('submit', '#formUpdateAcc', function(e) {
            e.preventDefault();
            $.post(BASE + 'jadwal_instalasi/update_accounting/' + currentDetail.id, $(this).serialize(), function(res) {
                alert(res.message);
                openDetailModal(currentDetail.id);
                refreshAll();
            }, 'json');
        });

        $(document).on('submit', '#formDokumentasi', function(e) {
            e.preventDefault();
            var fd = new FormData(this);
            $.ajax({
                url: BASE + 'jadwal_instalasi/upload_dokumentasi/' + currentDetail.id,
                type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json',
                success: function(res) {
                    alert(res.message);
                    openDetailModal(currentDetail.id);
                    refreshAll();
                },
                error: function(xhr) {
                    var r = xhr.responseJSON;
                    alert(r && r.message ? r.message : 'Gagal mengunggah dokumentasi.');
                }
            });
        });
    });
})();
</script>
