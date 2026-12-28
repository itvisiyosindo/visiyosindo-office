<header class="page-header">
    <h2><i class="fas fa-file-contract"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
</header>

<div class="row">
    <div class="col-12">
        <section class="card">
            <header class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title mb-0">Daftar PKWT</h2>
                <a href="<?= base_url('pkwt/create') ?>" class="btn btn-sm btn-success">
                    <i class="fas fa-plus"></i> Buat PKWT Baru
                </a>
            </header>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tbl_pkwt" class="table table-bordered table-striped table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th width="45" class="text-center">#</th>
                                <th>Nomor Surat</th>
                                <th>Nama Pegawai (Pihak II)</th>
                                <th>Posisi</th>
                                <th class="text-center">Masa Kontrak</th>
                                <th class="text-right">Upah Pokok</th>
                                <th class="text-center">Status TTD</th>
                                <th width="190" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($list_pkwt)): ?>
                                <?php foreach ($list_pkwt as $i => $row): ?>
                                    <tr>
                                        <td class="text-center"><?= $i + 1 ?></td>
                                        <td><strong><?= htmlspecialchars($row->nomor_surat) ?></strong></td>
                                        <td><?= htmlspecialchars($row->pihak2_nama) ?></td>
                                        <td><?= htmlspecialchars($row->posisi ?: '-') ?></td>
                                        <td class="text-center">
                                            <?= $row->tgl_mulai ? date('d/m/Y', strtotime($row->tgl_mulai)) : '-' ?>
                                            s/d
                                            <?= $row->tgl_selesai ? date('d/m/Y', strtotime($row->tgl_selesai)) : '-' ?>
                                        </td>
                                        <td class="text-right">Rp <?= number_format((int) $row->upah_pokok, 0, ',', '.') ?></td>
                                        <td class="text-center">
                                            <?php if ((int)$row->ttd_pihak1 === 1): ?>
                                                <span class="badge badge-success">Selesai (TTD Lengkap)</span>
                                            <?php elseif ((int)$row->ttd_pihak2 === 1): ?>
                                                <span class="badge badge-info">Menunggu TTD Pihak I</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Menunggu TTD Pihak II</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= base_url('pkwt/detail/' . $row->id) ?>" class="btn btn-sm btn-info" title="Detail & TTD">
                                                <i class="fas fa-signature"></i>
                                            </a>
                                            <a href="<?= base_url('pkwt/print_pkwt/' . $row->id) ?>" target="_blank" class="btn btn-sm btn-primary" title="Cetak / PDF">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <a href="<?= base_url('pkwt/edit/' . $row->id) ?>" class="btn btn-sm btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if (in_array((int) sessPenggunaId(), array(58, 771, 69, 744), true)): ?>
                                            <button type="button" class="btn btn-sm btn-danger btn-delete-pkwt" data-id="<?= $row->id ?>" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Belum ada data PKWT. Klik "Buat PKWT Baru" untuk memulai.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    $(document).on('click', '.btn-delete-pkwt', function() {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Hapus PKWT ini?',
            text: 'Data yang dihapus tidak dapat dikembalikan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.post('<?= base_url('pkwt/delete/') ?>' + id, { csrf_token: token }, function(res) {
                    if (res && res.status === 'success') {
                        Swal.fire('Berhasil', res.message, 'success').then(function() { location.reload(); });
                    } else {
                        Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menghapus.', 'error');
                    }
                }, 'json');
            }
        });
    });
});
</script>
