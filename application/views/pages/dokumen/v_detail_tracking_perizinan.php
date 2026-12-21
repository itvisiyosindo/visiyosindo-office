<?php
defined('BASEPATH') or exit('No direct script access allowed');

$idTrackingEnc = encrypt($tracking->id);
$defaultLokasiSk = !empty($tracking->nama_instansi_lengkap) ? $tracking->nama_instansi_lengkap : $tracking->nama_instansi;
$statusBadge = [
    'proses'  => ['label' => 'Proses',  'cls' => 'badge-primary'],
    'revisi'  => ['label' => 'Revisi',  'cls' => 'badge-warning'],
    'selesai' => ['label' => 'Selesai', 'cls' => 'badge-success'],
    'batal'   => ['label' => 'Batal',   'cls' => 'badge-secondary'],
];
$stHead = $statusBadge[$tracking->status] ?? $statusBadge['proses'];

$kontrolBadge = [
    'terjadwal'    => ['label' => 'Terjadwal',    'cls' => 'badge-info'],
    'selesai'      => ['label' => 'Selesai',      'cls' => 'badge-primary'],
    'perlu_revisi' => ['label' => 'Perlu Revisi', 'cls' => 'badge-warning'],
    'disetujui'    => ['label' => 'Disetujui / OK', 'cls' => 'badge-success'],
];

$reqStatusBadge = [
    'diminta'    => ['label' => 'Menunggu Internal', 'cls' => 'badge-warning'],
    'proses'     => ['label' => 'Sedang Diproses',   'cls' => 'badge-info'],
    'diserahkan' => ['label' => 'Sudah Diserahkan',  'cls' => 'badge-primary'],
    'revisi'     => ['label' => 'Perlu Revisi',      'cls' => 'badge-danger'],
    'diterima'   => ['label' => 'Diterima / OK',     'cls' => 'badge-success'],
];
?>

<style>
    .tp-doc-row-saved { background-color: #f0fdf4 !important; transition: background-color 0.6s ease; }
    .tp-inline-input { font-size: 0.82rem; padding: 4px 7px; height: auto; }
</style>

<header class="page-header">
    <h2><i class="fas fa-clipboard-check"></i>&nbsp;<?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= htmlspecialchars($page_desc, ENT_QUOTES, 'UTF-8') ?></span></li>
        </ol>
    </div>
</header>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
    <div>
        <a href="<?= base_url('tracking_perizinan/instansi/' . $tracking->kode_instansi) ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Kembali ke <?= htmlspecialchars($tracking->nama_instansi, ENT_QUOTES, 'UTF-8') ?>
        </a>
        <?php if ($can_manage): ?>
            <button type="button" class="btn btn-outline-primary btn-sm ml-1" data-toggle="modal" data-target="#modalEditHeader">
                <i class="fas fa-edit mr-1"></i> Edit Info Perizinan
            </button>
        <?php endif; ?>
        <?php
        $icwTpRef = json_encode([
            'ref_type'          => 'tracking_perizinan',
            'ref_id'            => (string) $tracking->id,
            'title'             => 'Izin: ' . (string) $tracking->nama_produk,
            'ref_label'         => trim($tracking->kode_tracking . ' - ' . $tracking->nama_produk . ' (' . $tracking->nama_instansi . ')'),
            'ref_url'           => 'tracking_perizinan/detail/' . $idTrackingEnc,
            'suggested_members' => array_values(array_filter([(int) ($tracking->created_by ?? 0)])),
        ], JSON_UNESCAPED_UNICODE);
        ?>
        <button type="button" class="btn btn-primary btn-sm ml-1 font-weight-bold" onclick="window.openInternalChatForRef && window.openInternalChatForRef(<?= htmlspecialchars($icwTpRef, ENT_QUOTES, 'UTF-8') ?>)">
            <i class="fas fa-comments mr-1"></i> Diskusikan di Chat
        </button>
    </div>
    <?php if ($can_manage): ?>
        <div>
            <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btnSendTrackingWa">
                <i class="fab fa-whatsapp mr-1"></i> Kirim Notif WA Keseluruhan (<?= htmlspecialchars($wa_group_target, ENT_QUOTES, 'UTF-8') ?>)
            </button>
        </div>
    <?php endif; ?>
</div>

<!-- RINGKASAN HEADER -->
<div class="card mb-3">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-lg-8 mb-2 mb-lg-0">
                <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
                    <span class="badge badge-dark"><?= htmlspecialchars($tracking->kode_tracking, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="badge badge-info"><?= htmlspecialchars($tracking->nama_instansi, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="badge badge-primary"><?= htmlspecialchars($tracking->nama_jenis, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="badge <?= $stHead['cls'] ?>"><?= $stHead['label'] ?></span>
                </div>
                <h4 class="font-weight-bold text-dark mt-2 mb-1"><?= htmlspecialchars($tracking->nama_produk, ENT_QUOTES, 'UTF-8') ?></h4>
                <div class="small text-muted">
                    <strong>No. Pengajuan:</strong> <?= htmlspecialchars($tracking->no_pengajuan ?: '-', ENT_QUOTES, 'UTF-8') ?>
                    &nbsp;|&nbsp;
                    <strong>PIC Regulatory:</strong> <?= htmlspecialchars($tracking->pic_regulatory ?: '-', ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php if (!empty($tracking->catatan_umum)): ?>
                    <div class="small text-dark mt-1"><strong>Catatan:</strong> <?= nl2br(htmlspecialchars($tracking->catatan_umum, ENT_QUOTES, 'UTF-8')) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-lg-4">
                <div class="p-3 rounded" style="background:#f8fafc; border:1px solid #e2e8f0;">
                    <div class="d-flex justify-content-between small font-weight-bold mb-1">
                        <span>Kelengkapan Dokumen</span>
                        <span><?= $summary['lengkap'] ?>/<?= $summary['total'] ?> (<?= $summary['pct'] ?>%)</span>
                    </div>
                    <div class="progress mb-2" style="height:10px;">
                        <div class="progress-bar <?= $summary['pct'] >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width:<?= $summary['pct'] ?>%;"></div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between small">
                        <span class="text-success"><i class="fas fa-check-circle"></i> Verif OK: <strong><?= $summary['verif_ok'] ?></strong></span>
                        <span class="text-danger"><i class="fas fa-exclamation-circle"></i> Kendala: <strong><?= $summary['kendala'] ?></strong></span>
                        <span class="text-info"><i class="fas fa-file-signature"></i> Kontrol: <strong><?= count($surat_kontrol_list) ?></strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- NAV TABS -->
<ul class="nav nav-tabs mb-0" id="tpDetailTabs" role="tablist">
    <li class="nav-item">
        <a class="nav-link active font-weight-bold" id="tab-dok-link" data-toggle="tab" href="#pane-dokumen" role="tab">
            <i class="fas fa-list-check mr-1"></i> Checklist Dokumen (<?= count($dokumen_list) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link font-weight-bold" id="tab-permintaan-link" data-toggle="tab" href="#pane-permintaan" role="tab">
            <i class="fas fa-paper-plane mr-1"></i> Permintaan Internal (<?= count($permintaan_list) ?>)
            <?php if (!empty($permintaan_summary['open'])): ?>
                <span class="badge badge-warning ml-1"><?= (int) $permintaan_summary['open'] ?></span>
            <?php endif; ?>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link font-weight-bold" id="tab-histori-link" data-toggle="tab" href="#pane-histori" role="tab">
            <i class="fas fa-history mr-1"></i> Histori Proses (<?= count($histori_list) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link font-weight-bold" id="tab-kontrol-link" data-toggle="tab" href="#pane-kontrol" role="tab">
            <i class="fas fa-file-signature mr-1"></i> Surat Kontrol (<?= count($surat_kontrol_list) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link font-weight-bold" id="tab-log-link" data-toggle="tab" href="#pane-log" role="tab">
            <i class="fab fa-whatsapp mr-1"></i> Riwayat Notif WA (<?= count($notif_logs) ?>)
        </a>
    </li>
</ul>

<div class="tab-content bg-white border border-top-0 p-3 rounded-bottom">
    <!-- TAB 1: CHECKLIST DOKUMEN -->
    <div class="tab-pane fade show active" id="pane-dokumen" role="tabpanel">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
            <div class="small text-muted">
                Isi link dokumen, catatan/kendala, status verifikasi ke <?= htmlspecialchars($tracking->nama_instansi, ENT_QUOTES, 'UTF-8') ?>, dan link bukti konsultasi/OK lalu klik <strong>Simpan</strong> pada baris terkait.
            </div>
            <?php if ($can_manage): ?>
                <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" data-toggle="modal" data-target="#modalTambahDokTambahan">
                    <i class="fas fa-plus mr-1"></i> Tambah Dokumen Tambahan
                </button>
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th style="width:36px;">No</th>
                        <th style="min-width:210px;">Nama Dokumen & Metadata</th>
                        <th style="min-width:200px;">Link Dokumen & Status</th>
                        <th style="min-width:190px;">Catatan / Kendala</th>
                        <th style="min-width:210px;">Verifikasi Instansi & Bukti Konsultasi</th>
                        <?php if ($can_manage): ?>
                            <th style="width:90px;" class="text-center">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dokumen_list)): ?>
                        <tr>
                            <td colspan="<?= $can_manage ? 6 : 5 ?>" class="text-center text-muted py-4">
                                Belum ada dokumen. Tambahkan dokumen standar di menu <a href="<?= base_url('tracking_perizinan/master') ?>">Master Dokumen</a> atau klik <strong>Tambah Dokumen Tambahan</strong>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dokumen_list as $idx => $d): ?>
                            <tr class="tp-doc-row" data-dok-id="<?= (int) $d->id ?>">
                                <td class="text-center align-top pt-2"><?= $idx + 1 ?></td>
                                <td class="align-top">
                                    <div class="font-weight-bold text-dark mb-1">
                                        <?= htmlspecialchars($d->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($d->is_tambahan)): ?>
                                            <span class="badge badge-warning">Tambahan</span>
                                        <?php else: ?>
                                            <span class="badge badge-light border">Standar</span>
                                        <?php endif; ?>
                                        <?php if ((int) ($d->total_req_internal ?? 0) > 0): ?>
                                            <span class="badge badge-info" title="Ada permintaan dokumen ke pihak internal"><?= (int) $d->total_req_internal ?> Req Internal</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php
                                    $docPetunjuk = trim((string) ($d->petunjuk ?? ''));
                                    $docPetMasterId = (int) ($d->petunjuk_master_id ?? 0);
                                    if ($docPetunjuk !== '' || ($can_manage && $docPetMasterId > 0)):
                                    ?>
                                        <div class="mb-1">
                                            <button type="button" class="btn btn-xs <?= $docPetunjuk !== '' ? 'btn-outline-info' : 'btn-outline-secondary' ?> btn-show-petunjuk-detail"
                                                data-master-id="<?= $docPetMasterId ?>"
                                                data-nama="<?= htmlspecialchars($d->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>"
                                                data-petunjuk="<?= htmlspecialchars($docPetunjuk, ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="fas fa-book-open"></i> <?= $docPetunjuk !== '' ? 'Petunjuk / Pedoman' : '+ Isi Petunjuk' ?>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                    <div class="form-row">
                                        <div class="col-7 mb-1">
                                            <input type="text" class="form-control tp-inline-input fld-instansi" value="<?= htmlspecialchars((string) $d->instansi_penerbit, ENT_QUOTES, 'UTF-8') ?>" placeholder="Instansi penerbit (opsional)" <?= $can_manage ? '' : 'readonly' ?>>
                                        </div>
                                        <div class="col-5 mb-1">
                                            <input type="date" class="form-control tp-inline-input fld-tgl" value="<?= htmlspecialchars((string) $d->tgl_dokumen, ENT_QUOTES, 'UTF-8') ?>" title="Tanggal dokumen" <?= $can_manage ? '' : 'readonly' ?>>
                                        </div>
                                    </div>
                                </td>
                                <td class="align-top">
                                    <div class="input-group input-group-sm mb-1">
                                        <input type="url" class="form-control tp-inline-input fld-link-dok" value="<?= htmlspecialchars((string) $d->link_dokumen, ENT_QUOTES, 'UTF-8') ?>" placeholder="https://drive.google.com/..." <?= $can_manage ? '' : 'readonly' ?>>
                                        <?php if (!empty($d->link_dokumen)): ?>
                                            <div class="input-group-append">
                                                <a href="<?= htmlspecialchars($d->link_dokumen, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm" title="Buka Link Dokumen"><i class="fas fa-external-link-alt"></i></a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <select class="form-control tp-inline-input fld-status-dok" <?= $can_manage ? '' : 'disabled' ?>>
                                        <option value="belum" <?= $d->status_dokumen === 'belum' ? 'selected' : '' ?>>Belum Ada</option>
                                        <option value="proses" <?= $d->status_dokumen === 'proses' ? 'selected' : '' ?>>Sedang Proses</option>
                                        <option value="lengkap" <?= $d->status_dokumen === 'lengkap' ? 'selected' : '' ?>>Lengkap / Ada</option>
                                        <option value="kendala" <?= $d->status_dokumen === 'kendala' ? 'selected' : '' ?>>Ada Kendala</option>
                                    </select>
                                </td>
                                <td class="align-top">
                                    <textarea class="form-control tp-inline-input fld-catatan" rows="2" placeholder="Tulis catatan / kendala dokumen..." <?= $can_manage ? '' : 'readonly' ?>><?= htmlspecialchars((string) $d->catatan, ENT_QUOTES, 'UTF-8') ?></textarea>
                                </td>
                                <td class="align-top">
                                    <select class="form-control tp-inline-input fld-verif-status mb-1" <?= $can_manage ? '' : 'disabled' ?>>
                                        <option value="belum" <?= $d->verifikasi_status === 'belum' ? 'selected' : '' ?>>Belum Verifikasi</option>
                                        <option value="proses" <?= $d->verifikasi_status === 'proses' ? 'selected' : '' ?>>Sedang Konsultasi / Verif</option>
                                        <option value="ok" <?= $d->verifikasi_status === 'ok' ? 'selected' : '' ?>>Sudah OK / Terverifikasi</option>
                                        <option value="revisi" <?= $d->verifikasi_status === 'revisi' ? 'selected' : '' ?>>Perlu Revisi Instansi</option>
                                    </select>
                                    <div class="input-group input-group-sm">
                                        <input type="url" class="form-control tp-inline-input fld-link-verif" value="<?= htmlspecialchars((string) $d->link_bukti_verifikasi, ENT_QUOTES, 'UTF-8') ?>" placeholder="Link bukti konsultasi / OK..." <?= $can_manage ? '' : 'readonly' ?>>
                                        <?php if (!empty($d->link_bukti_verifikasi)): ?>
                                            <div class="input-group-append">
                                                <a href="<?= htmlspecialchars($d->link_bukti_verifikasi, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm" title="Buka Bukti Verifikasi"><i class="fas fa-external-link-alt"></i></a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php if ($can_manage): ?>
                                    <td class="text-center align-top pt-2">
                                        <button type="button" class="btn btn-xs btn-primary btn-block btn-save-dok mb-1">
                                            <i class="fas fa-save"></i> Simpan
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-info btn-block btn-minta-internal-row mb-1"
                                            data-dok-id="<?= (int) $d->id ?>"
                                            data-nama="<?= htmlspecialchars($d->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>"
                                            data-petunjuk="<?= htmlspecialchars((string) ($d->petunjuk ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            title="Minta dokumen ini ke pihak internal (Teknisi / Applicant / dll)">
                                            <i class="fas fa-paper-plane"></i> Minta Internal
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-block btn-del-dok" title="Hapus baris dokumen">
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

    <!-- TAB 1B: PERMINTAAN DOKUMEN KE PIHAK INTERNAL -->
    <div class="tab-pane fade" id="pane-permintaan" role="tabpanel">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
            <div class="small text-muted">
                Kelola permintaan dokumen dari <strong>Tim Regulatory</strong> ke pihak internal perusahaan (Teknisi, Applicant, dll). Pihak internal dapat menginput link dokumen, melihat petunjuk/pedoman dokumen, serta mengisi catatan hasil diskusi.
            </div>
            <?php if ($can_manage): ?>
                <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnTambahPermintaanInternal">
                    <i class="fas fa-paper-plane mr-1"></i> Minta Dokumen ke Pihak Internal
                </button>
            <?php endif; ?>
        </div>

        <?php if (empty($permintaan_list)): ?>
            <div class="alert alert-light border text-center text-muted mb-0">
                Belum ada permintaan dokumen ke pihak internal untuk perizinan ini.
                <?php if ($can_manage): ?>
                    Klik <strong>Minta Dokumen ke Pihak Internal</strong> atau tombol <strong>Minta Internal</strong> pada baris Checklist Dokumen.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="width:36px;" class="text-center">No</th>
                            <th style="min-width:185px;">Dokumen &amp; Petunjuk</th>
                            <th style="min-width:155px;">Pihak Internal &amp; Target</th>
                            <th style="min-width:165px;">Link Dokumen (Internal)</th>
                            <th style="min-width:260px;">Catatan Hasil Diskusi (Regulatory &amp; Internal)</th>
                            <th style="width:125px;" class="text-center">Status</th>
                            <th style="width:130px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($permintaan_list as $rIdx => $rq):
                            $rb = $reqStatusBadge[$rq->status_permintaan] ?? $reqStatusBadge['diminta'];
                            $isTargetUser = ((int) $rq->target_pengguna_id === (int) $current_user_id);
                            $canRespond = ($isTargetUser || $can_manage);
                            $rqPet = trim((string) ($rq->petunjuk ?? ''));
                        ?>
                            <tr class="<?= $isTargetUser ? 'table-warning' : '' ?>">
                                <td class="text-center align-top"><?= $rIdx + 1 ?></td>
                                <td class="align-top">
                                    <div class="font-weight-bold text-dark"><?= htmlspecialchars($rq->nama_dokumen, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small text-muted">Diminta oleh: <?= htmlspecialchars((string) ($rq->requested_by_nama ?: 'Regulatory'), ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if ($rqPet !== ''): ?>
                                        <div class="mt-1">
                                            <button type="button" class="btn btn-xs btn-outline-info btn-show-petunjuk-detail"
                                                data-master-id="<?= (int) ($rq->id_master_dokumen ?? 0) ?>"
                                                data-nama="<?= htmlspecialchars($rq->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>"
                                                data-petunjuk="<?= htmlspecialchars($rqPet, ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="fas fa-book-open"></i> Lihat Petunjuk Dokumen
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-top">
                                    <div class="font-weight-bold text-dark">
                                        <?= htmlspecialchars((string) ($rq->target_nama ?: '-'), ENT_QUOTES, 'UTF-8') ?>
                                        <?php if ($isTargetUser): ?>
                                            <span class="badge badge-primary">Anda</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($rq->target_jabatan)): ?>
                                        <div class="small text-muted"><?= htmlspecialchars($rq->target_jabatan, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($rq->tgl_target)): ?>
                                        <div class="small text-danger mt-1"><i class="far fa-calendar-alt"></i> Target: <?= date('d-M-Y', strtotime($rq->tgl_target)) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-top small">
                                    <?php if (!empty($rq->link_dokumen)): ?>
                                        <a href="<?= htmlspecialchars($rq->link_dokumen, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-success mb-1">
                                            <i class="fas fa-external-link-alt mr-1"></i> Buka Link Dokumen
                                        </a>
                                        <div class="text-muted text-truncate" style="max-width:170px;" title="<?= htmlspecialchars($rq->link_dokumen, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($rq->link_dokumen, ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <?php if (!empty($rq->responded_at)): ?>
                                            <div class="text-muted" style="font-size:0.74rem;">Diinput: <?= date('d-M-Y H:i', strtotime($rq->responded_at)) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted font-italic">Belum ada link dokumen</span>
                                    <?php endif; ?>
                                </td>
                                <td class="align-top small">
                                    <div class="mb-1">
                                        <span class="badge badge-primary">Catatan Regulatory</span>
                                        <div class="text-dark mt-1"><?= !empty($rq->catatan_regulatory) ? nl2br(htmlspecialchars($rq->catatan_regulatory, ENT_QUOTES, 'UTF-8')) : '<span class="text-muted">-</span>' ?></div>
                                    </div>
                                    <div class="mb-1 pt-1 border-top">
                                        <span class="badge badge-info">Catatan Pihak Internal</span>
                                        <div class="text-dark mt-1"><?= !empty($rq->catatan_internal) ? nl2br(htmlspecialchars($rq->catatan_internal, ENT_QUOTES, 'UTF-8')) : '<span class="text-muted">-</span>' ?></div>
                                    </div>
                                    <?php if (!empty($rq->catatan_diskusi)): ?>
                                        <div class="pt-1 border-top">
                                            <span class="badge badge-secondary">Hasil Diskusi</span>
                                            <div class="text-dark mt-1"><?= nl2br(htmlspecialchars($rq->catatan_diskusi, ENT_QUOTES, 'UTF-8')) ?></div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-top">
                                    <span class="badge <?= $rb['cls'] ?>"><?= $rb['label'] ?></span>
                                </td>
                                <td class="text-center align-top">
                                    <?php if ($canRespond): ?>
                                        <button type="button" class="btn btn-xs btn-success btn-block btn-respon-internal mb-1"
                                            data-json='<?= htmlspecialchars(json_encode($rq), ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="fas fa-link"></i> <?= !empty($rq->link_dokumen) ? 'Update Link' : 'Input Link' ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($can_manage): ?>
                                        <button type="button" class="btn btn-xs btn-outline-primary btn-block btn-review-internal mb-1"
                                            data-json='<?= htmlspecialchars(json_encode($rq), ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="fas fa-check-double"></i> Review
                                        </button>
                                        <div class="btn-group btn-group-sm d-flex">
                                            <button type="button" class="btn btn-xs btn-outline-secondary flex-fill btn-edit-req-internal"
                                                data-json='<?= htmlspecialchars(json_encode($rq), ENT_QUOTES, 'UTF-8') ?>' title="Edit Permintaan">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-xs btn-outline-danger flex-fill btn-del-req-internal"
                                                data-id="<?= (int) $rq->id ?>" title="Hapus Permintaan">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- TAB 2: HISTORI PROSES PERIZINAN -->
    <div class="tab-pane fade" id="pane-histori" role="tabpanel">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
            <div class="small text-muted">
                Catat kronologi tahapan proses perizinan <strong><?= htmlspecialchars($tracking->nama_jenis, ENT_QUOTES, 'UTF-8') ?></strong> (kapan submit ke <?= htmlspecialchars($tracking->nama_instansi, ENT_QUOTES, 'UTF-8') ?>, evaluasi, revisi, hingga izin terbit).
            </div>
            <?php if ($can_manage): ?>
                <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnTambahHistori">
                    <i class="fas fa-plus mr-1"></i> Tambah Histori Proses
                </button>
            <?php endif; ?>
        </div>

        <?php if (empty($histori_list)): ?>
            <div class="alert alert-light border text-center text-muted mb-0">
                Belum ada histori proses untuk perizinan ini. Klik <strong>Tambah Histori Proses</strong> untuk mencatat tanggal submit &amp; perkembangan berikutnya.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="width:120px;">Tgl Proses</th>
                            <th style="width:200px;">Tahap Proses</th>
                            <th>Keterangan / Detail Progres</th>
                            <th style="width:140px;">PIC / Oleh</th>
                            <th style="width:105px;" class="text-center">Bukti</th>
                            <?php if ($can_manage): ?>
                                <th style="width:90px;" class="text-center">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($histori_list as $hs): ?>
                            <tr>
                                <td><strong><?= date('d-M-Y', strtotime($hs->tgl_proses)) ?></strong></td>
                                <td><span class="badge badge-primary" style="font-size:0.8rem;"><?= htmlspecialchars($hs->tahap, ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="small"><?= nl2br(htmlspecialchars($hs->keterangan, ENT_QUOTES, 'UTF-8')) ?></td>
                                <td class="small text-muted"><?= htmlspecialchars((string) ($hs->oleh_nama ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-center">
                                    <?php if (!empty($hs->link_bukti)): ?>
                                        <a href="<?= htmlspecialchars($hs->link_bukti, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-info"><i class="fas fa-external-link-alt"></i> Link</a>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($can_manage): ?>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-outline-primary btn-edit-histori"
                                            data-json='<?= htmlspecialchars(json_encode($hs), ENT_QUOTES, 'UTF-8') ?>' title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-del-histori" data-id="<?= (int) $hs->id ?>" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- TAB 3: SURAT KONTROL -->
    <div class="tab-pane fade" id="pane-kontrol" role="tabpanel">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
            <div class="small text-muted">
                Catat data detail dan hasil kunjungan / konsultasi ke <strong><?= htmlspecialchars($tracking->nama_instansi, ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars($tracking->nama_jenis, ENT_QUOTES, 'UTF-8') ?>) atas perizinan produk <strong><?= htmlspecialchars($tracking->nama_produk, ENT_QUOTES, 'UTF-8') ?></strong>.
            </div>
            <?php if ($can_manage): ?>
                <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnTambahSuratKontrol">
                    <i class="fas fa-plus mr-1"></i> Tambah Surat Kontrol
                </button>
            <?php endif; ?>
        </div>

        <?php if (empty($surat_kontrol_list)): ?>
            <div class="alert alert-light border text-center text-muted mb-0">
                Belum ada catatan Surat Kontrol untuk perizinan produk ini.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="width:110px;">Tgl Kunjungan</th>
                            <th style="width:160px;">No. Surat &amp; Petugas</th>
                            <th>Data Detail Pengajuan</th>
                            <th>Hasil Kunjungan &amp; Tindak Lanjut</th>
                            <th style="width:160px;">Status &amp; Link Drive</th>
                            <th style="width:135px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($surat_kontrol_list as $sk):
                            $kb = $kontrolBadge[$sk->status_kontrol] ?? $kontrolBadge['selesai'];
                            $skLinks = Md_tracking_perizinan::parseLinks($sk->link_dokumen ?? '');
                            $skDokList = Md_tracking_perizinan::parseKontrolDokumen($sk->daftar_dokumen ?? '');
                            $skJson = clone $sk;
                            $skJson->parsed_links = $skLinks;
                            $skJson->parsed_dokumen = $skDokList;
                        ?>
                            <tr>
                                <td>
                                    <strong><?= date('d-M-Y', strtotime($sk->tgl_kunjungan)) ?></strong>
                                    <?php if (!empty($sk->waktu_konsultasi)): ?>
                                        <div class="small text-dark"><?= htmlspecialchars($sk->waktu_konsultasi, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <div class="small text-muted"><?= htmlspecialchars($sk->lokasi_tujuan ?: $defaultLokasiSk, ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <div class="font-weight-bold"><?= htmlspecialchars($sk->no_surat_kontrol ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if (!empty($sk->revisi)): ?>
                                        <div class="small text-muted"><?= htmlspecialchars($sk->revisi, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <div class="small">Perwakilan: <?= htmlspecialchars($sk->petugas_regulatory ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if (!empty($sk->pic_instansi)): ?>
                                        <div class="small text-muted">Evaluator <?= htmlspecialchars($tracking->nama_instansi, ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($sk->pic_instansi, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?php if (!empty($sk->nama_produk)): ?>
                                        <div class="font-weight-bold mb-1"><?= htmlspecialchars($sk->nama_produk, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($sk->unit_konsultasi)): ?>
                                        <div class="text-info mb-1"><strong>Unit:</strong> <?= htmlspecialchars($sk->unit_konsultasi, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($skDokList)): ?>
                                        <div><span class="badge badge-light border"><?= count($skDokList) ?> dokumen dikonsultasikan</span></div>
                                    <?php elseif (!empty($sk->detail_data)): ?>
                                        <?= nl2br(htmlspecialchars($sk->detail_data, ENT_QUOTES, 'UTF-8')) ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?php if (!empty($sk->tindak_lanjut)): ?>
                                        <div><strong>Catatan / Tindak Lanjut:</strong><br><?= nl2br(htmlspecialchars($sk->tindak_lanjut, ENT_QUOTES, 'UTF-8')) ?></div>
                                    <?php else: ?>
                                        <div><strong>Hasil:</strong><br><?= nl2br(htmlspecialchars($sk->hasil_kunjungan, ENT_QUOTES, 'UTF-8')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $kb['cls'] ?> mb-1"><?= $kb['label'] ?></span>
                                    <?php if (!empty($skLinks)): ?>
                                        <div class="mt-1 d-flex flex-column align-items-center" style="gap:4px;">
                                            <?php foreach ($skLinks as $li => $lk): ?>
                                                <a href="<?= htmlspecialchars($lk['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-info text-truncate" style="max-width:145px;" title="<?= htmlspecialchars($lk['label'] ?: $lk['url'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="fab fa-google-drive"></i> <?= htmlspecialchars($lk['label'] ?: ('Drive ' . ($li + 1)), ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?= base_url('tracking_perizinan/print_surat_kontrol/' . $idTrackingEnc . '/' . (int) $sk->id) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-secondary mb-1" title="Cetak Surat Kontrol (Format BA + TTD Pak Afyl)">
                                        <i class="fas fa-print"></i> Cetak
                                    </a>
                                    <?php if ($can_manage): ?>
                                        <button type="button" class="btn btn-xs btn-success btn-wa-kontrol mb-1" data-id="<?= (int) $sk->id ?>" title="Kirim Notif WA Surat Kontrol ke Grup Izin">
                                            <i class="fab fa-whatsapp"></i> WA
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-primary btn-edit-kontrol mb-1"
                                            data-json='<?= htmlspecialchars(json_encode($skJson), ENT_QUOTES, 'UTF-8') ?>' title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-del-kontrol mb-1" data-id="<?= (int) $sk->id ?>" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- TAB 4: RIWAYAT NOTIF WA -->
    <div class="tab-pane fade" id="pane-log" role="tabpanel">
        <?php if (empty($notif_logs)): ?>
            <div class="text-muted text-center py-3">Belum ada riwayat pengiriman notifikasi WA manual untuk tracking ini.</div>
        <?php else: ?>
            <table class="table table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th style="width:160px;">Waktu</th>
                        <th style="width:130px;">Jenis Notif</th>
                        <th>Target Grup</th>
                        <th>Ringkasan</th>
                        <th style="width:110px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notif_logs as $lg):
                        $isSkLog  = (strpos((string) $lg->milestone, 'SURAT_KONTROL:') === 0);
                        $isReqLog = (strpos((string) $lg->milestone, 'PERMINTAAN_INTERNAL:') === 0);
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($lg->created_at, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($isSkLog): ?>
                                    <span class="badge badge-info">Surat Kontrol</span>
                                <?php elseif ($isReqLog): ?>
                                    <span class="badge badge-warning">Permintaan Internal</span>
                                <?php else: ?>
                                    <span class="badge badge-primary">Checklist Dokumen</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($lg->target, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $lg->pesan_ringkas, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge badge-success"><?= htmlspecialchars($lg->status_kirim, ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php if ($can_manage): ?>
<!-- MODAL EDIT HEADER -->
<div class="modal fade" id="modalEditHeader" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formEditHeader" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Edit Info Tracking Perizinan</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_tracking" value="<?= $idTrackingEnc ?>">
                <div class="form-group">
                    <label class="font-weight-bold">Nama Produk / Perizinan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_produk" class="form-control" value="<?= htmlspecialchars($tracking->nama_produk, ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">No. Pengajuan</label>
                    <input type="text" name="no_pengajuan" class="form-control" value="<?= htmlspecialchars((string) $tracking->no_pengajuan, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">PIC Regulatory</label>
                        <input type="text" name="pic_regulatory" class="form-control" value="<?= htmlspecialchars((string) $tracking->pic_regulatory, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">Status Keseluruhan</label>
                        <select name="status" class="form-control">
                            <?php foreach ($statusBadge as $k => $v): ?>
                                <option value="<?= $k ?>" <?= $tracking->status === $k ? 'selected' : '' ?>><?= $v['label'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold">Catatan Umum</label>
                    <textarea name="catatan_umum" class="form-control" rows="2"><?= htmlspecialchars((string) $tracking->catatan_umum, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH DOKUMEN TAMBAHAN -->
<div class="modal fade" id="modalTambahDokTambahan" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formTambahDokTambahan" class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-file-medical mr-1"></i> Tambah Dokumen Tambahan (Additional)</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_tracking" value="<?= $idTrackingEnc ?>">
                <div class="form-group">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="font-weight-bold mb-0">Nama Dokumen Tambahan <span class="text-danger">*</span></label>
                        <a href="<?= base_url('tracking_perizinan/master') ?>" target="_blank" class="small"><i class="fas fa-database"></i> Kelola Master Dokumen</a>
                    </div>
                    <select name="nama_dokumen" id="selNamaDokTambahan" class="form-control" style="width:100%;" required>
                        <option value=""></option>
                        <?php foreach ($master_suggest as $ms): ?>
                            <option value="<?= htmlspecialchars($ms->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($ms->nama_dokumen, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">Pilih dari dropdown Master Dokumen, atau ketik langsung nama dokumen baru lalu tekan Enter.</small>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-7">
                        <label>Instansi Penerbit (Opsional)</label>
                        <input type="text" name="instansi_penerbit" class="form-control">
                    </div>
                    <div class="form-group col-md-5">
                        <label>Tanggal Dokumen</label>
                        <input type="date" name="tgl_dokumen" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label>Link Dokumen (Opsional)</label>
                    <input type="url" name="link_dokumen" class="form-control" placeholder="https://...">
                </div>
                <div class="form-group mb-0">
                    <label>Catatan</label>
                    <textarea name="catatan" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info text-white">Tambahkan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL SURAT KONTROL -->
<div class="modal fade" id="modalSuratKontrol" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <form id="formSuratKontrol" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="titleModalKontrol">Tambah Surat Kontrol — <?= htmlspecialchars($tracking->nama_instansi, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($tracking->nama_jenis, ENT_QUOTES, 'UTF-8') ?>)</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_tracking" value="<?= $idTrackingEnc ?>">
                <input type="hidden" name="id_kontrol" id="sk_id_kontrol" value="0">

                <div class="form-row">
                    <div class="form-group col-md-5">
                        <label class="font-weight-bold">Nomor Dokumen</label>
                        <input type="text" name="no_surat_kontrol" id="sk_no" class="form-control" placeholder="Contoh: 001-LKK-REG/VYM/RA/XII/2026">
                    </div>
                    <div class="form-group col-md-3">
                        <label class="font-weight-bold">Revisi</label>
                        <input type="text" name="revisi" id="sk_revisi" class="form-control" value="Rev. 00" placeholder="Rev. 00">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Status Hasil Konsultasi</label>
                        <select name="status_kontrol" id="sk_status" class="form-control">
                            <option value="disetujui">Disetujui / Approved</option>
                            <option value="perlu_revisi">Perlu Perbaikan / Catatan Tambahan</option>
                            <option value="selesai">Selesai</option>
                            <option value="terjadwal">Terjadwal</option>
                        </select>
                    </div>
                </div>

                <hr class="my-2">
                <h6 class="font-weight-bold text-primary mb-2">I. Identitas Pelaksanaan Konsultasi</h6>
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label class="font-weight-bold">Tanggal Konsultasi <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_kunjungan" id="sk_tgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group col-md-3">
                        <label class="font-weight-bold">Waktu Konsultasi</label>
                        <input type="text" name="waktu_konsultasi" id="sk_waktu" class="form-control" placeholder="Contoh: 10.17 WIB">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">Lokasi Konsultasi</label>
                        <input type="text" name="lokasi_tujuan" id="sk_lokasi" class="form-control" value="<?= htmlspecialchars($defaultLokasiSk, ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Lantai 1, Gedung Adhyatama">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Subdit / Kelas / Unit Konsultasi</label>
                        <input type="text" name="unit_konsultasi" id="sk_unit" class="form-control" placeholder="Contoh: Alkes Kelas A">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Nama Petugas / Evaluator <?= htmlspecialchars($tracking->nama_instansi, ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" name="pic_instansi" id="sk_pic" class="form-control" placeholder="Contoh: Mba Lisa">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Perwakilan Perusahaan</label>
                        <input type="text" name="petugas_regulatory" id="sk_petugas" class="form-control" value="<?= htmlspecialchars($current_user, ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: Afyl — Regulatory Affairs">
                    </div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Nama Produk</label>
                    <input type="text" name="nama_produk" id="sk_produk" class="form-control" value="<?= htmlspecialchars($tracking->nama_produk, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <hr class="my-2">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:6px;">
                    <h6 class="font-weight-bold text-primary mb-0">II. Daftar Dokumen yang Dikonsultasikan</h6>
                    <div>
                        <button type="button" class="btn btn-xs btn-outline-info font-weight-bold mr-1" id="btnLoadSkDokFromChecklist">
                            <i class="fas fa-download"></i> Muat dari Checklist Dokumen
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-success font-weight-bold" id="btnAddSkDokRow">
                            <i class="fas fa-plus"></i> Tambah Baris Dokumen
                        </button>
                    </div>
                </div>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:28%;">Nama Dokumen</th>
                                <th style="width:32%;">Link Dokumen (URL)</th>
                                <th>Hasil Konsultasi / Catatan Evaluator</th>
                                <th style="width:42px;" class="text-center">#</th>
                            </tr>
                        </thead>
                        <tbody id="skDokTableBody"></tbody>
                    </table>
                </div>

                <hr class="my-2">
                <h6 class="font-weight-bold text-primary mb-2">III. Status Akhir &amp; Keterangan Tindak Lanjut</h6>
                <div class="form-group">
                    <label class="font-weight-bold">Catatan Tambahan / Rencana Tindak Lanjut <span class="text-danger">*</span></label>
                    <textarea name="tindak_lanjut" id="sk_tindak" class="form-control" rows="3" placeholder="Contoh: Dokumen perizinan sudah sesuai dan dapat dilanjutkan unggah di sistem..." required></textarea>
                    <input type="hidden" name="hasil_kunjungan" id="sk_hasil" value="">
                </div>
                <div class="form-group mb-0">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="font-weight-bold mb-0"><i class="fab fa-google-drive text-primary mr-1"></i> Link Drive Lampiran Tambahan (Opsional)</label>
                        <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold" id="btnAddSkLinkRow">
                            <i class="fas fa-plus"></i> Tambah Link Lampiran
                        </button>
                    </div>
                    <div id="skLinksContainer"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Surat Kontrol</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL HISTORI PROSES PERIZINAN -->
<div class="modal fade" id="modalHistoriProses" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formHistoriProses" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="titleModalHistori">Tambah Histori Proses Perizinan</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_tracking" value="<?= $idTrackingEnc ?>">
                <input type="hidden" name="id_histori" id="hs_id" value="0">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Tanggal Proses <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_proses" id="hs_tgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group col-md-8">
                        <label class="font-weight-bold">Tahap Proses <span class="text-danger">*</span></label>
                        <input type="text" name="tahap" id="hs_tahap" list="listTahapSuggest" class="form-control" placeholder="Contoh: Submit ke Kemenkes / Evaluasi / Revisi / Izin Terbit" required>
                        <datalist id="listTahapSuggest">
                            <option value="Persiapan Dokumen">
                            <option value="Submit ke Kemenkes">
                            <option value="Submit ke BAPETEN">
                            <option value="Submit ke Kemendag">
                            <option value="Verifikasi / Evaluasi Instansi">
                            <option value="Permintaan Tambahan Data / Revisi">
                            <option value="Submit Revisi / Tambahan Data">
                            <option value="Konsultasi / Kunjungan Instansi">
                            <option value="Pembayaran PNBP / Billing">
                            <option value="Izin Terbit / Selesai">
                        </datalist>
                    </div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Keterangan / Detail Progres <span class="text-danger">*</span></label>
                    <textarea name="keterangan" id="hs_ket" class="form-control" rows="3" placeholder="Jelaskan aktivitas proses, nomor berkas, catatan evaluator, dll..." required></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-5 mb-0">
                        <label class="font-weight-bold">PIC / Dilakukan Oleh</label>
                        <input type="text" name="oleh_nama" id="hs_oleh" class="form-control" value="<?= htmlspecialchars($current_user, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group col-md-7 mb-0">
                        <label class="font-weight-bold">Link Bukti / Tanda Terima (Opsional)</label>
                        <input type="url" name="link_bukti" id="hs_link" class="form-control" placeholder="https://drive.google.com/...">
                    </div>
                </div>
            </div>
                <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Histori</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH / EDIT PERMINTAAN DOKUMEN KE PIHAK INTERNAL (REGULATORY) -->
<div class="modal fade" id="modalPermintaanInternal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPermintaanInternal" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="titleModalReqInternal"><i class="fas fa-paper-plane mr-1"></i> Minta Dokumen ke Pihak Internal</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_tracking" value="<?= $idTrackingEnc ?>">
                <input type="hidden" name="id_request" id="req_id" value="0">
                <div class="form-group">
                    <label class="font-weight-bold">1. Pilih dari Checklist Dokumen (Opsional)</label>
                    <select name="id_tracking_dokumen" id="req_id_dok" class="form-control">
                        <option value="0">-- Atau ketik nama dokumen manual di bawah --</option>
                        <?php foreach ($dokumen_list as $d): ?>
                            <option value="<?= (int) $d->id ?>" data-nama="<?= htmlspecialchars($d->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>" data-petunjuk="<?= htmlspecialchars((string) ($d->petunjuk ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($d->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">2. Nama Dokumen yang Diminta <span class="text-danger">*</span></label>
                    <input type="text" name="nama_dokumen" id="req_nama_dok" class="form-control" placeholder="Contoh: Dokumen Proteksi / Laporan Instalasi / Foto Alat" required>
                </div>
                <div id="reqPetunjukPreviewWrap" class="alert alert-info py-2 px-3 small d-none">
                    <div class="font-weight-bold mb-1"><i class="fas fa-book-open mr-1"></i> Petunjuk / Pedoman Dokumen (Otomatis dari Master):</div>
                    <div id="reqPetunjukPreviewText" style="white-space:pre-line;"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-8">
                        <label class="font-weight-bold">3. Pihak Internal yang Diminta (Teknisi / Applicant / dll) <span class="text-danger">*</span></label>
                        <select name="target_pengguna_id" id="req_target_user" class="form-control" style="width:100%;" required>
                            <option value="">-- Pilih Karyawan / Pihak Internal --</option>
                            <?php foreach ($internal_users as $iu):
                                $lblRole = trim(($iu->jabatan ?: '') . (!empty($iu->nama_divisi) ? ' — ' . $iu->nama_divisi : ''));
                            ?>
                                <option value="<?= (int) $iu->pengguna_id ?>">
                                    <?= htmlspecialchars($iu->nama . ($lblRole !== '' ? (' (' . $lblRole . ')') : ''), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Target Tanggal (Opsional)</label>
                        <input type="date" name="tgl_target" id="req_tgl_target" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">4. Catatan Permintaan dari Regulatory <span class="text-danger">*</span></label>
                    <textarea name="catatan_regulatory" id="req_catatan_reg" class="form-control" rows="3" placeholder="Jelaskan detail permintaan dokumen, spesifikasi yang dibutuhkan, format file, dll..." required></textarea>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">5. Catatan Hasil Diskusi (Opsional)</label>
                    <textarea name="catatan_diskusi" id="req_catatan_diskusi" class="form-control" rows="2" placeholder="Catatan hasil diskusi antara Regulatory dan pihak internal..."></textarea>
                </div>
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="req_kirim_wa" name="kirim_wa" value="1" checked>
                    <label class="custom-control-label small" for="req_kirim_wa">Kirim notifikasi WhatsApp &amp; Inbox ke pihak internal yang dipilih</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary font-weight-bold"><i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Kirim Permintaan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL REVIEW PERMINTAAN INTERNAL (REGULATORY) -->
<div class="modal fade" id="modalReviewInternal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formReviewInternal" class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-check-double mr-1"></i> Review Dokumen dari Pihak Internal</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_request" id="rev_id" value="0">
                <div class="p-2 rounded bg-light border mb-3 small">
                    <div><strong>Dokumen:</strong> <span id="rev_nama_dok">-</span></div>
                    <div><strong>Pihak Internal:</strong> <span id="rev_target_nama">-</span></div>
                    <div class="mt-1"><strong>Link dari Pihak Internal:</strong> <span id="rev_link_preview">-</span></div>
                    <div class="mt-1"><strong>Catatan Pihak Internal:</strong> <div id="rev_catatan_internal" class="text-dark" style="white-space:pre-line;">-</div></div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Status Permintaan</label>
                    <select name="status_permintaan" id="rev_status" class="form-control">
                        <option value="diterima">Diterima / OK</option>
                        <option value="revisi">Perlu Revisi (Kirim Notif WA ke Internal)</option>
                        <option value="diserahkan">Sudah Diserahkan (Menunggu Review)</option>
                        <option value="proses">Sedang Diproses</option>
                        <option value="diminta">Menunggu Internal</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Catatan Regulatory (Detail Permintaan / Revisi)</label>
                    <textarea name="catatan_regulatory" id="rev_catatan_reg" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Catatan Hasil Diskusi</label>
                    <textarea name="catatan_diskusi" id="rev_catatan_diskusi" class="form-control" rows="2"></textarea>
                </div>
                <div class="custom-control custom-checkbox" id="revSyncWrap">
                    <input type="checkbox" class="custom-control-input" id="rev_sync_checklist" name="sync_checklist" value="1" checked>
                    <label class="custom-control-label small font-weight-bold text-success" for="rev_sync_checklist">
                        Jika Diterima / OK, otomatis salin Link Dokumen ini ke Checklist Dokumen &amp; tandai Lengkap
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-dark font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Review</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- MODAL RESPON PIHAK INTERNAL (INPUT LINK DOKUMEN & CATATAN) -->
<div class="modal fade" id="modalResponInternal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formResponInternal" class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-link mr-1"></i> Input Link Dokumen &amp; Catatan Pihak Internal</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_request" id="resp_id" value="0">
                <div class="p-2 rounded bg-light border mb-3 small">
                    <div><strong>Dokumen Diminta:</strong> <span id="resp_nama_dok" class="font-weight-bold text-dark">-</span></div>
                    <div><strong>Diminta Oleh (Regulatory):</strong> <span id="resp_req_by">-</span></div>
                    <div class="mt-2 pt-2 border-top">
                        <strong>Catatan Permintaan dari Regulatory:</strong>
                        <div id="resp_catatan_reg" class="text-dark mt-1" style="white-space:pre-line;">-</div>
                    </div>
                </div>
                <div id="respPetunjukBox" class="alert alert-info py-2 px-3 small d-none">
                    <div class="font-weight-bold mb-1"><i class="fas fa-book-open mr-1"></i> Petunjuk / Pedoman Detail Dokumen (Acuan dari Regulatory):</div>
                    <div id="respPetunjukText" style="white-space:pre-line;"></div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Link Dokumen yang Diminta (Google Drive / URL) <span class="text-danger">*</span></label>
                    <input type="url" name="link_dokumen" id="resp_link_dok" class="form-control" placeholder="https://drive.google.com/...">
                    <small class="form-text text-muted">Masukkan link folder/file dokumen yang telah disiapkan.</small>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Catatan dari Pihak Internal (Atas Dokumen yang Diberikan)</label>
                    <textarea name="catatan_internal" id="resp_catatan_internal" class="form-control" rows="3" placeholder="Jelaskan keterangan dokumen yang diberikan, versi, atau kendala jika ada..."></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold">Catatan Hasil Diskusi (Opsional)</label>
                    <textarea name="catatan_diskusi" id="resp_catatan_diskusi" class="form-control" rows="2" placeholder="Catatan hasil diskusi bersama Tim Regulatory..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success font-weight-bold"><i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Serahkan ke Regulatory</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PETUNJUK / PEDOMAN DOKUMEN -->
<div class="modal fade" id="modalPetunjukDokDetail" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPetunjukDokDetail" class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-book-open mr-1"></i> Petunjuk / Pedoman Dokumen</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="petdet_master_id" value="0">
                <div class="small text-muted">Nama Dokumen Perizinan:</div>
                <h6 class="font-weight-bold text-dark mb-2" id="petdet_nama">-</h6>
                <hr class="my-2">
                <div id="petdet_readonly_wrap">
                    <div class="p-3 rounded bg-light border" style="white-space:pre-line;" id="petdet_readonly_text"></div>
                </div>
                <?php if ($can_manage): ?>
                    <div id="petdet_edit_wrap" class="d-none">
                        <label class="font-weight-bold">Edit Petunjuk / Pedoman Detail (Acuan di Master Dokumen)</label>
                        <textarea name="petunjuk" id="petdet_textarea" class="form-control" rows="7" placeholder="Tuliskan pedoman detail apa saja yang harus ada dalam dokumen ini..."></textarea>
                        <small class="form-text text-muted">Perubahan akan langsung tersimpan di database Master Dokumen Perizinan.</small>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                <?php if ($can_manage): ?>
                    <button type="submit" class="btn btn-info text-white font-weight-bold d-none" id="btnSavePetunjukDetail"><i class="fas fa-save mr-1"></i> Simpan Petunjuk</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var idTrackingEnc = '<?= $idTrackingEnc ?>';

    // Simpan 1 baris checklist dokumen
    $(document).on('click', '.btn-save-dok', function () {
        var $tr = $(this).closest('tr');
        var $btn = $(this).prop('disabled', true);
        $.ajax({
            url: '<?= base_url("tracking_perizinan/save_dokumen") ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                id_tracking: idTrackingEnc,
                id_dokumen: $tr.data('dok-id'),
                instansi_penerbit: $tr.find('.fld-instansi').val(),
                tgl_dokumen: $tr.find('.fld-tgl').val(),
                link_dokumen: $tr.find('.fld-link-dok').val(),
                status_dokumen: $tr.find('.fld-status-dok').val(),
                catatan: $tr.find('.fld-catatan').val(),
                verifikasi_status: $tr.find('.fld-verif-status').val(),
                link_bukti_verifikasi: $tr.find('.fld-link-verif').val()
            },
            success: function (res) {
                $btn.prop('disabled', false);
                if (res.status === 'success') {
                    $tr.addClass('tp-doc-row-saved');
                    setTimeout(function () { $tr.removeClass('tp-doc-row-saved'); }, 1500);
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 1600 });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menyimpan dokumen.', 'error');
                }
            },
            error: function () {
                $btn.prop('disabled', false);
                Swal.fire('Error', 'Koneksi ke server gagal.', 'error');
            }
        });
    });

    // Hapus baris dokumen
    $(document).on('click', '.btn-del-dok', function () {
        var dokId = $(this).closest('tr').data('dok-id');
        Swal.fire({
            title: 'Hapus baris dokumen ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('<?= base_url("tracking_perizinan/delete_dokumen") ?>', { id_tracking: idTrackingEnc, id_dokumen: dokId }, function (res) {
                if (res.status === 'success') window.location.reload();
                else Swal.fire('Gagal', res.message, 'error');
            }, 'json');
        });
    });

    // Edit header
    $('#formEditHeader').on('submit', function (e) {
        e.preventDefault();
        $.post('<?= base_url("tracking_perizinan/update_tracking") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else Swal.fire('Gagal', res.message, 'error');
        }, 'json');
    });

    // Inisialisasi Select2 dropdown + ketik manual pada modal Tambah Dokumen Tambahan
    if ($.fn.select2 && $('#selNamaDokTambahan').length) {
        $('#selNamaDokTambahan').select2({
            theme: 'bootstrap',
            tags: true,
            allowClear: true,
            width: '100%',
            dropdownParent: $('#modalTambahDokTambahan'),
            placeholder: '-- Pilih Nama Dokumen atau Ketik Manual --',
            createTag: function (params) {
                var term = $.trim(params.term);
                if (term === '') return null;
                return { id: term, text: term + ' (Input Manual Baru)', newTag: true };
            },
            templateSelection: function (data) {
                return data.newTag ? data.id : data.text;
            }
        });
    }

    // Tambah dokumen tambahan
    $('#formTambahDokTambahan').on('submit', function (e) {
        e.preventDefault();
        $.post('<?= base_url("tracking_perizinan/add_dokumen_tambahan") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else Swal.fire('Gagal', res.message, 'error');
        }, 'json');
    });

    // Kirim WA manual keseluruhan status dokumen
    $('#btnSendTrackingWa').on('click', function () {
        Swal.fire({
            title: 'Kirim Notifikasi WA?',
            text: 'Ringkasan keseluruhan status dokumen akan dikirim ke grup <?= htmlspecialchars($wa_group_target, ENT_QUOTES, 'UTF-8') ?>.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Kirim WA',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            var $btn = $('#btnSendTrackingWa').prop('disabled', true);
            $.post('<?= base_url("tracking_perizinan/send_tracking_wa") ?>', { id_tracking: idTrackingEnc }, function (res) {
                $btn.prop('disabled', false);
                if (res.status === 'success') {
                    Swal.fire('Terkirim', res.message, 'success').then(function () { window.location.reload(); });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal mengirim WA.', 'error');
                }
            }, 'json').fail(function () {
                $btn.prop('disabled', false);
                Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
            });
        });
    });

    // Helper baris dinamis multi-link Drive Surat Kontrol
    function renderSkLinkRow(label, url) {
        var $row = $('<div class="form-row align-items-center mb-2 sk-link-row"></div>');
        var $colLbl = $('<div class="col-md-4 mb-1 mb-md-0"></div>').append(
            $('<input type="text" name="link_labels[]" class="form-control form-control-sm" placeholder="Keterangan (mis. Scan Surat Kontrol)">').val(label || '')
        );
        var $colUrl = $('<div class="col-md-7 mb-1 mb-md-0"></div>').append(
            $('<input type="url" name="link_urls[]" class="form-control form-control-sm" placeholder="https://drive.google.com/...">').val(url || '')
        );
        var $colDel = $('<div class="col-md-1 text-right"></div>').append(
            $('<button type="button" class="btn btn-xs btn-outline-danger btn-remove-sk-link" title="Hapus baris link"><i class="fas fa-times"></i></button>')
        );
        $row.append($colLbl, $colUrl, $colDel);
        $('#skLinksContainer').append($row);
    }

    $('#btnAddSkLinkRow').on('click', function () {
        renderSkLinkRow('', '');
    });

    $(document).on('click', '.btn-remove-sk-link', function () {
        $(this).closest('.sk-link-row').remove();
        if ($('#skLinksContainer .sk-link-row').length === 0) {
            renderSkLinkRow('', '');
        }
    });

    // Helper baris dinamis tabel II. Daftar Dokumen yang Dikonsultasikan
    var checklistDocsForSk = <?= json_encode(array_map(function ($d) {
        return [
            'nama'  => (string) ($d->nama_dokumen ?? ''),
            'link'  => (string) ($d->link_dokumen ?? ''),
            'hasil' => (string) ($d->catatan ?? ''),
        ];
    }, $dokumen_list), JSON_UNESCAPED_UNICODE) ?>;

    function renderSkDokRow(nama, link, hasil) {
        var $tr = $('<tr class="sk-dok-row"></tr>');
        $tr.append($('<td></td>').append($('<input type="text" name="dok_nama[]" class="form-control form-control-sm" placeholder="Nama dokumen">').val(nama || '')));
        $tr.append($('<td></td>').append($('<input type="text" name="dok_link[]" class="form-control form-control-sm" placeholder="https://drive.google.com/...">').val(link || '')));
        $tr.append($('<td></td>').append($('<input type="text" name="dok_hasil[]" class="form-control form-control-sm" placeholder="Sudah sesuai / catatan evaluator">').val(hasil || '')));
        $tr.append($('<td class="text-center"></td>').append($('<button type="button" class="btn btn-xs btn-outline-danger btn-remove-sk-dok" title="Hapus baris"><i class="fas fa-times"></i></button>')));
        $('#skDokTableBody').append($tr);
    }

    $('#btnAddSkDokRow').on('click', function () {
        renderSkDokRow('', '', '');
    });

    $('#btnLoadSkDokFromChecklist').on('click', function () {
        if (!Array.isArray(checklistDocsForSk) || checklistDocsForSk.length === 0) {
            Swal.fire('Info', 'Checklist dokumen masih kosong.', 'info');
            return;
        }
        $('#skDokTableBody').empty();
        checklistDocsForSk.forEach(function (d) {
            renderSkDokRow(d.nama, d.link, d.hasil || 'Sudah sesuai');
        });
    });

    $(document).on('click', '.btn-remove-sk-dok', function () {
        $(this).closest('tr.sk-dok-row').remove();
        if ($('#skDokTableBody tr.sk-dok-row').length === 0) {
            renderSkDokRow('', '', '');
        }
    });

    // Surat Kontrol: Tambah & Edit
    var defaultSkLokasi = <?= json_encode($defaultLokasiSk) ?>;
    var skInstansiLabel = <?= json_encode($tracking->nama_instansi . ' (' . $tracking->nama_jenis . ')') ?>;
    $('#btnTambahSuratKontrol').on('click', function () {
        $('#titleModalKontrol').text('Tambah Surat Kontrol — ' + skInstansiLabel);
        $('#sk_id_kontrol').val(0);
        $('#sk_no, #sk_waktu, #sk_unit, #sk_pic, #sk_hasil, #sk_tindak').val('');
        $('#sk_revisi').val('Rev. 00');
        $('#sk_tgl').val('<?= date("Y-m-d") ?>');
        $('#sk_produk').val('<?= htmlspecialchars($tracking->nama_produk, ENT_QUOTES, 'UTF-8') ?>');
        $('#sk_lokasi').val(defaultSkLokasi);
        $('#sk_petugas').val('<?= htmlspecialchars($current_user, ENT_QUOTES, 'UTF-8') ?>');
        $('#sk_status').val('disetujui');
        $('#skDokTableBody').empty();
        renderSkDokRow('', '', '');
        $('#skLinksContainer').empty();
        renderSkLinkRow('', '');
        $('#modalSuratKontrol').modal('show');
    });

    $(document).on('click', '.btn-edit-kontrol', function () {
        var d = $(this).data('json');
        $('#titleModalKontrol').text('Edit Surat Kontrol — ' + skInstansiLabel);
        $('#sk_id_kontrol').val(d.id || 0);
        $('#sk_no').val(d.no_surat_kontrol || '');
        $('#sk_revisi').val(d.revisi || 'Rev. 00');
        $('#sk_tgl').val(d.tgl_kunjungan || '');
        $('#sk_waktu').val(d.waktu_konsultasi || '');
        $('#sk_status').val(d.status_kontrol || 'disetujui');
        $('#sk_produk').val(d.nama_produk || '');
        $('#sk_lokasi').val(d.lokasi_tujuan || defaultSkLokasi);
        $('#sk_unit').val(d.unit_konsultasi || '');
        $('#sk_petugas').val(d.petugas_regulatory || '');
        $('#sk_pic').val(d.pic_instansi || '');
        $('#sk_hasil').val(d.hasil_kunjungan || '');
        $('#sk_tindak').val(d.tindak_lanjut || d.hasil_kunjungan || '');
        $('#skDokTableBody').empty();
        var doks = Array.isArray(d.parsed_dokumen) ? d.parsed_dokumen : [];
        if (doks.length > 0) {
            doks.forEach(function (dk) { renderSkDokRow(dk.nama || '', dk.link || '', dk.hasil || ''); });
        } else {
            renderSkDokRow('', '', '');
        }
        $('#skLinksContainer').empty();
        var links = Array.isArray(d.parsed_links) ? d.parsed_links : [];
        if (links.length > 0) {
            links.forEach(function (lk) { renderSkLinkRow(lk.label || '', lk.url || ''); });
        } else {
            renderSkLinkRow('', '');
        }
        $('#modalSuratKontrol').modal('show');
    });

    $('#formSuratKontrol').on('submit', function (e) {
        e.preventDefault();
        $('#sk_hasil').val($('#sk_tindak').val());
        $.post('<?= base_url("tracking_perizinan/save_surat_kontrol") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else Swal.fire('Gagal', res.message, 'error');
        }, 'json');
    });

    // Kirim WA Surat Kontrol ke Grup Izin
    $(document).on('click', '.btn-wa-kontrol', function () {
        var $btn = $(this);
        var idKontrol = $btn.data('id');
        Swal.fire({
            title: 'Kirim WA Surat Kontrol?',
            text: 'Detail & hasil kunjungan Surat Kontrol (' + skInstansiLabel + ') ini akan dikirim ke grup <?= htmlspecialchars($wa_group_target, ENT_QUOTES, 'UTF-8') ?>.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Kirim WA',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $btn.prop('disabled', true);
            $.post('<?= base_url("tracking_perizinan/send_surat_kontrol_wa") ?>', { id_tracking: idTrackingEnc, id_kontrol: idKontrol }, function (res) {
                $btn.prop('disabled', false);
                if (res.status === 'success') {
                    Swal.fire('Terkirim', res.message, 'success').then(function () { window.location.reload(); });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal mengirim WA.', 'error');
                }
            }, 'json').fail(function () {
                $btn.prop('disabled', false);
                Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
            });
        });
    });

    // Histori Proses Perizinan: Tambah, Edit, Hapus
    $('#btnTambahHistori').on('click', function () {
        $('#titleModalHistori').text('Tambah Histori Proses Perizinan');
        $('#hs_id').val(0);
        $('#hs_tgl').val('<?= date("Y-m-d") ?>');
        $('#hs_tahap, #hs_ket, #hs_link').val('');
        $('#hs_oleh').val('<?= htmlspecialchars($current_user, ENT_QUOTES, 'UTF-8') ?>');
        $('#modalHistoriProses').modal('show');
    });

    $(document).on('click', '.btn-edit-histori', function () {
        var d = $(this).data('json');
        $('#titleModalHistori').text('Edit Histori Proses Perizinan');
        $('#hs_id').val(d.id || 0);
        $('#hs_tgl').val(d.tgl_proses || '');
        $('#hs_tahap').val(d.tahap || '');
        $('#hs_ket').val(d.keterangan || '');
        $('#hs_oleh').val(d.oleh_nama || '');
        $('#hs_link').val(d.link_bukti || '');
        $('#modalHistoriProses').modal('show');
    });

    $('#formHistoriProses').on('submit', function (e) {
        e.preventDefault();
        $.post('<?= base_url("tracking_perizinan/save_histori") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else Swal.fire('Gagal', res.message, 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-del-histori', function () {
        var idHistori = $(this).data('id');
        Swal.fire({
            title: 'Hapus histori proses ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('<?= base_url("tracking_perizinan/delete_histori") ?>', { id_tracking: idTrackingEnc, id_histori: idHistori }, function (res) {
                if (res.status === 'success') window.location.reload();
                else Swal.fire('Gagal', res.message, 'error');
            }, 'json');
        });
    });

    $(document).on('click', '.btn-del-kontrol', function () {
        var idKontrol = $(this).data('id');
        Swal.fire({
            title: 'Hapus Surat Kontrol ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('<?= base_url("tracking_perizinan/delete_surat_kontrol") ?>', { id_tracking: idTrackingEnc, id_kontrol: idKontrol }, function (res) {
                if (res.status === 'success') window.location.reload();
                else Swal.fire('Gagal', res.message, 'error');
            }, 'json');
        });
    });

    // =========================================================================
    // PETUNJUK / PEDOMAN DOKUMEN & PERMINTAAN DOKUMEN KE PIHAK INTERNAL
    // =========================================================================

    if (window.location.hash && $('#tpDetailTabs a[href="' + window.location.hash + '"]').length) {
        $('#tpDetailTabs a[href="' + window.location.hash + '"]').tab('show');
    }

    $(document).on('click', '.btn-show-petunjuk-detail', function () {
        var masterId = parseInt($(this).data('master-id') || 0, 10);
        var nama = $(this).data('nama') || '';
        var petunjuk = $(this).data('petunjuk') || '';
        $('#petdet_master_id').val(masterId);
        $('#petdet_nama').text(nama);
        if (masterId > 0 && $('#petdet_edit_wrap').length) {
            $('#petdet_readonly_wrap').addClass('d-none');
            $('#petdet_edit_wrap').removeClass('d-none');
            $('#btnSavePetunjukDetail').removeClass('d-none');
            $('#petdet_textarea').val(petunjuk);
        } else {
            $('#petdet_readonly_wrap').removeClass('d-none');
            $('#petdet_edit_wrap').addClass('d-none');
            $('#btnSavePetunjukDetail').addClass('d-none');
            $('#petdet_readonly_text').text(petunjuk || 'Belum ada petunjuk/pedoman untuk dokumen ini.');
        }
        $('#modalPetunjukDokDetail').modal('show');
    });

    $('#formPetunjukDokDetail').on('submit', function (e) {
        e.preventDefault();
        $.post('<?= base_url("tracking_perizinan/save_master_petunjuk") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else Swal.fire('Gagal', res.message || 'Gagal menyimpan petunjuk.', 'error');
        }, 'json');
    });

    if ($.fn.select2 && $('#req_target_user').length) {
        $('#req_target_user').select2({
            theme: 'bootstrap',
            width: '100%',
            dropdownParent: $('#modalPermintaanInternal'),
            placeholder: '-- Pilih Karyawan / Pihak Internal --'
        });
    }

    function updateReqPetunjukPreview(pet) {
        var txt = $.trim(pet || '');
        if (txt !== '') {
            $('#reqPetunjukPreviewText').text(txt);
            $('#reqPetunjukPreviewWrap').removeClass('d-none');
        } else {
            $('#reqPetunjukPreviewText').text('');
            $('#reqPetunjukPreviewWrap').addClass('d-none');
        }
    }

    $('#req_id_dok').on('change', function () {
        var $opt = $(this).find(':selected');
        var nama = $opt.data('nama') || '';
        var pet = $opt.data('petunjuk') || '';
        if (nama) {
            $('#req_nama_dok').val(nama);
        }
        updateReqPetunjukPreview(pet);
    });

    $('#btnTambahPermintaanInternal').on('click', function () {
        $('#titleModalReqInternal').html('<i class="fas fa-paper-plane mr-1"></i> Minta Dokumen ke Pihak Internal');
        $('#req_id').val(0);
        $('#req_id_dok').val('0');
        $('#req_nama_dok, #req_tgl_target, #req_catatan_reg, #req_catatan_diskusi').val('');
        $('#req_target_user').val('').trigger('change');
        $('#req_kirim_wa').prop('checked', true);
        updateReqPetunjukPreview('');
        $('#modalPermintaanInternal').modal('show');
    });

    $(document).on('click', '.btn-minta-internal-row', function () {
        var dokId = $(this).data('dok-id') || 0;
        var nama = $(this).data('nama') || '';
        var pet = $(this).data('petunjuk') || '';
        $('#titleModalReqInternal').html('<i class="fas fa-paper-plane mr-1"></i> Minta Dokumen ke Pihak Internal');
        $('#req_id').val(0);
        $('#req_id_dok').val(String(dokId));
        $('#req_nama_dok').val(nama);
        $('#req_tgl_target, #req_catatan_reg, #req_catatan_diskusi').val('');
        $('#req_target_user').val('').trigger('change');
        $('#req_kirim_wa').prop('checked', true);
        updateReqPetunjukPreview(pet);
        $('#modalPermintaanInternal').modal('show');
    });

    $(document).on('click', '.btn-edit-req-internal', function () {
        var d = $(this).data('json');
        $('#titleModalReqInternal').html('<i class="fas fa-edit mr-1"></i> Edit Permintaan Dokumen Internal');
        $('#req_id').val(d.id || 0);
        $('#req_id_dok').val(String(d.id_tracking_dokumen || 0));
        $('#req_nama_dok').val(d.nama_dokumen || '');
        $('#req_target_user').val(String(d.target_pengguna_id || '')).trigger('change');
        $('#req_tgl_target').val(d.tgl_target || '');
        $('#req_catatan_reg').val(d.catatan_regulatory || '');
        $('#req_catatan_diskusi').val(d.catatan_diskusi || '');
        $('#req_kirim_wa').prop('checked', false);
        updateReqPetunjukPreview(d.petunjuk || '');
        $('#modalPermintaanInternal').modal('show');
    });

    $('#formPermintaanInternal').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('button[type="submit"]').prop('disabled', true);
        $.post('<?= base_url("tracking_perizinan/save_permintaan_internal") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') {
                window.location.hash = '#pane-permintaan';
                window.location.reload();
            } else {
                $btn.prop('disabled', false);
                Swal.fire('Gagal', res.message || 'Gagal menyimpan permintaan.', 'error');
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false);
            Swal.fire('Error', 'Koneksi ke server gagal.', 'error');
        });
    });

    $(document).on('click', '.btn-respon-internal', function () {
        var d = $(this).data('json');
        $('#resp_id').val(d.id || 0);
        $('#resp_nama_dok').text(d.nama_dokumen || '-');
        $('#resp_req_by').text(d.requested_by_nama || 'Tim Regulatory');
        $('#resp_catatan_reg').text(d.catatan_regulatory || '-');
        $('#resp_link_dok').val(d.link_dokumen || '');
        $('#resp_catatan_internal').val(d.catatan_internal || '');
        $('#resp_catatan_diskusi').val(d.catatan_diskusi || '');
        if (d.petunjuk && $.trim(d.petunjuk) !== '') {
            $('#respPetunjukText').text(d.petunjuk);
            $('#respPetunjukBox').removeClass('d-none');
        } else {
            $('#respPetunjukBox').addClass('d-none');
        }
        $('#modalResponInternal').modal('show');
    });

    $('#formResponInternal').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('button[type="submit"]').prop('disabled', true);
        $.post('<?= base_url("tracking_perizinan/respon_permintaan_internal") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') {
                window.location.hash = '#pane-permintaan';
                window.location.reload();
            } else {
                $btn.prop('disabled', false);
                Swal.fire('Gagal', res.message || 'Gagal menyimpan respon.', 'error');
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false);
            Swal.fire('Error', 'Koneksi ke server gagal.', 'error');
        });
    });

    $(document).on('click', '.btn-review-internal', function () {
        var d = $(this).data('json');
        $('#rev_id').val(d.id || 0);
        $('#rev_nama_dok').text(d.nama_dokumen || '-');
        $('#rev_target_nama').text((d.target_nama || '-') + (d.target_jabatan ? (' (' + d.target_jabatan + ')') : ''));
        if (d.link_dokumen) {
            $('#rev_link_preview').html($('<a target="_blank" rel="noopener"></a>').attr('href', d.link_dokumen).text(d.link_dokumen));
        } else {
            $('#rev_link_preview').text('Belum diinput oleh pihak internal');
        }
        $('#rev_catatan_internal').text(d.catatan_internal || '-');
        $('#rev_status').val(d.status_permintaan === 'diserahkan' ? 'diterima' : (d.status_permintaan || 'diterima'));
        $('#rev_catatan_reg').val(d.catatan_regulatory || '');
        $('#rev_catatan_diskusi').val(d.catatan_diskusi || '');
        if (parseInt(d.id_tracking_dokumen || 0, 10) > 0 && d.link_dokumen) {
            $('#revSyncWrap').removeClass('d-none');
            $('#rev_sync_checklist').prop('checked', true);
        } else {
            $('#revSyncWrap').addClass('d-none');
            $('#rev_sync_checklist').prop('checked', false);
        }
        $('#modalReviewInternal').modal('show');
    });

    $('#formReviewInternal').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('button[type="submit"]').prop('disabled', true);
        $.post('<?= base_url("tracking_perizinan/review_permintaan_internal") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') {
                window.location.hash = '#pane-permintaan';
                window.location.reload();
            } else {
                $btn.prop('disabled', false);
                Swal.fire('Gagal', res.message || 'Gagal menyimpan review.', 'error');
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false);
            Swal.fire('Error', 'Koneksi ke server gagal.', 'error');
        });
    });

    $(document).on('click', '.btn-del-req-internal', function () {
        var idReq = $(this).data('id');
        Swal.fire({
            title: 'Hapus permintaan dokumen internal ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('<?= base_url("tracking_perizinan/delete_permintaan_internal") ?>', { id_tracking: idTrackingEnc, id_request: idReq }, function (res) {
                if (res.status === 'success') {
                    window.location.hash = '#pane-permintaan';
                    window.location.reload();
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menghapus.', 'error');
                }
            }, 'json');
        });
    });
});
</script>
