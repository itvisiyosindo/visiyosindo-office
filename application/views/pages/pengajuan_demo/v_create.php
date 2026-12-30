<?php
$mkt_hero_icon  = 'fas fa-chalkboard-teacher';
$mkt_hero_badge = 'Form Presentasi & Demo';
include APPPATH . 'views/pages/marketing_v2/_ui_theme.php';
?>
<div class="row">
    <div class="col-12">
        <section class="card">
            <header class="card-header">
                <h2 class="card-title">1. Form Pengajuan Presentasi / Demo (Marketing)</h2>
            </header>
            <form action="<?= base_url('pengajuan_demo/store') ?>" method="post">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <label>Nama Pengaju (Marketing / PIC)</label>
                            <input type="text" class="form-control" value="<?= html_escape(sessNama()) ?>" readonly>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Judul / Topik Presentasi / Demo <span class="text-danger">*</span></label>
                            <input type="text" name="judul_kegiatan" class="form-control" required placeholder="Contoh: Demo Alat Laboratorium XYZ">
                        </div>
                        <div class="col-md-6 form-group" style="position:relative;">
                            <label>Nama Pelanggan / Instansi <span class="text-danger">*</span></label>
                            <input type="text" name="nama_instansi" id="nama_instansi" class="form-control" required placeholder="Ketik minimal 2 huruf untuk mencari..." autocomplete="off">
                            <div id="dropdown_pelanggan" class="list-group shadow-sm" style="display:none; position:absolute; z-index:1050; left:15px; right:15px; max-height:220px; overflow-y:auto; border:1px solid #cbd5e1; border-radius:6px; background:#fff;"></div>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>PIC Pelanggan</label>
                            <input type="text" name="pic_pelanggan" class="form-control" placeholder="Nama PIC / Dokter / User">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Jenis Kegiatan <span class="text-danger">*</span></label>
                            <select name="jenis_kegiatan" class="form-control" required>
                                <option value="Presentasi">Presentasi</option>
                                <option value="Demo">Demo (Product Demo)</option>
                                <option value="Trial">Trial</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Tujuan Kegiatan</label>
                            <input type="text" name="tujuan_kegiatan" class="form-control" placeholder="Contoh: Pengenalan produk / uji coba">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Tanggal & Jam Mulai <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="tanggal_mulai" class="form-control" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Perkiraan Tanggal Selesai</label>
                            <input type="datetime-local" name="tanggal_selesai" class="form-control">
                        </div>
                        <div class="col-md-12 form-group">
                            <label>Lokasi Pelaksanaan <span class="text-danger">*</span></label>
                            <textarea name="lokasi_demo" class="form-control" rows="2" required placeholder="Alamat lengkap lokasi demo"></textarea>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Kebutuhan Unit Demo? <span class="text-danger">*</span></label>
                            <select name="butuh_unit" id="butuh_unit" class="form-control" required>
                                <option value="Tidak">Tidak (Hanya Presentasi)</option>
                                <option value="Ya">Ya (Membutuhkan Unit Demo dari Warehouse)</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Catatan Tambahan</label>
                            <input type="text" name="catatan_marketing" class="form-control" placeholder="Opsional">
                        </div>
                    </div>

                    <div id="box_unit_demo" style="display:none;" class="mt-3 p-3 border rounded bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0">Daftar Kebutuhan Unit Demo</h5>
                            <button type="button" id="btn_add_unit" class="btn btn-sm btn-success">
                                <i class="fas fa-plus"></i> Tambah Unit
                            </button>
                        </div>
                        <table class="table table-sm table-bordered bg-white mb-0" id="tbl_unit_demo">
                            <thead>
                                <tr>
                                    <th>Nama Unit / Produk</th>
                                    <th width="110">Jumlah</th>
                                    <th>Keterangan / Aksesori</th>
                                    <th width="60">Hapus</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="position:relative;">
                                        <input type="text" name="nama_unit[]" class="form-control form-control-sm input-unit-stok" placeholder="Ketik atau pilih unit dari stok gudang" autocomplete="off">
                                        <div class="list-group shadow-sm dropdown-unit-stok" style="display:none; position:absolute; z-index:1050; left:0; right:0; max-height:200px; overflow-y:auto; border:1px solid #cbd5e1; border-radius:6px; background:#fff;"></div>
                                    </td>
                                    <td><input type="number" name="jumlah[]" class="form-control form-control-sm" value="1" min="1"></td>
                                    <td><input type="text" name="keterangan_unit[]" class="form-control form-control-sm" placeholder="Kebutuhan khusus"></td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger btn-del-row">&times;</button></td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="alert alert-warning mt-3 mb-0 py-2 px-3">
                            <div class="form-check mb-0">
                                <input type="checkbox" name="setuju_risiko_pengajuan" value="1" class="form-check-input" id="chk_risk_pengajuan">
                                <label class="form-check-label small font-weight-bold text-dark" for="chk_risk_pengajuan">
                                    Saya, <strong><?= html_escape(sessNama()) ?></strong>, menyatakan bertanggung jawab penuh atas penjagaan, keamanan, kondisi, dan kelengkapan unit demo selama masa penggunaan hingga dikembalikan kepada Warehouse.
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <footer class="card-footer bg-white text-right">
                    <a href="<?= base_url('pengajuan_demo') ?>" class="btn btn-outline-secondary mr-1">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane mr-1"></i> Kirim Pengajuan</button>
                </footer>
            </form>
        </section>
    </div>
</div>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    var butuhSelect = document.getElementById('butuh_unit');
    var boxUnit = document.getElementById('box_unit_demo');
    butuhSelect.addEventListener('change', function() {
        boxUnit.style.display = (this.value === 'Ya') ? 'block' : 'none';
    });

    document.getElementById('btn_add_unit').addEventListener('click', function() {
        var tbody = document.querySelector('#tbl_unit_demo tbody');
        var tr = document.createElement('tr');
        tr.innerHTML = '<td style="position:relative;"><input type="text" name="nama_unit[]" class="form-control form-control-sm input-unit-stok" placeholder="Ketik atau pilih unit dari stok gudang" autocomplete="off"><div class="list-group shadow-sm dropdown-unit-stok" style="display:none; position:absolute; z-index:1050; left:0; right:0; max-height:200px; overflow-y:auto; border:1px solid #cbd5e1; border-radius:6px; background:#fff;"></div></td>' +
            '<td><input type="number" name="jumlah[]" class="form-control form-control-sm" value="1" min="1"></td>' +
            '<td><input type="text" name="keterangan_unit[]" class="form-control form-control-sm" placeholder="Kebutuhan khusus"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-sm btn-danger btn-del-row">&times;</button></td>';
        tbody.appendChild(tr);
    });

    document.querySelector('#tbl_unit_demo tbody').addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-del-row')) {
            var rows = this.querySelectorAll('tr');
            if (rows.length > 1) e.target.closest('tr').remove();
        }
    });

    // Autocomplete compact untuk Nama Pelanggan / Instansi (maks 20 hasil, scrollable)
    var customersData = <?= json_encode($list_pelanggan ?? []) ?>;
    var inputCust = document.getElementById('nama_instansi');
    var ddCust = document.getElementById('dropdown_pelanggan');

    function renderCustomerList(keyword) {
        var q = (keyword || '').toLowerCase().trim();
        ddCust.innerHTML = '';
        var matches = [];
        for (var i = 0; i < customersData.length; i++) {
            var item = customersData[i];
            if (!q || (item.nama && item.nama.toLowerCase().indexOf(q) !== -1)) {
                matches.push(item);
            }
        }
        if (matches.length === 0) {
            ddCust.style.display = 'none';
            return;
        }
        matches.forEach(function(item) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action py-1 px-2 d-flex justify-content-between align-items-center';
            btn.style.fontSize = '12.5px';
            btn.innerHTML = '<span>' + item.nama.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</span>'
                + '<span class="badge ' + (item.tipe === 'Pelanggan' ? 'badge-success' : 'badge-info') + ' ml-2" style="font-size:10px;">' + item.tipe + '</span>';
            btn.addEventListener('mousedown', function(e) {
                e.preventDefault();
                inputCust.value = item.nama;
                ddCust.style.display = 'none';
            });
            ddCust.appendChild(btn);
        });
        ddCust.style.display = 'block';
    }

    inputCust.addEventListener('input', function() { renderCustomerList(this.value); });
    inputCust.addEventListener('focus', function() { renderCustomerList(this.value); });
    inputCust.addEventListener('blur', function() {
        setTimeout(function() { ddCust.style.display = 'none'; }, 150);
    });

    // Autocomplete compact untuk Nama Unit / Produk dari stok gudang (maks 20 hasil, scrollable)
    var unitsData = <?= json_encode($list_unit_stok ?? []) ?>;
    function renderUnitList(inputEl) {
        var dd = inputEl.parentElement.querySelector('.dropdown-unit-stok');
        if (!dd) return;
        var q = (inputEl.value || '').toLowerCase().trim();
        dd.innerHTML = '';
        var matches = [];
        for (var i = 0; i < unitsData.length; i++) {
            var u = unitsData[i];
            var nama = u.nama_barang || '';
            var kode = u.kode_barang || '';
            if (!q || nama.toLowerCase().indexOf(q) !== -1 || kode.toLowerCase().indexOf(q) !== -1) {
                matches.push(u);
            }
        }
        if (matches.length === 0) {
            dd.style.display = 'none';
            return;
        }
        matches.forEach(function(u) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action py-1 px-2 d-flex justify-content-between align-items-center';
            btn.style.fontSize = '12px';
            var safeNama = (u.nama_barang || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            var safeKode = (u.kode_barang || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            btn.innerHTML = '<span>' + safeNama + '</span>' + (safeKode ? '<span class="badge badge-secondary ml-2" style="font-size:10px;">' + safeKode + '</span>' : '');
            btn.addEventListener('mousedown', function(e) {
                e.preventDefault();
                inputEl.value = u.nama_barang;
                dd.style.display = 'none';
            });
            dd.appendChild(btn);
        });
        dd.style.display = 'block';
    }

    var unitTbody = document.querySelector('#tbl_unit_demo tbody');
    unitTbody.addEventListener('input', function(e) {
        if (e.target.classList.contains('input-unit-stok')) renderUnitList(e.target);
    });
    unitTbody.addEventListener('focusin', function(e) {
        if (e.target.classList.contains('input-unit-stok')) renderUnitList(e.target);
    });
    unitTbody.addEventListener('focusout', function(e) {
        if (e.target.classList.contains('input-unit-stok')) {
            var dd = e.target.parentElement.querySelector('.dropdown-unit-stok');
            if (dd) setTimeout(function() { dd.style.display = 'none'; }, 150);
        }
    });
});
</script>
