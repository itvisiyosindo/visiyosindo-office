<?php
defined('BASEPATH') or exit('No direct script access allowed');
?>

<header class="page-header">
    <h2><i class="fas fa-file-signature"></i>&nbsp;<?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= htmlspecialchars($page_desc, ENT_QUOTES, 'UTF-8') ?></span></li>
        </ol>
    </div>
</header>

<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center" style="gap:8px;">
    <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
        <a href="<?= base_url('tracking_perizinan/instansi/kemenkes') ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Tracking Perizinan
        </a>
        <a href="<?= base_url('tracking_perizinan/master') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-database mr-1"></i> Master Dokumen Standar per Jenis
        </a>
    </div>
    <?php if ($can_manage): ?>
        <div class="d-flex flex-wrap" style="gap:6px;">
            <button type="button" class="btn btn-outline-success btn-sm font-weight-bold" data-toggle="modal" data-target="#modalBulkNamaDok">
                <i class="fas fa-paste mr-1"></i> Tambah Banyak (Paste)
            </button>
            <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="btnTambahNamaDok">
                <i class="fas fa-plus mr-1"></i> Tambah Nama Dokumen
            </button>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center bg-light" style="gap:8px;">
        <div class="font-weight-bold">
            <i class="fas fa-list mr-1"></i> Daftar Master Nama Dokumen (<?= count($nama_list) ?>)
        </div>
        <div style="width:260px; max-width:100%;">
            <input type="text" id="searchNamaDok" class="form-control form-control-sm" placeholder="Cari nama dokumen...">
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm mb-0" id="tblNamaDok">
                <thead class="thead-light">
                    <tr>
                        <th style="width:48px;" class="text-center">No</th>
                        <th>Nama Dokumen</th>
                        <th style="width:160px;">Kategori</th>
                        <th style="width:240px;">Keterangan</th>
                        <?php if ($can_manage): ?>
                            <th style="width:100px;" class="text-center">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($nama_list)): ?>
                        <tr>
                            <td colspan="<?= $can_manage ? 5 : 4 ?>" class="text-center text-muted py-4">
                                Belum ada database nama dokumen. Klik <strong>Tambah Nama Dokumen</strong> atau <strong>Tambah Banyak (Paste)</strong>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($nama_list as $idx => $row): ?>
                            <tr class="row-nama-dok">
                                <td class="text-center"><?= $idx + 1 ?></td>
                                <td class="font-weight-bold cell-nama"><?= htmlspecialchars($row->nama_dokumen, ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if (!empty($row->kategori)): ?>
                                        <span class="badge badge-info"><?= htmlspecialchars($row->kategori, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars((string) ($row->keterangan ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <?php if ($can_manage): ?>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-outline-primary btn-edit-ndok"
                                            data-json='<?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-del-ndok" data-id="<?= (int) $row->id ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($can_manage): ?>
<!-- MODAL TAMBAH / EDIT NAMA DOKUMEN -->
<div class="modal fade" id="modalNamaDok" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formNamaDok" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="titleModalNDok">Tambah Nama Dokumen</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="nd_id" value="0">
                <div class="form-group">
                    <label class="font-weight-bold">Nama Dokumen <span class="text-danger">*</span></label>
                    <input type="text" name="nama_dokumen" id="nd_nama" class="form-control" placeholder="Contoh: Certificate of Free Sale (CFS)" required>
                </div>
                <div class="form-group">
                    <label>Kategori (Opsional)</label>
                    <input type="text" name="kategori" id="nd_kat" class="form-control" placeholder="Contoh: Administrasi / Teknis / Kemenkes / BAPETEN">
                </div>
                <div class="form-group mb-0">
                    <label>Keterangan (Opsional)</label>
                    <textarea name="keterangan" id="nd_ket" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL BULK PASTE NAMA DOKUMEN -->
<div class="modal fade" id="modalBulkNamaDok" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formBulkNamaDok" class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-paste mr-1"></i> Tambah Banyak Nama Dokumen Sekaligus</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Kategori Default (Opsional)</label>
                    <input type="text" name="kategori" class="form-control" placeholder="Contoh: Kemenkes / BAPETEN / Umum">
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold">Daftar Nama Dokumen (1 baris = 1 nama dokumen) <span class="text-danger">*</span></label>
                    <textarea name="daftar_dokumen" class="form-control" rows="10" placeholder="1. Data Administrasi&#10;2. Salinan IPAK / IDAK&#10;3. Certificate of Free Sale (CFS)&#10;..." required></textarea>
                    <small class="form-text text-muted">Penomoran di awal baris otomatis dibersihkan. Nama yang sudah ada tidak akan diduplikasi.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success font-weight-bold">Simpan Semua</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    $('#searchNamaDok').on('input', function () {
        var q = ($(this).val() || '').toLowerCase();
        $('#tblNamaDok tbody tr.row-nama-dok').each(function () {
            var txt = $(this).text().toLowerCase();
            $(this).toggle(txt.indexOf(q) !== -1);
        });
    });

    $('#btnTambahNamaDok').on('click', function () {
        $('#titleModalNDok').text('Tambah Nama Dokumen');
        $('#nd_id').val(0);
        $('#nd_nama, #nd_kat, #nd_ket').val('');
        $('#modalNamaDok').modal('show');
    });

    $(document).on('click', '.btn-edit-ndok', function () {
        var d = $(this).data('json');
        $('#titleModalNDok').text('Edit Nama Dokumen');
        $('#nd_id').val(d.id || 0);
        $('#nd_nama').val(d.nama_dokumen || '');
        $('#nd_kat').val(d.kategori || '');
        $('#nd_ket').val(d.keterangan || '');
        $('#modalNamaDok').modal('show');
    });

    $('#formNamaDok').on('submit', function (e) {
        e.preventDefault();
        $.post('<?= base_url("tracking_perizinan/save_nama_dokumen") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else Swal.fire('Gagal', res.message || 'Gagal menyimpan.', 'error');
        }, 'json');
    });

    $('#formBulkNamaDok').on('submit', function (e) {
        e.preventDefault();
        $.post('<?= base_url("tracking_perizinan/bulk_nama_dokumen") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else Swal.fire('Gagal', res.message || 'Gagal menyimpan.', 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-del-ndok', function () {
        var id = $(this).data('id');
        Swal.fire({ title: 'Hapus nama dokumen ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
            .then(function (r) {
                if (!r.isConfirmed) return;
                $.post('<?= base_url("tracking_perizinan/delete_nama_dokumen") ?>', { id: id }, function (res) {
                    if (res.status === 'success') window.location.reload();
                    else Swal.fire('Gagal', res.message, 'error');
                }, 'json');
            });
    });
});
</script>
