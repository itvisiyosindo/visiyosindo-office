<?php
if (isset($demo_row)) { $row = $demo_row; }
$mkt_hero_icon  = 'fas fa-chalkboard-teacher';
$mkt_hero_badge = 'Detail Presentasi & Demo';
include APPPATH . 'views/pages/marketing_v2/_ui_theme.php';
$demoStatusBadge = [
    'menunggu_approval'   => '<span class="badge badge-warning">1. Menunggu Approval</span>',
    'persiapan_warehouse' => '<span class="badge badge-info">2. Persiapan Warehouse</span>',
    'siap_serah_terima'   => '<span class="badge badge-primary">3. Siap Serah Terima</span>',
    'sedang_demo'         => '<span class="badge badge-success">4. Sedang Demo</span>',
    'proses_pengembalian' => '<span class="badge badge-secondary">5. Proses Pengembalian</span>',
    'selesai'             => '<span class="badge badge-dark">6. Selesai (Closed)</span>',
    'ditolak'             => '<span class="badge badge-danger">Ditolak</span>',
];
?>
<div class="row">
    <div class="col-12">
        <?php if ($this->session->flashdata('success')): ?>
            <div class="alert alert-success"><?= $this->session->flashdata('success') ?></div>
        <?php endif; ?>

        <section class="card mb-3">
            <header class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title mb-0">Detail Pengajuan: <?= html_escape($row->kode_pengajuan) ?></h2>
                <div>
                    <?php if ($row->butuh_unit === 'Ya'): ?>
                        <a href="<?= base_url('pengajuan_demo/print_pernyataan/' . $row->id_pengajuan_demo) ?>" target="_blank" class="btn btn-sm btn-warning mr-1">
                            <i class="fas fa-print"></i> Cetak Pernyataan
                        </a>
                    <?php endif; ?>
                    <a href="<?= base_url('pengajuan_demo') ?>" class="btn btn-sm btn-secondary">Kembali</a>
                </div>
            </header>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless">
                            <tr><th width="160">Kegiatan</th><td>: <?= html_escape($row->judul_kegiatan) ?></td></tr>
                            <tr><th>Instansi</th><td>: <?= html_escape($row->nama_instansi) ?></td></tr>
                            <?php if (!empty($row->pic_pelanggan)): ?><tr><th>PIC Pelanggan</th><td>: <?= html_escape($row->pic_pelanggan) ?></td></tr><?php endif; ?>
                            <?php if (!empty($row->jenis_kegiatan)): ?><tr><th>Jenis Kegiatan</th><td>: <?= html_escape($row->jenis_kegiatan) ?></td></tr><?php endif; ?>
                            <tr><th>Lokasi</th><td>: <?= html_escape($row->lokasi_demo) ?></td></tr>
                            <tr><th>Marketing</th><td>: <?= html_escape($row->nama_marketing ?: '-') ?></td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless">
                            <tr><th width="160">Jadwal Mulai</th><td>: <?= (!empty($row->tanggal_mulai) && strtotime($row->tanggal_mulai) > 0) ? date('d/m/Y H:i', strtotime($row->tanggal_mulai)) : '-' ?></td></tr>
                            <tr><th>Butuh Unit Demo</th><td>: <strong><?= html_escape($row->butuh_unit) ?></strong></td></tr>
                            <tr><th>Status Saat Ini</th><td>: <?= $demoStatusBadge[$row->status] ?? ('<span class="badge badge-primary">' . html_escape($row->status) . '</span>') ?></td></tr>
                            <tr><th>Catatan</th><td>: <?= html_escape($row->catatan_marketing ?: '-') ?></td></tr>
                        </table>
                    </div>
                </div>

                <?php if ($row->butuh_unit === 'Ya' && !empty($units)): ?>
                    <h5 class="mt-3">Daftar Unit Demo</h5>
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr><th>Nama Unit</th><th>Jumlah</th><th>Serial Number</th><th>Kondisi Keluar</th><th>Keterangan</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($units as $u): ?>
                                <tr>
                                    <td><?= html_escape($u->nama_unit) ?></td>
                                    <td><?= (int) $u->jumlah ?></td>
                                    <td><?= html_escape($u->serial_number ?: '-') ?></td>
                                    <td><?= html_escape($u->kondisi_keluar ?: '-') ?></td>
                                    <td><?= html_escape($u->keterangan ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </section>

        <!-- STEP 2: APPROVAL -->
        <?php if ($row->status === 'menunggu_approval'): ?>
        <section class="card mb-3 border-warning">
            <header class="card-header bg-warning text-dark"><h2 class="card-title mb-0">2. Approval Atasan / Management</h2></header>
            <form action="<?= base_url('pengajuan_demo/approve/' . $row->id_pengajuan_demo) ?>" method="post">
                <div class="card-body">
                    <div class="form-group">
                        <label>Catatan Approval</label>
                        <textarea name="catatan_approval" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" name="aksi" value="setuju" class="btn btn-success">Setujui Pengajuan</button>
                    <button type="submit" name="aksi" value="tolak" class="btn btn-danger">Tolak</button>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <!-- STEP 3: WAREHOUSE PERSIAPAN UNIT -->
        <?php if ($row->status === 'persiapan_warehouse'): ?>
        <section class="card mb-3 border-info">
            <header class="card-header bg-info text-white"><h2 class="card-title mb-0">3. Warehouse – Persiapan Unit (Cek Stok, Kondisi & Kelengkapan)</h2></header>
            <form action="<?= base_url('pengajuan_demo/warehouse_prep/' . $row->id_pengajuan_demo) ?>" method="post">
                <div class="card-body">
                    <?php foreach ($units as $u): ?>
                        <div class="form-row mb-2 align-items-center">
                            <div class="col-md-4"><strong><?= html_escape($u->nama_unit) ?></strong> (Qty: <?= (int) $u->jumlah ?>)</div>
                            <div class="col-md-4"><input type="text" name="serial_number[<?= $u->id_detail ?>]" class="form-control form-control-sm" placeholder="Serial Number / Kode Unit" required></div>
                            <div class="col-md-4"><input type="text" name="kondisi_keluar[<?= $u->id_detail ?>]" class="form-control form-control-sm" value="Baik & Lengkap" required></div>
                        </div>
                    <?php endforeach; ?>
                    <div class="form-group mt-3">
                        <label>Catatan Persiapan Warehouse</label>
                        <textarea name="catatan_warehouse_prep" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-info">Unit Siap Serah Terima</button>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <!-- STEP 4: SERAH TERIMA + TTD DIGITAL PERNYATAAN RISIKO (2 TAHAP BERURUTAN) -->
        <?php if ($row->status === 'siap_serah_terima'): ?>
        <?php
            $mktTtdFile = 'uploads/file_karyawan/ttd/ttd_' . (int)$row->id_pengguna . '.png';
            $hasMktSigned = !empty($row->ttd_marketing_serah);
            $hasWhSigned  = !empty($row->ttd_warehouse_serah);
        ?>
        <section class="card mb-3 border-primary">
            <header class="card-header bg-primary text-white"><h2 class="card-title mb-0">4. Serah Terima &amp; TTD Digital Pernyataan Tanggung Jawab</h2></header>
            <div class="card-body">
                <div class="row">
                    <!-- 4A: MARKETING TTD PERNYATAAN TANGGUNG JAWAB -->
                    <div class="col-md-6 mb-3">
                        <div class="border rounded p-3 h-100 <?= $hasMktSigned ? 'bg-light border-success' : 'bg-white' ?>">
                            <h6 class="font-weight-bold text-primary mb-2">4A. TTD Marketing (Pernyataan Tanggung Jawab)</h6>
                            <?php if ($hasMktSigned): ?>
                                <div class="text-center my-2">
                                    <img src="<?= html_escape($row->ttd_marketing_serah) ?>" alt="TTD Marketing" style="max-height:70px; max-width:180px;">
                                    <div class="mt-2"><span class="badge badge-success"><i class="fas fa-check-circle"></i> Sudah Ditandatangani Marketing</span></div>
                                </div>
                            <?php else: ?>
                                <form action="<?= base_url('pengajuan_demo/ttd_marketing_serah/' . $row->id_pengajuan_demo) ?>" method="post" enctype="multipart/form-data">
                                    <div class="form-group mb-2">
                                        <label class="small mb-1">Foto Unit &amp; Packing Saat Serah Terima</label>
                                        <input type="file" name="foto_serah_terima" class="form-control-file form-control-sm" accept="image/*">
                                    </div>
                                    <div class="form-check small mb-1">
                                        <input type="checkbox" name="checklist_packing" value="1" class="form-check-input" id="chk_pack" required>
                                        <label class="form-check-label" for="chk_pack">Packing unit aman &amp; layak kirim</label>
                                    </div>
                                    <div class="form-check small mb-1">
                                        <input type="checkbox" name="checklist_kelengkapan" value="1" class="form-check-input" id="chk_kel" required>
                                        <label class="form-check-label" for="chk_kel">Kelengkapan &amp; aksesori sesuai daftar</label>
                                    </div>
                                    <div class="form-check small mb-2">
                                        <input type="checkbox" name="setuju_risiko" value="1" class="form-check-input" id="chk_risk" required>
                                        <label class="form-check-label font-weight-bold text-danger" for="chk_risk">
                                            Saya menyetujui tanggung jawab penuh atas risiko penjagaan dan keamanan produk hingga dikembalikan ke Warehouse.
                                        </label>
                                    </div>
                                    <div class="small text-muted mb-2"><i class="fas fa-signature"></i> Menggunakan TTD digital akun: <strong><?= html_escape($row->nama_marketing ?: sessNama()) ?></strong></div>
                                    <button type="submit" class="btn btn-sm btn-primary btn-block">
                                        <i class="fas fa-check mr-1"></i> TTD Digital &amp; Kirim Notif ke Warehouse
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 4B: WAREHOUSE TTD MENGETAHUI -->
                    <div class="col-md-6 mb-3">
                        <div class="border rounded p-3 h-100 <?= $hasWhSigned ? 'bg-light border-success' : 'bg-white' ?>">
                            <h6 class="font-weight-bold text-info mb-2">4B. TTD Warehouse (Mengetahui)</h6>
                            <?php if ($hasWhSigned): ?>
                                <div class="text-center my-2">
                                    <img src="<?= html_escape($row->ttd_warehouse_serah) ?>" alt="TTD Warehouse" style="max-height:70px; max-width:180px;">
                                    <div class="mt-2"><span class="badge badge-success"><i class="fas fa-check-circle"></i> Sudah Ditandatangani Warehouse</span></div>
                                </div>
                            <?php elseif (!$hasMktSigned): ?>
                                <div class="alert alert-warning small mb-0">
                                    <i class="fas fa-clock mr-1"></i> Menunggu <strong>Marketing</strong> menandatangani Pernyataan Tanggung Jawab terlebih dahulu.
                                </div>
                            <?php else: ?>
                                <form action="<?= base_url('pengajuan_demo/ttd_warehouse_serah/' . $row->id_pengajuan_demo) ?>" method="post">
                                    <p class="small text-muted mb-2">
                                        Marketing telah menandatangani Pernyataan Tanggung Jawab. Silakan konfirmasi sebagai pihak Warehouse yang mengetahui untuk memulai demo.
                                    </p>
                                    <div class="small text-muted mb-3"><i class="fas fa-signature"></i> Menggunakan TTD digital akun yang login: <strong><?= html_escape(sessNama()) ?></strong></div>
                                    <button type="submit" class="btn btn-sm btn-success btn-block">
                                        <i class="fas fa-check-double mr-1"></i> TTD Mengetahui &amp; Mulai Demo
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- STEP 5: SEDANG DEMO -->
        <?php if ($row->status === 'sedang_demo'): ?>
        <section class="card mb-3 border-success">
            <header class="card-header bg-success text-white"><h2 class="card-title mb-0">5. Pelaksanaan Demo</h2></header>
            <div class="card-body">
                <p>Demo sedang berlangsung sesuai jadwal. Jika demo sudah selesai, klik tombol di bawah untuk melanjutkan ke proses pengembalian unit (atau penutupan).</p>
                <a href="<?= base_url('pengajuan_demo/selesai_demo/' . $row->id_pengajuan_demo) ?>" class="btn btn-success">
                    Demo Selesai &rarr; <?= ($row->butuh_unit === 'Ya') ? 'Proses Pengembalian Unit' : 'Tutup Pengajuan' ?>
                </a>
            </div>
        </section>
        <?php endif; ?>

        <!-- STEP 6 & 7: PENGEMBALIAN & CLOSE -->
        <?php if ($row->status === 'proses_pengembalian'): ?>
        <section class="card mb-3 border-dark">
            <header class="card-header bg-dark text-white"><h2 class="card-title mb-0">6 & 7. Pengembalian Unit & Penyelesaian (Close)</h2></header>
            <form action="<?= base_url('pengajuan_demo/pengembalian/' . $row->id_pengajuan_demo) ?>" method="post" enctype="multipart/form-data" id="form_kembali">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Kondisi Unit Saat Kembali</label>
                            <select name="kondisi_kembali" class="form-control">
                                <option value="baik">Baik & Lengkap</option>
                                <option value="perlu_pemeriksaan">Perlu Pemeriksaan Teknis</option>
                                <option value="rusak">Ada Kerusakan / Kekurangan</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Update Status Unit Akhir (Warehouse)</label>
                            <select name="status_unit_akhir" class="form-control">
                                <option value="tersedia">Tersedia</option>
                                <option value="dalam_pemeriksaan">Dalam Pemeriksaan</option>
                                <option value="karantina">Karantina / Tidak Dapat Digunakan</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Foto Pengembalian</label>
                            <input type="file" name="foto_pengembalian" class="form-control-file" accept="image/*">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Catatan Pengembalian</label>
                        <textarea name="catatan_pengembalian" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="alert alert-light border small mb-2">
                        <i class="fas fa-signature text-primary mr-1"></i> Tanda tangan digital <strong>Marketing</strong> &amp; <strong>Warehouse (<?= html_escape(sessNama()) ?>)</strong> akan otomatis terlampir dari database saat diselesaikan.
                    </div>
                    <button type="submit" class="btn btn-dark mt-2">Selesaikan &amp; Tutup Pengajuan</button>
                </div>
            </form>
        </section>
        <?php endif; ?>
    </div>
</div>
</div><!-- /.mkt-v2 -->
