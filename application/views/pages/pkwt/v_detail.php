<header class="page-header">
    <h2><i class="fas fa-file-signature"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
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
                <div>
                    <h2 class="card-title mb-0"><?= htmlspecialchars($pkwt->nomor_surat) ?></h2>
                    <small class="text-muted">Pihak II: <?= htmlspecialchars($pkwt->pihak2_nama) ?> • Posisi: <?= htmlspecialchars($pkwt->posisi ?: '-') ?></small>
                </div>
                <div class="d-flex" style="gap:8px;">
                    <a href="<?= base_url('pkwt/print_pkwt/' . $pkwt->id) ?>" target="_blank" class="btn btn-sm btn-primary">
                        <i class="fas fa-print"></i> Cetak / PDF
                    </a>
                    <a href="<?= base_url('pkwt') ?>" class="btn btn-sm btn-secondary">Kembali</a>
                </div>
            </header>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card border">
                            <div class="card-body">
                                <h5 class="font-weight-bold mb-1">1. Tanda Tangan Pihak Kedua (Pegawai)</h5>
                                <p class="text-muted mb-2"><?= htmlspecialchars($pkwt->pihak2_nama) ?></p>
                                <?php if ((int)$pkwt->ttd_pihak2 === 1): ?>
                                    <span class="badge badge-success">Sudah Ditandatangani</span>
                                    <small class="text-muted d-block mt-1">Waktu: <?= $pkwt->ttd_pihak2_at ?></small>
                                <?php else: ?>
                                    <span class="badge badge-warning mb-2">Menunggu Tanda Tangan Pihak Kedua</span><br>
                                    <?php if ((int)sessPenggunaId() === (int)$pkwt->pengguna_id || isAdmin() || isHrd()): ?>
                                        <button type="button" class="btn btn-sm btn-success btn-sign-pkwt" data-pihak="pihak2">
                                            <i class="fas fa-signature"></i> Tanda Tangani (Pihak Kedua)
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border">
                            <div class="card-body">
                                <h5 class="font-weight-bold mb-1">2. Tanda Tangan Pihak Pertama (Perusahaan)</h5>
                                <p class="text-muted mb-2"><?= htmlspecialchars($pkwt->pihak1_nama) ?> (<?= htmlspecialchars($pkwt->pihak1_jabatan) ?>)</p>
                                <?php if ((int)$pkwt->ttd_pihak1 === 1): ?>
                                    <span class="badge badge-success">Sudah Ditandatangani</span>
                                    <small class="text-muted d-block mt-1">Waktu: <?= $pkwt->ttd_pihak1_at ?></small>
                                <?php elseif ((int)$pkwt->ttd_pihak2 !== 1): ?>
                                    <span class="badge badge-secondary">Menunggu Pihak Kedua Tanda Tangan</span>
                                <?php else: ?>
                                    <span class="badge badge-info mb-2">Menunggu Tanda Tangan Pihak Pertama</span><br>
                                    <?php if ((int)sessPenggunaId() === (int)($pkwt->pihak1_id ?: 54) || isAdmin()): ?>
                                        <button type="button" class="btn btn-sm btn-primary btn-sign-pkwt" data-pihak="pihak1">
                                            <i class="fas fa-signature"></i> Tanda Tangani (Pihak Pertama)
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="alert alert-light border mb-4">
                    <small class="text-muted"><em>*Kontrak ini menggunakan <strong>e-Meterai</strong> dan dianggap sah sesuai regulasi peraturan perundang-undangan yang berlaku.</em></small>
                </div>

                <hr>
                <h5 class="font-weight-bold mb-3"><i class="fas fa-eye"></i> Preview Isi Dokumen PKWT</h5>
                <div class="border p-4 bg-white" style="font-family:'Times New Roman', Times, serif; font-size:11pt; line-height:1.5; color:#000;">
                    <div class="text-center font-weight-bold" style="font-size:12pt;">
                        PERJANJIAN KERJA WAKTU TERTENTU (PKWT)<br>BAGI PEGAWAI TIDAK TETAP
                    </div>
                    <div class="text-center mb-3">Nomor : <?= htmlspecialchars($pkwt->nomor_surat) ?></div>
                    <p><strong>PIHAK PERTAMA:</strong> <?= htmlspecialchars($pkwt->pihak1_nama) ?> (<?= htmlspecialchars($pkwt->pihak1_jabatan) ?> - <?= htmlspecialchars($pkwt->pihak1_perusahaan) ?>)</p>
                    <p><strong>PIHAK KEDUA:</strong> <?= htmlspecialchars($pkwt->pihak2_nama) ?> | NIK: <?= htmlspecialchars((string)$pkwt->pihak2_nik) ?> | Posisi: <?= htmlspecialchars((string)$pkwt->posisi) ?></p>
                    <hr>
                    <div><?= $ketentuan ?></div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    $(document).on('click', '.btn-sign-pkwt', function() {
        var pihak = $(this).data('pihak');
        var label = pihak === 'pihak2' ? 'Pihak Kedua' : 'Pihak Pertama';
        Swal.fire({
            title: 'Tanda Tangani PKWT?',
            text: 'Anda akan menandatangani dokumen PKWT ini sebagai ' + label + '.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Tanda Tangani',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.post('<?= base_url('pkwt/sign/' . $pkwt->id) ?>', {
                    pihak: pihak,
                    csrf_token: token
                }, function(res) {
                    if (res && res.status === 'success') {
                        Swal.fire('Berhasil', res.message, 'success').then(function() { location.reload(); });
                    } else {
                        Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal memproses tanda tangan.', 'error');
                    }
                }, 'json').fail(function(xhr) {
                    Swal.fire('Error', 'Terjadi kesalahan server (' + xhr.status + ').', 'error');
                });
            }
        });
    });
});
</script>
