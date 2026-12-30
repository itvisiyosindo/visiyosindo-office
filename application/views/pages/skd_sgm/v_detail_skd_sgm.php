<header class="page-header">
    <h2><i class="icons icon-doc"></i>&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><a href="<?= base_url('surat/lainnya') ?>"><span>Surat Lainnya</span></a></li>
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
</header>

<div class="col-xl-10 mx-auto">
    <div class="card-body bg-white" style="padding: 5%;">
        <?php include __DIR__ . '/_isi_surat.php'; ?>
        <hr>
        <div class="d-flex flex-wrap justify-content-end" style="gap: 10px;">
            <button type="button" onclick="window.history.back()" class="btn btn-secondary mr-auto">Kembali</button>
            <a href="<?= base_url('skd_sgm/cetak/' . $surat->id) ?>" target="_blank" class="btn btn-warning"><i class="fas fa-print"></i> Cetak</a>
            <?php if ((int) $surat->status === Md_skd_sgm::STATUS_BARU): ?>
                <button type="button" class="btn btn-info btn-aksi-skd" data-aksi="kirim_notif" data-tanya="Kirim ulang notifikasi ke penandatangan?"><i class="fas fa-bell"></i> Kirim Ulang Notif</button>
            <?php endif; ?>
            <?php if ($can_decide): ?>
                <button type="button" class="btn btn-danger btn-aksi-skd" data-aksi="tolak" data-tanya="Tolak Surat Keputusan Direksi SGM?"><i class="fas fa-times"></i> Tolak</button>
                <button type="button" class="btn btn-success btn-aksi-skd" data-aksi="setujui" data-tanya="Setujui Surat Keputusan Direksi SGM?"><i class="fas fa-check"></i> Setujui</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    $('.btn-aksi-skd').on('click', function () {
        var aksi = $(this).data('aksi');
        Swal.fire({
            title: $(this).data('tanya'),
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya',
            cancelButtonText: 'Tidak'
        }).then(function (result) {
            if (!result.value) return;
            $.post('<?= base_url('skd_sgm/') ?>' + aksi + '/<?= (int) $surat->id ?>', { csrf_token: token }, handleResponse, 'json')
                .fail(function () { Swal.fire('Error', 'Gagal memproses surat.', 'error'); });
        });
    });
});
</script>
