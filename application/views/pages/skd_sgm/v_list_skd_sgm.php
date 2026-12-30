<?php
$badge = [
    Md_skd_sgm::STATUS_BARU      => ['primary', 'Baru Diajukan'],
    Md_skd_sgm::STATUS_DISETUJUI => ['success', 'Disetujui'],
    Md_skd_sgm::STATUS_DITOLAK   => ['danger', 'Ditolak'],
];
?>
<header class="page-header">
    <h2><i class="icons icon-doc"></i>&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><a href="<?= base_url('surat/lainnya') ?>"><span>Surat Lainnya</span></a></li>
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
</header>

<div class="row">
    <div class="col-12">
        <div class="table-card-container">
            <div class="table-top-bar">
                <div class="table-top-title">
                    <i class="fas fa-stamp text-success"></i> <?= $page_desc ?>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <select class="form-control form-control-sm" id="tahun" style="width: auto; font-weight: 600;">
                        <option value="">Semua Tahun</option>
                        <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--): ?>
                            <option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <?php if ($milik_sendiri): ?>
                        <a href="<?= base_url('skd_sgm/create') ?>" class="btn btn-sm btn-success text-nowrap">
                            <i class="fas fa-plus"></i> Tambah Surat
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered" id="tabel_skd_sgm">
                    <thead>
                        <tr>
                            <th width="40">#</th>
                            <th>Kode Surat</th>
                            <th>Perihal</th>
                            <th>Tanggal</th>
                            <th>Diajukan Oleh</th>
                            <th>Status</th>
                            <th width="70">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $i => $row): ?>
                            <tr>
                                <td class="text-center"><?= $i + 1 ?></td>
                                <td class="text-nowrap"><a href="<?= base_url('skd_sgm/detail/' . $row->id) ?>"><?= html_escape($row->kode) ?></a></td>
                                <td><?= html_escape($row->perihal) ?></td>
                                <td class="text-center text-nowrap" data-order="<?= $row->tgl_surat ?>"><?= date('d-m-Y', strtotime($row->tgl_surat)) ?></td>
                                <td><?= html_escape($row->nama_pengaju) ?></td>
                                <td class="text-center"><span class="badge badge-<?= $badge[$row->status][0] ?>"><?= $badge[$row->status][1] ?></span></td>
                                <td class="text-center">
                                    <?php if (Md_skd_sgm::canDelete($row, sessPenggunaId(), isAdmin())): ?>
                                        <button type="button" class="btn btn-sm btn-danger btn-hapus-skd" title="Hapus Data" data-id="<?= $row->id ?>"><i class="bx bx-trash"></i></button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    $('#tabel_skd_sgm').DataTable({ order: [] });

    $('#tahun').on('change', function () {
        window.location = '<?= base_url($milik_sendiri ? 'skd_sgm/pengajuan' : 'skd_sgm') ?>' + (this.value ? '?tahun=' + this.value : '');
    });

    $(document).on('click', '.btn-hapus-skd', function () {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Hapus surat ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya',
            cancelButtonText: 'Tidak'
        }).then(function (result) {
            if (!result.value) return;
            $.post('<?= base_url('skd_sgm/hapus/') ?>' + id, { csrf_token: token }, handleResponse, 'json')
                .fail(function () { Swal.fire('Error', 'Gagal menghapus surat.', 'error'); });
        });
    });
});
</script>
