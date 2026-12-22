<?php
$statusInfo = [
    'menunggu_approval'   => ['step' => 1, 'badge' => 'badge-warning',   'label' => '1. Menunggu Approval Atasan',   'btn' => 'Detail',          'btn_cls' => 'btn-outline-secondary'],
    'ditolak'             => ['step' => 0, 'badge' => 'badge-danger',    'label' => 'Ditolak',                       'btn' => 'Detail',          'btn_cls' => 'btn-outline-danger'],
    'persiapan_warehouse' => ['step' => 2, 'badge' => 'badge-info',      'label' => '2. Perlu Persiapan Unit',       'btn' => 'Siapkan Unit',    'btn_cls' => 'btn-info'],
    'siap_serah_terima'   => ['step' => 3, 'badge' => 'badge-primary',   'label' => '3. Siap Serah Terima & TTD',    'btn' => 'Serah Terima',    'btn_cls' => 'btn-primary'],
    'sedang_demo'         => ['step' => 4, 'badge' => 'badge-success',   'label' => '4. Sedang Demo di Lapangan',    'btn' => 'Detail',          'btn_cls' => 'btn-outline-success'],
    'proses_pengembalian' => ['step' => 5, 'badge' => 'badge-dark',      'label' => '5. Menunggu Pengembalian Unit', 'btn' => 'Terima Kembali',  'btn_cls' => 'btn-dark'],
    'selesai'             => ['step' => 6, 'badge' => 'badge-secondary', 'label' => '6. Selesai (Closed)',           'btn' => 'Lihat Arsip',     'btn_cls' => 'btn-outline-secondary'],
];
?>
<div class="row">
    <div class="col-12">
        <?php if ($this->session->flashdata('success')): ?>
            <div class="alert alert-success"><?= $this->session->flashdata('success') ?></div>
        <?php endif; ?>

        <div class="alert alert-info py-2 px-3 mb-3 small">
            <strong><i class="fas fa-info-circle mr-1"></i> Alur Bertahap Warehouse (Sesuai SOP):</strong>
            (1) Tunggu <strong>Approval Atasan</strong> &rarr;
            (2) <strong>Siapkan Unit</strong> (SN &amp; kondisi) &rarr;
            (3) <strong>Serah Terima</strong> (checklist, foto &amp; TTD risiko) &rarr;
            (4) <strong>Terima Kembali</strong> (cek kondisi akhir / karantina &amp; tutup).
        </div>

        <section class="card">
            <header class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title mb-0">Warehouse – Antrian &amp; Approval Unit Demo</h2>
                <a href="<?= base_url('pengajuan_demo') ?>" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i> Semua Pengajuan
                </a>
            </header>
            <div class="card-body">
                <?php if (empty($list)): ?>
                    <div class="text-center text-muted py-4">Tidak ada permintaan unit demo saat ini.</div>
                <?php else: ?>
                    <?php foreach ($list as $r): ?>
                        <?php $st = $statusInfo[$r->status] ?? ['step' => 1, 'badge' => 'badge-secondary', 'label' => $r->status, 'btn' => 'Detail', 'btn_cls' => 'btn-primary']; ?>
                        <div class="card border mb-3 shadow-sm">
                            <div class="card-body py-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center">
                                    <div>
                                        <strong class="mr-2"><?= html_escape($r->kode_pengajuan) ?></strong>
                                        <span class="badge <?= $st['badge'] ?>"><?= html_escape($st['label']) ?></span>
                                        <div class="mt-1">
                                            <strong><?= html_escape($r->nama_instansi) ?></strong>
                                            <span class="text-muted small"> &mdash; <?= html_escape($r->lokasi_demo) ?></span>
                                        </div>
                                        <div class="small text-muted">
                                            Marketing: <strong><?= html_escape($r->nama_marketing ?: '-') ?></strong> |
                                            Jadwal: <strong><?= (!empty($r->tanggal_mulai) && strtotime($r->tanggal_mulai) > 0) ? date('d/m/Y H:i', strtotime($r->tanggal_mulai)) : '-' ?></strong>
                                        </div>
                                    </div>
                                    <div class="mt-2 mt-md-0" style="white-space:nowrap;">
                                        <?php if (in_array($r->status, ['persiapan_warehouse', 'siap_serah_terima', 'proses_pengembalian'], true)): ?>
                                            <button type="button" class="btn btn-sm <?= $st['btn_cls'] ?> mr-1" data-toggle="collapse" data-target="#wh_step_<?= (int)$r->id_pengajuan_demo ?>">
                                                <?= html_escape($st['btn']) ?>
                                            </button>
                                        <?php endif; ?>
                                        <a href="<?= base_url('pengajuan_demo/print_pernyataan/' . $r->id_pengajuan_demo) ?>" target="_blank" class="btn btn-sm btn-outline-warning mr-1">
                                            <i class="fas fa-print"></i> Pernyataan
                                        </a>
                                        <a href="<?= base_url('pengajuan_demo/detail/' . $r->id_pengajuan_demo) ?>" class="btn btn-sm btn-outline-primary">
                                            Detail &amp; TTD
                                        </a>
                                    </div>
                                </div>

                                <!-- Step progress bar -->
                                <div class="mt-2 d-flex flex-wrap" style="gap:4px; font-size:10.5px;">
                                    <?php
                                    $steps = [1 => '1. Approval', 2 => '2. Persiapan WH', 3 => '3. Serah Terima', 4 => '4. Demo', 5 => '5. Pengembalian', 6 => '6. Selesai'];
                                    foreach ($steps as $num => $lbl):
                                        $cls = ($st['step'] > $num) ? 'badge-success' : (($st['step'] === $num) ? 'badge-primary' : 'badge-light border text-muted');
                                    ?>
                                        <span class="badge <?= $cls ?> px-2 py-1"><?= $lbl ?></span>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Inline Step Forms (langsung diproses di menu Warehouse) -->
                                <?php if ($r->status === 'persiapan_warehouse'): ?>
                                    <div id="wh_step_<?= (int)$r->id_pengajuan_demo ?>" class="collapse show mt-3 pt-3 border-top">
                                        <form action="<?= base_url('pengajuan_demo/warehouse_prep/' . $r->id_pengajuan_demo) ?>" method="post">
                                            <input type="hidden" name="redirect_to" value="warehouse">
                                            <div class="font-weight-bold text-info mb-2">Tahap 2: Persiapan Unit (Cek Stok, Serial Number &amp; Kondisi)</div>
                                            <?php if (!empty($r->units)): foreach ($r->units as $u): ?>
                                                <div class="form-row mb-2 align-items-center">
                                                    <div class="col-md-4 small"><strong><?= html_escape($u->nama_unit) ?></strong> (Qty: <?= (int)$u->jumlah ?>)</div>
                                                    <div class="col-md-4"><input type="text" name="serial_number[<?= $u->id_detail ?>]" class="form-control form-control-sm" placeholder="Serial Number / Kode Unit" required></div>
                                                    <div class="col-md-4"><input type="text" name="kondisi_keluar[<?= $u->id_detail ?>]" class="form-control form-control-sm" value="Baik & Lengkap" required></div>
                                                </div>
                                            <?php endforeach; endif; ?>
                                            <div class="form-group mb-2">
                                                <input type="text" name="catatan_warehouse_prep" class="form-control form-control-sm" placeholder="Catatan persiapan warehouse (opsional)">
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-info">Simpan &amp; Lanjut ke Serah Terima</button>
                                        </form>
                                    </div>
                                <?php elseif ($r->status === 'siap_serah_terima'): ?>
                                    <div id="wh_step_<?= (int)$r->id_pengajuan_demo ?>" class="collapse show mt-3 pt-3 border-top">
                                        <form action="<?= base_url('pengajuan_demo/serah_terima/' . $r->id_pengajuan_demo) ?>" method="post" enctype="multipart/form-data">
                                            <input type="hidden" name="redirect_to" value="warehouse">
                                            <div class="font-weight-bold text-primary mb-2">Tahap 3: Serah Terima &amp; Persetujuan Risiko</div>
                                            <div class="form-group mb-2">
                                                <label class="small mb-1">Foto Unit &amp; Packing Saat Serah Terima</label>
                                                <input type="file" name="foto_serah_terima" class="form-control-file form-control-sm" accept="image/*">
                                            </div>
                                            <div class="form-check small mb-1">
                                                <input type="checkbox" name="checklist_packing" value="1" class="form-check-input" id="cp_<?= (int)$r->id_pengajuan_demo ?>" required>
                                                <label class="form-check-label" for="cp_<?= (int)$r->id_pengajuan_demo ?>">Packing unit aman &amp; layak kirim</label>
                                            </div>
                                            <div class="form-check small mb-1">
                                                <input type="checkbox" name="checklist_kelengkapan" value="1" class="form-check-input" id="ck_<?= (int)$r->id_pengajuan_demo ?>" required>
                                                <label class="form-check-label" for="ck_<?= (int)$r->id_pengajuan_demo ?>">Kelengkapan &amp; aksesori sesuai daftar</label>
                                            </div>
                                            <div class="form-check small mb-2">
                                                <input type="checkbox" name="setuju_risiko" value="1" class="form-check-input" id="cr_<?= (int)$r->id_pengajuan_demo ?>" required>
                                                <label class="form-check-label text-danger font-weight-bold" for="cr_<?= (int)$r->id_pengajuan_demo ?>">Marketing menyetujui pernyataan tanggung jawab &amp; risiko produk</label>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-primary">Simpan Serah Terima &amp; Mulai Demo</button>
                                        </form>
                                    </div>
                                <?php elseif ($r->status === 'proses_pengembalian'): ?>
                                    <div id="wh_step_<?= (int)$r->id_pengajuan_demo ?>" class="collapse show mt-3 pt-3 border-top">
                                        <form action="<?= base_url('pengajuan_demo/pengembalian/' . $r->id_pengajuan_demo) ?>" method="post" enctype="multipart/form-data">
                                            <input type="hidden" name="redirect_to" value="warehouse">
                                            <div class="font-weight-bold text-dark mb-2">Tahap 5: Pemeriksaan Pengembalian Unit &amp; Close</div>
                                            <div class="form-row">
                                                <div class="col-md-4 form-group mb-2">
                                                    <select name="kondisi_kembali" class="form-control form-control-sm">
                                                        <option value="baik">Baik &amp; Lengkap</option>
                                                        <option value="perlu_pemeriksaan">Perlu Pemeriksaan Teknis</option>
                                                        <option value="rusak">Ada Kerusakan / Kekurangan</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4 form-group mb-2">
                                                    <select name="status_unit_akhir" class="form-control form-control-sm">
                                                        <option value="tersedia">Tersedia</option>
                                                        <option value="dalam_pemeriksaan">Dalam Pemeriksaan</option>
                                                        <option value="karantina">Karantina / Tidak Dapat Digunakan</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4 form-group mb-2">
                                                    <input type="file" name="foto_pengembalian" class="form-control-file form-control-sm" accept="image/*">
                                                </div>
                                            </div>
                                            <div class="form-group mb-2">
                                                <input type="text" name="catatan_pengembalian" class="form-control form-control-sm" placeholder="Catatan pengembalian (opsional)">
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-dark">Selesaikan &amp; Tutup Pengajuan</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
