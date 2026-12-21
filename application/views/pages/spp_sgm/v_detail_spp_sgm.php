<?php
$meta      = Md_spp_sgm::statusMeta($spp->status);
$imgPath   = 'uploads/file_karyawan/ttd/';
$ttdPengaju = file_exists(FCPATH . $imgPath . 'ttd_' . $spp->created_by . '.png')
    ? base_url($imgPath . 'ttd_' . $spp->created_by . '.png')
    : base_url($imgPath . 'ttd_blank.png');

$ttdAcc = base_url($imgPath . 'ttd_notyet2.png');
if ((int) $spp->ttd_accounting === 1) {
    $ttdAcc = base_url($imgPath . 'ttd_' . Md_spp_sgm::ACCOUNTING_USER_ID . '.png');
} elseif ((int) $spp->ttd_accounting === 2) {
    $ttdAcc = base_url($imgPath . 'ttd_not.png');
}

$ttdDir = base_url($imgPath . 'ttd_notyet2.png');
if ((int) $spp->ttd_direktur === 1) {
    $ttdDir = base_url($imgPath . 'ttd_' . Md_spp_sgm::DIREKTUR_USER_ID . '.png');
} elseif ((int) $spp->ttd_direktur === 2) {
    $ttdDir = base_url($imgPath . 'ttd_not.png');
}

$step1Done = true;
$step2State = ((int) $spp->ttd_accounting === 1) ? 'done' : (((int) $spp->ttd_accounting === 2) ? 'rejected' : 'active');
$step3State = ((int) $spp->ttd_direktur === 1) ? 'done' : (((int) $spp->ttd_direktur === 2) ? 'rejected' : ($spp->status === Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR ? 'active' : 'pending'));
?>
<header class="page-header">
    <h2><i class="fas fa-file-invoice-dollar mr-2"></i><?= html_escape($page_title) ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><a href="<?= base_url('spp_sgm') ?>"><span>SPP Khusus SGM</span></a></li>
            <li><span><?= html_escape($spp->no_spp) ?></span></li>
        </ol>
    </div>
</header>

<style>
    .sgm-stepper { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
    .sgm-step { flex: 1 1 220px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; display: flex; align-items: center; gap: 12px; }
    .sgm-step-icon { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0; }
    .sgm-step.done { border-color: #86efac; background: #f0fdf4; }
    .sgm-step.done .sgm-step-icon { background: #16a34a; color: #fff; }
    .sgm-step.active { border-color: #93c5fd; background: #eff6ff; }
    .sgm-step.active .sgm-step-icon { background: #2563eb; color: #fff; }
    .sgm-step.rejected { border-color: #fca5a5; background: #fef2f2; }
    .sgm-step.rejected .sgm-step-icon { background: #dc2626; color: #fff; }
    .sgm-step.pending .sgm-step-icon { background: #e2e8f0; color: #64748b; }
    .sgm-doc-sheet { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(15,23,42,.06); font-family: 'Times New Roman', Georgia, serif; color: #000; }
    .sgm-doc-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .sgm-doc-table th, .sgm-doc-table td { border: 1px solid #000; padding: 8px 10px; vertical-align: top; }
    .sgm-doc-table thead th, .sgm-doc-table tfoot th { background: #2e9e44; color: #000; font-weight: bold; }
</style>

<div class="container-fluid px-0">
    <!-- Top Action Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
        <div class="d-flex align-items-center" style="gap: 10px;">
            <a href="<?= base_url('spp_sgm') ?>" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left mr-1"></i> Daftar SPP SGM</a>
            <span class="px-3 py-1 font-weight-bold" style="border-radius:999px; font-size:12.5px; color:<?= $meta['color'] ?>; background:<?= $meta['bg'] ?>;">
                Status: <?= html_escape($meta['label']) ?>
            </span>
        </div>
        <div class="d-flex flex-wrap" style="gap: 8px;">
            <?php if (!empty($approve_check['allowed'])): ?>
                <button type="button" class="btn btn-sm btn-success font-weight-bold" id="btn-approve-spp" data-stage="<?= html_escape($approve_check['stage']) ?>">
                    <i class="fas fa-check mr-1"></i>
                    <?= $approve_check['stage'] === 'accounting' ? 'Setujui (Accounting)' : 'Setujui (Direktur)' ?>
                </button>
                <button type="button" class="btn btn-sm btn-danger font-weight-bold" id="btn-reject-spp" data-stage="<?= html_escape($approve_check['stage']) ?>">
                    <i class="fas fa-times mr-1"></i> Tolak &amp; Kembalikan
                </button>
            <?php endif; ?>
            <?php if (!empty($can_revise)): ?>
                <a href="<?= base_url('spp_sgm/edit/' . (int) $spp->id) ?>" class="btn btn-sm btn-warning text-dark font-weight-bold">
                    <i class="fas fa-edit mr-1"></i> <?= $spp->status === Md_spp_sgm::STATUS_DITOLAK ? 'Revisi &amp; Ajukan Ulang' : 'Edit Pengajuan' ?>
                </a>
            <?php endif; ?>
            <a href="<?= base_url('spp_sgm/print_pdf/' . (int) $spp->id) ?>" target="_blank" class="btn btn-sm btn-primary">
                <i class="fas fa-file-pdf mr-1"></i> Cetak PDF
            </a>
            <?php if (!empty($can_delete)): ?>
                <button type="button" class="btn btn-sm btn-outline-danger" id="btn-delete-spp">
                    <i class="fas fa-trash mr-1"></i> Hapus
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Approval Progress Stepper -->
    <div class="sgm-stepper">
        <div class="sgm-step done">
            <div class="sgm-step-icon"><i class="fas fa-check"></i></div>
            <div>
                <div class="small text-muted font-weight-bold">1. Pengajuan Karyawan SGM</div>
                <div class="font-weight-bold text-dark"><?= html_escape($spp->pengaju_nama ?: '-') ?></div>
                <div class="small text-muted"><?= date('d/m/Y H:i', strtotime($spp->created_at)) ?> WIB</div>
            </div>
        </div>
        <div class="sgm-step <?= $step2State ?>">
            <div class="sgm-step-icon">
                <?= $step2State === 'done' ? '<i class="fas fa-check"></i>' : ($step2State === 'rejected' ? '<i class="fas fa-times"></i>' : '2') ?>
            </div>
            <div>
                <div class="small text-muted font-weight-bold">2. Verifikasi Accounting</div>
                <div class="font-weight-bold text-dark"><?= html_escape($spp->accounting_by_name ?: 'Meilina Safitri') ?></div>
                <div class="small text-muted">
                    <?php if ((int) $spp->ttd_accounting === 1 && !empty($spp->accounting_at)): ?>
                        Disetujui <?= date('d/m/Y H:i', strtotime($spp->accounting_at)) ?>
                    <?php elseif ((int) $spp->ttd_accounting === 2 && !empty($spp->accounting_at)): ?>
                        Ditolak <?= date('d/m/Y H:i', strtotime($spp->accounting_at)) ?>
                    <?php else: ?>
                        Menunggu pengecekan Accounting
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="sgm-step <?= $step3State ?>">
            <div class="sgm-step-icon">
                <?= $step3State === 'done' ? '<i class="fas fa-check"></i>' : ($step3State === 'rejected' ? '<i class="fas fa-times"></i>' : '3') ?>
            </div>
            <div>
                <div class="small text-muted font-weight-bold">3. Persetujuan Direktur</div>
                <div class="font-weight-bold text-dark"><?= html_escape($spp->direktur_by_name ?: 'Bob Ariyos') ?></div>
                <div class="small text-muted">
                    <?php if ((int) $spp->ttd_direktur === 1 && !empty($spp->direktur_at)): ?>
                        Disetujui <?= date('d/m/Y H:i', strtotime($spp->direktur_at)) ?>
                    <?php elseif ((int) $spp->ttd_direktur === 2 && !empty($spp->direktur_at)): ?>
                        Ditolak <?= date('d/m/Y H:i', strtotime($spp->direktur_at)) ?>
                    <?php elseif ($spp->status === Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR): ?>
                        Menunggu persetujuan Direktur
                    <?php else: ?>
                        Menunggu Accounting terlebih dahulu
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Rejection Alert -->
    <?php if ($spp->status === Md_spp_sgm::STATUS_DITOLAK && !empty($spp->alasan_penolakan)): ?>
        <div class="alert alert-danger shadow-sm mb-3" style="border-left:5px solid #dc2626; border-radius:8px;">
            <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:10px;">
                <div>
                    <h5 class="font-weight-bold mb-1"><i class="fas fa-ban mr-2"></i>Pengajuan SPP Ditolak &amp; Dikembalikan ke Pengaju</h5>
                    <div class="small mb-2">
                        Ditolak oleh <strong><?= html_escape($spp->rejected_by_name ?: '-') ?></strong>
                        (<?= $spp->rejected_stage === 'direktur' ? 'Director' : 'Accounting & Finance' ?>)
                        <?php if (!empty($spp->rejected_at)): ?> &bull; <?= date('d/m/Y H:i', strtotime($spp->rejected_at)) ?> WIB<?php endif; ?>
                    </div>
                    <p class="mb-0"><strong>Alasan Penolakan:</strong> <?= nl2br(html_escape($spp->alasan_penolakan)) ?></p>
                </div>
                <?php if (!empty($can_revise)): ?>
                    <a href="<?= base_url('spp_sgm/edit/' . (int) $spp->id) ?>" class="btn btn-sm btn-warning text-dark font-weight-bold">
                        <i class="fas fa-redo mr-1"></i> Revisi &amp; Ajukan Ulang
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Main Document Preview -->
        <div class="col-lg-8 mb-3">
            <div class="sgm-doc-sheet">
                <img src="<?= base_url('assets/img/sgm_atas.png') ?>" alt="Kop PT. Sumpah Gajah Mada" style="width:100%; display:block;">

                <div style="padding: 20px 32px 26px;">
                    <div class="text-center mb-3">
                        <div style="font-size:18px; font-weight:bold; text-decoration:underline; letter-spacing:.5px;">SURAT PERMINTAAN PEMBAYARAN</div>
                        <div style="font-size:15px; font-weight:bold; margin-top:4px;">No : <?= html_escape($spp->no_spp) ?></div>
                    </div>

                    <p style="font-size:14.5px; margin-bottom:14px;">
                        Dengan ini saya mengajukan permintaan pengeluaran DANA/CEK/GIRO/INTERNET BANKING untuk pembayaran sebagai berikut:
                    </p>

                    <table class="sgm-doc-table mb-3">
                        <thead>
                            <tr class="text-center">
                                <th style="width:24%;">Tanggal</th>
                                <th>Keterangan</th>
                                <th style="width:24%;">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $listItems = !empty($items) ? $items : [(object) [
                                'tanggal_pembayaran' => $spp->tanggal_pembayaran,
                                'keterangan'         => $spp->keterangan,
                                'nominal'            => $spp->total_nominal,
                            ]];
                            foreach ($listItems as $i => $it):
                                $rowDate = !empty($it->tanggal_pembayaran) ? $it->tanggal_pembayaran : ($i === 0 ? $spp->tanggal_pembayaran : null);
                            ?>
                                <tr>
                                    <td class="text-center">
                                        <?php if ($i === 0): ?>
                                            <div><?= date('d/m/Y', strtotime($spp->tanggal_pembayaran)) ?></div>
                                            <div style="font-weight:bold; margin-top:4px;">*Tgl. Efektif<br>Pembayaran</div>
                                        <?php elseif ($rowDate): ?>
                                            <?= date('d/m/Y', strtotime($rowDate)) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= nl2br(html_escape($it->keterangan)) ?></td>
                                    <td class="text-right"><?= html_escape(Md_spp_sgm::formatRupiah($it->nominal)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="text-center">TOTAL</th>
                                <th class="text-right"><?= html_escape(Md_spp_sgm::formatRupiah($spp->total_nominal)) ?></th>
                            </tr>
                        </tfoot>
                    </table>

                    <table style="width:100%; font-size:14.5px; margin-bottom:18px;">
                        <tr>
                            <td style="width:110px; vertical-align:top;">Terbilang :</td>
                            <td style="vertical-align:top;"><?= html_escape($spp->terbilang) ?></td>
                        </tr>
                    </table>

                    <div style="font-size:14.5px; margin-bottom:24px;">
                        <div style="font-weight:bold; margin-bottom:6px;">Rekening / Virtual Account Pembayaran :</div>
                        <table style="width:100%; font-size:14.5px;">
                            <tr>
                                <td style="width:155px;">Nama Bank</td>
                                <td style="width:14px;">:</td>
                                <td><?= html_escape($spp->nama_bank) ?></td>
                            </tr>
                            <tr>
                                <td>Nomor Rekening</td>
                                <td>:</td>
                                <td><?= html_escape($spp->no_rekening) ?></td>
                            </tr>
                            <tr>
                                <td>Atas Nama</td>
                                <td>:</td>
                                <td><?= html_escape($spp->atas_nama) ?></td>
                            </tr>
                        </table>
                    </div>

                    <div class="text-right mb-2" style="font-size:14.5px;">
                        <?= html_escape($spp->lokasi_pengajuan) ?>, <?= html_escape(indo_dates($spp->tanggal_pengajuan)) ?>
                    </div>

                    <table style="width:100%; font-size:14px; text-align:center;">
                        <tr>
                            <td style="width:33.3%;">Diajukan Oleh,</td>
                            <td style="width:33.3%;">Diverifikasi Oleh,</td>
                            <td style="width:33.3%;">Disetujui Oleh,</td>
                        </tr>
                        <tr style="height:82px;">
                            <td class="align-middle"><img src="<?= $ttdPengaju ?>" alt="TTD Pengaju" style="max-height:70px; max-width:140px;" onerror="this.style.display='none'"></td>
                            <td class="align-middle"><img src="<?= $ttdAcc ?>" alt="TTD Accounting" style="max-height:70px; max-width:140px;" onerror="this.style.display='none'"></td>
                            <td class="align-middle"><img src="<?= $ttdDir ?>" alt="TTD Direktur" style="max-height:70px; max-width:140px;" onerror="this.style.display='none'"></td>
                        </tr>
                        <tr>
                            <td><strong style="text-decoration:underline;"><?= html_escape($spp->pengaju_nama ?: '-') ?></strong></td>
                            <td><strong style="text-decoration:underline;"><?= html_escape($spp->accounting_by_name ?: 'Meilina Safitri') ?></strong></td>
                            <td><strong style="text-decoration:underline;"><?= html_escape($spp->direktur_by_name ?: 'Bob Ariyos') ?></strong></td>
                        </tr>
                        <tr>
                            <td><i><?= html_escape($spp->pengaju_jabatan ?: 'Karyawan SGM') ?></i></td>
                            <td><i>Accounting &amp; Finance</i></td>
                            <td><i>Director</i></td>
                        </tr>
                    </table>
                </div>

                <img src="<?= base_url('assets/img/sgm_bawah.png') ?>" alt="Footer PT. Sumpah Gajah Mada" style="width:100%; display:block;">
            </div>
        </div>

        <!-- Side Panel: Lampiran & Riwayat -->
        <div class="col-lg-4 mb-3">
            <!-- Lampiran Card -->
            <div class="card shadow-sm mb-3" style="border-radius:10px; border:1px solid #e2e8f0;">
                <div class="card-header bg-white font-weight-bold">
                    <i class="fas fa-paperclip text-success mr-1"></i> Lampiran Pendukung
                </div>
                <div class="card-body">
                    <?php if (empty($spp->lampiran_file) && empty($spp->lampiran_link)): ?>
                        <div class="text-muted small">Tidak ada lampiran yang dilampirkan.</div>
                    <?php else: ?>
                        <?php if (!empty($spp->lampiran_file)): ?>
                            <div class="mb-2">
                                <div class="small text-muted mb-1">File Lampiran:</div>
                                <a href="<?= base_url('spp_sgm/download_lampiran/' . (int) $spp->id) ?>" target="_blank" class="btn btn-sm btn-outline-primary btn-block text-left">
                                    <i class="fas fa-file-download mr-1"></i> <?= html_escape($spp->lampiran_nama ?: $spp->lampiran_file) ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($spp->lampiran_link)): ?>
                            <div>
                                <div class="small text-muted mb-1">Link Lampiran:</div>
                                <a href="<?= html_escape($spp->lampiran_link) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success btn-block text-left">
                                    <i class="fas fa-external-link-alt mr-1"></i> Buka Link Lampiran
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Catatan Approval -->
            <?php if (!empty($spp->catatan_accounting) || !empty($spp->catatan_direktur)): ?>
                <div class="card shadow-sm mb-3" style="border-radius:10px; border:1px solid #e2e8f0;">
                    <div class="card-header bg-white font-weight-bold">
                        <i class="fas fa-comment-dots text-primary mr-1"></i> Catatan Penyetuju
                    </div>
                    <div class="card-body small">
                        <?php if (!empty($spp->catatan_accounting)): ?>
                            <div class="mb-2">
                                <strong>Accounting (<?= html_escape($spp->accounting_by_name ?: 'Meilina Safitri') ?>):</strong><br>
                                <?= nl2br(html_escape($spp->catatan_accounting)) ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($spp->catatan_direktur)): ?>
                            <div>
                                <strong>Direktur (<?= html_escape($spp->direktur_by_name ?: 'Bob Ariyos') ?>):</strong><br>
                                <?= nl2br(html_escape($spp->catatan_direktur)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Riwayat Status -->
            <div class="card shadow-sm" style="border-radius:10px; border:1px solid #e2e8f0;">
                <div class="card-header bg-white font-weight-bold">
                    <i class="fas fa-history text-secondary mr-1"></i> Riwayat Pengajuan &amp; Approval
                </div>
                <div class="card-body p-3">
                    <?php if (empty($riwayat)): ?>
                        <div class="text-muted small">Belum ada riwayat.</div>
                    <?php else: ?>
                        <?php foreach (array_reverse($riwayat) as $rw):
                            $aksi = (string) ($rw['aksi'] ?? '');
                            $isRej = strpos($aksi, 'ditolak') !== false;
                            $isApp = strpos($aksi, 'disetujui') !== false;
                            $border = $isRej ? '#dc2626' : ($isApp ? '#16a34a' : '#2563eb');
                        ?>
                            <div class="mb-2 p-2" style="background:#f8fafc; border-left:3px solid <?= $border ?>; border-radius:4px; font-size:12.5px;">
                                <div class="d-flex justify-content-between">
                                    <strong><?= html_escape($rw['oleh'] ?? '-') ?></strong>
                                    <span class="text-muted" style="font-size:11px;"><?= !empty($rw['waktu']) ? date('d/m/Y H:i', strtotime($rw['waktu'])) : '' ?></span>
                                </div>
                                <?php if (!empty($rw['jabatan'])): ?>
                                    <div class="text-muted" style="font-size:11px;"><?= html_escape($rw['jabatan']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($rw['catatan'])): ?>
                                    <div class="mt-1"><?= nl2br(html_escape($rw['catatan'])) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var sppId = <?= (int) $spp->id ?>;

    $('#btn-approve-spp').on('click', function() {
        var stage = $(this).data('stage');
        var label = stage === 'accounting'
            ? 'Setujui sebagai Accounting (lanjut ke Direktur Bob Ariyos)?'
            : 'Setujui sebagai Direktur (Final & kirim notif WA ke pengaju)?';

        Swal.fire({
            title: 'Konfirmasi Persetujuan',
            text: label,
            icon: 'question',
            input: 'textarea',
            inputPlaceholder: 'Catatan opsional (boleh dikosongkan)...',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            confirmButtonText: 'Ya, Setujui',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed || result.value !== undefined) {
                if (result.dismiss) return;
                Swal.fire({ title: 'Memproses...', allowOutsideClick: false, showConfirmButton: false, didOpen: function() { Swal.showLoading(); } });
                $.ajax({
                    method: 'POST',
                    url: '<?= base_url('spp_sgm/approve/') ?>' + sppId,
                    dataType: 'JSON',
                    data: { catatan: result.value || '', csrf_token: token },
                    success: function(resp) { handleResponse(resp); },
                    error: function(xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Gagal memproses persetujuan.';
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            }
        });
    });

    $('#btn-reject-spp').on('click', function() {
        Swal.fire({
            title: 'Tolak & Kembalikan SPP SGM?',
            text: 'Pengajuan akan dikembalikan ke pengaju beserta alasan penolakan berikut:',
            icon: 'warning',
            input: 'textarea',
            inputPlaceholder: 'Tuliskan alasan penolakan (wajib diisi)...',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Ya, Tolak',
            cancelButtonText: 'Batal',
            inputValidator: function(val) {
                if (!val || !$.trim(val)) {
                    return 'Alasan penolakan wajib diisi!';
                }
            }
        }).then(function(result) {
            if (result.value) {
                Swal.fire({ title: 'Memproses...', allowOutsideClick: false, showConfirmButton: false, didOpen: function() { Swal.showLoading(); } });
                $.ajax({
                    method: 'POST',
                    url: '<?= base_url('spp_sgm/reject/') ?>' + sppId,
                    dataType: 'JSON',
                    data: { alasan_penolakan: $.trim(result.value), csrf_token: token },
                    success: function(resp) { handleResponse(resp); },
                    error: function(xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Gagal memproses penolakan.';
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            }
        });
    });

    $('#btn-delete-spp').on('click', function() {
        Swal.fire({
            title: 'Hapus Pengajuan SPP SGM?',
            text: 'Data pengajuan ini akan dihapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed || result.value) {
                $.ajax({
                    method: 'POST',
                    url: '<?= base_url('spp_sgm/delete/') ?>' + sppId,
                    dataType: 'JSON',
                    data: { csrf_token: token },
                    success: function(resp) { handleResponse(resp); },
                    error: function() { Swal.fire('Gagal', 'Gagal menghapus data.', 'error'); }
                });
            }
        });
    });
});
</script>
