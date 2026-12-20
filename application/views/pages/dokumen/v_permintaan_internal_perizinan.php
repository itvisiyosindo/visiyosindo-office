<?php
defined('BASEPATH') or exit('No direct script access allowed');

$reqStatusBadge = [
    'diminta'    => ['label' => 'Menunggu Internal', 'cls' => 'badge-warning'],
    'proses'     => ['label' => 'Sedang Diproses',   'cls' => 'badge-info'],
    'diserahkan' => ['label' => 'Sudah Diserahkan',  'cls' => 'badge-primary'],
    'revisi'     => ['label' => 'Perlu Revisi',      'cls' => 'badge-danger'],
    'diterima'   => ['label' => 'Diterima / OK',     'cls' => 'badge-success'],
];
?>

<style>
    .tp-req-kpi {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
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
    <div class="btn-group btn-group-sm" role="group">
        <a href="<?= base_url('tracking_perizinan/permintaan_internal?scope=mine' . ($filter_status !== '' ? '&status=' . urlencode($filter_status) : '')) ?>"
           class="btn <?= $scope === 'mine' ? 'btn-primary font-weight-bold' : 'btn-outline-primary' ?>">
            <i class="fas fa-user-check mr-1"></i> Permintaan untuk Saya
        </a>
        <a href="<?= base_url('tracking_perizinan/permintaan_internal?scope=all' . ($filter_status !== '' ? '&status=' . urlencode($filter_status) : '')) ?>"
           class="btn <?= $scope === 'all' ? 'btn-primary font-weight-bold' : 'btn-outline-primary' ?>">
            <i class="fas fa-layer-group mr-1"></i> Semua Permintaan
        </a>
    </div>
    <div class="d-flex flex-wrap" style="gap:6px;">
        <a href="<?= base_url('tracking_perizinan/instansi/kemenkes') ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Tracking Perizinan
        </a>
        <a href="<?= base_url('tracking_perizinan/master') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-database mr-1"></i> Master &amp; Petunjuk Dokumen
        </a>
    </div>
</div>

<div class="row mb-3">
    <div class="col-6 col-md-3 mb-2">
        <div class="tp-req-kpi">
            <div class="text-muted small">Total Permintaan</div>
            <div class="h4 font-weight-bold mb-0 text-dark"><?= (int) ($summary['total'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="tp-req-kpi">
            <div class="text-muted small">Menunggu / Revisi</div>
            <div class="h4 font-weight-bold mb-0 text-warning"><?= (int) ($summary['open'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="tp-req-kpi">
            <div class="text-muted small">Sudah Diserahkan</div>
            <div class="h4 font-weight-bold mb-0 text-primary"><?= (int) ($summary['diserahkan'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="tp-req-kpi">
            <div class="text-muted small">Diterima / OK</div>
            <div class="h4 font-weight-bold mb-0 text-success"><?= (int) ($summary['diterima'] ?? 0) ?></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= base_url('tracking_perizinan/permintaan_internal') ?>" class="form-row align-items-end mb-3">
            <input type="hidden" name="scope" value="<?= htmlspecialchars($scope, ENT_QUOTES, 'UTF-8') ?>">
            <div class="col-md-4 mb-2">
                <label class="small font-weight-bold mb-1">Filter Status Permintaan</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">-- Semua Status --</option>
                    <?php foreach ($reqStatusBadge as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $filter_status === $k ? 'selected' : '' ?>><?= $v['label'] ?></option>
                    <?php endforeach; ?>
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
                        <th style="min-width:190px;">Perizinan &amp; Produk</th>
                        <th style="min-width:185px;">Dokumen &amp; Petunjuk</th>
                        <th style="min-width:150px;">Pihak Internal &amp; Target</th>
                        <th style="min-width:165px;">Link Dokumen</th>
                        <th style="min-width:250px;">Catatan Hasil Diskusi (Regulatory &amp; Internal)</th>
                        <th style="width:120px;" class="text-center">Status</th>
                        <th style="width:125px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <?= $scope === 'mine'
                                    ? 'Tidak ada permintaan dokumen perizinan yang ditujukan kepada Anda saat ini.'
                                    : 'Belum ada data permintaan dokumen perizinan ke pihak internal.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $idx => $rq):
                            $rb = $reqStatusBadge[$rq->status_permintaan] ?? $reqStatusBadge['diminta'];
                            $isTargetUser = ((int) $rq->target_pengguna_id === (int) $current_user_id);
                            $canRespond = ($isTargetUser || $can_manage);
                            $rqPet = trim((string) ($rq->petunjuk ?? ''));
                            $detailLink = base_url('tracking_perizinan/detail/' . encrypt($rq->id_tracking) . '#pane-permintaan');
                        ?>
                            <tr class="<?= $isTargetUser ? 'table-warning' : '' ?>">
                                <td class="text-center align-top"><?= $idx + 1 ?></td>
                                <td class="align-top">
                                    <a href="<?= $detailLink ?>" class="font-weight-bold text-primary">
                                        <?= htmlspecialchars($rq->kode_tracking, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                    <div>
                                        <span class="badge badge-info"><?= htmlspecialchars($rq->nama_instansi, ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="badge badge-secondary"><?= htmlspecialchars($rq->nama_jenis, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="small font-weight-bold text-dark mt-1"><?= htmlspecialchars($rq->nama_produk, ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="align-top">
                                    <div class="font-weight-bold text-dark"><?= htmlspecialchars($rq->nama_dokumen, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small text-muted">Diminta: <?= htmlspecialchars((string) ($rq->requested_by_nama ?: 'Regulatory'), ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if ($rqPet !== ''): ?>
                                        <div class="mt-1">
                                            <button type="button" class="btn btn-xs btn-outline-info btn-view-pet-list"
                                                data-nama="<?= htmlspecialchars($rq->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>"
                                                data-petunjuk="<?= htmlspecialchars($rqPet, ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="fas fa-book-open"></i> Lihat Petunjuk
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
                                            <i class="fas fa-external-link-alt mr-1"></i> Buka Link
                                        </a>
                                        <div class="text-muted text-truncate" style="max-width:165px;" title="<?= htmlspecialchars($rq->link_dokumen, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($rq->link_dokumen, ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted font-italic">Belum diinput</span>
                                    <?php endif; ?>
                                </td>
                                <td class="align-top small">
                                    <div class="mb-1">
                                        <span class="badge badge-primary">Regulatory</span>
                                        <div class="text-dark mt-1"><?= !empty($rq->catatan_regulatory) ? nl2br(htmlspecialchars($rq->catatan_regulatory, ENT_QUOTES, 'UTF-8')) : '<span class="text-muted">-</span>' ?></div>
                                    </div>
                                    <div class="mb-1 pt-1 border-top">
                                        <span class="badge badge-info">Pihak Internal</span>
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
                                        <button type="button" class="btn btn-xs btn-success btn-block btn-respon-list mb-1"
                                            data-json='<?= htmlspecialchars(json_encode($rq), ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="fas fa-link"></i> <?= !empty($rq->link_dokumen) ? 'Update Link' : 'Input Link' ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($can_manage): ?>
                                        <button type="button" class="btn btn-xs btn-outline-primary btn-block btn-review-list mb-1"
                                            data-json='<?= htmlspecialchars(json_encode($rq), ENT_QUOTES, 'UTF-8') ?>'>
                                            <i class="fas fa-check-double"></i> Review
                                        </button>
                                    <?php endif; ?>
                                    <a href="<?= $detailLink ?>" class="btn btn-xs btn-outline-secondary btn-block">
                                        <i class="fas fa-folder-open"></i> Detail Izin
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL RESPON PIHAK INTERNAL -->
<div class="modal fade" id="modalResponList" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formResponList" class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-link mr-1"></i> Input Link Dokumen &amp; Catatan Pihak Internal</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_request" id="rl_id" value="0">
                <div class="p-2 rounded bg-light border mb-3 small">
                    <div><strong>Perizinan:</strong> <span id="rl_produk">-</span></div>
                    <div><strong>Dokumen Diminta:</strong> <span id="rl_nama_dok" class="font-weight-bold text-dark">-</span></div>
                    <div><strong>Diminta Oleh (Regulatory):</strong> <span id="rl_req_by">-</span></div>
                    <div class="mt-2 pt-2 border-top">
                        <strong>Catatan Permintaan dari Regulatory:</strong>
                        <div id="rl_catatan_reg" class="text-dark mt-1" style="white-space:pre-line;">-</div>
                    </div>
                </div>
                <div id="rlPetunjukBox" class="alert alert-info py-2 px-3 small d-none">
                    <div class="font-weight-bold mb-1"><i class="fas fa-book-open mr-1"></i> Petunjuk / Pedoman Detail Dokumen (Acuan dari Regulatory):</div>
                    <div id="rlPetunjukText" style="white-space:pre-line;"></div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Link Dokumen yang Diminta (Google Drive / URL) <span class="text-danger">*</span></label>
                    <input type="url" name="link_dokumen" id="rl_link_dok" class="form-control" placeholder="https://drive.google.com/...">
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Catatan dari Pihak Internal (Atas Dokumen yang Diberikan)</label>
                    <textarea name="catatan_internal" id="rl_catatan_internal" class="form-control" rows="3" placeholder="Jelaskan keterangan dokumen yang diberikan, versi, atau catatan penting lainnya..."></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold">Catatan Hasil Diskusi (Opsional)</label>
                    <textarea name="catatan_diskusi" id="rl_catatan_diskusi" class="form-control" rows="2" placeholder="Catatan hasil diskusi bersama Tim Regulatory..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success font-weight-bold"><i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Serahkan ke Regulatory</button>
            </div>
        </form>
    </div>
</div>

<?php if ($can_manage): ?>
<!-- MODAL REVIEW REGULATORY -->
<div class="modal fade" id="modalReviewList" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formReviewList" class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-check-double mr-1"></i> Review Dokumen dari Pihak Internal</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_request" id="rvl_id" value="0">
                <div class="p-2 rounded bg-light border mb-3 small">
                    <div><strong>Dokumen:</strong> <span id="rvl_nama_dok">-</span></div>
                    <div><strong>Pihak Internal:</strong> <span id="rvl_target_nama">-</span></div>
                    <div class="mt-1"><strong>Link dari Pihak Internal:</strong> <span id="rvl_link_preview">-</span></div>
                    <div class="mt-1"><strong>Catatan Pihak Internal:</strong> <div id="rvl_catatan_internal" class="text-dark" style="white-space:pre-line;">-</div></div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Status Permintaan</label>
                    <select name="status_permintaan" id="rvl_status" class="form-control">
                        <option value="diterima">Diterima / OK</option>
                        <option value="revisi">Perlu Revisi (Kirim Notif WA ke Internal)</option>
                        <option value="diserahkan">Sudah Diserahkan (Menunggu Review)</option>
                        <option value="proses">Sedang Diproses</option>
                        <option value="diminta">Menunggu Internal</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Catatan Regulatory (Detail Permintaan / Revisi)</label>
                    <textarea name="catatan_regulatory" id="rvl_catatan_reg" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Catatan Hasil Diskusi</label>
                    <textarea name="catatan_diskusi" id="rvl_catatan_diskusi" class="form-control" rows="2"></textarea>
                </div>
                <div class="custom-control custom-checkbox" id="rvlSyncWrap">
                    <input type="checkbox" class="custom-control-input" id="rvl_sync_checklist" name="sync_checklist" value="1" checked>
                    <label class="custom-control-label small font-weight-bold text-success" for="rvl_sync_checklist">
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
    $(document).on('click', '.btn-view-pet-list', function () {
        $('#pl_nama').text($(this).data('nama') || '-');
        $('#pl_text').text($(this).data('petunjuk') || 'Belum ada petunjuk/pedoman.');
        $('#modalPetunjukList').modal('show');
    });

    $(document).on('click', '.btn-respon-list', function () {
        var d = $(this).data('json');
        $('#rl_id').val(d.id || 0);
        $('#rl_produk').text((d.kode_tracking || '') + ' — ' + (d.nama_produk || ''));
        $('#rl_nama_dok').text(d.nama_dokumen || '-');
        $('#rl_req_by').text(d.requested_by_nama || 'Tim Regulatory');
        $('#rl_catatan_reg').text(d.catatan_regulatory || '-');
        $('#rl_link_dok').val(d.link_dokumen || '');
        $('#rl_catatan_internal').val(d.catatan_internal || '');
        $('#rl_catatan_diskusi').val(d.catatan_diskusi || '');
        if (d.petunjuk && $.trim(d.petunjuk) !== '') {
            $('#rlPetunjukText').text(d.petunjuk);
            $('#rlPetunjukBox').removeClass('d-none');
        } else {
            $('#rlPetunjukBox').addClass('d-none');
        }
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

    $(document).on('click', '.btn-review-list', function () {
        var d = $(this).data('json');
        $('#rvl_id').val(d.id || 0);
        $('#rvl_nama_dok').text(d.nama_dokumen || '-');
        $('#rvl_target_nama').text((d.target_nama || '-') + (d.target_jabatan ? (' (' + d.target_jabatan + ')') : ''));
        if (d.link_dokumen) {
            $('#rvl_link_preview').html($('<a target="_blank" rel="noopener"></a>').attr('href', d.link_dokumen).text(d.link_dokumen));
        } else {
            $('#rvl_link_preview').text('Belum diinput oleh pihak internal');
        }
        $('#rvl_catatan_internal').text(d.catatan_internal || '-');
        $('#rvl_status').val(d.status_permintaan === 'diserahkan' ? 'diterima' : (d.status_permintaan || 'diterima'));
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
});
</script>
