<?php
defined('BASEPATH') or exit('No direct script access allowed');

$cnt3m = 0;
$cnt6m = 0;
$cnt1y = 0;
$cntExp = 0;
$cntAkl = 0;
$cntAkd = 0;
$today = date('Y-m-d');
foreach ($akl_list as $a) {
    $kat = strtoupper(trim((string) ($a['kategori'] ?? 'AKL')));
    if ($kat === 'AKD') $cntAkd++;
    else $cntAkl++;
    $ms = $a['milestone'];
    if ($ms) {
        if ($ms['code'] === '3_bulan') $cnt3m++;
        elseif ($ms['code'] === '6_bulan') $cnt6m++;
        elseif ($ms['code'] === '1_tahun') $cnt1y++;
    } elseif (!empty($a['tgl_akhir']) && $a['tgl_akhir'] !== '0000-00-00' && substr($a['tgl_akhir'], 0, 10) < $today) {
        $cntExp++;
    }
}
?>

<header class="page-header">
    <h2><i class="fas fa-bell"></i>&nbsp;<?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= htmlspecialchars($page_desc, ENT_QUOTES, 'UTF-8') ?></span></li>
        </ol>
    </div>
</header>

<div class="row mb-3">
    <div class="col-6 col-md-3 mb-2">
        <div class="card card-body py-2 px-3">
            <div class="small text-muted">Tahap 3 (≤ 3 Bulan)</div>
            <div class="h4 font-weight-bold text-danger mb-0"><?= $cnt3m ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="card card-body py-2 px-3">
            <div class="small text-muted">Tahap 2 (≤ 6 Bulan)</div>
            <div class="h4 font-weight-bold text-warning mb-0"><?= $cnt6m ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="card card-body py-2 px-3">
            <div class="small text-muted">Tahap 1 (≤ 1 Tahun)</div>
            <div class="h4 font-weight-bold text-info mb-0"><?= $cnt1y ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="card card-body py-2 px-3">
            <div class="small text-muted">Sudah Lewat Masa Berlaku</div>
            <div class="h4 font-weight-bold text-secondary mb-0"><?= $cntExp ?></div>
        </div>
    </div>
</div>

<?php if (!empty($is_admin)): ?>
<!-- INFO PENERIMA & CRON (KHUSUS ADMINISTRATOR) -->
<div class="card mb-3">
    <div class="card-body">
        <div class="row">
            <div class="col-lg-6 mb-3 mb-lg-0">
                <h6 class="font-weight-bold"><i class="fab fa-whatsapp text-success mr-1"></i> Target Penerima Pengingat Otomatis AKL &amp; AKD</h6>
                <div class="small mb-2">
                    <strong>1. Grup WA:</strong> <span class="badge badge-success"><?= htmlspecialchars($wa_group_target, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="small mb-2">
                    <strong>2. WA Pribadi Regulatory:</strong>
                    <?php if (empty($recipients)): ?>
                        <span class="text-danger">Belum ada nomor WA Regulatory terdeteksi. Tambahkan di kolom kanan.</span>
                    <?php else: ?>
                        <ul class="mb-0 pl-3">
                            <?php foreach ($recipients as $rc): ?>
                                <li><?= htmlspecialchars($rc['nama'], ENT_QUOTES, 'UTF-8') ?> (<code><?= htmlspecialchars($rc['phone'], ENT_QUOTES, 'UTF-8') ?></code> — <?= htmlspecialchars((string) $rc['jabatan'], ENT_QUOTES, 'UTF-8') ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <div class="small text-muted">
                    <strong>URL Cron Harian:</strong><br>
                    <code><?= htmlspecialchars($cron_url, ENT_QUOTES, 'UTF-8') ?></code>
                </div>
            </div>
            <div class="col-lg-6">
                <form id="formAklConfig">
                    <label class="small font-weight-bold">Nomor WA Tambahan Khusus Regulatory (Opsional)</label>
                    <div class="input-group input-group-sm mb-2">
                        <input type="text" name="akl_extra_wa_numbers" class="form-control" value="<?= htmlspecialchars($extra_numbers, ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: 0812xxxxxxxx, 0813xxxxxxxx (pisahkan koma)">
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </div>
                </form>
                <div class="mt-2">
                    <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btnTriggerAkl">
                        <i class="fas fa-paper-plane mr-1"></i> Cek &amp; Kirim Pengingat AKL &amp; AKD Sekarang
                    </button>
                    <small class="d-block text-muted mt-1">Tiap dokumen AKL/AKD hanya dikirim 1x per tahap (1 Tahun, 6 Bulan, 3 Bulan) untuk mencegah duplikasi.</small>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- TABEL DOKUMEN AKL & AKD -->
<div class="card mb-3">
    <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center bg-light" style="gap:8px;">
        <div class="font-weight-bold">
            Daftar Dokumen AKL &amp; AKD Aktif (Sumber: Dokumen Product &rarr; AKL / AKD)
        </div>
        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-primary btn-filter-kat" data-kat="ALL">Semua (<?= count($akl_list) ?>)</button>
            <button type="button" class="btn btn-outline-primary btn-filter-kat" data-kat="AKL">AKL (<?= $cntAkl ?>)</button>
            <button type="button" class="btn btn-outline-primary btn-filter-kat" data-kat="AKD">AKD (<?= $cntAkd ?>)</button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm mb-0" id="tblAklAkd">
                <thead class="thead-light">
                    <tr>
                        <th style="width:45px;" class="text-center">No</th>
                        <th style="width:75px;" class="text-center">Jenis</th>
                        <th>Nama Dokumen</th>
                        <th style="width:185px;">Masa Berlaku</th>
                        <th style="width:170px;">Status Pengingat</th>
                        <th style="width:190px;">Riwayat Terkirim</th>
                        <th style="width:85px;" class="text-center">Link</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($akl_list)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada dokumen kategori AKL / AKD yang aktif di Dokumen Product.</td></tr>
                    <?php else: ?>
                        <?php foreach ($akl_list as $idx => $a):
                            $kat = strtoupper(trim((string) ($a['kategori'] ?? 'AKL')));
                            $ms = $a['milestone'];
                            $tglMulai = (!empty($a['tgl_mulai']) && $a['tgl_mulai'] !== '0000-00-00') ? date('d-M-Y', strtotime($a['tgl_mulai'])) : '-';
                            $tglAkhir = (!empty($a['tgl_akhir']) && $a['tgl_akhir'] !== '0000-00-00') ? date('d-M-Y', strtotime($a['tgl_akhir'])) : '-';
                            $isExpired = (!empty($a['tgl_akhir']) && $a['tgl_akhir'] !== '0000-00-00' && substr($a['tgl_akhir'], 0, 10) < $today);
                        ?>
                            <tr class="row-akl-akd" data-kat="<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>">
                                <td class="text-center"><?= $idx + 1 ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $kat === 'AKD' ? 'badge-info' : 'badge-primary' ?>"><?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td class="font-weight-bold"><?= htmlspecialchars($a['nama_dokumen'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small"><?= $tglMulai ?> s/d <strong><?= $tglAkhir ?></strong></td>
                                <td>
                                    <?php if ($ms): ?>
                                        <?php
                                            $bCls = $ms['code'] === '3_bulan' ? 'badge-danger' : ($ms['code'] === '6_bulan' ? 'badge-warning' : 'badge-info');
                                        ?>
                                        <span class="badge <?= $bCls ?>"><?= htmlspecialchars($ms['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <div class="small text-muted">Sisa <?= (int) $ms['days_left'] ?> hari</div>
                                    <?php elseif ($isExpired): ?>
                                        <span class="badge badge-secondary">Sudah Habis</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Aman (&gt; 1 Tahun)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?php if (empty($a['sent_milestones'])): ?>
                                        <span class="text-muted">Belum pernah dikirim</span>
                                    <?php else: ?>
                                        <?php foreach ($a['sent_milestones'] as $sm): ?>
                                            <span class="badge badge-light border"><?= htmlspecialchars(explode(':', $sm)[0], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($a['file'])): ?>
                                        <a href="<?= htmlspecialchars($a['file'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-primary"><i class="fas fa-external-link-alt"></i> Buka</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- LOG PENGIRIMAN TERBARU -->
<div class="card">
    <div class="card-header py-2 font-weight-bold bg-light">Riwayat Pengiriman Pengingat AKL &amp; AKD Terbaru</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th style="width:155px;">Waktu</th>
                        <th style="width:160px;">Milestone</th>
                        <th style="width:180px;">Target</th>
                        <th>Ringkasan</th>
                        <th style="width:95px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_logs)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat pengiriman pengingat AKL.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_logs as $lg): ?>
                            <tr>
                                <td class="small"><?= htmlspecialchars($lg->created_at, ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small"><code><?= htmlspecialchars((string) $lg->milestone, ENT_QUOTES, 'UTF-8') ?></code></td>
                                <td class="small"><?= htmlspecialchars($lg->target, ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small"><?= htmlspecialchars((string) $lg->pesan_ringkas, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge badge-success"><?= htmlspecialchars($lg->status_kirim, ENT_QUOTES, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    $('.btn-filter-kat').on('click', function () {
        var kat = $(this).data('kat');
        $('.btn-filter-kat').removeClass('btn-primary').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-primary').addClass('btn-primary');
        $('#tblAklAkd tbody tr.row-akl-akd').each(function () {
            var rowKat = $(this).data('kat');
            $(this).toggle(kat === 'ALL' || rowKat === kat);
        });
    });

    $('#formAklConfig').on('submit', function (e) {
        e.preventDefault();
        $.post('<?= base_url("tracking_perizinan/save_akl_config") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else Swal.fire('Gagal', res.message, 'error');
        }, 'json');
    });

    $('#btnTriggerAkl').on('click', function () {
        Swal.fire({
            title: 'Jalankan Pengingat AKL?',
            text: 'Sistem akan mengirim WA untuk AKL yang masuk tahap 1 tahun / 6 bulan / 3 bulan sebelum habis dan belum pernah dikirim.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Jalankan',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            var $btn = $('#btnTriggerAkl').prop('disabled', true);
            $.post('<?= base_url("tracking_perizinan/trigger_reminder_akl") ?>', {}, function (res) {
                $btn.prop('disabled', false);
                Swal.fire(res.status === 'success' ? 'Selesai' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error')
                    .then(function () { window.location.reload(); });
            }, 'json').fail(function () {
                $btn.prop('disabled', false);
                Swal.fire('Error', 'Koneksi gagal.', 'error');
            });
        });
    });
});
</script>
