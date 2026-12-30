<?php
$mkt_hero_icon  = 'fas fa-chalkboard-teacher';
$mkt_hero_badge = 'Presentasi & Demo Unit';
include APPPATH . 'views/pages/marketing_v2/_ui_theme.php';

$statusLabels = [
    'menunggu_approval'   => ['label' => '1. Menunggu Approval',   'cls' => 'badge-warning'],
    'persiapan_warehouse' => ['label' => '2. Persiapan Warehouse', 'cls' => 'badge-info'],
    'siap_serah_terima'   => ['label' => '3. Siap Serah Terima',   'cls' => 'badge-primary'],
    'sedang_demo'         => ['label' => '4. Sedang Demo',         'cls' => 'badge-success'],
    'proses_pengembalian' => ['label' => '5. Proses Pengembalian', 'cls' => 'badge-secondary'],
    'selesai'             => ['label' => '6. Selesai (Closed)',    'cls' => 'badge-dark'],
    'ditolak'             => ['label' => 'Ditolak',                'cls' => 'badge-danger'],
];
$sc = $status_counts ?? ['total' => count($list), 'menunggu_approval' => 0, 'aktif' => 0, 'selesai' => 0, 'ditolak' => 0];
$curStatus = (string)($filter_status ?? '');
?>

<?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle mr-1"></i> <?= $this->session->flashdata('success') ?>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
<?php endif; ?>
<?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle mr-1"></i> <?= $this->session->flashdata('error') ?>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
<?php endif; ?>

<!-- RINGKASAN STATUS -->
<div class="row mb-3">
    <div class="col-md-3 col-6 mb-2 mb-md-0">
        <div class="mkt-stat-card">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Total Pengajuan</div>
                    <div class="mkt-stat-value text-primary"><?= (int)$sc['total'] ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-blue"><i class="fas fa-chalkboard-teacher"></i></span>
            </div>
            <div class="mkt-stat-sub">Presentasi &amp; Demo</div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-2 mb-md-0">
        <div class="mkt-stat-card">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Menunggu Approval</div>
                    <div class="mkt-stat-value text-warning"><?= (int)$sc['menunggu_approval'] ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-amber"><i class="fas fa-hourglass-half"></i></span>
            </div>
            <div class="mkt-stat-sub">Perlu review atasan</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="mkt-stat-card">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Proses / Sedang Demo</div>
                    <div class="mkt-stat-value text-info"><?= (int)$sc['aktif'] ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-purple"><i class="fas fa-truck-loading"></i></span>
            </div>
            <div class="mkt-stat-sub">Warehouse, serah terima &amp; demo</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="mkt-stat-card">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Selesai (Closed)</div>
                    <div class="mkt-stat-value text-success"><?= (int)$sc['selesai'] ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-green"><i class="fas fa-check-circle"></i></span>
            </div>
            <div class="mkt-stat-sub">Ditolak: <strong><?= (int)$sc['ditolak'] ?></strong></div>
        </div>
    </div>
</div>

<!-- FILTER & AKSI -->
<div class="card mb-3">
    <div class="card-body py-3">
        <form method="get" class="form-row align-items-end">
            <div class="col-md-4 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Filter Status Workflow</label>
                <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <?php foreach ($statusLabels as $stKey => $stMeta): ?>
                        <option value="<?= htmlspecialchars($stKey) ?>" <?= $curStatus === $stKey ? 'selected' : '' ?>><?= htmlspecialchars($stMeta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-8 d-flex flex-wrap justify-content-md-end align-items-center" style="gap: 8px;">
                <?php if ($curStatus !== ''): ?>
                    <a href="<?= base_url('pengajuan_demo') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-undo mr-1"></i> Reset Filter
                    </a>
                <?php endif; ?>
                <a href="<?= base_url('pengajuan_demo/warehouse') ?>" class="btn btn-sm btn-info">
                    <i class="fas fa-warehouse mr-1"></i> Antrian Warehouse
                </a>
                <a href="<?= base_url('pengajuan_demo/create') ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus mr-1"></i> Ajukan Presentasi / Demo
                </a>
            </div>
        </form>
    </div>
</div>

<!-- TABEL DAFTAR PENGAJUAN DEMO -->
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
        <div>
            <h6 class="font-weight-bold mb-0">
                <i class="fas fa-list-alt text-primary mr-1"></i> Daftar Pengajuan Presentasi / Demo
                <span class="badge badge-light border ml-1"><?= count($list) ?> data</span>
            </h6>
            <small class="text-muted">Pantau jadwal presentasi/demo, status persiapan unit Warehouse, serta detail serah terima &amp; pengembalian.</small>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tblPengajuanDemo" class="table table-bordered table-hover table-sm mb-0" style="width:100%;">
                <thead class="thead-light">
                    <tr>
                        <th class="text-nowrap">Kode</th>
                        <th>Kegiatan &amp; Instansi</th>
                        <th class="text-nowrap">Marketing</th>
                        <th class="text-nowrap">Jadwal</th>
                        <th class="text-center text-nowrap">Butuh Unit</th>
                        <th class="text-nowrap">Status</th>
                        <th class="text-center text-nowrap" style="width: 96px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($list)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data pengajuan presentasi / demo.</td></tr>
                    <?php else: foreach ($list as $r):
                        $stInfo = $statusLabels[$r->status] ?? ['label' => (string)$r->status, 'cls' => 'badge-secondary'];
                        $tsMulai = (!empty($r->tanggal_mulai) && strtotime($r->tanggal_mulai) > 0) ? strtotime($r->tanggal_mulai) : null;
                    ?>
                        <tr>
                            <td class="text-nowrap">
                                <span class="badge badge-light border font-weight-bold" style="font-size: 11.5px;"><?= html_escape($r->kode_pengajuan) ?></span>
                            </td>
                            <td>
                                <div class="font-weight-bold text-dark"><?= html_escape($r->judul_kegiatan) ?></div>
                                <div class="small text-muted">
                                    <i class="fas fa-hospital-alt mr-1"></i><?= html_escape($r->nama_instansi ?: '-') ?>
                                    <?php if (!empty($r->lokasi_demo)): ?>
                                        &bull; <i class="fas fa-map-marker-alt mr-1"></i><?= html_escape($r->lokasi_demo) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-nowrap font-weight-bold"><?= html_escape($r->nama_marketing ?: '-') ?></td>
                            <td class="text-nowrap" data-order="<?= $tsMulai ? date('Y-m-d H:i', $tsMulai) : '' ?>">
                                <?php if ($tsMulai): ?>
                                    <div class="font-weight-bold"><?= date('d/m/Y', $tsMulai) ?></div>
                                    <small class="text-muted"><i class="far fa-clock mr-1"></i><?= date('H:i', $tsMulai) ?> WIB</small>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if ($r->butuh_unit === 'Ya'): ?>
                                    <span class="badge badge-primary">Ya</span>
                                <?php else: ?>
                                    <span class="badge badge-light border text-muted">Tidak</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <span class="badge <?= $stInfo['cls'] ?>"><?= html_escape($stInfo['label']) ?></span>
                            </td>
                            <td class="text-center text-nowrap">
                                <a href="<?= base_url('pengajuan_demo/detail/' . (int)$r->id_pengajuan_demo) ?>" class="btn btn-xs btn-outline-primary">
                                    <i class="fas fa-eye mr-1"></i> Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery && $.fn.DataTable && $('#tblPengajuanDemo tbody tr').length > 0 && $('#tblPengajuanDemo tbody td[colspan]').length === 0) {
        $('#tblPengajuanDemo').DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
            order: [],
            language: {
                search: 'Cari Demo / RS / Marketing:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ pengajuan',
                paginate: { previous: 'Sebelumnya', next: 'Berikutnya' },
                zeroRecords: 'Tidak ada data pengajuan demo yang cocok.'
            }
        });
    }
});
</script>
