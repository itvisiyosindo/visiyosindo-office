<?php
defined('BASEPATH') or exit('No direct script access allowed');

$reqStatusBadge = [
    'diminta'             => ['label' => 'Menunggu PIC',           'cls' => 'badge-warning'],
    'proses'              => ['label' => 'Sedang Diproses',        'cls' => 'badge-info'],
    'menunggu_checker'    => ['label' => 'Cek Tahap 1 (Tim/Ahli)', 'cls' => 'badge-secondary'],
    'revisi_checker'      => ['label' => 'Revisi Tahap 1 (Tim)',   'cls' => 'badge-danger'],
    'menunggu_regulatory' => ['label' => 'Cek Tahap 2 (Reg)',      'cls' => 'badge-primary'],
    'diserahkan'          => ['label' => 'Cek Tahap 2 (Reg)',      'cls' => 'badge-primary'],
    'revisi'              => ['label' => 'Revisi Regulatory',      'cls' => 'badge-danger'],
    'diterima'            => ['label' => 'Diterima / OK',          'cls' => 'badge-success'],
];

$timBadge = [
    'teknisi' => ['label' => 'Teknisi', 'cls' => 'badge-info'],
    'visilab' => ['label' => 'Visilab', 'cls' => 'badge-primary'],
    'lainnya' => ['label' => 'Lainnya', 'cls' => 'badge-secondary'],
];

$todayYmd = date('Y-m-d');
$isKadiv  = function_exists('isKepalaDivisi') ? isKepalaDivisi() : false;
?>

<style>
    .tp-req-kpi {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }
    .tp-timeline-item {
        border-left: 3px solid #007bff;
        padding-left: 12px;
        margin-bottom: 12px;
    }
</style>

<header class="page-header">
    <h2><i class="fas fa-paper-plane"></i>&nbsp;<?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= htmlspecialchars($page_desc, ENT_QUOTES, 'UTF-8') ?></span></li>
        </ol>
    </div>
</header>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap:8px;">
    <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
        <?php if ($can_manage): ?>
            <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="btnBuatTiketDok">
                <i class="fas fa-plus-circle mr-1"></i> Buat Tiket Permintaan Dokumen
            </button>
        <?php endif; ?>
        <div class="btn-group btn-group-sm" role="group">
            <a href="<?= base_url('tracking_perizinan/permintaan_internal?scope=mine' . ($filter_status !== '' ? '&status=' . urlencode($filter_status) : '') . ($filter_tim !== '' ? '&tim=' . urlencode($filter_tim) : '')) ?>"
               class="btn <?= $scope === 'mine' ? 'btn-dark font-weight-bold' : 'btn-outline-dark' ?>">
                <i class="fas fa-user-check mr-1"></i> Tugas Saya (PIC / Checker)
            </a>
            <a href="<?= base_url('tracking_perizinan/permintaan_internal?scope=all' . ($filter_status !== '' ? '&status=' . urlencode($filter_status) : '') . ($filter_tim !== '' ? '&tim=' . urlencode($filter_tim) : '')) ?>"
               class="btn <?= $scope === 'all' ? 'btn-dark font-weight-bold' : 'btn-outline-dark' ?>">
                <i class="fas fa-layer-group mr-1"></i> Semua Permintaan
            </a>
        </div>
    </div>
    <div class="d-flex flex-wrap" style="gap:6px;">
        <a href="<?= base_url('tracking_perizinan/instansi/semua') ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Tracking Perizinan
        </a>
        <a href="<?= base_url('tracking_perizinan/master') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-database mr-1"></i> Master Dokumen
        </a>
    </div>
</div>

<div class="row mb-3">
    <div class="col-6 col-md mb-2">
        <div class="tp-req-kpi">
            <div class="text-muted small">Total Tiket</div>
            <div class="h4 font-weight-bold mb-0 text-dark"><?= (int) ($summary['total'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md mb-2">
        <div class="tp-req-kpi">
            <div class="text-muted small">Menunggu PIC / Revisi</div>
            <div class="h4 font-weight-bold mb-0 text-warning"><?= (int) ($summary['open'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md mb-2">
        <div class="tp-req-kpi">
            <div class="text-muted small">Cek Tahap 1 (Tim/Ahli)</div>
            <div class="h4 font-weight-bold mb-0 text-secondary"><?= (int) ($summary['menunggu_checker'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md mb-2">
        <div class="tp-req-kpi">
            <div class="text-muted small">Cek Tahap 2 (Regulatory)</div>
            <div class="h4 font-weight-bold mb-0 text-primary"><?= (int) ($summary['menunggu_regulatory'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-12 col-md mb-2">
        <div class="tp-req-kpi">
            <div class="text-muted small">Diterima / Selesai</div>
            <div class="h4 font-weight-bold mb-0 text-success"><?= (int) ($summary['diterima'] ?? 0) ?></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= base_url('tracking_perizinan/permintaan_internal') ?>" class="form-row align-items-end mb-3">
            <input type="hidden" name="scope" value="<?= htmlspecialchars($scope, ENT_QUOTES, 'UTF-8') ?>">
            <div class="col-md-3 mb-2">
                <label class="small font-weight-bold mb-1">Filter Tim Tujuan</label>
                <select name="tim" class="form-control form-control-sm">
                    <option value="">-- Semua Tim --</option>
                    <option value="teknisi" <?= $filter_tim === 'teknisi' ? 'selected' : '' ?>>Teknisi</option>
                    <option value="visilab" <?= $filter_tim === 'visilab' ? 'selected' : '' ?>>Visilab</option>
                    <option value="lainnya" <?= $filter_tim === 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
                </select>
            </div>
            <div class="col-md-4 mb-2">
                <label class="small font-weight-bold mb-1">Filter Status Alur</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">-- Semua Status --</option>
                    <option value="diminta" <?= $filter_status === 'diminta' ? 'selected' : '' ?>>Menunggu PIC</option>
                    <option value="proses" <?= $filter_status === 'proses' ? 'selected' : '' ?>>Sedang Diproses PIC</option>
                    <option value="menunggu_checker" <?= $filter_status === 'menunggu_checker' ? 'selected' : '' ?>>Cek Tahap 1 (Tim / Checker Ahli)</option>
                    <option value="revisi_checker" <?= $filter_status === 'revisi_checker' ? 'selected' : '' ?>>Revisi Tahap 1 (Tim)</option>
                    <option value="menunggu_regulatory" <?= $filter_status === 'menunggu_regulatory' ? 'selected' : '' ?>>Cek Tahap 2 (Regulatory)</option>
                    <option value="revisi" <?= $filter_status === 'revisi' ? 'selected' : '' ?>>Revisi Regulatory</option>
                    <option value="diterima" <?= $filter_status === 'diterima' ? 'selected' : '' ?>>Diterima / OK</option>
                </select>
            </div>
            <div class="col-md-4 mb-2">
                <button type="submit" class="btn btn-sm btn-info"><i class="fas fa-filter mr-1"></i> Terapkan</button>
                <a href="<?= base_url('tracking_perizinan/permintaan_internal?scope=' . urlencode($scope)) ?>" class="btn btn-sm btn-light border">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th style="width:36px;" class="text-center">No</th>
                        <th style="min-width:165px;">Tiket &amp; Tim</th>
                        <th style="min-width:190px;">Jenis &amp; Nama Dokumen</th>
                        <th style="min-width:175px;">PIC, Checker Tahap 1 &amp; Deadline</th>
                        <th style="min-width:160px;">Link Google Drive</th>
                        <th style="min-width:230px;">Catatan Koordinasi</th>
                        <th style="width:125px;" class="text-center">Status</th>
                        <th style="width:140px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <?= $scope === 'mine'
                                    ? 'Tidak ada tiket permintaan dokumen yang ditujukan kepada Anda (sebagai PIC atau Checker) saat ini.'
                                    : 'Belum ada data tiket permintaan dokumen perizinan.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $idx => $rq):
                            $rb           = $reqStatusBadge[$rq->status_permintaan] ?? $reqStatusBadge['diminta'];
                            $tb           = $timBadge[$rq->tim_tujuan ?? 'teknisi'] ?? $timBadge['teknisi'];
                            $isTargetUser = ((int) $rq->target_pengguna_id === (int) $current_user_id);
                            $isChecker    = ((int) ($rq->checker_pengguna_id ?? 0) === (int) $current_user_id);
                            $canRespond   = ($isTargetUser || $can_manage) && ($rq->status_permintaan !== 'diterima');
                            $canCheck1    = ($isChecker || $isKadiv || $can_manage)
                                && !empty($rq->link_dokumen)
                                && in_array($rq->status_permintaan, ['menunggu_checker'], true);
                            $rqPet        = trim((string) ($rq->petunjuk ?? ''));
                            $hasTracking  = !empty($rq->id_tracking) && !empty($rq->kode_tracking);
                            $detailLink   = $hasTracking ? base_url('tracking_perizinan/detail/' . encrypt($rq->id_tracking) . '#pane-permintaan') : '';
                            $isOverdue    = !empty($rq->tgl_target) && $rq->status_permintaan !== 'diterima' && ($rq->tgl_target < $todayYmd);
                        ?>
                            <tr class="<?= ($isTargetUser || $isChecker) && $rq->status_permintaan !== 'diterima' ? 'table-warning' : '' ?>">
                                <td class="text-center align-top"><?= $idx + 1 ?></td>
                                <td class="align-top">
                                    <div class="font-weight-bold text-dark">
                                        <?= htmlspecialchars((string) ($rq->kode_tiket ?: ('REQ-' . $rq->id)), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div class="mt-1">
                                        <span class="badge <?= $tb['cls'] ?>">Tim <?= $tb['label'] ?></span>
                                    </div>
                                    <?php if ($hasTracking): ?>
                                        <div class="small mt-1 pt-1 border-top">
                                            <a href="<?= $detailLink ?>" class="font-weight-bold text-primary">
                                                <?= htmlspecialchars($rq->kode_tracking, ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                            <div class="text-muted"><?= htmlspecialchars((string) ($rq->nama_produk ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-top">
                                    <?php if (!empty($rq->kategori_dokumen)): ?>
                                        <span class="badge badge-light border text-dark mb-1"><?= htmlspecialchars($rq->kategori_dokumen, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                    <div class="font-weight-bold text-dark"><?= htmlspecialchars($rq->nama_dokumen, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small text-muted mt-1">Pemohon: <?= htmlspecialchars((string) ($rq->requested_by_nama ?: 'Regulatory'), ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if ($rqPet !== ''): ?>
                                        <div class="mt-1">
                                            <button type="button" class="btn btn-xs btn-outline-info btn-view-pet-list"
                                                data-nama="<?= htmlspecialchars($rq->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>"
                                                data-petunjuk="<?= htmlspecialchars($rqPet, ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="fas fa-book-open"></i> Petunjuk
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-top small">
                                    <div>
                                        <span class="text-muted">PIC:</span>
                                        <strong class="text-dark"><?= htmlspecialchars((string) ($rq->target_nama ?: '-'), ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php if ($isTargetUser): ?><span class="badge badge-primary">Anda</span><?php endif; ?>
                                    </div>
                                    <?php if (!empty($rq->checker_nama)): ?>
                                        <div class="mt-1 pt-1 border-top">
                                            <span class="text-muted">Checker 1:</span>
                                            <strong class="text-dark"><?= htmlspecialchars($rq->checker_nama, ENT_QUOTES, 'UTF-8') ?></strong>
                                            <?php if ($isChecker): ?><span class="badge badge-dark">Anda</span><?php endif; ?>
                                            <div>
                                                <?php if (($rq->checker_status ?? '') === 'approved'): ?>
                                                    <span class="badge badge-success"><i class="fas fa-check"></i> Approved Tim</span>
                                                <?php elseif (($rq->checker_status ?? '') === 'revisi'): ?>
                                                    <span class="badge badge-danger"><i class="fas fa-undo"></i> Revisi Tim</span>
                                                <?php else: ?>
                                                    <span class="badge badge-light border text-muted">Belum Dicek</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($rq->tgl_target)): ?>
                                        <div class="mt-1 pt-1 border-top <?= $isOverdue ? 'text-danger font-weight-bold' : 'text-danger' ?>">
                                            <i class="far fa-calendar-alt"></i> Deadline: <?= date('d-M-Y', strtotime($rq->tgl_target)) ?>
                                            <?php if ($isOverdue): ?><span class="badge badge-danger">Lewat</span><?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-top small">
                                    <?php if (!empty($rq->link_dokumen)): ?>
                                        <a href="<?= htmlspecialchars($rq->link_dokumen, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
                                           class="btn btn-xs <?= $rq->status_permintaan === 'diterima' ? 'btn-success font-weight-bold' : 'btn-outline-success' ?> mb-1">
                                            <i class="fas <?= $rq->status_permintaan === 'diterima' ? 'fa-download' : 'fa-external-link-alt' ?> mr-1"></i>
                                            <?= $rq->status_permintaan === 'diterima' ? 'Unduh / Buka Drive' : 'Buka Link Drive' ?>
                                        </a>
                                        <div class="text-muted text-truncate" style="max-width:160px;" title="<?= htmlspecialchars($rq->link_dokumen, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($rq->link_dokumen, ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted font-italic">Belum diinput PIC</span>
                                    <?php endif; ?>
                                </td>
                                <td class="align-top small">
                                    <?php if (!empty($rq->catatan_regulatory)): ?>
                                        <div class="mb-1">
                                            <span class="badge badge-primary">Regulatory</span>
                                            <div class="text-dark mt-1"><?= nl2br(htmlspecialchars($rq->catatan_regulatory, ENT_QUOTES, 'UTF-8')) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($rq->catatan_internal)): ?>
                                        <div class="mb-1 pt-1 border-top">
                                            <span class="badge badge-info">PIC</span>
                                            <div class="text-dark mt-1"><?= nl2br(htmlspecialchars($rq->catatan_internal, ENT_QUOTES, 'UTF-8')) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($rq->checker_catatan)): ?>
                                        <div class="mb-1 pt-1 border-top">
                                            <span class="badge badge-secondary">Checker Tahap 1</span>
                                            <div class="text-dark mt-1"><?= nl2br(htmlspecialchars($rq->checker_catatan, ENT_QUOTES, 'UTF-8')) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (empty($rq->catatan_regulatory) && empty($rq->catatan_internal) && empty($rq->checker_catatan)): ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-top">
                                    <span class="badge <?= $rb['cls'] ?>"><?= $rb['label'] ?></span>
                                    <?php if ($rq->status_permintaan === 'diterima' && !empty($rq->diterima_at)): ?>
                                        <div class="small text-success mt-1"><?= date('d-M-Y H:i', strtotime($rq->diterima_at)) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-top">
                                    <?php if ($canRespond): ?>
                                        <button type="button" class="btn btn-xs btn-success btn-block btn-respon-list mb-1"
                                            data-json='<?= htmlspecialchars(json_encode($rq), ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="fas fa-link"></i> <?= !empty($rq->link_dokumen) ? 'Update Link' : 'Upload Link' ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canCheck1): ?>
                                        <button type="button" class="btn btn-xs btn-warning btn-block font-weight-bold btn-checker-list mb-1"
                                            data-json='<?= htmlspecialchars(json_encode($rq), ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="fas fa-user-shield"></i> Cek Tahap 1
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($can_manage): ?>
                                        <button type="button" class="btn btn-xs btn-outline-primary btn-block btn-review-list mb-1"
                                            data-json='<?= htmlspecialchars(json_encode($rq), ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="fas fa-check-double"></i> Cek Regulatory
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-xs btn-outline-info btn-block btn-histori-list mb-1"
                                        data-id="<?= (int) $rq->id ?>"
                                        data-kode="<?= htmlspecialchars((string) ($rq->kode_tiket ?: ('REQ-' . $rq->id)), ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="fas fa-history"></i> Riwayat
                                    </button>
                                    <?php if ($hasTracking): ?>
                                        <a href="<?= $detailLink ?>" class="btn btn-xs btn-outline-secondary btn-block">
                                            <i class="fas fa-folder-open"></i> Detail Izin
                                        </a>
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

<?php if ($can_manage): ?>
<!-- MODAL BUAT TIKET PERMINTAAN DOKUMEN PERIZINAN -->
<div class="modal fade" id="modalBuatTiket" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formBuatTiket" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-ticket-alt mr-1"></i> Buat Tiket Permintaan Dokumen Perizinan</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">1. Tim Tujuan <span class="text-danger">*</span></label>
                        <select name="tim_tujuan" id="bt_tim_tujuan" class="form-control" required>
                            <option value="teknisi">Teknisi</option>
                            <option value="visilab">Visilab</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group col-md-8">
                        <label class="font-weight-bold">2. Kategori Dokumen <span class="text-danger">*</span></label>
                        <select name="kategori_dokumen" id="bt_kategori" class="form-control" required>
                            <option value="">-- Pilih Jenis Dokumen yang Diminta --</option>
                            <?php foreach ($jenis_dok_options as $kat => $subs): ?>
                                <option value="<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                            <option value="Lainnya">Lainnya (Isi Manual)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group d-none" id="bt_sub_wrap">
                    <label class="font-weight-bold">Sub-Jenis Dokumen SOP <span class="text-danger">*</span></label>
                    <select name="sub_jenis_dokumen" id="bt_sub_jenis" class="form-control">
                        <option value="">-- Pilih Sub-Jenis SOP --</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">3. Nama / Judul Dokumen Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama_dokumen" id="bt_nama_dok" class="form-control" placeholder="Otomatis terisi dari pilihan jenis dokumen, dapat ditambah nama produk/alat" required>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">4. PIC Pembuat Dokumen <span class="text-danger">*</span></label>
                        <select name="target_pengguna_id" id="bt_pic" class="form-control" style="width:100%;" required>
                            <option value="">-- Pilih Karyawan (PIC) --</option>
                            <?php foreach ($internal_users as $iu):
                                $lbl = trim(($iu->jabatan ?: '') . (!empty($iu->nama_divisi) ? ' — ' . $iu->nama_divisi : ''));
                            ?>
                                <option value="<?= (int) $iu->pengguna_id ?>">
                                    <?= htmlspecialchars($iu->nama . ($lbl !== '' ? (' (' . $lbl . ')') : ''), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">5. Checker / Reviewer Tahap 1 <span class="text-danger">*</span></label>
                        <select name="checker_pengguna_id" id="bt_checker" class="form-control" style="width:100%;" required>
                            <option value="">-- Pilih Head of Technician / Tim Visilab / Ahli --</option>
                            <?php foreach ($internal_users as $iu):
                                $lbl = trim(($iu->jabatan ?: '') . (!empty($iu->nama_divisi) ? ' — ' . $iu->nama_divisi : ''));
                            ?>
                                <option value="<?= (int) $iu->pengguna_id ?>">
                                    <?= htmlspecialchars($iu->nama . ($lbl !== '' ? (' (' . $lbl . ')') : ''), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">
                            Default: Head of Technician (Teknisi) / Tim Visilab (Visilab), atau pilih <strong>Ahli bidang terkait</strong> (misal <em>Anggi Saputra</em> untuk SOP uji kesesuaian / prosedur pengujian produk).
                        </small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">6. Deadline Pengerjaan <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_target" id="bt_deadline" class="form-control" required>
                    </div>
                    <div class="form-group col-md-8">
                        <label class="font-weight-bold">Kaitkan ke Tracking Perizinan (Opsional)</label>
                        <select name="id_tracking" id="bt_tracking" class="form-control">
                            <option value="0">-- Tidak terkait tracking spesifik (Tiket Mandiri) --</option>
                            <?php foreach ($tracking_options as $trk): ?>
                                <option value="<?= encrypt($trk->id) ?>">
                                    <?= htmlspecialchars($trk->kode_tracking . ' — ' . $trk->nama_produk . ' (' . $trk->nama_instansi . ')', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">7. Catatan / Detail Permintaan Regulatory <span class="text-danger">*</span></label>
                    <textarea name="catatan_regulatory" id="bt_catatan" class="form-control" rows="3" placeholder="Jelaskan ruang lingkup dokumen, alat/produk terkait, atau ketentuan khusus..." required></textarea>
                </div>

                <div class="p-2 rounded bg-light border small">
                    <div class="custom-control custom-checkbox mb-1">
                        <input type="checkbox" class="custom-control-input" id="bt_kirim_wa" name="kirim_wa" value="1" checked>
                        <label class="custom-control-label" for="bt_kirim_wa">Kirim notifikasi WA personal &amp; Inbox ke PIC pembuat dokumen</label>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="bt_kirim_vym" name="kirim_wa_grup_vym" value="1" checked>
                        <label class="custom-control-label font-weight-bold text-primary" for="bt_kirim_vym">
                            Kirim notifikasi ke Grup WA <u><?= htmlspecialchars($wa_group_vym, ENT_QUOTES, 'UTF-8') ?></u>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary font-weight-bold"><i class="fas fa-paper-plane mr-1"></i> Buat Tiket &amp; Kirim Notif</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- MODAL UPLOAD LINK GOOGLE DRIVE (PIC) -->
<div class="modal fade" id="modalResponList" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formResponList" class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-link mr-1"></i> Input Link Google Drive &amp; Catatan PIC</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_request" id="rl_id" value="0">
                <div class="p-2 rounded bg-light border mb-3 small">
                    <div><strong>No. Tiket / Tracking:</strong> <span id="rl_produk">-</span></div>
                    <div><strong>Dokumen Diminta:</strong> <span id="rl_nama_dok" class="font-weight-bold text-dark">-</span></div>
                    <div><strong>Diminta Oleh (Regulatory):</strong> <span id="rl_req_by">-</span></div>
                    <div><strong>Checker Tahap 1:</strong> <span id="rl_checker_nama">-</span></div>
                    <div class="mt-2 pt-2 border-top">
                        <strong>Catatan Permintaan / Revisi Regulatory:</strong>
                        <div id="rl_catatan_reg" class="text-dark mt-1" style="white-space:pre-line;">-</div>
                    </div>
                    <div class="mt-2 pt-2 border-top d-none" id="rlCheckerNoteWrap">
                        <strong class="text-danger">Catatan Revisi Checker Tahap 1:</strong>
                        <div id="rl_checker_catatan" class="text-danger mt-1" style="white-space:pre-line;">-</div>
                    </div>
                </div>
                <div id="rlPetunjukBox" class="alert alert-info py-2 px-3 small d-none">
                    <div class="font-weight-bold mb-1"><i class="fas fa-book-open mr-1"></i> Petunjuk / Pedoman Detail Dokumen:</div>
                    <div id="rlPetunjukText" style="white-space:pre-line;"></div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Link Google Drive Dokumen <span class="text-danger">*</span></label>
                    <input type="url" name="link_dokumen" id="rl_link_dok" class="form-control" placeholder="https://drive.google.com/..." required>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Catatan dari PIC Pembuat Dokumen</label>
                    <textarea name="catatan_internal" id="rl_catatan_internal" class="form-control" rows="3" placeholder="Jelaskan keterangan dokumen, versi, atau perbaikan revisi yang dilakukan..."></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold">Catatan Hasil Diskusi (Opsional)</label>
                    <textarea name="catatan_diskusi" id="rl_catatan_diskusi" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success font-weight-bold" id="rlSubmitBtn">
                    <i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Ajukan Pengecekan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PENGECEKAN TAHAP 1 (HEAD OF TECHNICIAN / TIM VISILAB / CHECKER AHLI) -->
<div class="modal fade" id="modalCheckerList" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formCheckerList" class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-user-shield mr-1"></i> Pengecekan Tahap 1 — Tim Terkait / Checker Ahli</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_request" id="ck_id" value="0">
                <div class="p-2 rounded bg-light border mb-3 small">
                    <div><strong>No. Tiket:</strong> <span id="ck_kode">-</span></div>
                    <div><strong>Dokumen:</strong> <span id="ck_nama_dok" class="font-weight-bold text-dark">-</span></div>
                    <div><strong>PIC Pembuat:</strong> <span id="ck_pic">-</span></div>
                    <div class="mt-1"><strong>Link Google Drive:</strong> <span id="ck_link_preview">-</span></div>
                    <div class="mt-1"><strong>Catatan PIC:</strong> <div id="ck_catatan_pic" class="text-dark" style="white-space:pre-line;">-</div></div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Keputusan Pengecekan Tahap 1 <span class="text-danger">*</span></label>
                    <select name="keputusan" id="ck_keputusan" class="form-control" required>
                        <option value="approved">Approved — Lanjutkan ke Pemeriksaan Regulatory (Kirim Notif ke Regulatory)</option>
                        <option value="revisi">Revisi — Kembalikan ke PIC Pembuat Dokumen (Kirim Notif ke PIC)</option>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold">Catatan Pengecekan / Revisi <span class="text-danger d-none" id="ck_req_star">*</span></label>
                    <textarea name="checker_catatan" id="ck_catatan" class="form-control" rows="3" placeholder="Jika Revisi, tuliskan poin-poin yang perlu diperbaiki PIC..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Simpan Keputusan Tahap 1</button>
            </div>
        </form>
    </div>
</div>

<?php if ($can_manage): ?>
<!-- MODAL PENGECEKAN TAHAP 2 (REGULATORY) -->
<div class="modal fade" id="modalReviewList" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formReviewList" class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-check-double mr-1"></i> Pengecekan Tahap 2 — Regulatory</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_request" id="rvl_id" value="0">
                <div class="p-2 rounded bg-light border mb-3 small">
                    <div><strong>Dokumen:</strong> <span id="rvl_nama_dok" class="font-weight-bold text-dark">-</span></div>
                    <div><strong>PIC Pembuat:</strong> <span id="rvl_target_nama">-</span></div>
                    <div><strong>Status Cek Tahap 1:</strong> <span id="rvl_checker_info">-</span></div>
                    <div class="mt-1"><strong>Link Google Drive:</strong> <span id="rvl_link_preview">-</span></div>
                    <div class="mt-1"><strong>Catatan PIC:</strong> <div id="rvl_catatan_internal" class="text-dark" style="white-space:pre-line;">-</div></div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Keputusan Regulatory <span class="text-danger">*</span></label>
                    <select name="status_permintaan" id="rvl_status" class="form-control">
                        <option value="diterima">Approved &amp; Konfirmasi Diterima (Siap Diunduh + Notif Grup Perizinan)</option>
                        <option value="revisi">Dikembalikan / Direvisi Kembali ke PIC (Kirim Notif WA ke PIC)</option>
                        <option value="menunggu_regulatory">Menunggu Pemeriksaan Regulatory</option>
                        <option value="menunggu_checker">Kembalikan ke Cek Tahap 1 (Tim/Ahli)</option>
                        <option value="proses">Sedang Diproses</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Catatan Regulatory (Wajib diisi jika Revisi)</label>
                    <textarea name="catatan_regulatory" id="rvl_catatan_reg" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Catatan Hasil Diskusi (Opsional)</label>
                    <textarea name="catatan_diskusi" id="rvl_catatan_diskusi" class="form-control" rows="2"></textarea>
                </div>
                <div class="custom-control custom-checkbox mb-1" id="rvlNotifIzinWrap">
                    <input type="checkbox" class="custom-control-input" id="rvl_kirim_izin" name="kirim_wa_grup_izin" value="1" checked>
                    <label class="custom-control-label small font-weight-bold text-primary" for="rvl_kirim_izin">
                        Jika Diterima, kirim notifikasi dokumen selesai beserta link download ke Grup <u><?= htmlspecialchars($wa_group_izin, ENT_QUOTES, 'UTF-8') ?></u>
                    </label>
                </div>
                <div class="custom-control custom-checkbox" id="rvlSyncWrap">
                    <input type="checkbox" class="custom-control-input" id="rvl_sync_checklist" name="sync_checklist" value="1" checked>
                    <label class="custom-control-label small font-weight-bold text-success" for="rvl_sync_checklist">
                        Jika Diterima, otomatis salin Link Dokumen ini ke Checklist Tracking &amp; tandai Lengkap
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-dark font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Keputusan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- MODAL RIWAYAT KOORDINASI -->
<div class="modal fade" id="modalHistoriList" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-history mr-1"></i> Riwayat Koordinasi — <span id="hl_kode">-</span></h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="hl_body">
                <div class="text-center text-muted py-3">Memuat riwayat...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PETUNJUK DOKUMEN -->
<div class="modal fade" id="modalPetunjukList" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-book-open mr-1"></i> Petunjuk / Pedoman Dokumen</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted">Nama Dokumen Perizinan:</div>
                <h6 class="font-weight-bold text-dark mb-2" id="pl_nama">-</h6>
                <hr class="my-2">
                <div class="p-3 rounded bg-light border" style="white-space:pre-line;" id="pl_text"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var jenisOptions = <?= json_encode($jenis_dok_options ?? []) ?>;

    if ($.fn.select2) {
        $('#bt_pic, #bt_checker').select2({ dropdownParent: $('#modalBuatTiket'), width: '100%' });
    }

    $('#btnBuatTiketDok').on('click', function () {
        $('#formBuatTiket')[0].reset();
        $('#bt_sub_wrap').addClass('d-none');
        $('#bt_sub_jenis').prop('required', false).html('<option value="">-- Pilih Sub-Jenis SOP --</option>');
        if ($.fn.select2) {
            $('#bt_pic, #bt_checker').val('').trigger('change');
        }
        $('#modalBuatTiket').modal('show');
    });

    $('#bt_kategori').on('change', function () {
        var kat = $(this).val();
        var subs = jenisOptions[kat] || [];
        if (subs.length > 0) {
            var html = '<option value="">-- Pilih Sub-Jenis SOP --</option>';
            subs.forEach(function (s) {
                html += '<option value="' + $('<div>').text(s).html() + '">' + $('<div>').text(s).html() + '</option>';
            });
            $('#bt_sub_jenis').html(html).prop('required', true);
            $('#bt_sub_wrap').removeClass('d-none');
            $('#bt_nama_dok').val('');
        } else {
            $('#bt_sub_wrap').addClass('d-none');
            $('#bt_sub_jenis').prop('required', false).val('');
            $('#bt_nama_dok').val(kat && kat !== 'Lainnya' ? kat : '');
        }
    });

    $('#bt_sub_jenis').on('change', function () {
        var sub = $(this).val();
        if (sub) {
            $('#bt_nama_dok').val(sub);
        }
    });

    $('#formBuatTiket').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('button[type="submit"]').prop('disabled', true);
        $.post('<?= base_url("tracking_perizinan/save_permintaan_internal") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else {
                $btn.prop('disabled', false);
                Swal.fire('Gagal', res.message || 'Gagal membuat tiket.', 'error');
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false);
            Swal.fire('Error', 'Koneksi ke server gagal.', 'error');
        });
    });

    $(document).on('click', '.btn-view-pet-list', function () {
        $('#pl_nama').text($(this).data('nama') || '-');
        $('#pl_text').text($(this).data('petunjuk') || 'Belum ada petunjuk/pedoman.');
        $('#modalPetunjukList').modal('show');
    });

    $(document).on('click', '.btn-respon-list', function () {
        var d = $(this).data('json');
        $('#rl_id').val(d.id || 0);
        $('#rl_produk').text((d.kode_tiket || ('REQ-' + d.id)) + (d.kode_tracking ? (' | ' + d.kode_tracking + ' — ' + (d.nama_produk || '')) : ''));
        $('#rl_nama_dok').text(d.nama_dokumen || '-');
        $('#rl_req_by').text(d.requested_by_nama || 'Tim Regulatory');
        $('#rl_checker_nama').text(d.checker_nama || 'Langsung ke Regulatory');
        $('#rl_catatan_reg').text(d.catatan_regulatory || '-');
        $('#rl_link_dok').val(d.link_dokumen || '');
        $('#rl_catatan_internal').val(d.catatan_internal || '');
        $('#rl_catatan_diskusi').val(d.catatan_diskusi || '');
        if (d.checker_catatan && $.trim(d.checker_catatan) !== '') {
            $('#rl_checker_catatan').text(d.checker_catatan);
            $('#rlCheckerNoteWrap').removeClass('d-none');
        } else {
            $('#rlCheckerNoteWrap').addClass('d-none');
        }
        if (d.petunjuk && $.trim(d.petunjuk) !== '') {
            $('#rlPetunjukText').text(d.petunjuk);
            $('#rlPetunjukBox').removeClass('d-none');
        } else {
            $('#rlPetunjukBox').addClass('d-none');
        }
        $('#rlSubmitBtn').html(
            parseInt(d.checker_pengguna_id || 0, 10) > 0
                ? '<i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Kirim ke Checker Tahap 1'
                : '<i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Serahkan ke Regulatory'
        );
        $('#modalResponList').modal('show');
    });

    $('#formResponList').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('button[type="submit"]').prop('disabled', true);
        $.post('<?= base_url("tracking_perizinan/respon_permintaan_internal") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else {
                $btn.prop('disabled', false);
                Swal.fire('Gagal', res.message || 'Gagal menyimpan respon.', 'error');
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false);
            Swal.fire('Error', 'Koneksi ke server gagal.', 'error');
        });
    });

    $(document).on('click', '.btn-checker-list', function () {
        var d = $(this).data('json');
        $('#ck_id').val(d.id || 0);
        $('#ck_kode').text(d.kode_tiket || ('REQ-' + d.id));
        $('#ck_nama_dok').text(d.nama_dokumen || '-');
        $('#ck_pic').text(d.target_nama || '-');
        if (d.link_dokumen) {
            $('#ck_link_preview').html($('<a target="_blank" rel="noopener" class="font-weight-bold"></a>').attr('href', d.link_dokumen).text(d.link_dokumen));
        } else {
            $('#ck_link_preview').text('Belum diinput');
        }
        $('#ck_catatan_pic').text(d.catatan_internal || '-');
        $('#ck_keputusan').val('approved').trigger('change');
        $('#ck_catatan').val('');
        $('#modalCheckerList').modal('show');
    });

    $('#ck_keputusan').on('change', function () {
        var isRev = ($(this).val() === 'revisi');
        $('#ck_catatan').prop('required', isRev);
        $('#ck_req_star').toggleClass('d-none', !isRev);
    });

    $('#formCheckerList').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('button[type="submit"]').prop('disabled', true);
        $.post('<?= base_url("tracking_perizinan/checker_review_permintaan_internal") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else {
                $btn.prop('disabled', false);
                Swal.fire('Gagal', res.message || 'Gagal menyimpan pengecekan tahap 1.', 'error');
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false);
            Swal.fire('Error', 'Koneksi ke server gagal.', 'error');
        });
    });

    $(document).on('click', '.btn-review-list', function () {
        var d = $(this).data('json');
        $('#rvl_id').val(d.id || 0);
        $('#rvl_nama_dok').text(d.nama_dokumen || '-');
        $('#rvl_target_nama').text((d.target_nama || '-') + (d.target_jabatan ? (' (' + d.target_jabatan + ')') : ''));
        var ckInfo = d.checker_nama
            ? (d.checker_nama + ' — ' + (d.checker_status || 'belum').toUpperCase() + (d.checker_catatan ? (' (' + d.checker_catatan + ')') : ''))
            : 'Tanpa Checker Tahap 1';
        $('#rvl_checker_info').text(ckInfo);
        if (d.link_dokumen) {
            $('#rvl_link_preview').html($('<a target="_blank" rel="noopener" class="font-weight-bold"></a>').attr('href', d.link_dokumen).text(d.link_dokumen));
        } else {
            $('#rvl_link_preview').text('Belum diinput oleh PIC');
        }
        $('#rvl_catatan_internal').text(d.catatan_internal || '-');
        $('#rvl_status').val((d.status_permintaan === 'menunggu_regulatory' || d.status_permintaan === 'diserahkan') ? 'diterima' : (d.status_permintaan || 'diterima'));
        $('#rvl_catatan_reg').val(d.catatan_regulatory || '');
        $('#rvl_catatan_diskusi').val(d.catatan_diskusi || '');
        if (parseInt(d.id_tracking_dokumen || 0, 10) > 0 && d.link_dokumen) {
            $('#rvlSyncWrap').removeClass('d-none');
            $('#rvl_sync_checklist').prop('checked', true);
        } else {
            $('#rvlSyncWrap').addClass('d-none');
            $('#rvl_sync_checklist').prop('checked', false);
        }
        $('#modalReviewList').modal('show');
    });

    $('#formReviewList').on('submit', function (e) {
        e.preventDefault();
        var $btn = $(this).find('button[type="submit"]').prop('disabled', true);
        $.post('<?= base_url("tracking_perizinan/review_permintaan_internal") ?>', $(this).serialize(), function (res) {
            if (res.status === 'success') window.location.reload();
            else {
                $btn.prop('disabled', false);
                Swal.fire('Gagal', res.message || 'Gagal menyimpan review.', 'error');
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false);
            Swal.fire('Error', 'Koneksi ke server gagal.', 'error');
        });
    });

    var tahapLabels = {
        buat_tiket: 'Tiket Dibuat (Regulatory)',
        upload_pic: 'PIC Upload Link Google Drive',
        cek_tim_approved: 'Approved Tahap 1 (Tim/Checker)',
        cek_tim_revisi: 'Revisi Tahap 1 (Dikembalikan ke PIC)',
        cek_reg_diterima: 'Approved & Diterima Regulatory',
        cek_reg_revisi: 'Revisi Regulatory (Dikembalikan ke PIC)',
        review_reg: 'Update Review Regulatory'
    };

    $(document).on('click', '.btn-histori-list', function () {
        var id = $(this).data('id');
        $('#hl_kode').text($(this).data('kode') || ('REQ-' + id));
        $('#hl_body').html('<div class="text-center text-muted py-3">Memuat riwayat koordinasi...</div>');
        $('#modalHistoriList').modal('show');
        $.getJSON('<?= base_url("tracking_perizinan/histori_permintaan_internal/") ?>' + id, function (res) {
            if (!res || res.status !== 'success' || !res.data || res.data.length === 0) {
                $('#hl_body').html('<div class="text-center text-muted py-3">Belum ada riwayat koordinasi tercatat.</div>');
                return;
            }
            var html = '';
            res.data.forEach(function (h) {
                var lbl = tahapLabels[h.tahap] || h.tahap;
                html += '<div class="tp-timeline-item">';
                html += '<div class="d-flex justify-content-between align-items-center">';
                html += '<strong>' + $('<div>').text(lbl).html() + '</strong>';
                html += '<small class="text-muted">' + $('<div>').text(h.created_at || '').html() + '</small>';
                html += '</div>';
                html += '<div class="small text-muted">Oleh: ' + $('<div>').text(h.actor_nama || '-').html() + '</div>';
                if (h.catatan) {
                    html += '<div class="small text-dark mt-1" style="white-space:pre-line;">' + $('<div>').text(h.catatan).html() + '</div>';
                }
                if (h.link_dokumen) {
                    html += '<div class="small mt-1"><a href="' + $('<div>').text(h.link_dokumen).html() + '" target="_blank" rel="noopener"><i class="fas fa-external-link-alt mr-1"></i>Lihat Link Drive</a></div>';
                }
                html += '</div>';
            });
            $('#hl_body').html(html);
        }).fail(function () {
            $('#hl_body').html('<div class="text-danger text-center py-3">Gagal memuat riwayat koordinasi.</div>');
        });
    });
});
</script>
