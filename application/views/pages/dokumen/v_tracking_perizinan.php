<?php
defined('BASEPATH') or exit('No direct script access allowed');

$cntTotal   = count($tracking_list);
$cntProses  = 0;
$cntRevisi  = 0;
$cntSelesai = 0;
foreach ($tracking_list as $r) {
    if ($r->status === 'selesai') {
        $cntSelesai++;
    } elseif ($r->status === 'revisi') {
        $cntRevisi++;
    } elseif ($r->status === 'proses') {
        $cntProses++;
    }
}

$statusBadge = [
    'proses'  => ['label' => 'Proses',  'cls' => 'badge-primary'],
    'revisi'  => ['label' => 'Revisi',  'cls' => 'badge-warning'],
    'selesai' => ['label' => 'Selesai', 'cls' => 'badge-success'],
    'batal'   => ['label' => 'Batal',   'cls' => 'badge-secondary'],
];

$isGeneralAll      = !empty($is_general_all);
$filterInstansi    = (int) ($filter_instansi ?? 0);
$currentScopeLabel = $isGeneralAll ? 'Semua Instansi' : ($instansi_row ? $instansi_row->nama : 'Semua Instansi');
$currentBaseUrl    = base_url('tracking_perizinan/instansi/' . ($isGeneralAll ? 'semua' : $instansi_row->kode));
$modalJenisList    = !empty($all_jenis_list) ? $all_jenis_list : $jenis_list;
?>

<style>
    .tp-kpi {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }
    .tp-pill {
        border-radius: 8px;
        font-size: 0.82rem;
        font-weight: 600;
        padding: 6px 12px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .tp-pill.active {
        background: #0d4d7f;
        color: #fff !important;
        border-color: #0d4d7f;
    }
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
    <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
        <a href="<?= base_url('tracking_perizinan/instansi/semua') ?>"
           class="tp-pill <?= ($instansi_aktif === 'semua') ? 'active' : '' ?>">
            <i class="fas fa-layer-group"></i> Semua Dokumen (General)
        </a>
        <?php foreach ($instansi_list as $ins): ?>
            <a href="<?= base_url('tracking_perizinan/instansi/' . $ins->kode) ?>"
               class="tp-pill <?= ($ins->kode === $instansi_aktif) ? 'active' : '' ?>">
                <i class="fas fa-landmark"></i> <?= htmlspecialchars($ins->nama, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
        <a href="<?= base_url('tracking_perizinan/permintaan_internal') ?>" class="btn btn-outline-info btn-sm">
            <i class="fas fa-paper-plane mr-1"></i> Permintaan Internal
        </a>
        <a href="<?= base_url('tracking_perizinan/master') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-database mr-1"></i> Master Dokumen
        </a>
        <a href="<?= base_url('tracking_perizinan/reminder_akl') ?>" class="btn btn-outline-warning btn-sm">
            <i class="fas fa-bell mr-1"></i> Monitoring AKL &amp; AKD
        </a>
        <?php if ($can_manage): ?>
            <button type="button" class="btn btn-primary btn-sm font-weight-bold" data-toggle="modal" data-target="#modalTambahTracking">
                <i class="fas fa-plus mr-1"></i> Tambah Tracking Perizinan
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="row mb-3">
    <div class="col-6 col-md-3 mb-2">
        <div class="tp-kpi">
            <div class="text-muted small">Total Perizinan (<?= htmlspecialchars($currentScopeLabel, ENT_QUOTES, 'UTF-8') ?>)</div>
            <div class="h4 font-weight-bold mb-0 text-dark"><?= $cntTotal ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="tp-kpi">
            <div class="text-muted small">Sedang Proses</div>
            <div class="h4 font-weight-bold mb-0 text-primary"><?= $cntProses ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="tp-kpi">
            <div class="text-muted small">Perlu Revisi</div>
            <div class="h4 font-weight-bold mb-0 text-warning"><?= $cntRevisi ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="tp-kpi">
            <div class="text-muted small">Selesai</div>
            <div class="h4 font-weight-bold mb-0 text-success"><?= $cntSelesai ?></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" action="<?= $currentBaseUrl ?>" class="form-row align-items-end mb-3">
            <?php if ($isGeneralAll): ?>
                <div class="col-md-3 mb-2">
                    <label class="small font-weight-bold mb-1">Filter Instansi</label>
                    <select name="instansi" class="form-control form-control-sm">
                        <option value="0">-- Semua Instansi --</option>
                        <?php foreach ($instansi_list as $ins): ?>
                            <option value="<?= (int) $ins->id ?>" <?= ($filterInstansi === (int) $ins->id) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ins->nama, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="col-md-<?= $isGeneralAll ? '3' : '4' ?> mb-2">
                <label class="small font-weight-bold mb-1">Filter Jenis Perizinan</label>
                <select name="jenis" class="form-control form-control-sm">
                    <option value="0">-- Semua Jenis (<?= htmlspecialchars($currentScopeLabel, ENT_QUOTES, 'UTF-8') ?>) --</option>
                    <?php foreach ($jenis_list as $j): ?>
                        <option value="<?= (int) $j->id ?>" <?= ((int) $filter_jenis === (int) $j->id) ? 'selected' : '' ?>>
                            <?= $isGeneralAll ? (htmlspecialchars($j->nama_instansi, ENT_QUOTES, 'UTF-8') . ' — ') : '' ?><?= htmlspecialchars($j->nama, ENT_QUOTES, 'UTF-8') ?> (<?= (int) $j->total_master_dok ?> dok standar)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 mb-2">
                <label class="small font-weight-bold mb-1">Filter Status</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">-- Semua Status --</option>
                    <?php foreach ($statusBadge as $k => $v): ?>
                        <option value="<?= $k ?>" <?= ($filter_status === $k) ? 'selected' : '' ?>><?= $v['label'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 mb-2">
                <button type="submit" class="btn btn-sm btn-info"><i class="fas fa-filter mr-1"></i> Terapkan</button>
                <a href="<?= $currentBaseUrl ?>" class="btn btn-sm btn-light border">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th style="width:42px;">No</th>
                        <th>Kode & Jenis</th>
                        <th>Nama Produk / Perizinan</th>
                        <th>No. Pengajuan & PIC</th>
                        <th style="width:190px;">Progres Dokumen</th>
                        <th style="width:165px;">Histori &amp; Surat Kontrol</th>
                        <th style="width:95px;">Status</th>
                        <th style="width:125px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tracking_list)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Belum ada data tracking dokumen perizinan untuk <?= htmlspecialchars($currentScopeLabel, ENT_QUOTES, 'UTF-8') ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tracking_list as $idx => $row):
                            $idEnc = encrypt($row->id);
                            $tot   = (int) $row->total_dok;
                            $leng  = (int) $row->total_lengkap;
                            $vok   = (int) $row->total_verif_ok;
                            $pct   = $tot > 0 ? (int) round(($leng / $tot) * 100) : 0;
                            $st    = $statusBadge[$row->status] ?? $statusBadge['proses'];
                        ?>
                            <tr>
                                <td class="text-center"><?= $idx + 1 ?></td>
                                <td>
                                    <a href="<?= base_url('tracking_perizinan/detail/' . $idEnc) ?>" class="font-weight-bold text-primary">
                                        <?= htmlspecialchars($row->kode_tracking, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                    <div>
                                        <?php if ($isGeneralAll): ?>
                                            <span class="badge badge-dark"><?= htmlspecialchars($row->nama_instansi, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <span class="badge badge-info"><?= htmlspecialchars($row->nama_jenis, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="font-weight-bold text-dark"><?= htmlspecialchars($row->nama_produk, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if (!empty($row->catatan_umum)): ?>
                                        <small class="text-muted"><?= htmlspecialchars(mb_strimwidth($row->catatan_umum, 0, 90, '...'), ENT_QUOTES, 'UTF-8') ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small"><strong>No:</strong> <?= htmlspecialchars($row->no_pengajuan ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small text-muted"><strong>PIC:</strong> <?= htmlspecialchars($row->pic_regulatory ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-between small">
                                        <span><?= $leng ?>/<?= $tot ?> Lengkap</span>
                                        <span class="text-success">Verif: <?= $vok ?></span>
                                    </div>
                                    <div class="progress mt-1" style="height:7px;">
                                        <div class="progress-bar <?= $pct >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width:<?= $pct ?>%;"></div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($row->last_tahap)): ?>
                                        <div class="small font-weight-bold text-primary"><?= htmlspecialchars($row->last_tahap, ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php if (!empty($row->last_tgl_proses)): ?>
                                            <div class="small text-muted"><?= date('d-M-Y', strtotime($row->last_tgl_proses)) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="small text-muted">Belum ada histori</div>
                                    <?php endif; ?>
                                    <div class="mt-1">
                                        <span class="badge badge-light border"><?= (int) ($row->total_histori ?? 0) ?> histori</span>
                                        <span class="badge badge-light border"><?= (int) $row->total_surat_kontrol ?> kontrol</span>
                                        <?php if ((int) ($row->total_permintaan_internal ?? 0) > 0): ?>
                                            <span class="badge <?= (int) ($row->open_permintaan_internal ?? 0) > 0 ? 'badge-warning' : 'badge-success' ?>">
                                                <?= (int) $row->total_permintaan_internal ?> req internal
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $st['cls'] ?>"><?= $st['label'] ?></span>
                                </td>
                                <td class="text-center">
                                    <a href="<?= base_url('tracking_perizinan/detail/' . $idEnc) ?>" class="btn btn-xs btn-primary" title="Kelola Dokumen & Surat Kontrol">
                                        <i class="fas fa-folder-open"></i> Detail
                                    </a>
                                    <?php if ($can_manage): ?>
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-hapus-tracking" data-id="<?= $idEnc ?>" data-nama="<?= htmlspecialchars($row->nama_produk, ENT_QUOTES, 'UTF-8') ?>" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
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
<div class="modal fade" id="modalTambahTracking" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formTambahTracking" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus-circle mr-1"></i> Tambah Tracking Perizinan — <?= htmlspecialchars($currentScopeLabel, ENT_QUOTES, 'UTF-8') ?></h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <?php if ($isGeneralAll): ?>
                    <div class="form-group">
                        <label class="font-weight-bold">0. Pilih Instansi <span class="text-danger">*</span></label>
                        <select name="id_instansi" id="selInstansiTracking" class="form-control" required>
                            <option value="">-- Pilih Instansi --</option>
                            <?php foreach ($instansi_list as $ins): ?>
                                <option value="<?= (int) $ins->id ?>"><?= htmlspecialchars($ins->nama, ENT_QUOTES, 'UTF-8') ?><?= !empty($ins->nama_lengkap) ? (' — ' . htmlspecialchars($ins->nama_lengkap, ENT_QUOTES, 'UTF-8')) : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="id_instansi" value="<?= (int) $instansi_row->id ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label class="font-weight-bold">1. Pilih Jenis Perizinan <span class="text-danger">*</span></label>
                    <select name="id_jenis" id="selJenisTracking" class="form-control" required>
                        <option value="">-- Pilih Jenis Perizinan (<?= htmlspecialchars($currentScopeLabel, ENT_QUOTES, 'UTF-8') ?>) --</option>
                        <?php foreach ($modalJenisList as $j): ?>
                            <option value="<?= (int) $j->id ?>" data-instansi-id="<?= (int) $j->id_instansi ?>" data-dok-count="<?= (int) $j->total_master_dok ?>">
                                <?= htmlspecialchars($j->nama, ENT_QUOTES, 'UTF-8') ?><?= !empty($j->deskripsi) ? (' — ' . htmlspecialchars($j->deskripsi, ENT_QUOTES, 'UTF-8')) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small id="infoMasterDokCount" class="form-text text-info">
                        Daftar dokumen standar wajib akan otomatis dimuat sesuai jenis perizinan yang dipilih.
                    </small>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">2. Nama Produk / Perizinan Terkait <span class="text-danger">*</span></label>
                    <input type="text" name="nama_produk" class="form-control" placeholder="Contoh: X-Ray Mobile Unit Model XYZ / Pengajuan AKL Baru" required>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">No. Pengajuan / Registrasi (Opsional)</label>
                        <input type="text" name="no_pengajuan" class="form-control" placeholder="Nomor pengajuan sistem instansi">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">PIC Regulatory</label>
                        <input type="text" name="pic_regulatory" class="form-control" value="<?= htmlspecialchars($current_user, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold">Catatan Umum (Opsional)</label>
                    <textarea name="catatan_umum" class="form-control" rows="2" placeholder="Catatan awal pengajuan perizinan..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary font-weight-bold"><i class="fas fa-save mr-1"></i> Buat Tracking</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if ($('#selInstansiTracking').length) {
        var $allJenisOpts = $('#selJenisTracking option[data-instansi-id]').clone();
        function filterJenisByInstansi() {
            var insId = String($('#selInstansiTracking').val() || '');
            var $sel = $('#selJenisTracking');
            $sel.find('option[data-instansi-id]').remove();
            if (insId !== '') {
                $allJenisOpts.filter('[data-instansi-id="' + insId + '"]').clone().appendTo($sel);
            }
            $sel.val('');
        }
        $('#selInstansiTracking').on('change', filterJenisByInstansi);
        filterJenisByInstansi();
    }

    $('#selJenisTracking').on('change', function () {
        var cnt = $(this).find(':selected').data('dok-count');
        if (typeof cnt !== 'undefined') {
            $('#infoMasterDokCount').text(cnt > 0
                ? ('Akan otomatis memuat ' + cnt + ' dokumen standar dari Master Dokumen.')
                : 'Belum ada dokumen standar di Master Dokumen untuk jenis ini (bisa diisi di menu Master Dokumen atau tambah manual di detail).');
        }
    });

    $('#formTambahTracking').on('submit', function (e) {
        e.preventDefault();
        var btn = $(this).find('button[type="submit"]').prop('disabled', true);
        $.ajax({
            url: '<?= base_url("tracking_perizinan/add_tracking") ?>',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.status === 'success') {
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1200, showConfirmButton: false })
                        .then(function () {
                            if (res.data && res.data.redirect) {
                                window.location.href = res.data.redirect;
                            } else {
                                window.location.reload();
                            }
                        });
                } else {
                    btn.prop('disabled', false);
                    Swal.fire('Gagal', res.message || 'Gagal membuat tracking.', 'error');
                }
            },
            error: function () {
                btn.prop('disabled', false);
                Swal.fire('Error', 'Terjadi kesalahan koneksi ke server.', 'error');
            }
        });
    });

    $(document).on('click', '.btn-hapus-tracking', function () {
        var idEnc = $(this).data('id');
        var nama = $(this).data('nama');
        Swal.fire({
            title: 'Hapus Tracking?',
            text: 'Data tracking "' + nama + '" akan dihapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('<?= base_url("tracking_perizinan/delete_tracking/") ?>' + idEnc, {}, function (res) {
                if (res.status === 'success') {
                    window.location.reload();
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menghapus.', 'error');
                }
            }, 'json');
        });
    });
});
</script>
