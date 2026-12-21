<?php
$meta    = Md_spp_sgm::statusMeta($spp->status);
$imgPath = 'uploads/file_karyawan/ttd/';

$ttdPengaju = file_exists(FCPATH . $imgPath . 'ttd_' . (int) $spp->created_by . '.png')
    ? base_url($imgPath . 'ttd_' . (int) $spp->created_by . '.png')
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

$step2State = ((int) $spp->ttd_accounting === 1) ? 'done' : (((int) $spp->ttd_accounting === 2) ? 'rejected' : 'active');
$step3State = ((int) $spp->ttd_direktur === 1) ? 'done' : (((int) $spp->ttd_direktur === 2) ? 'rejected' : ($spp->status === Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR ? 'active' : 'pending'));

$borderTint = $spp->status === Md_spp_sgm::STATUS_DISETUJUI ? '#bbf7d0'
    : ($spp->status === Md_spp_sgm::STATUS_DITOLAK ? '#fecaca'
    : ($spp->status === Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR ? '#bae6fd' : '#fde68a'));
?>
<header class="page-header">
    <h2><i class="fas fa-file-invoice-dollar"></i> <?= html_escape($page_title) ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><a href="<?= base_url('spp_sgm') ?>"><span>SPP Khusus SGM</span></a></li>
            <li><span><?= html_escape($spp->no_spp) ?></span></li>
        </ol>
    </div>
</header>

<style>
    .sgm-det-wrap { font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; color: #0f172a; }
    .sgm-action-bar {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;
        padding: 13px 18px; margin-bottom: 16px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
    }
    .sgm-btn {
        display: inline-flex; align-items: center; gap: 6px;
        border-radius: 8px; padding: 7px 14px; font-size: 12.5px; font-weight: 700;
        text-decoration: none !important; transition: all .15s ease; cursor: pointer;
    }
    .sgm-btn:disabled { opacity: .65; cursor: not-allowed; }
    .sgm-btn.neutral { background: #f8fafc; color: #334155 !important; border: 1px solid #cbd5e1; }
    .sgm-btn.neutral:hover { background: #e2e8f0; color: #0f172a !important; }
    .sgm-btn.approve { background: #15803d; color: #ffffff !important; border: 1px solid #15803d; box-shadow: 0 3px 10px rgba(21,128,61,.22); }
    .sgm-btn.approve:hover { background: #166534; }
    .sgm-btn.reject { background: #dc2626; color: #ffffff !important; border: 1px solid #dc2626; }
    .sgm-btn.reject:hover { background: #b91c1c; }
    .sgm-btn.revise { background: #f59e0b; color: #ffffff !important; border: 1px solid #d97706; }
    .sgm-btn.revise:hover { background: #d97706; }
    .sgm-btn.pdf { background: #1e293b; color: #ffffff !important; border: 1px solid #1e293b; }
    .sgm-btn.pdf:hover { background: #0f172a; }
    .sgm-btn.del { background: #ffffff; color: #dc2626 !important; border: 1px solid #fecaca; }
    .sgm-btn.del:hover { background: #fef2f2; border-color: #f87171; }

    .sgm-status-pill {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 700;
        border: 1px solid transparent;
    }
    .sgm-status-dot { width: 7px; height: 7px; border-radius: 50%; }

    /* Stepper */
    .sgm-stepper-card {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;
        padding: 16px 20px; margin-bottom: 16px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .sgm-stepper { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    @media (max-width: 767px) { .sgm-stepper { grid-template-columns: 1fr; } }
    .sgm-step {
        border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px;
        display: flex; align-items: flex-start; gap: 12px; background: #ffffff;
    }
    .sgm-step-ico {
        width: 34px; height: 34px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-weight: 800; font-size: 13px; flex-shrink: 0; margin-top: 2px;
    }
    .sgm-step.done { border-color: #bbf7d0; background: #f0fdf4; }
    .sgm-step.done .sgm-step-ico { background: #16a34a; color: #ffffff; }
    .sgm-step.active { border-color: #93c5fd; background: #eff6ff; }
    .sgm-step.active .sgm-step-ico { background: #2563eb; color: #ffffff; }
    .sgm-step.rejected { border-color: #fecaca; background: #fef2f2; }
    .sgm-step.rejected .sgm-step-ico { background: #dc2626; color: #ffffff; }
    .sgm-step.pending { background: #f8fafc; }
    .sgm-step.pending .sgm-step-ico { background: #e2e8f0; color: #64748b; }

    /* Document Canvas & Paper Sheet */
    .sgm-paper-desk {
        background: #eef2f6; border: 1px solid #cbd5e1; border-radius: 14px;
        padding: 20px; overflow-x: auto;
    }
    .sgm-doc-sheet {
        background: #ffffff; min-width: 620px; max-width: 794px; margin: 0 auto;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.12);
        border: 1px solid #e2e8f0;
        font-family: 'Times New Roman', Georgia, serif; color: #000000;
    }
    .sgm-doc-body { padding: 22px 44px 32px; }
    .sgm-doc-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .sgm-doc-table th, .sgm-doc-table td { border: 1px solid #000000; padding: 8px 10px; vertical-align: top; color: #000000; }
    .sgm-doc-table thead th, .sgm-doc-table tfoot th { background: #2e9e44; color: #000000; font-weight: bold; }

    /* Right Side Cards */
    .sgm-side-sticky { position: sticky; top: 76px; }
    .sgm-side-card {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04); margin-bottom: 14px; overflow: hidden;
    }
    .sgm-side-head {
        background: #f8fafc; border-bottom: 1px solid #e2e8f0;
        padding: 11px 16px; font-size: 13px; font-weight: 800; color: #0f172a;
        display: flex; align-items: center; gap: 8px;
    }
    .sgm-side-body { padding: 14px 16px; }
    .sgm-sum-amount {
        font-size: 22px; font-weight: 800; color: #15803d;
        font-variant-numeric: tabular-nums; line-height: 1.2;
    }
    .sgm-kv { display: flex; justify-content: space-between; align-items: baseline; padding: 6px 0; border-bottom: 1px dashed #e2e8f0; font-size: 12.5px; gap: 10px; }
    .sgm-kv:last-child { border-bottom: 0; }
    .sgm-kv .k { color: #64748b; font-weight: 600; flex-shrink: 0; }
    .sgm-kv .v { color: #0f172a; font-weight: 700; text-align: right; word-break: break-word; }
    .sgm-copy-btn {
        background: #f1f5f9; border: 1px solid #cbd5e1; color: #334155;
        border-radius: 5px; padding: 1px 7px; font-size: 11px; font-weight: 700; cursor: pointer; margin-left: 4px;
    }
    .sgm-copy-btn:hover { background: #15803d; color: #ffffff; border-color: #15803d; }

    .sgm-attach-link {
        display: flex; align-items: center; gap: 10px; padding: 9px 12px;
        border-radius: 8px; border: 1px solid #e2e8f0; background: #f8fafc;
        color: #0f172a !important; text-decoration: none !important; font-size: 12.5px; font-weight: 600;
        transition: all .14s ease;
    }
    .sgm-attach-link:hover { border-color: #16a34a; background: #f0fdf4; color: #15803d !important; }

    .sgm-timeline-item { position: relative; padding-left: 18px; padding-bottom: 12px; border-left: 2px solid #e2e8f0; margin-left: 6px; }
    .sgm-timeline-item:last-child { border-left-color: transparent; padding-bottom: 0; }
    .sgm-timeline-dot {
        width: 10px; height: 10px; border-radius: 50%;
        position: absolute; left: -6px; top: 4px; border: 2px solid #ffffff;
    }
    .sgm-reject-alert {
        background: #fef2f2; border: 1px solid #fecaca; border-left: 5px solid #dc2626;
        border-radius: 12px; padding: 14px 18px; margin-bottom: 16px; color: #7f1d1d;
    }
</style>

<div class="container-fluid px-0 sgm-det-wrap">
    <!-- Top Action Bar -->
    <div class="sgm-action-bar">
        <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
            <?php if (!empty($can_access_persetujuan)): ?>
                <a href="<?= base_url('spp_sgm') ?>" class="sgm-btn neutral"><i class="fas fa-arrow-left"></i> Daftar SPP SGM</a>
            <?php else: ?>
                <a href="<?= base_url('spp_sgm/create') ?>" class="sgm-btn neutral"><i class="fas fa-plus"></i> Buat Pengajuan Baru</a>
            <?php endif; ?>
            <span class="font-weight-bold" style="font-size:14px; color:#0f172a;"><?= html_escape($spp->no_spp) ?></span>
            <span class="sgm-status-pill" style="color:<?= $meta['color'] ?>; background:<?= $meta['bg'] ?>; border-color:<?= $borderTint ?>;">
                <span class="sgm-status-dot" style="background:<?= $meta['color'] ?>;"></span>
                <?= html_escape($meta['label']) ?>
            </span>
            <?php if ((int) $spp->revisi_ke > 0): ?>
                <span class="small font-weight-bold px-2 py-1" style="background:#f1f5f9; color:#475569; border-radius:6px;">Revisi ke-<?= (int) $spp->revisi_ke ?></span>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <?php if (!empty($approve_check['allowed'])): ?>
                <button type="button" class="sgm-btn approve" id="btn-approve-spp" data-stage="<?= html_escape($approve_check['stage']) ?>">
                    <i class="fas fa-check-circle"></i>
                    <?= $approve_check['stage'] === 'accounting' ? 'Setujui (Accounting)' : 'Setujui (Direktur)' ?>
                </button>
                <button type="button" class="sgm-btn reject" id="btn-reject-spp" data-stage="<?= html_escape($approve_check['stage']) ?>">
                    <i class="fas fa-times-circle"></i> Tolak &amp; Kembalikan
                </button>
            <?php endif; ?>
            <?php if (!empty($can_revise)): ?>
                <a href="<?= base_url('spp_sgm/edit/' . (int) $spp->id) ?>" class="sgm-btn revise">
                    <i class="fas fa-edit"></i> <?= $spp->status === Md_spp_sgm::STATUS_DITOLAK ? 'Revisi & Ajukan Ulang' : 'Edit Pengajuan' ?>
                </a>
            <?php endif; ?>
            <a href="<?= base_url('spp_sgm/print_pdf/' . (int) $spp->id) ?>" target="_blank" class="sgm-btn pdf">
                <i class="fas fa-file-pdf"></i> Cetak PDF
            </a>
            <?php if (!empty($can_delete)): ?>
                <button type="button" class="sgm-btn del" id="btn-delete-spp">
                    <i class="fas fa-trash-alt"></i> Hapus
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Approval Progress Stepper -->
    <div class="sgm-stepper-card">
        <div class="sgm-stepper">
            <div class="sgm-step done">
                <div class="sgm-step-ico"><i class="fas fa-check"></i></div>
                <div>
                    <div class="small font-weight-bold" style="color:#15803d;">1. Pengajuan Karyawan SGM</div>
                    <div class="font-weight-bold" style="color:#0f172a; font-size:13.5px;"><?= html_escape($spp->pengaju_nama ?: '-') ?></div>
                    <div class="small" style="color:#64748b;"><?= date('d/m/Y H:i', strtotime($spp->created_at)) ?> WIB</div>
                </div>
            </div>
            <div class="sgm-step <?= $step2State ?>">
                <div class="sgm-step-ico">
                    <?= $step2State === 'done' ? '<i class="fas fa-check"></i>' : ($step2State === 'rejected' ? '<i class="fas fa-times"></i>' : '2') ?>
                </div>
                <div>
                    <div class="small font-weight-bold" style="color:<?= $step2State === 'done' ? '#15803d' : ($step2State === 'rejected' ? '#dc2626' : '#2563eb') ?>;">2. Verifikasi Accounting</div>
                    <div class="font-weight-bold" style="color:#0f172a; font-size:13.5px;">Meilina Safitri</div>
                    <div class="small" style="color:#64748b;">
                        <?php if ((int) $spp->ttd_accounting === 1 && !empty($spp->accounting_at)): ?>
                            Disetujui <?= date('d/m/Y H:i', strtotime($spp->accounting_at)) ?> WIB
                        <?php elseif ((int) $spp->ttd_accounting === 2 && !empty($spp->accounting_at)): ?>
                            Ditolak <?= date('d/m/Y H:i', strtotime($spp->accounting_at)) ?> WIB
                        <?php else: ?>
                            Menunggu verifikasi Accounting
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="sgm-step <?= $step3State ?>">
                <div class="sgm-step-ico">
                    <?= $step3State === 'done' ? '<i class="fas fa-check"></i>' : ($step3State === 'rejected' ? '<i class="fas fa-times"></i>' : '3') ?>
                </div>
                <div>
                    <div class="small font-weight-bold" style="color:<?= $step3State === 'done' ? '#15803d' : ($step3State === 'rejected' ? '#dc2626' : ($step3State === 'active' ? '#2563eb' : '#64748b')) ?>;">3. Persetujuan Direktur</div>
                    <div class="font-weight-bold" style="color:#0f172a; font-size:13.5px;">Bob Ariyos</div>
                    <div class="small" style="color:#64748b;">
                        <?php if ((int) $spp->ttd_direktur === 1 && !empty($spp->direktur_at)): ?>
                            Disetujui <?= date('d/m/Y H:i', strtotime($spp->direktur_at)) ?> WIB
                        <?php elseif ((int) $spp->ttd_direktur === 2 && !empty($spp->direktur_at)): ?>
                            Ditolak <?= date('d/m/Y H:i', strtotime($spp->direktur_at)) ?> WIB
                        <?php elseif ($spp->status === Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR): ?>
                            Menunggu persetujuan Direktur
                        <?php else: ?>
                            Menunggu Accounting terlebih dahulu
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Rejection Alert -->
    <?php if ($spp->status === Md_spp_sgm::STATUS_DITOLAK && !empty($spp->alasan_penolakan)): ?>
        <div class="sgm-reject-alert">
            <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap: 12px;">
                <div>
                    <div class="font-weight-bold mb-1" style="font-size:14.5px; color:#991b1b;">
                        <i class="fas fa-ban mr-2"></i>Pengajuan SPP Ditolak &amp; Dikembalikan ke Pengaju
                    </div>
                    <div class="small mb-2" style="color:#b91c1c;">
                        Ditolak oleh <strong><?= html_escape($spp->rejected_by_name ?: '-') ?></strong>
                        (<?= $spp->rejected_stage === 'direktur' ? 'Director' : 'Accounting & Finance' ?>)
                        <?php if (!empty($spp->rejected_at)): ?> &bull; <?= date('d/m/Y H:i', strtotime($spp->rejected_at)) ?> WIB<?php endif; ?>
                    </div>
                    <div style="font-size:13.5px;"><strong>Alasan Penolakan:</strong> <?= nl2br(html_escape($spp->alasan_penolakan)) ?></div>
                </div>
                <?php if (!empty($can_revise)): ?>
                    <a href="<?= base_url('spp_sgm/edit/' . (int) $spp->id) ?>" class="sgm-btn revise">
                        <i class="fas fa-redo"></i> Revisi &amp; Ajukan Ulang
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Left: Official A4 Document Preview -->
        <div class="col-xl-8 mb-3">
            <div class="sgm-paper-desk">
                <div class="sgm-doc-sheet">
                    <img src="<?= base_url('assets/img/spp_sgm_kop.png') ?>" alt="Kop PT. Sumpah Gajah Mada" style="width:100%; display:block;">

                    <div class="sgm-doc-body">
                        <div class="text-center mb-3">
                            <div style="font-size:18px; font-weight:bold; text-decoration:underline; letter-spacing:0.4px; color:#000;">SURAT PERMINTAAN PEMBAYARAN</div>
                            <div style="font-size:15px; font-weight:bold; margin-top:4px; color:#000;">No : <?= html_escape($spp->no_spp) ?></div>
                        </div>

                        <p style="font-size:14.5px; line-height:1.5; margin-bottom:14px; color:#000;">
                            Dengan ini saya mengajukan permintaan pengeluaran DANA/CEK/GIRO/INTERNET BANKING untuk pembayaran sebagai berikut:
                        </p>

                        <table class="sgm-doc-table mb-3">
                            <thead>
                                <tr class="text-center">
                                    <th style="width:23%;">Tanggal</th>
                                    <th>Keterangan</th>
                                    <th style="width:23%;">Nominal</th>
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
                                        <td class="text-right" style="vertical-align:middle; white-space:nowrap;"><?= html_escape(Md_spp_sgm::formatRupiah($it->nominal)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="2" class="text-center">TOTAL</th>
                                    <th class="text-right" style="white-space:nowrap;"><?= html_escape(Md_spp_sgm::formatRupiah($spp->total_nominal)) ?></th>
                                </tr>
                            </tfoot>
                        </table>

                        <table style="width:100%; font-size:14.5px; margin-bottom:20px; color:#000;">
                            <tr>
                                <td style="width:105px; vertical-align:top;">Terbilang :</td>
                                <td style="vertical-align:top;"><?= html_escape($spp->terbilang) ?></td>
                            </tr>
                        </table>

                        <div style="font-size:14.5px; margin-bottom:28px; color:#000;">
                            <div style="font-weight:bold; margin-bottom:6px;">Rekening / Virtual Account Pembayaran :</div>
                            <table style="width:100%; font-size:14.5px; color:#000;">
                                <tr>
                                    <td style="width:155px; padding:2px 0;">Nama Bank</td>
                                    <td style="width:14px; padding:2px 0;">:</td>
                                    <td style="padding:2px 0;"><?= html_escape($spp->nama_bank) ?></td>
                                </tr>
                                <tr>
                                    <td style="padding:2px 0;">Nomor Rekening</td>
                                    <td style="padding:2px 0;">:</td>
                                    <td style="padding:2px 0;"><?= html_escape($spp->no_rekening) ?></td>
                                </tr>
                                <tr>
                                    <td style="padding:2px 0;">Atas Nama</td>
                                    <td style="padding:2px 0;">:</td>
                                    <td style="padding:2px 0;"><?= html_escape($spp->atas_nama) ?></td>
                                </tr>
                            </table>
                        </div>

                        <div class="text-right mb-2" style="font-size:14.5px; color:#000;">
                            <?= html_escape($spp->lokasi_pengajuan) ?>, <?= html_escape(indo_dates($spp->tanggal_pengajuan)) ?>
                        </div>

                        <table style="width:100%; font-size:14px; text-align:center; color:#000;">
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
                                <td><strong style="text-decoration:underline;">Meilina Safitri</strong></td>
                                <td><strong style="text-decoration:underline;">Bob Ariyos</strong></td>
                            </tr>
                            <tr>
                                <td><i><?= html_escape($spp->pengaju_jabatan ?: 'Karyawan SGM') ?></i></td>
                                <td><i>Accounting &amp; Finance</i></td>
                                <td><i>Director</i></td>
                            </tr>
                        </table>
                    </div>

                    <img src="<?= base_url('assets/img/spp_sgm_footer.jpg') ?>" alt="Footer PT. Sumpah Gajah Mada" style="width:100%; display:block;">
                </div>
            </div>
        </div>

        <!-- Right: Transfer Summary, Lampiran, Notes, Audit Timeline -->
        <div class="col-xl-4 mb-3">
            <div class="sgm-side-sticky">
                <!-- Ringkasan Transfer -->
                <div class="sgm-side-card">
                    <div class="sgm-side-head">
                        <i class="fas fa-wallet" style="color:#15803d;"></i> Ringkasan Pembayaran
                    </div>
                    <div class="sgm-side-body">
                        <div class="small font-weight-bold mb-1" style="color:#64748b;">TOTAL NOMINAL DIBAYARKAN</div>
                        <div class="sgm-sum-amount mb-1"><?= html_escape(Md_spp_sgm::formatRupiah($spp->total_nominal)) ?></div>
                        <div class="small font-italic mb-3" style="color:#475569;"><?= html_escape($spp->terbilang) ?></div>

                        <div class="sgm-kv">
                            <span class="k">Tgl. Efektif</span>
                            <span class="v"><?= date('d/m/Y', strtotime($spp->tanggal_pembayaran)) ?></span>
                        </div>
                        <div class="sgm-kv">
                            <span class="k">Bank Tujuan</span>
                            <span class="v"><?= html_escape($spp->nama_bank) ?></span>
                        </div>
                        <div class="sgm-kv">
                            <span class="k">No. Rekening</span>
                            <span class="v">
                                <span id="rek-number-val"><?= html_escape($spp->no_rekening) ?></span>
                                <button type="button" class="sgm-copy-btn" id="btn-copy-rek" title="Salin nomor rekening"><i class="far fa-copy"></i> Salin</button>
                            </span>
                        </div>
                        <div class="sgm-kv">
                            <span class="k">Atas Nama</span>
                            <span class="v"><?= html_escape($spp->atas_nama) ?></span>
                        </div>
                        <div class="sgm-kv">
                            <span class="k">Pengajuan</span>
                            <span class="v"><?= html_escape($spp->lokasi_pengajuan) ?>, <?= date('d/m/Y', strtotime($spp->tanggal_pengajuan)) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Lampiran -->
                <div class="sgm-side-card">
                    <div class="sgm-side-head">
                        <i class="fas fa-paperclip" style="color:#0284c7;"></i> Lampiran Pendukung
                    </div>
                    <div class="sgm-side-body">
                        <?php if (empty($spp->lampiran_file) && empty($spp->lampiran_link)): ?>
                            <div class="small" style="color:#64748b;">Tidak ada lampiran yang dilampirkan.</div>
                        <?php else: ?>
                            <?php if (!empty($spp->lampiran_file)): ?>
                                <a href="<?= base_url('spp_sgm/download_lampiran/' . (int) $spp->id) ?>" target="_blank" class="sgm-attach-link mb-2">
                                    <i class="fas fa-file-download fa-lg" style="color:#2563eb;"></i>
                                    <div style="min-width:0; flex:1;">
                                        <div class="text-truncate"><?= html_escape($spp->lampiran_nama ?: $spp->lampiran_file) ?></div>
                                        <div class="small" style="color:#64748b; font-weight:500;">Klik untuk buka / unduh file</div>
                                    </div>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($spp->lampiran_link)): ?>
                                <a href="<?= html_escape($spp->lampiran_link) ?>" target="_blank" rel="noopener noreferrer" class="sgm-attach-link">
                                    <i class="fas fa-external-link-alt fa-lg" style="color:#15803d;"></i>
                                    <div style="min-width:0; flex:1;">
                                        <div class="text-truncate">Link Lampiran Eksternal</div>
                                        <div class="small text-truncate" style="color:#64748b; font-weight:500;"><?= html_escape($spp->lampiran_link) ?></div>
                                    </div>
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Catatan Penyetuju -->
                <?php if (!empty($spp->catatan_accounting) || !empty($spp->catatan_direktur)): ?>
                    <div class="sgm-side-card">
                        <div class="sgm-side-head">
                            <i class="fas fa-comment-dots" style="color:#15803d;"></i> Catatan Penyetuju
                        </div>
                        <div class="sgm-side-body small" style="color:#1e293b;">
                            <?php if (!empty($spp->catatan_accounting)): ?>
                                <div class="mb-2">
                                    <div class="font-weight-bold" style="color:#0f172a;">Accounting (<?= html_escape($spp->accounting_by_name ?: 'Meilina Safitri') ?>)</div>
                                    <div><?= nl2br(html_escape($spp->catatan_accounting)) ?></div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($spp->catatan_direktur)): ?>
                                <div>
                                    <div class="font-weight-bold" style="color:#0f172a;">Direktur (<?= html_escape($spp->direktur_by_name ?: 'Bob Ariyos') ?>)</div>
                                    <div><?= nl2br(html_escape($spp->catatan_direktur)) ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Riwayat Approval -->
                <div class="sgm-side-card">
                    <div class="sgm-side-head">
                        <i class="fas fa-history" style="color:#475569;"></i> Riwayat Pengajuan &amp; Approval
                    </div>
                    <div class="sgm-side-body">
                        <?php if (empty($riwayat)): ?>
                            <div class="small" style="color:#64748b;">Belum ada riwayat.</div>
                        <?php else: ?>
                            <?php foreach (array_reverse($riwayat) as $rw):
                                $aksi  = (string) ($rw['aksi'] ?? '');
                                $isRej = strpos($aksi, 'ditolak') !== false;
                                $isApp = strpos($aksi, 'disetujui') !== false;
                                $dot   = $isRej ? '#dc2626' : ($isApp ? '#16a34a' : '#2563eb');
                            ?>
                                <div class="sgm-timeline-item">
                                    <span class="sgm-timeline-dot" style="background:<?= $dot ?>;"></span>
                                    <div class="d-flex justify-content-between align-items-baseline" style="gap:6px;">
                                        <strong style="font-size:12.5px; color:#0f172a;"><?= html_escape($rw['oleh'] ?? '-') ?></strong>
                                        <span style="font-size:11px; color:#64748b; white-space:nowrap;"><?= !empty($rw['waktu']) ? date('d/m/Y H:i', strtotime($rw['waktu'])) : '' ?></span>
                                    </div>
                                    <?php if (!empty($rw['jabatan'])): ?>
                                        <div style="font-size:11px; color:#64748b;"><?= html_escape($rw['jabatan']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($rw['catatan'])): ?>
                                        <div style="font-size:12px; color:#334155; margin-top:3px; line-height:1.4;"><?= nl2br(html_escape($rw['catatan'])) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var sppId = <?= (int) $spp->id ?>;

    $('#btn-copy-rek').on('click', function() {
        var text = $.trim($('#rek-number-val').text());
        var $btn = $(this);
        if (!text) return;
        var done = function() {
            $btn.html('<i class="fas fa-check"></i> Disalin');
            setTimeout(function() { $btn.html('<i class="far fa-copy"></i> Salin'); }, 1800);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done);
        } else {
            var $tmp = $('<input>').val(text).appendTo('body').select();
            document.execCommand('copy');
            $tmp.remove();
            done();
        }
    });

    $('#btn-approve-spp').on('click', function() {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        var stage = $btn.data('stage');
        var label = stage === 'accounting'
            ? 'Setujui sebagai Accounting? Pengajuan akan diteruskan ke Direktur (Bob Ariyos).'
            : 'Setujui sebagai Direktur (Final)? Notifikasi WA akan dikirim ke pengaju.';

        Swal.fire({
            title: 'Konfirmasi Persetujuan',
            text: label,
            icon: 'question',
            input: 'textarea',
            inputPlaceholder: 'Catatan opsional (boleh dikosongkan)...',
            showCancelButton: true,
            confirmButtonColor: '#15803d',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Setujui',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.dismiss) return;
            if (result.isConfirmed || result.value !== undefined) {
                $btn.prop('disabled', true);
                Swal.fire({ title: 'Memproses Persetujuan...', allowOutsideClick: false, showConfirmButton: false, didOpen: function() { Swal.showLoading(); } });
                $.ajax({
                    method: 'POST',
                    url: '<?= base_url('spp_sgm/approve/') ?>' + sppId,
                    dataType: 'JSON',
                    data: { catatan: result.value || '', csrf_token: token },
                    success: function(resp) {
                        if (!resp || resp.status !== 'success') $btn.prop('disabled', false);
                        handleResponse(resp);
                    },
                    error: function(xhr) {
                        $btn.prop('disabled', false);
                        var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Gagal memproses persetujuan.';
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            }
        });
    });

    $('#btn-reject-spp').on('click', function() {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;

        Swal.fire({
            title: 'Tolak & Kembalikan SPP SGM?',
            text: 'Pengajuan akan dikembalikan ke pengaju beserta alasan penolakan:',
            icon: 'warning',
            input: 'textarea',
            inputPlaceholder: 'Tuliskan alasan penolakan (wajib diisi)...',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Tolak',
            cancelButtonText: 'Batal',
            inputValidator: function(val) {
                if (!val || !$.trim(val)) {
                    return 'Alasan penolakan wajib diisi!';
                }
            }
        }).then(function(result) {
            if (result.dismiss || !result.value) return;
            $btn.prop('disabled', true);
            Swal.fire({ title: 'Memproses Penolakan...', allowOutsideClick: false, showConfirmButton: false, didOpen: function() { Swal.showLoading(); } });
            $.ajax({
                method: 'POST',
                url: '<?= base_url('spp_sgm/reject/') ?>' + sppId,
                dataType: 'JSON',
                data: { alasan_penolakan: $.trim(result.value), csrf_token: token },
                success: function(resp) {
                    if (!resp || resp.status !== 'success') $btn.prop('disabled', false);
                    handleResponse(resp);
                },
                error: function(xhr) {
                    $btn.prop('disabled', false);
                    var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Gagal memproses penolakan.';
                    Swal.fire('Gagal', msg, 'error');
                }
            });
        });
    });

    $('#btn-delete-spp').on('click', function() {
        var $btn = $(this);
        if ($btn.prop('disabled')) return;

        Swal.fire({
            title: 'Hapus Pengajuan SPP SGM?',
            text: 'Data pengajuan ini akan dihapus dari daftar.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed || result.value) {
                $btn.prop('disabled', true);
                $.ajax({
                    method: 'POST',
                    url: '<?= base_url('spp_sgm/delete/') ?>' + sppId,
                    dataType: 'JSON',
                    data: { csrf_token: token },
                    success: function(resp) {
                        if (!resp || resp.status !== 'success') $btn.prop('disabled', false);
                        handleResponse(resp);
                    },
                    error: function() {
                        $btn.prop('disabled', false);
                        Swal.fire('Gagal', 'Gagal menghapus data.', 'error');
                    }
                });
            }
        });
    });
});
</script>
