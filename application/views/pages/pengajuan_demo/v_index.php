<?php
$statusBadge = [
    'menunggu_approval'   => '<span class="badge badge-warning">1. Menunggu Approval</span>',
    'ditolak'             => '<span class="badge badge-danger">Ditolak</span>',
    'persiapan_warehouse' => '<span class="badge badge-info">2. Persiapan Warehouse</span>',
    'siap_serah_terima'   => '<span class="badge badge-primary">3. Siap Serah Terima</span>',
    'sedang_demo'         => '<span class="badge badge-success">4. Sedang Demo</span>',
    'proses_pengembalian' => '<span class="badge badge-secondary">5. Proses Pengembalian</span>',
    'selesai'             => '<span class="badge badge-dark">6. Selesai (Closed)</span>',
];
?>
<div class="row">
    <div class="col-12">
        <?php if ($this->session->flashdata('success')): ?>
            <div class="alert alert-success"><?= $this->session->flashdata('success') ?></div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger"><?= $this->session->flashdata('error') ?></div>
        <?php endif; ?>

        <section class="card">
            <header class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title mb-0">Daftar Pengajuan Presentasi / Demo</h2>
                <div>
                    <a href="<?= base_url('pengajuan_demo/warehouse') ?>" class="btn btn-info btn-sm mr-1">
                        <i class="fas fa-warehouse"></i> Antrian Warehouse
                    </a>
                    <a href="<?= base_url('pengajuan_demo/create') ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Ajukan Presentasi / Demo
                    </a>
                </div>
            </header>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Kegiatan & Instansi</th>
                                <th>Marketing</th>
                                <th>Jadwal</th>
                                <th>Butuh Unit?</th>
                                <th>Status</th>
                                <th width="100">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($list)): ?>
                                <tr><td colspan="7" class="text-center text-muted">Belum ada data pengajuan demo.</td></tr>
                            <?php else: ?>
                                <?php foreach ($list as $r): ?>
                                    <tr>
                                        <td><strong><?= html_escape($r->kode_pengajuan) ?></strong></td>
                                        <td>
                                            <div><strong><?= html_escape($r->judul_kegiatan) ?></strong></div>
                                            <small class="text-muted"><?= html_escape($r->nama_instansi) ?> - <?= html_escape($r->lokasi_demo) ?></small>
                                        </td>
                                        <td><?= html_escape($r->nama_marketing ?: '-') ?></td>
                                        <td><?= (!empty($r->tanggal_mulai) && strtotime($r->tanggal_mulai) > 0) ? date('d/m/Y H:i', strtotime($r->tanggal_mulai)) : '-' ?></td>
                                        <td>
                                            <?php if ($r->butuh_unit === 'Ya'): ?>
                                                <span class="badge badge-primary">Ya</span>
                                            <?php else: ?>
                                                <span class="badge badge-light">Tidak</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $statusBadge[$r->status] ?? html_escape($r->status) ?></td>
                                        <td>
                                            <a href="<?= base_url('pengajuan_demo/detail/' . $r->id_pengajuan_demo) ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>
