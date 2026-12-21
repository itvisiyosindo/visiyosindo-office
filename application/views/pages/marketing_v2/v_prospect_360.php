<?php
$mkt_hero_icon  = 'fas fa-hospital';
$mkt_hero_badge = 'Prospect 360';
include __DIR__ . '/_ui_theme.php';
?>

<?php
$pr   = $data360['prospect'];
$cust = $data360['customer'];
$pics = $data360['pics'];
$opps = $data360['opportunities'];
$acts = $data360['activities'];
?>

<div class="card mb-3">
    <div class="card-body">
        <div class="row">
            <div class="col-md-8">
                <div class="mb-1">
                    <code>Prospect ID #<?= (int)$pr['id'] ?> (<?= htmlspecialchars($pr['kodecaloncustomer'] ?: '-') ?>)</code>
                    <?php if ($cust): ?>
                        <span class="badge badge-success ml-2">Customer ID #<?= (int)$cust['id'] ?> (<?= htmlspecialchars($cust['kodecustomer']) ?>)</span>
                    <?php endif; ?>
                    <span class="badge badge-info ml-1">Lifecycle: <?= htmlspecialchars(!empty($pr['lifecycle_status']) ? $pr['lifecycle_status'] : ($cust ? 'Customer' : 'Prospect')) ?></span>
                    <?php if (!empty($pr['sumber_prospek'])): ?>
                        <span class="badge badge-light border ml-1">Sumber: <?= htmlspecialchars($pr['sumber_prospek']) ?></span>
                    <?php endif; ?>
                </div>
                <h4 class="font-weight-bold mb-1"><?= htmlspecialchars($pr['namacaloncustomer']) ?></h4>
                <div class="small text-muted">
                    <?= htmlspecialchars($pr['tipecustomer'] ?: '-') ?> • <?= htmlspecialchars($pr['alamatcaloncustomer'] ?: '-') ?>,
                    <?= htmlspecialchars(($pr['nama_kota'] ?: '-') . ', ' . ($pr['nama_provinsi'] ?: '-')) ?>
                </div>
            </div>
            <div class="col-md-4 text-md-right mt-2 mt-md-0">
                <a href="<?= base_url('calonpelanggan/showdetail/' . encrypt($pr['id'])) ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-database mr-1"></i> Master Calon Pelanggan</a>
                <a href="<?= base_url('marketing_pipeline') ?>" class="btn btn-sm btn-primary"><i class="fas fa-funnel-dollar mr-1"></i> Ke Pipeline</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- PIC MASTER DENGAN SOFT-DEACTIVATE (SPEC C) -->
    <div class="col-md-5 mb-3">
        <div class="card h-100">
            <div class="card-header bg-white font-weight-bold"><i class="fas fa-users mr-1"></i> PIC Master (<?= count($pics) ?>)</div>
            <div class="card-body p-2">
                <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th>Nama &amp; Jabatan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (empty($pics)): ?>
                        <tr><td colspan="3" class="text-center text-muted">Belum ada PIC.</td></tr>
                    <?php else: foreach ($pics as $pic):
                        $active = !isset($pic['is_active']) || (int)$pic['is_active'] === 1;
                    ?>
                        <tr class="<?= $active ? '' : 'table-secondary text-muted' ?>">
                            <td>
                                <strong><?= htmlspecialchars($pic['namapic']) ?></strong><br>
                                <small><?= htmlspecialchars(($pic['jabatanpic'] ?: '-') . ' | ' . ($pic['teleponpic'] ?: '-')) ?></small>
                            </td>
                            <td><span class="badge <?= $active ? 'badge-success' : 'badge-secondary' ?>"><?= $active ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td>
                                <button type="button" class="btn btn-xs <?= $active ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-toggle-pic"
                                    data-id="<?= (int)$pic['id'] ?>" data-next="<?= $active ? 0 : 1 ?>">
                                    <?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
                <small class="text-muted d-block mt-2">Sesuai Spec C: PIC lama dinonaktifkan (bukan dihapus permanen) agar histori aktivitas tetap utuh.</small>
            </div>
        </div>
    </div>

    <!-- SEMUA OPPORTUNITY MILIK INSTITUSI INI (SPEC K10) -->
    <div class="col-md-7 mb-3">
        <div class="card h-100">
            <div class="card-header bg-white font-weight-bold"><i class="fas fa-briefcase mr-1"></i> Seluruh Opportunity Institusi Ini (<?= count($opps) ?>)</div>
            <div class="card-body p-2">
                <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th>Kode &amp; Judul</th><th>Owner</th><th>Status</th><th class="text-right">Nilai</th><th>Closing</th></tr></thead>
                    <tbody>
                    <?php if (empty($opps)): ?>
                        <tr><td colspan="5" class="text-center text-muted">Belum ada Opportunity untuk Prospect ini.</td></tr>
                    <?php else: foreach ($opps as $o): ?>
                        <tr>
                            <td><a href="<?= base_url('marketing_pipeline/detail/' . (int)$o['id']) ?>"><code><?= htmlspecialchars($o['opportunity_code']) ?></code></a><br><small><?= htmlspecialchars($o['title']) ?></small></td>
                            <td><small><?= htmlspecialchars($o['owner_nama'] ?: '-') ?></small></td>
                            <td>
                                <?php $oBg = $o['funnel_status'] === 'HOT' ? 'badge-danger' : ($o['funnel_status'] === 'CLOSED-WON' ? 'badge-success' : ($o['funnel_status'] === 'CLOSED-LOST' ? 'badge-secondary' : 'badge-light border text-muted')); ?>
                                <span class="badge <?= $oBg ?>"><?= htmlspecialchars($o['funnel_status']) ?></span>
                                <?php if (in_array($o['funnel_status'], ['COOL', 'WARM'], true)): ?>
                                    <br><small class="text-muted">Non-Pipeline</small>
                                <?php endif; ?>
                            </td>
                            <td class="text-right text-nowrap">Rp <?= rupiah($o['opportunity_value']) ?: '0' ?></td>
                            <td class="text-nowrap"><small><?= htmlspecialchars($o['expected_closing_month'] ?: '-') ?></small></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- SELURUH AKTIVITAS LINTAS MARKETING (SPEC K9/K10) -->
<div class="card">
    <div class="card-header bg-white font-weight-bold"><i class="fas fa-history mr-1"></i> Riwayat Seluruh Aktivitas Lintas Marketing (<?= count($acts) ?>)</div>
    <div class="card-body p-2">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <thead><tr><th>Tanggal</th><th>Kode</th><th>Pelaksana</th><th>Opportunity</th><th>Jenis</th><th>Status &amp; Kebutuhan</th><th>Hasil</th><th>Status Verif</th></tr></thead>
                <tbody>
                <?php if (empty($acts)): ?>
                    <tr><td colspan="8" class="text-center text-muted">Belum ada aktivitas tercatat.</td></tr>
                <?php else: foreach ($acts as $a):
                    $ls = strtoupper(trim((string)($a['lead_status'] ?? '')));
                    $lsBg = $ls === 'HOT' ? 'badge-danger' : ($ls === 'WARM' ? 'badge-warning' : 'badge-info');
                    $actItems = !empty($a['items']) && is_array($a['items']) ? $a['items'] : [];
                ?>
                    <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($a['actual_date']) ?></td>
                        <td><code><?= htmlspecialchars($a['activity_code']) ?></code></td>
                        <td><?= htmlspecialchars($a['activity_owner_nama'] ?: '-') ?></td>
                        <td><?= $a['opportunity_code'] ? '<code>' . htmlspecialchars($a['opportunity_code']) . '</code>' : '-' ?></td>
                        <td><span class="badge badge-light border"><?= htmlspecialchars($a['activity_type']) ?></span></td>
                        <td>
                            <?php if ($ls !== ''): ?><span class="badge <?= $lsBg ?>"><?= htmlspecialchars($ls) ?></span><?php else: ?><span class="text-muted">-</span><?php endif; ?>
                            <?php if (!empty($actItems)): ?>
                                <?php foreach ($actItems as $it):
                                    $qv = (float)$it['qty'];
                                    $qf = abs($qv - round($qv)) < 0.001 ? (string)(int)round($qv) : rtrim(rtrim(number_format($qv, 2, '.', ''), '0'), '.');
                                ?>
                                    <small class="d-block">&bull; <?= htmlspecialchars($it['nama_produk']) ?> (<?= $qf ?> <?= htmlspecialchars($it['uom'] ?: 'unit') ?>)</small>
                                <?php endforeach; ?>
                            <?php elseif (!empty($a['produk_topik'])): ?>
                                <small class="d-block text-muted"><?= htmlspecialchars($a['produk_topik']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><small><?= htmlspecialchars($a['result_summary']) ?></small></td>
                        <td><span class="badge <?= $a['verification_status'] === 'Verified' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars($a['verification_status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    $(document).on('click', '.btn-toggle-pic', function() {
        const id = $(this).data('id'), next = $(this).data('next');
        Swal.fire({
            title: next === 0 ? 'Nonaktifkan PIC ini?' : 'Aktifkan kembali PIC ini?',
            input: 'text',
            inputPlaceholder: 'Alasan (misal: PIC pindah tugas)',
            showCancelButton: true,
            confirmButtonText: 'Simpan'
        }).then(r => {
            if (!r.isConfirmed && r.dismiss) return;
            $.post('<?= base_url('marketing_pipeline/toggle_pic_status') ?>', { pic_id: id, is_active: next, reason: r.value || '' }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });
});
</script>
