<?php
defined('BASEPATH') or exit('No direct script access allowed');

$idTrackingEnc = encrypt($tracking->id);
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
        <a class="nav-link font-weight-bold" id="tab-histori-link" data-toggle="tab" href="#pane-histori" role="tab">
            <i class="fas fa-history mr-1"></i> Histori Proses (<?= count($histori_list) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link font-weight-bold" id="tab-kontrol-link" data-toggle="tab" href="#pane-kontrol" role="tab">
            <i class="fas fa-hospital-user mr-1"></i> Surat Kontrol Kemenkes (<?= count($surat_kontrol_list) ?>)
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
                                    </div>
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

    <!-- TAB 3: SURAT KONTROL KEMENKES -->
    <div class="tab-pane fade" id="pane-kontrol" role="tabpanel">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
            <div class="small text-muted">
                Catat data detail dan hasil kunjungan / konsultasi ke Kemenkes atas perizinan produk <strong><?= htmlspecialchars($tracking->nama_produk, ENT_QUOTES, 'UTF-8') ?></strong>.
            </div>
            <?php if ($can_manage): ?>
                <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnTambahSuratKontrol">
                    <i class="fas fa-plus mr-1"></i> Tambah Surat Kontrol Kemenkes
                </button>
            <?php endif; ?>
        </div>

        <?php if (empty($surat_kontrol_list)): ?>
            <div class="alert alert-light border text-center text-muted mb-0">
                Belum ada catatan Surat Kontrol Kemenkes untuk perizinan produk ini.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="width:110px;">Tgl Kunjungan</th>
                            <th style="width:160px;">No. Surat & Petugas</th>
                            <th>Data Detail Pengajuan</th>
                            <th>Hasil Kunjungan & Tindak Lanjut</th>
                            <th style="width:160px;">Status & Link Drive</th>
                            <?php if ($can_manage): ?>
                                <th style="width:125px;" class="text-center">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($surat_kontrol_list as $sk):
                            $kb = $kontrolBadge[$sk->status_kontrol] ?? $kontrolBadge['selesai'];
                            $skLinks = Md_tracking_perizinan::parseLinks($sk->link_dokumen ?? '');
                            $skJson = clone $sk;
                            $skJson->parsed_links = $skLinks;
                        ?>
                            <tr>
                                <td>
                                    <strong><?= date('d-M-Y', strtotime($sk->tgl_kunjungan)) ?></strong>
                                    <div class="small text-muted"><?= htmlspecialchars($sk->lokasi_tujuan ?: 'Kemenkes RI', ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <div class="font-weight-bold"><?= htmlspecialchars($sk->no_surat_kontrol ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small">Reg: <?= htmlspecialchars($sk->petugas_regulatory ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if (!empty($sk->pic_instansi)): ?>
                                        <div class="small text-muted">PIC Kemenkes: <?= htmlspecialchars($sk->pic_instansi, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?php if (!empty($sk->nama_produk)): ?>
                                        <div class="font-weight-bold mb-1"><?= htmlspecialchars($sk->nama_produk, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <?= $sk->detail_data ? nl2br(htmlspecialchars($sk->detail_data, ENT_QUOTES, 'UTF-8')) : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td class="small">
                                    <div><strong>Hasil:</strong><br><?= nl2br(htmlspecialchars($sk->hasil_kunjungan, ENT_QUOTES, 'UTF-8')) ?></div>
                                    <?php if (!empty($sk->tindak_lanjut)): ?>
                                        <div class="mt-1 text-primary"><strong>Tindak Lanjut:</strong><br><?= nl2br(htmlspecialchars($sk->tindak_lanjut, ENT_QUOTES, 'UTF-8')) ?></div>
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
                                <?php if ($can_manage): ?>
                                    <td class="text-center">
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
                                    </td>
                                <?php endif; ?>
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
                        $isSkLog = (strpos((string) $lg->milestone, 'SURAT_KONTROL:') === 0);
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($lg->created_at, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= $isSkLog ? '<span class="badge badge-info">Surat Kontrol</span>' : '<span class="badge badge-primary">Checklist Dokumen</span>' ?>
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

<!-- MODAL SURAT KONTROL KEMENKES -->
<div class="modal fade" id="modalSuratKontrol" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formSuratKontrol" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="titleModalKontrol">Tambah Surat Kontrol Kemenkes</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_tracking" value="<?= $idTrackingEnc ?>">
                <input type="hidden" name="id_kontrol" id="sk_id_kontrol" value="0">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">No. Surat Kontrol</label>
                        <input type="text" name="no_surat_kontrol" id="sk_no" class="form-control" placeholder="Nomor surat kontrol / tiket">
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Tanggal Kunjungan <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_kunjungan" id="sk_tgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Status Kontrol</label>
                        <select name="status_kontrol" id="sk_status" class="form-control">
                            <?php foreach ($kontrolBadge as $k => $v): ?>
                                <option value="<?= $k ?>"><?= $v['label'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">Produk Terkait</label>
                        <input type="text" name="nama_produk" id="sk_produk" class="form-control" value="<?= htmlspecialchars($tracking->nama_produk, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">Lokasi / Tujuan Kunjungan</label>
                        <input type="text" name="lokasi_tujuan" id="sk_lokasi" class="form-control" value="Kemenkes RI">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">Petugas Regulatory</label>
                        <input type="text" name="petugas_regulatory" id="sk_petugas" class="form-control" value="<?= htmlspecialchars($current_user, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">PIC / Evaluator Kemenkes</label>
                        <input type="text" name="pic_instansi" id="sk_pic" class="form-control" placeholder="Nama petugas / bagian di Kemenkes">
                    </div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Data Detail Pengajuan / Agenda Kunjungan</label>
                    <textarea name="detail_data" id="sk_detail" class="form-control" rows="3" placeholder="Data detail produk, nomor berkas, atau poin yang dikonsultasikan ke Kemenkes..."></textarea>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Hasil Kunjungan ke Kemenkes <span class="text-danger">*</span></label>
                    <textarea name="hasil_kunjungan" id="sk_hasil" class="form-control" rows="3" placeholder="Ringkasan hasil kunjungan / arahan evaluator Kemenkes..." required></textarea>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Tindak Lanjut (Opsional)</label>
                    <textarea name="tindak_lanjut" id="sk_tindak" class="form-control" rows="2" placeholder="Dokumen tambahan / revisi yang harus disiapkan..."></textarea>
                </div>
                <div class="form-group mb-0">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="font-weight-bold mb-0"><i class="fab fa-google-drive text-primary mr-1"></i> Link Drive Surat Kontrol (Bisa Lebih dari 1)</label>
                        <button type="button" class="btn btn-xs btn-outline-success font-weight-bold" id="btnAddSkLinkRow">
                            <i class="fas fa-plus"></i> Tambah Link Drive
                        </button>
                    </div>
                    <div id="skLinksContainer"></div>
                    <small class="form-text text-muted">Tambahkan link Google Drive surat kontrol / bukti kunjungan sebanyak yang dibutuhkan.</small>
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
<?php endif; ?>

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

    // Surat Kontrol Kemenkes: Tambah & Edit
    $('#btnTambahSuratKontrol').on('click', function () {
        $('#titleModalKontrol').text('Tambah Surat Kontrol Kemenkes');
        $('#sk_id_kontrol').val(0);
        $('#sk_no, #sk_pic, #sk_detail, #sk_hasil, #sk_tindak').val('');
        $('#sk_tgl').val('<?= date("Y-m-d") ?>');
        $('#sk_produk').val('<?= htmlspecialchars($tracking->nama_produk, ENT_QUOTES, 'UTF-8') ?>');
        $('#sk_lokasi').val('Kemenkes RI');
        $('#sk_petugas').val('<?= htmlspecialchars($current_user, ENT_QUOTES, 'UTF-8') ?>');
        $('#sk_status').val('selesai');
        $('#skLinksContainer').empty();
        renderSkLinkRow('', '');
        $('#modalSuratKontrol').modal('show');
    });

    $(document).on('click', '.btn-edit-kontrol', function () {
        var d = $(this).data('json');
        $('#titleModalKontrol').text('Edit Surat Kontrol Kemenkes');
        $('#sk_id_kontrol').val(d.id || 0);
        $('#sk_no').val(d.no_surat_kontrol || '');
        $('#sk_tgl').val(d.tgl_kunjungan || '');
        $('#sk_status').val(d.status_kontrol || 'selesai');
        $('#sk_produk').val(d.nama_produk || '');
        $('#sk_lokasi').val(d.lokasi_tujuan || 'Kemenkes RI');
        $('#sk_petugas').val(d.petugas_regulatory || '');
        $('#sk_pic').val(d.pic_instansi || '');
        $('#sk_detail').val(d.detail_data || '');
        $('#sk_hasil').val(d.hasil_kunjungan || '');
        $('#sk_tindak').val(d.tindak_lanjut || '');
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
        $.post('<?= base_url("tracking_perizinan/save_surat_kontrol") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else Swal.fire('Gagal', res.message, 'error');
        }, 'json');
    });

    // Kirim WA Surat Kontrol Kemenkes ke Grup Izin
    $(document).on('click', '.btn-wa-kontrol', function () {
        var $btn = $(this);
        var idKontrol = $btn.data('id');
        Swal.fire({
            title: 'Kirim WA Surat Kontrol?',
            text: 'Detail & hasil kunjungan Surat Kontrol Kemenkes ini akan dikirim ke grup <?= htmlspecialchars($wa_group_target, ENT_QUOTES, 'UTF-8') ?>.',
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
});
</script>
