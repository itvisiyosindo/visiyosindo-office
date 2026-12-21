<?php
$mkt_hero_icon  = 'fas fa-funnel-dollar';
$mkt_hero_badge = 'Pipeline & Demand Lines';
include __DIR__ . '/_ui_theme.php';
?>

<?php
$funnelBadges = [
    'COOL'        => 'badge-info',
    'WARM'        => 'badge-warning',
    'HOT'         => 'badge-danger',
    'CLOSED-WON'  => 'badge-success',
    'CLOSED-LOST' => 'badge-secondary',
];
$pm = $pipeline_metrics;
$overdueCount = count(array_filter($opportunities, function ($o) { return !empty($o['is_overdue']); }));
$pendingClosing = count(array_filter($opportunities, function ($o) { return ($o['closing_validation_status'] ?? '') === 'PENDING'; }));
?>

<?php if (empty($prob_master['configured'])): ?>
<div class="alert alert-warning py-2">
    <i class="fas fa-exclamation-triangle mr-1"></i> Probabilitas funnel (HOT) belum disahkan di <a href="<?= base_url('marketing_config') ?>" class="font-weight-bold">Master Konfigurasi Marketing</a> — Weighted Pipeline menggunakan nilai master saat ini (0%).
</div>
<?php endif; ?>

<div class="row mb-3">
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #2563eb;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Gross Pipeline (HOT Aktif)</div>
                    <div class="mkt-stat-value">Rp <?= rupiah($pm['gross_pipeline']) ?: '0' ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-blue"><i class="fas fa-layer-group"></i></span>
            </div>
            <div class="mkt-stat-sub"><?= (int)$pm['active_count'] ?> Opp HOT Aktif (WON <?= $pm['by_status']['CLOSED-WON']['count'] ?> • LOST <?= $pm['by_status']['CLOSED-LOST']['count'] ?>)</div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #7c3aed;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Weighted Pipeline</div>
                    <div class="mkt-stat-value text-primary">Rp <?= rupiah($pm['weighted_pipeline']) ?: '0' ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-purple"><i class="fas fa-balance-scale"></i></span>
            </div>
            <div class="mkt-stat-sub">Proyeksi berbobot (bukan omzet aktual)</div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #10b981;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Potential Closing (<?= htmlspecialchars($month_filter ?: date('Y-m')) ?>)</div>
                    <div class="mkt-stat-value text-success">Rp <?= rupiah($pm['weighted_potential_closing']) ?: '0' ?></div>
                </div>
                <span class="mkt-stat-icon mkt-ic-green"><i class="fas fa-bullseye"></i></span>
            </div>
            <div class="mkt-stat-sub">Gross: Rp <?= rupiah($pm['gross_potential_closing']) ?: '0' ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="mkt-stat-card" style="border-left: 4px solid #ef4444;">
            <div class="mkt-stat-top">
                <div>
                    <div class="mkt-stat-label">Overdue &amp; Pending Closing</div>
                    <div class="mkt-stat-value">
                        <span class="text-danger"><?= $overdueCount ?> Overdue</span>
                        <span class="text-muted mx-1" style="font-weight: 400;">|</span>
                        <span class="text-warning"><?= $pendingClosing ?> Pending</span>
                    </div>
                </div>
                <span class="mkt-stat-icon mkt-ic-red"><i class="fas fa-bell"></i></span>
            </div>
            <div class="mkt-stat-sub">Kontak aktual &gt;30 hari / menunggu validasi</div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body py-3">
        <form method="get">
            <div class="form-row align-items-end">
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Status Pipeline</label>
                    <select name="funnel_status" class="form-control form-control-sm">
                        <option value="">Semua (HOT / WON / LOST)</option>
                        <option value="HOT" <?= in_array($status_filter, ['ACTIVE', 'HOT'], true) ? 'selected' : '' ?>>HOT (Aktif)</option>
                        <option value="CLOSED-WON" <?= $status_filter === 'CLOSED-WON' ? 'selected' : '' ?>>CLOSED-WON</option>
                        <option value="CLOSED-LOST" <?= $status_filter === 'CLOSED-LOST' ? 'selected' : '' ?>>CLOSED-LOST</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Expected Closing</label>
                    <input type="month" name="closing_month" class="form-control form-control-sm" value="<?= htmlspecialchars($month_filter) ?>">
                </div>
                <?php if ($is_manager): ?>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold mb-1">Marketing Owner</label>
                    <select name="marketing_id" class="form-control form-control-sm">
                        <option value="0">Semua Marketing</option>
                        <?php foreach ($marketing_users as $mu): ?>
                            <option value="<?= (int)$mu['pengguna_id'] ?>" <?= (int)$marketing_filter === (int)$mu['pengguna_id'] ? 'selected' : '' ?>><?= htmlspecialchars($mu['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-md-3 mb-2">
                    <label class="small font-weight-bold mb-1">Prospect / Institusi</label>
                    <select name="prospect_id" class="form-control form-control-sm">
                        <option value="">Semua Prospect</option>
                        <?php foreach ($prospects as $pr): ?>
                            <option value="<?= (int)$pr['id'] ?>" <?= (int)($prospect_filter ?? 0) === (int)$pr['id'] ? 'selected' : '' ?>><?= htmlspecialchars($pr['namacaloncustomer']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="small font-weight-bold mb-1">Wilayah / Provinsi</label>
                    <select name="provinsi" class="form-control form-control-sm">
                        <option value="">Semua Wilayah</option>
                        <?php foreach (($provinces ?? []) as $pv): ?>
                            <option value="<?= htmlspecialchars($pv['kode']) ?>" <?= ($provinsi_filter ?? '') === $pv['kode'] ? 'selected' : '' ?>><?= htmlspecialchars($pv['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row align-items-end">
                <div class="col-md-2 mb-1">
                    <label class="small font-weight-bold mb-1">Kategori Produk</label>
                    <select name="kategori" class="form-control form-control-sm">
                        <option value="">Semua Kategori</option>
                        <?php foreach (($categories ?? []) as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= ($kategori_filter ?? '') === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label class="small font-weight-bold mb-1">Brand</label>
                    <select name="brand" class="form-control form-control-sm">
                        <option value="">Semua Brand</option>
                        <?php foreach (($brands ?? []) as $br): ?>
                            <option value="<?= htmlspecialchars($br) ?>" <?= ($brand_filter ?? '') === $br ? 'selected' : '' ?>><?= htmlspecialchars($br) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-1">
                    <label class="small font-weight-bold mb-1">Produk / SKU</label>
                    <select name="id_barang" class="form-control form-control-sm">
                        <option value="">Semua Produk</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int)$p['id_barang'] ?>" <?= (int)($barang_filter ?? 0) === (int)$p['id_barang'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nama_barang']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5 d-flex flex-wrap mb-1" style="gap: 6px;">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                    <a href="<?= base_url('marketing_pipeline') ?>" class="btn btn-sm btn-outline-secondary" title="Reset Filter"><i class="fas fa-undo"></i></a>
                    <a href="<?= base_url('marketing_plan/daily') ?>" class="btn btn-sm btn-outline-success" title="Peluang HOT masuk otomatis dari Daily Activity"><i class="fas fa-clipboard-check mr-1"></i> Input via Daily Activity</a>
                    <?php if ($is_manager): ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnImportLegacy" title="Impor prospek aktif dari tabel Target Penjualan lama"><i class="fas fa-file-import mr-1"></i> Impor Target Lama</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Opportunity ID</th>
                        <th>Prospect / Institusi</th>
                        <th>Owner</th>
                        <th>Status &amp; Prob</th>
                        <th class="text-right">Gross Value</th>
                        <th class="text-right">Weighted</th>
                        <th>Qty Line</th>
                        <th>Expected Closing</th>
                        <th>Kontak Terakhir</th>
                        <th>Closing Validasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($opportunities)): ?>
                    <tr><td colspan="11" class="text-center text-muted py-3">Belum ada Opportunity tercatat.</td></tr>
                <?php else: foreach ($opportunities as $o): ?>
                    <tr class="<?= !empty($o['is_overdue']) ? 'table-danger' : '' ?>">
                        <td class="text-nowrap">
                            <a href="<?= base_url('marketing_pipeline/detail/' . (int)$o['id']) ?>" class="font-weight-bold">
                                <code><?= htmlspecialchars($o['opportunity_code']) ?></code>
                            </a><br>
                            <small><?= htmlspecialchars($o['title']) ?></small>
                        </td>
                        <td>
                            <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$o['prospect_id']) ?>" class="font-weight-bold"><?= htmlspecialchars($o['prospect_nama'] ?: '-') ?></a>
                            <?php if (!empty($o['customer_code'])): ?>
                                <br><span class="badge badge-success">Cust: <?= htmlspecialchars($o['customer_code']) ?></span>
                            <?php endif; ?>
                            <br><small class="text-muted"><?= htmlspecialchars(trim(($o['nama_kota'] ?? '') . ' ' . ($o['nama_provinsi'] ?? ''))) ?></small>
                        </td>
                        <td><?= htmlspecialchars($o['owner_nama'] ?: '-') ?></td>
                        <td class="text-nowrap">
                            <span class="badge <?= $funnelBadges[$o['funnel_status']] ?? 'badge-secondary' ?>"><?= htmlspecialchars($o['funnel_status']) ?></span>
                            <br><small class="text-muted"><?= number_format((float)$o['closing_probability'], 0) ?>%</small>
                        </td>
                        <td class="text-right text-nowrap font-weight-bold">Rp <?= rupiah($o['opportunity_value']) ?: '0' ?></td>
                        <td class="text-right text-nowrap text-primary">Rp <?= rupiah($o['weighted_value']) ?: '0' ?></td>
                        <td class="text-center text-nowrap">
                            <span class="badge badge-light border"><?= (int)$o['line_count'] ?> item</span><br>
                            <small><?= number_format((float)$o['total_rencana_qty'], 0) ?> qty</small>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($o['expected_closing_date'] ?: '-') ?></td>
                        <td class="text-nowrap">
                            <?= htmlspecialchars($o['last_actual_contact_date'] ?: 'Belum kontak') ?>
                            <?php if (!empty($o['is_overdue'])): ?>
                                <br><span class="badge badge-danger"><i class="fas fa-bell"></i> Overdue <?= (int)$o['days_since_contact'] ?> hr</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($o['closing_validation_status'] === 'PENDING'): ?>
                                <span class="badge badge-warning">Pending Validasi</span>
                            <?php elseif ($o['closing_validation_status'] === 'VALIDATED'): ?>
                                <span class="badge badge-success">Validated</span>
                            <?php elseif ($o['closing_validation_status'] === 'REJECTED'): ?>
                                <span class="badge badge-danger">Ditolak</span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <a href="<?= base_url('marketing_pipeline/detail/' . (int)$o['id']) ?>" class="btn btn-xs btn-primary"><i class="fas fa-eye"></i> Detail</a>
                        </td>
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
    $('#btnImportLegacy').on('click', function() {
        Swal.fire({
            title: 'Impor Prospek Aktif dari Target Penjualan Lama?',
            text: 'Data lama tetap aman. Hanya baris aktif yang nama instansinya cocok di Master Calon Pelanggan yang diimpor.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Impor'
        }).then(r => {
            if (!r.isConfirmed && !r.value) return;
            $.post('<?= base_url('marketing_pipeline/import_legacy_targets') ?>', {}, function(res) {
                Swal.fire(res.status === 'success' ? 'Selesai' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => location.reload());
            }, 'json');
        });
    });
});
</script>
