<div class="row">
    <div class="col-12">
        <section class="card">
            <header class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title mb-0">Warehouse – Antrian Unit Demo Marketing</h2>
                <a href="<?= base_url('pengajuan_demo') ?>" class="btn btn-secondary btn-sm">Semua Pengajuan</a>
            </header>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Marketing</th>
                                <th>Instansi / Lokasi</th>
                                <th>Jadwal Demo</th>
                                <th>Status</th>
                                <th width="120">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($list)): ?>
                                <tr><td colspan="6" class="text-center text-muted">Tidak ada permintaan unit demo.</td></tr>
                            <?php else: ?>
                                <?php foreach ($list as $r): ?>
                                    <tr>
                                        <td><strong><?= html_escape($r->kode_pengajuan) ?></strong></td>
                                        <td><?= html_escape($r->nama_marketing ?: '-') ?></td>
                                        <td><?= html_escape($r->nama_instansi) ?><br><small class="text-muted"><?= html_escape($r->lokasi_demo) ?></small></td>
                                        <td><?= (!empty($r->tanggal_mulai) && strtotime($r->tanggal_mulai) > 0) ? date('d/m/Y H:i', strtotime($r->tanggal_mulai)) : '-' ?></td>
                                        <td><span class="badge badge-info"><?= html_escape($r->status) ?></span></td>
                                        <td>
                                            <a href="<?= base_url('pengajuan_demo/detail/' . $r->id_pengajuan_demo) ?>" class="btn btn-sm btn-primary">
                                                Proses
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
