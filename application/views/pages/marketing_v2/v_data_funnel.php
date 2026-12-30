<?php
$mkt_hero_icon  = 'fas fa-history';
$mkt_hero_badge = 'Data Funnel (Otomatis dari Daily Activity)';
include __DIR__ . '/_ui_theme.php';

$funnelBadges = [
    'HOT'         => 'badge-danger',
    'WARM'        => 'badge-warning',
    'COOL'        => 'badge-info',
    'HOLD'        => 'badge-dark',
    'CLOSED-WON'  => 'badge-success',
    'CLOSED-LOST' => 'badge-secondary',
];

// Kelompokkan seluruh riwayat aktivitas per Customer / RS (1 RS = 1 blok baris, semua story tampil rapi di sampingnya)
$groupedRs = [];
foreach (($rows ?? []) as $a) {
    $pid = (int)($a['prospect_id'] ?? 0);
    $key = 'rs_' . $pid;
    $items = !empty($a['items']) ? $a['items'] : [[
        'opportunity_id'         => $a['opportunity_id'],
        'opportunity_code'       => '',
        'nama_produk'            => $a['produk_topik'] ?: '-',
        'prev_funnel_status'     => '',
        'funnel_status'          => $a['lead_status'] ?: '-',
        'current_opp_status'     => $a['lead_status'] ?: '-',
        'qty'                    => 0,
        'uom'                    => 'unit',
        'opportunity_value'      => 0,
        'closing_probability'    => 0,
        'expected_closing_month' => $a['expected_closing_month'] ?? '',
        'lost_reason_code'       => '',
        'lost_description'       => '',
        'current_owner_nama'     => $a['activity_owner_nama'],
        'current_owner_id'       => $a['activity_owner_id'],
    ]];
    $a['_items'] = $items;

    if (!isset($groupedRs[$key])) {
        $groupedRs[$key] = [
            'prospect_id'   => $pid,
            'prospect_code' => $a['prospect_code'] ?: '-',
            'prospect_nama' => $a['prospect_nama'] ?: '-',
            'nama_provinsi' => $a['nama_provinsi'] ?: '-',
            'pics'          => [],
            'activities'    => [],
            'total_rows'    => 0,
            'opp_statuses'  => [],
        ];
    }
    $picName = trim((string)($a['pic_master_nama'] ?: ($a['actual_pic_name'] ?? '')));
    if ($picName !== '' && !in_array($picName, $groupedRs[$key]['pics'], true)) {
        $groupedRs[$key]['pics'][] = $picName;
    }
    foreach ($items as $it) {
        $curSt = strtoupper(trim((string)($it['current_opp_status'] ?? $it['funnel_status'] ?? '')));
        if ($curSt !== '' && $curSt !== '-') {
            $oppKey = !empty($it['opportunity_id']) ? ('op_' . (int)$it['opportunity_id']) : ('pr_' . strtolower(trim((string)$it['nama_produk'])));
            if (!isset($groupedRs[$key]['opp_statuses'][$oppKey])) {
                $groupedRs[$key]['opp_statuses'][$oppKey] = $curSt;
            }
        }
    }
    $groupedRs[$key]['activities'][] = $a;
    $groupedRs[$key]['total_rows'] += count($items);
}
?>
<style>
.funnel-rs-sep > td {
    border-top: 2.5px solid #94a3b8 !important;
}
.funnel-rs-cell {
    background: #f8fafc !important;
    border-right: 2px solid #cbd5e1 !important;
    vertical-align: top !important;
}
.funnel-story-txt {
    white-space: pre-line;
    word-break: break-word;
    line-height: 1.35;
}
</style>

<!-- FILTER BAR -->
<div class="card mb-3">
    <div class="card-body py-3">
        <form method="get" class="form-row align-items-end">
            <div class="col-md-1 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Tahun</label>
                <select name="tahun" class="form-control form-control-sm">
                    <option value="0" <?= (int)$tahun === 0 ? 'selected' : '' ?>>Semua</option>
                    <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 2; $y++): ?>
                        <option value="<?= $y ?>" <?= $y === (int)$tahun ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Bulan</label>
                <select name="bulan" class="form-control form-control-sm">
                    <option value="0" <?= (int)$bulan === 0 ? 'selected' : '' ?>>Semua Bulan</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m === (int)$bulan ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Wilayah (Provinsi)</label>
                <select name="provinsi" class="form-control form-control-sm">
                    <option value="">Semua Provinsi</option>
                    <?php foreach ($provinces as $pv): ?>
                        <option value="<?= htmlspecialchars($pv['kode']) ?>" <?= ($provinsi_filter ?? '') === $pv['kode'] ? 'selected' : '' ?>><?= htmlspecialchars($pv['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Customer / RS / Klinik</label>
                <select name="prospect_id" class="form-control form-control-sm select2-funnel">
                    <option value="">Semua Customer</option>
                    <?php if (!empty($selected_prospect_opt)): ?>
                        <option value="<?= (int)$selected_prospect_opt['id'] ?>" selected><?= htmlspecialchars($selected_prospect_opt['namacaloncustomer']) ?> (<?= htmlspecialchars($selected_prospect_opt['nama_provinsi'] ?: '-') ?>)</option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($is_manager): ?>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Marketing</label>
                <select name="marketing_id" class="form-control form-control-sm">
                    <option value="0">Semua Marketing</option>
                    <?php foreach ($marketing_users as $mu): ?>
                        <option value="<?= (int)$mu['pengguna_id'] ?>" <?= (int)$marketing_filter === (int)$mu['pengguna_id'] ? 'selected' : '' ?>><?= htmlspecialchars($mu['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-2 d-flex flex-wrap" style="gap: 5px;">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                <a href="<?= base_url('marketing_pipeline/funnel') ?>" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- TABEL RIWAYAT AKTIVITAS FUNNEL -->
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
        <div>
            <h6 class="font-weight-bold mb-0">
                <i class="fas fa-database text-primary mr-1"></i> Database Riwayat Aktivitas Funnel Marketing
                <span class="badge badge-light border ml-1"><?= count($groupedRs) ?> RS &bull; <?= count($rows) ?> Aktivitas</span>
            </h6>
            <small class="text-muted">Dikelompokkan <strong>1 baris per RS/Customer</strong> agar seluruh review story marketing tampil utuh. GM dapat langsung melakukan <strong>Transfer Funnel</strong> tanpa menghapus riwayat lama.</small>
        </div>
        <a href="<?= base_url('marketing_plan/daily') ?>" class="btn btn-sm btn-success"><i class="fas fa-plus mr-1"></i> Input via Daily Activity</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Customer &amp; Wilayah</th>
                        <th>Marketing &amp; Tgl</th>
                        <th>Review Story &amp; Realisasi</th>
                        <th>Produk Opportunity &amp; Status</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Nilai &amp; Peluang</th>
                        <th>Exp. Closing</th>
                        <th>Output &amp; Next Action</th>
                        <th>Kompetitor / Modality / GDrive</th>
                        <?php if ($can_transfer): ?>
                        <th class="text-center">Transfer (GM)</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($groupedRs)): ?>
                    <tr><td colspan="<?= $can_transfer ? 10 : 9 ?>" class="text-center text-muted py-4">Belum ada riwayat aktivitas funnel pada filter ini.</td></tr>
                <?php else:
                    $rsIdx = 0;
                    foreach ($groupedRs as $grp):
                        $rsRowCounter = 0;
                        $rsActCount   = count($grp['activities']);
                        $rsUniqueSt   = array_values(array_unique(array_values($grp['opp_statuses'])));
                        foreach ($grp['activities'] as $a):
                            $items   = $a['_items'];
                            $rowSpan = count($items);
                            foreach ($items as $idx => $it):
                                $st    = strtoupper((string)($it['funnel_status'] ?: '-'));
                                $prev  = strtoupper((string)($it['prev_funnel_status'] ?: ''));
                                $curSt = strtoupper((string)($it['current_opp_status'] ?? ''));
                                $isFirstOfRs = ($rsRowCounter === 0);
                                $trClass = ($isFirstOfRs && $rsIdx > 0) ? 'funnel-rs-sep' : '';
                                $rsRowCounter++;
                ?>
                    <tr class="<?= $trClass ?>">
                        <?php if ($isFirstOfRs): ?>
                        <td rowspan="<?= (int)$grp['total_rows'] ?>" class="funnel-rs-cell" style="min-width: 190px; max-width: 230px;">
                            <small class="text-muted d-block"><?= htmlspecialchars($grp['prospect_code']) ?></small>
                            <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$grp['prospect_id']) ?>" class="font-weight-bold text-dark d-block" style="line-height: 1.3;"><?= htmlspecialchars($grp['prospect_nama']) ?></a>
                            <span class="badge badge-white border mt-1"><?= htmlspecialchars($grp['nama_provinsi']) ?></span>
                            <?php if (!empty($grp['pics'])): ?>
                                <div class="small text-muted mt-1">PIC: <?= htmlspecialchars(implode(', ', $grp['pics'])) ?></div>
                            <?php endif; ?>
                            <div class="mt-2 pt-1 border-top">
                                <span class="badge badge-primary"><?= $rsActCount ?> Aktivitas</span>
                                <?php foreach ($rsUniqueSt as $ust): ?>
                                    <span class="badge <?= $funnelBadges[$ust] ?? 'badge-secondary' ?>"><?= htmlspecialchars($ust) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <?php endif; ?>

                        <?php if ($idx === 0): ?>
                        <td rowspan="<?= $rowSpan ?>" class="text-nowrap align-top">
                            <strong><?= htmlspecialchars($a['activity_owner_nama'] ?: '-') ?></strong><br>
                            <small class="text-muted"><?= htmlspecialchars($a['actual_date']) ?></small>
                            <?php if (!empty($a['reschedule_date'])): ?>
                                <br><span class="badge badge-warning">Resched: <?= htmlspecialchars($a['reschedule_date']) ?></span>
                            <?php endif; ?>
                            <br><small><code><?= htmlspecialchars($a['activity_code']) ?></code></small>
                        </td>
                        <td rowspan="<?= $rowSpan ?>" class="small align-top" style="min-width: 170px; max-width: 260px;">
                            <span class="badge badge-primary"><?= htmlspecialchars($a['execution_category']) ?></span>
                            <span class="badge badge-info"><?= htmlspecialchars($a['activity_type']) ?></span>
                            <div class="text-dark mt-1 funnel-story-txt"><?= htmlspecialchars((string)$a['result_summary']) ?></div>
                        </td>
                        <?php endif; ?>

                        <td class="align-top" style="min-width: 185px;">
                            <div class="font-weight-bold"><?= htmlspecialchars($it['nama_produk']) ?></div>
                            <span class="badge <?= $funnelBadges[$st] ?? 'badge-secondary' ?>">
                                <?= ($prev !== '' && $prev !== $st) ? (htmlspecialchars($prev) . ' &rarr; ') : '' ?><?= htmlspecialchars($st) ?>
                            </span>
                            <?php if ($curSt !== '' && $curSt !== '-' && $curSt !== $st): ?>
                                <span class="badge <?= $funnelBadges[$curSt] ?? 'badge-secondary' ?>" title="Status Opportunity saat ini">Kini: <?= htmlspecialchars($curSt) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($it['opportunity_id'])): ?>
                                <a href="<?= base_url('marketing_pipeline/detail/' . (int)$it['opportunity_id']) ?>" class="small ml-1"><code><?= htmlspecialchars($it['opportunity_code'] ?: ('OP-' . $it['opportunity_id'])) ?></code></a>
                            <?php endif; ?>
                            <?php if ($st === 'CLOSED-LOST' && !empty($it['lost_reason_code'])): ?>
                                <div class="small text-danger mt-1"><i class="fas fa-times-circle mr-1"></i><?= htmlspecialchars($it['lost_reason_code']) ?><?= (!empty($it['lost_description']) && $it['lost_description'] !== $it['lost_reason_code']) ? (': ' . htmlspecialchars($it['lost_description'])) : '' ?></div>
                            <?php endif; ?>
                            <?php if (!empty($it['current_owner_nama']) && $it['current_owner_nama'] !== $a['activity_owner_nama']): ?>
                                <div class="small text-primary mt-1"><i class="fas fa-exchange-alt mr-1"></i>Owner kini: <strong><?= htmlspecialchars($it['current_owner_nama']) ?></strong></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center text-nowrap align-top"><?= (float)$it['qty'] > 0 ? (number_format((float)$it['qty'], 0) . ' ' . htmlspecialchars($it['uom'] ?: 'unit')) : '-' ?></td>
                        <td class="text-right text-nowrap align-top">
                            <strong>Rp <?= number_format((float)$it['opportunity_value'], 0, ',', '.') ?></strong><br>
                            <small class="text-muted">Peluang: <?= number_format((float)$it['closing_probability'], 0) ?>%</small>
                        </td>
                        <td class="text-nowrap small align-top"><?= htmlspecialchars($it['expected_closing_month'] ?: '-') ?></td>

                        <?php if ($idx === 0): ?>
                        <td rowspan="<?= $rowSpan ?>" class="small align-top" style="min-width: 155px;">
                            <?php if (!empty($a['output_tags'])): ?>
                                <div class="mb-1"><span class="badge badge-light border"><?= htmlspecialchars($a['output_tags']) ?></span></div>
                            <?php endif; ?>
                            <div><strong>Next:</strong> <?= htmlspecialchars($a['next_action'] ?: '-') ?></div>
                            <?php if (!empty($a['next_followup_date'])): ?>
                                <div class="text-muted"><?= htmlspecialchars($a['next_followup_date']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td rowspan="<?= $rowSpan ?>" class="small align-top" style="min-width: 140px;">
                            <?php if (!empty($a['competitor_name'])): ?>
                                <div><i class="fas fa-chess-knight text-warning mr-1"></i><?= htmlspecialchars($a['competitor_name']) ?><?= (float)$a['competitor_value'] > 0 ? (' (Rp ' . number_format((float)$a['competitor_value'], 0, ',', '.') . ')') : '' ?></div>
                            <?php endif; ?>
                            <?php if (!empty($a['added_modality_label'])): ?>
                                <div class="text-info"><i class="fas fa-microscope mr-1"></i><?= htmlspecialchars($a['added_modality_label']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($a['gdrive_link'])): ?>
                                <div><a href="<?= htmlspecialchars($a['gdrive_link']) ?>" target="_blank" rel="noopener" class="text-success font-weight-bold"><i class="fab fa-google-drive mr-1"></i>GDrive</a></div>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>

                        <?php if ($can_transfer): ?>
                        <td class="text-center text-nowrap align-top">
                            <?php if (!empty($it['opportunity_id'])): ?>
                                <button type="button" class="btn btn-xs btn-outline-primary btn-gm-transfer"
                                    data-opp-id="<?= (int)$it['opportunity_id'] ?>"
                                    data-produk="<?= htmlspecialchars($it['nama_produk']) ?>"
                                    data-rs="<?= htmlspecialchars($grp['prospect_nama']) ?>"
                                    data-owner="<?= htmlspecialchars($it['current_owner_nama'] ?: '-') ?>">
                                    <i class="fas fa-exchange-alt mr-1"></i> Transfer
                                </button>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; endforeach; $rsIdx++; endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TRANSFER FUNNEL LANGSUNG OLEH GM -->
<?php if ($can_transfer): ?>
<div class="modal fade" id="modalGmTransfer" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formGmTransfer">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-exchange-alt mr-1"></i> Transfer Funnel ke Marketing Lain</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small">
                        Transfer akan memindahkan kepemilikan prospek/produk ke marketing pengganti untuk <strong>melanjutkan buku kerja</strong> tanpa menghapus riwayat histori sebelumnya &amp; mencegah duplikasi customer.
                    </div>
                    <input type="hidden" name="opportunity_id" id="trOppId">
                    <div class="small mb-3">
                        Customer: <strong id="trRsName">-</strong><br>
                        Produk: <strong id="trProdName">-</strong><br>
                        Owner Saat Ini: <strong id="trOldOwner">-</strong>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Transfer ke Marketing Baru <span class="text-danger">*</span></label>
                        <select name="new_owner_id" class="form-control" required>
                            <option value="">-- Pilih Marketing Pengganti --</option>
                            <?php foreach ($marketing_users as $mu): ?>
                                <option value="<?= (int)$mu['pengguna_id'] ?>"><?= htmlspecialchars($mu['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Tanggal Efektif</label>
                        <input type="date" name="effective_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Alasan Transfer <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="2" class="form-control" required placeholder="Contoh: Marketing sebelumnya resign / tidak produktif"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1"></i> Proses Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery && $.fn.select2) {
        $('.select2-funnel').select2({
            width: '100%',
            placeholder: 'Semua Customer (ketik untuk cari)',
            allowClear: true,
            ajax: {
                url: '<?= base_url('marketing_plan/search_prospects') ?>',
                dataType: 'json',
                delay: 200,
                data: params => ({ q: params.term || '', page: params.page || 1 }),
                processResults: data => data || { results: [] },
                cache: true
            }
        });
    }
    $(document).on('click', '.btn-gm-transfer', function() {
        $('#trOppId').val($(this).data('opp-id'));
        $('#trRsName').text($(this).data('rs'));
        $('#trProdName').text($(this).data('produk'));
        $('#trOldOwner').text($(this).data('owner'));
        $('#modalGmTransfer').modal('show');
    });
    $('#formGmTransfer').on('submit', function(e) {
        e.preventDefault();
        $.post('<?= base_url('marketing_plan/direct_transfer') ?>', $(this).serialize(), function(res) {
            Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => {
                if (res.status === 'success') location.reload();
            });
        }, 'json');
    });
});
</script>
