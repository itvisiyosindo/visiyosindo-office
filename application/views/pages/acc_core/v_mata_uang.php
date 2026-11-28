<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-coins"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-coins"></i></div>
            <div>
                <h3 class="acc-topbar-title">Mata Uang & Kurs Valuta Asing</h3>
                <div class="acc-topbar-sub">Perusahaan &raquo; Mata Uang &bull; Mendukung Multi-Currency Impor (USD, EUR, CNY) & Kurs Pajak KMK</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-outline" id="btnAddCurrency">
                <i class="fas fa-plus"></i> Tambah Mata Uang
            </button>
            <button type="button" class="btn-acc-primary" id="btnAddKurs">
                <i class="fas fa-exchange-alt"></i> Catat Kurs Baru
            </button>
        </div>
    </div>

    <div class="row">
        <!-- Left: Master Mata Uang -->
        <div class="col-lg-5 mb-3">
            <div class="acc-card h-100">
                <div class="acc-card-header">
                    <h6 class="acc-card-title"><i class="fas fa-globe"></i> Daftar Mata Uang</h6>
                </div>
                <div class="acc-table-wrap">
                    <table class="acc-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama & Simbol</th>
                                <th class="text-right">Kurs Terakhir</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($currencies as $cu): ?>
                                <tr>
                                    <td class="acc-code">
                                        <?= htmlspecialchars($cu->kode) ?>
                                        <?php if ((int) $cu->is_base === 1): ?>
                                            <span class="acc-badge acc-badge-crimson ml-1">Dasar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="font-weight-semibold"><?= htmlspecialchars($cu->nama) ?></div>
                                        <small class="text-muted">Simbol: <?= htmlspecialchars($cu->simbol) ?></small>
                                    </td>
                                    <td class="acc-num">
                                        <div>Rp <?= number_format((float) $cu->kurs_terakhir, 2, ',', '.') ?></div>
                                        <small class="text-muted"><?= $cu->tgl_kurs_terakhir ? date('d/m/Y', strtotime($cu->tgl_kurs_terakhir)) : '-' ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?= (int) $cu->is_active === 1 ? '<span class="acc-badge acc-badge-active">Aktif</span>' : '<span class="acc-badge acc-badge-inactive">Nonaktif</span>' ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary btn-edit-curr"
                                                data-id="<?= (int) $cu->id ?>"
                                                data-kode="<?= htmlspecialchars($cu->kode) ?>"
                                                data-nama="<?= htmlspecialchars($cu->nama) ?>"
                                                data-simbol="<?= htmlspecialchars($cu->simbol) ?>"
                                                data-kurs="<?= (float) $cu->kurs_terakhir ?>"
                                                data-base="<?= (int) $cu->is_base ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ((int) $cu->is_base === 0): ?>
                                                <button type="button" class="btn btn-outline-secondary btn-toggle-curr" data-id="<?= (int) $cu->id ?>" title="Aktif/Nonaktif">
                                                    <i class="fas fa-power-off"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Riwayat Kurs -->
        <div class="col-lg-7 mb-3">
            <div class="acc-card h-100">
                <div class="acc-card-header">
                    <h6 class="acc-card-title"><i class="fas fa-history"></i> Riwayat Kurs (Transaksi, KMK Pajak, Tutup Buku)</h6>
                    <div class="d-flex gap-2">
                        <select id="filterKursCurr" class="form-control form-control-sm" style="width:120px;">
                            <option value="">Semua Valas</option>
                            <?php foreach ($currencies as $cu): if ((int) $cu->is_base === 1) continue; ?>
                                <option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="filterKursJenis" class="form-control form-control-sm ml-1" style="width:140px;">
                            <option value="">Semua Jenis</option>
                            <option value="TRANSAKSI">Kurs Transaksi</option>
                            <option value="PAJAK_KMK">Kurs Pajak KMK</option>
                            <option value="TUTUP_BUKU">Kurs Tutup Buku</option>
                        </select>
                    </div>
                </div>
                <div class="acc-table-wrap">
                    <table class="acc-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Valas</th>
                                <th>Jenis</th>
                                <th class="text-right">Nilai Kurs (IDR)</th>
                                <th>Sumber / Catatan</th>
                                <th class="text-center">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyKurs">
                            <?php if (empty($kurs_list)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada riwayat kurs.</td></tr>
                            <?php else: ?>
                                <?php foreach ($kurs_list as $k): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($k->tgl_berlaku)) ?></td>
                                        <td class="acc-code"><?= htmlspecialchars($k->currency_code) ?></td>
                                        <td><span class="acc-badge acc-badge-system"><?= htmlspecialchars($k->jenis_kurs) ?></span></td>
                                        <td class="acc-num font-weight-bold">Rp <?= number_format((float) $k->nilai_kurs, 2, ',', '.') ?></td>
                                        <td>
                                            <div><?= htmlspecialchars($k->sumber ?: '-') ?></div>
                                            <?php if (!empty($k->catatan)): ?>
                                                <small class="text-muted"><?= htmlspecialchars($k->catatan) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-del-kurs" data-id="<?= (int) $k->id ?>"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Mata Uang -->
<div class="modal fade" id="modalCurrency" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header">
                <h5 class="modal-title" id="modalCurrTitle">Tambah Mata Uang</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formCurrency">
                <input type="hidden" name="id" id="curr_id" value="0">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="acc-form-label">Kode Mata Uang (ISO 3 Huruf) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control text-uppercase" name="kode" id="curr_kode" maxlength="10" placeholder="Contoh: AUD" required>
                    </div>
                    <div class="form-group">
                        <label class="acc-form-label">Nama Mata Uang <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nama" id="curr_nama" placeholder="Contoh: Australian Dollar" required>
                    </div>
                    <div class="row">
                        <div class="col-md-5 form-group">
                            <label class="acc-form-label">Simbol <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="simbol" id="curr_simbol" placeholder="A$" required>
                        </div>
                        <div class="col-md-7 form-group">
                            <label class="acc-form-label">Kurs Default ke IDR <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="kurs_terakhir" id="curr_kurs" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn-acc-outline" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-acc-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Catat Kurs -->
<div class="modal fade" id="modalKurs" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header">
                <h5 class="modal-title"><i class="fas fa-exchange-alt mr-2"></i>Catat Kurs Valas</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formKurs">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="acc-form-label">Mata Uang <span class="text-danger">*</span></label>
                            <select class="form-control" name="currency_code" required>
                                <?php foreach ($currencies as $cu): if ((int) $cu->is_base === 1) continue; ?>
                                    <option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode . ' - ' . $cu->nama) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="acc-form-label">Tanggal Berlaku <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tgl_berlaku" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="acc-form-label">Jenis Kurs</label>
                            <select class="form-control" name="jenis_kurs">
                                <option value="TRANSAKSI">Kurs Transaksi (BI/Bank)</option>
                                <option value="PAJAK_KMK">Kurs Pajak (KMK / PIB)</option>
                                <option value="TUTUP_BUKU">Kurs Tutup Buku Akhir Bulan</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="acc-form-label">Nilai Kurs (1 Valas = Rp ...) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="nilai_kurs" placeholder="16250" required>
                        </div>
                        <div class="col-md-12 form-group">
                            <label class="acc-form-label">Sumber Kurs</label>
                            <input type="text" class="form-control" name="sumber" placeholder="Kurs Tengah BI / KMK / Bank Mandiri">
                        </div>
                        <div class="col-md-12 form-group mb-0">
                            <label class="acc-form-label">Catatan</label>
                            <input type="text" class="form-control" name="catatan" placeholder="Opsional">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn-acc-outline" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-acc-primary">Simpan Kurs</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';

    function reloadKurs() {
        $.getJSON(baseUrl + 'acc_mata_uang/ajax_list_kurs', {
            currency_code: $('#filterKursCurr').val(),
            jenis_kurs: $('#filterKursJenis').val()
        }, function(res) {
            if (res.status !== 'success') return;
            var rows = res.data || [];
            if (!rows.length) {
                $('#tbodyKurs').html('<tr><td colspan="6" class="text-center py-4 text-muted">Belum ada riwayat kurs.</td></tr>');
                return;
            }
            var html = '';
            rows.forEach(function(k) {
                var tgl = k.tgl_berlaku ? k.tgl_berlaku.split('-').reverse().join('/') : '-';
                var num = Number(k.nilai_kurs || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                html += '<tr>' +
                    '<td>' + tgl + '</td>' +
                    '<td class="acc-code">' + k.currency_code + '</td>' +
                    '<td><span class="acc-badge acc-badge-system">' + k.jenis_kurs + '</span></td>' +
                    '<td class="acc-num font-weight-bold">Rp ' + num + '</td>' +
                    '<td><div>' + (k.sumber || '-') + '</div>' + (k.catatan ? '<small class="text-muted">' + k.catatan + '</small>' : '') + '</td>' +
                    '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-del-kurs" data-id="' + k.id + '"><i class="fas fa-trash"></i></button></td>' +
                    '</tr>';
            });
            $('#tbodyKurs').html(html);
        });
    }

    $('#filterKursCurr, #filterKursJenis').on('change', reloadKurs);

    $('#btnAddCurrency').on('click', function() {
        $('#formCurrency')[0].reset();
        $('#curr_id').val('0');
        $('#curr_kode, #curr_kurs').prop('readonly', false);
        $('#modalCurrTitle').text('Tambah Mata Uang');
        $('#modalCurrency').modal('show');
    });

    $(document).on('click', '.btn-edit-curr', function() {
        var b = $(this);
        $('#curr_id').val(b.data('id'));
        $('#curr_kode').val(b.data('kode')).prop('readonly', parseInt(b.data('base'), 10) === 1);
        $('#curr_nama').val(b.data('nama'));
        $('#curr_simbol').val(b.data('simbol'));
        $('#curr_kurs').val(b.data('kurs')).prop('readonly', parseInt(b.data('base'), 10) === 1);
        $('#modalCurrTitle').text('Edit Mata Uang: ' + b.data('kode'));
        $('#modalCurrency').modal('show');
    });

    $('#formCurrency').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_mata_uang/ajax_save_currency', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.msg, timer: 1300, showConfirmButton: false }).then(function() { location.reload(); });
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-toggle-curr', function() {
        var id = $(this).data('id');
        $.post(baseUrl + 'acc_mata_uang/ajax_toggle_currency/' + id, {}, function(res) {
            if (res.status === 'success') location.reload();
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $('#btnAddKurs').on('click', function() {
        $('#formKurs')[0].reset();
        $('#modalKurs').modal('show');
    });

    $('#formKurs').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_mata_uang/ajax_add_kurs', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                $('#modalKurs').modal('hide');
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.msg, timer: 1300, showConfirmButton: false }).then(function() { location.reload(); });
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-del-kurs', function() {
        var id = $(this).data('id');
        $.post(baseUrl + 'acc_mata_uang/ajax_delete_kurs/' + id, {}, function(res) {
            if (res.status === 'success') reloadKurs();
        }, 'json');
    });
});
</script>
