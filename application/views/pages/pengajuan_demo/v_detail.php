<?php if (isset($demo_row)) { $row = $demo_row; } ?>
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
                <?php if (isset($demo_row)) { $row = $demo_row; } ?>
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
                            <tr><th>Status Saat Ini</th><td>: <span class="badge badge-primary"><?= html_escape($row->status) ?></span></td></tr>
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

        <!-- STEP 4: SERAH TERIMA + TTD PERSETUJUAN RISIKO -->
        <?php if ($row->status === 'siap_serah_terima'): ?>
        <section class="card mb-3 border-primary">
            <header class="card-header bg-primary text-white"><h2 class="card-title mb-0">4. Serah Terima & TTD Persetujuan Risiko Penjagaan & Keamanan Produk</h2></header>
            <form action="<?= base_url('pengajuan_demo/serah_terima/' . $row->id_pengajuan_demo) ?>" method="post" enctype="multipart/form-data" id="form_serah">
                <div class="card-body">
                    <div class="form-group">
                        <label>Foto Unit & Packing Saat Serah Terima</label>
                        <input type="file" name="foto_serah_terima" class="form-control-file" accept="image/*">
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" name="checklist_packing" value="1" class="form-check-input" id="chk_pack" required>
                        <label class="form-check-label" for="chk_pack">Packing unit telah diperiksa dalam kondisi aman</label>
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" name="checklist_kelengkapan" value="1" class="form-check-input" id="chk_kel" required>
                        <label class="form-check-label" for="chk_kel">Kelengkapan & aksesori unit sesuai daftar</label>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="setuju_risiko" value="1" class="form-check-input" id="chk_risk" required>
                        <label class="form-check-label font-weight-bold text-danger" for="chk_risk">
                            Saya (Marketing) menyetujui tanggung jawab penuh atas risiko penjagaan dan keamanan produk selama masa demo hingga dikembalikan ke Warehouse.
                        </label>
                    </div>

                    <?php if (isset($demo_row)) { $row = $demo_row; } ?>
<div class="row">
                        <div class="col-md-6">
                            <label>Tanda Tangan Marketing (Persetujuan Risiko)</label>
                            <canvas id="pad_mkt_serah" width="380" height="140" class="border d-block bg-white"></canvas>
                            <button type="button" class="btn btn-xs btn-secondary mt-1" onclick="clearPad('pad_mkt_serah')">Hapus TTD</button>
                            <input type="hidden" name="ttd_marketing_serah" id="val_mkt_serah">
                        </div>
                        <div class="col-md-6">
                            <label>Tanda Tangan Warehouse</label>
                            <canvas id="pad_wh_serah" width="380" height="140" class="border d-block bg-white"></canvas>
                            <button type="button" class="btn btn-xs btn-secondary mt-1" onclick="clearPad('pad_wh_serah')">Hapus TTD</button>
                            <input type="hidden" name="ttd_warehouse_serah" id="val_wh_serah">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3">Simpan Serah Terima & Mulai Demo</button>
                </div>
            </form>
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
                    <?php if (isset($demo_row)) { $row = $demo_row; } ?>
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
                    <?php if (isset($demo_row)) { $row = $demo_row; } ?>
<div class="row">
                        <div class="col-md-6">
                            <label>Tanda Tangan Marketing</label>
                            <canvas id="pad_mkt_kembali" width="380" height="140" class="border d-block bg-white"></canvas>
                            <button type="button" class="btn btn-xs btn-secondary mt-1" onclick="clearPad('pad_mkt_kembali')">Hapus TTD</button>
                            <input type="hidden" name="ttd_marketing_kembali" id="val_mkt_kembali">
                        </div>
                        <div class="col-md-6">
                            <label>Tanda Tangan Warehouse</label>
                            <canvas id="pad_wh_kembali" width="380" height="140" class="border d-block bg-white"></canvas>
                            <button type="button" class="btn btn-xs btn-secondary mt-1" onclick="clearPad('pad_wh_kembali')">Hapus TTD</button>
                            <input type="hidden" name="ttd_warehouse_kembali" id="val_wh_kembali">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-dark mt-3">Selesaikan & Tutup Pengajuan</button>
                </div>
            </form>
        </section>
        <?php endif; ?>
    </div>
</div>

<script>
function initPad(id) {
    var canvas = document.getElementById(id);
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    var drawing = false;
    function pos(e) {
        var r = canvas.getBoundingClientRect();
        var t = e.touches ? e.touches[0] : e;
        return { x: t.clientX - r.left, y: t.clientY - r.top };
    }
    canvas.addEventListener('mousedown', function(e) { drawing = true; ctx.beginPath(); var p = pos(e); ctx.moveTo(p.x, p.y); });
    canvas.addEventListener('mousemove', function(e) { if (!drawing) return; var p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); });
    window.addEventListener('mouseup', function() { drawing = false; });
    canvas.addEventListener('touchstart', function(e) { e.preventDefault(); drawing = true; ctx.beginPath(); var p = pos(e); ctx.moveTo(p.x, p.y); });
    canvas.addEventListener('touchmove', function(e) { e.preventDefault(); if (!drawing) return; var p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); });
    canvas.addEventListener('touchend', function() { drawing = false; });
}
function clearPad(id) {
    var c = document.getElementById(id);
    if (c) c.getContext('2d').clearRect(0, 0, c.width, c.height);
}
['pad_mkt_serah','pad_wh_serah','pad_mkt_kembali','pad_wh_kembali'].forEach(initPad);

var fSerah = document.getElementById('form_serah');
if (fSerah) {
    fSerah.addEventListener('submit', function() {
        document.getElementById('val_mkt_serah').value = document.getElementById('pad_mkt_serah').toDataURL();
        document.getElementById('val_wh_serah').value = document.getElementById('pad_wh_serah').toDataURL();
    });
}
var fKembali = document.getElementById('form_kembali');
if (fKembali) {
    fKembali.addEventListener('submit', function() {
        document.getElementById('val_mkt_kembali').value = document.getElementById('pad_mkt_kembali').toDataURL();
        document.getElementById('val_wh_kembali').value = document.getElementById('pad_wh_kembali').toDataURL();
    });
}
</script>
