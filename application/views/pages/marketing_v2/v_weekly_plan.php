<?php
$mkt_hero_icon  = 'fas fa-calendar-week';
$mkt_hero_badge = 'Weekly Plan & Transfer';
include __DIR__ . '/_ui_theme.php';

$statusBadges = [
    'Draft'     => 'badge-secondary',
    'Submitted' => 'badge-warning',
    'Approved'  => 'badge-success',
    'Revision'  => 'badge-info',
    'Rejected'  => 'badge-danger',
    'Cancelled' => 'badge-dark',
];
$funnelBadges = [
    'HOT'         => 'badge-danger',
    'WARM'        => 'badge-warning',
    'COOL'        => 'badge-info',
    'HOLD'        => 'badge-dark',
    'CLOSED-WON'  => 'badge-success',
    'CLOSED-LOST' => 'badge-secondary',
    '-'           => 'badge-light border',
];
$pendingTransfers = array_filter($transfers, function ($t) { return $t['status'] === 'Pending'; });
$prevPlans   = $carryover['previous_plans'] ?? [];
$reschedActs = $carryover['rescheduled'] ?? [];
$holdOpps    = $carryover['hold_opportunities'] ?? [];
?>

<!-- FILTER BAR -->
<div class="card mb-3">
    <div class="card-body py-3">
        <form method="get" class="form-row align-items-end">
            <div class="col-md-1 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Tahun</label>
                <select name="tahun" class="form-control form-control-sm">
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
                    <?php foreach (($provinces ?? []) as $pv): ?>
                        <option value="<?= htmlspecialchars($pv['kode']) ?>" <?= ($provinsi_filter ?? '') === $pv['kode'] ? 'selected' : '' ?>><?= htmlspecialchars($pv['nama']) ?></option>
                    <?php endforeach; ?>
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
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Status Approval</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (array_keys($statusBadges) as $st): ?>
                        <option value="<?= $st ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex flex-wrap" style="gap: 6px;">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                <button type="button" class="btn btn-sm btn-success" id="btnNewPlan"><i class="fas fa-plus mr-1"></i> Input Weekly Plan</button>
            </div>
        </form>
    </div>
</div>

<!-- ALERT RESCHEDULED ACTIVITIES READY TO CARRY OVER -->
<?php if (!empty($reschedActs)): ?>
<div class="alert alert-warning py-2 d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
    <div>
        <i class="fas fa-calendar-alt mr-1"></i>
        <strong>Ada <?= count($reschedActs) ?> aktivitas Rescheduled</strong> yang bisa langsung ditarik ke rencana minggu berikutnya tanpa mengetik ulang.
    </div>
    <button type="button" class="btn btn-xs btn-warning font-weight-bold" id="btnOpenCarryover"><i class="fas fa-redo mr-1"></i> Pilih dari Daftar Reschedule / Minggu Lalu</button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-white pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active font-weight-bold" data-toggle="tab" href="#tabPlans">
                    <i class="fas fa-list mr-1"></i> Rencana Aktivitas Mingguan (<?= count($plans) ?>)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link font-weight-bold" data-toggle="tab" href="#tabTransfers">
                    <i class="fas fa-exchange-alt mr-1"></i> Transfer Funnel &amp; Riwayat
                    <?php if (count($pendingTransfers) > 0): ?>
                        <span class="badge badge-danger ml-1"><?= count($pendingTransfers) ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body tab-content">
        <!-- TAB 1: DAFTAR WEEKLY PLAN -->
        <div class="tab-pane fade show active" id="tabPlans">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm" id="tblPlans">
                    <thead class="thead-light">
                        <tr>
                            <th>Minggu / Tgl</th>
                            <th>Nama Marketing</th>
                            <th>ID &amp; Nama Customer</th>
                            <th>Wilayah (Provinsi)</th>
                            <th>PIC</th>
                            <th>Product Opportunity &amp; Status Funnel Saat Ini</th>
                            <th>Rencana Aktivitas</th>
                            <th>Tujuan &amp; Expected Output</th>
                            <th>Approval &amp; Catatan GM</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($plans)): ?>
                        <tr><td colspan="10" class="text-center text-muted py-4">Belum ada Rencana Aktivitas Mingguan pada periode ini.</td></tr>
                    <?php else: foreach ($plans as $pl):
                        $plItems = !empty($pl['items']) && is_array($pl['items']) ? $pl['items'] : [];
                        $isSearching = !empty($pl['is_searching_need']) || strtoupper(trim((string)$pl['produk_topik'])) === 'BARU MENCARI KEBUTUHAN';
                    ?>
                        <tr>
                            <td class="text-nowrap">
                                <span class="badge badge-primary">Minggu <?= (int)($pl['minggu_bulan'] ?? 1) ?></span><br>
                                <strong><?= htmlspecialchars($pl['planned_date']) ?></strong><br>
                                <small class="text-muted"><code><?= htmlspecialchars($pl['plan_code']) ?></code></small>
                            </td>
                            <td class="font-weight-bold"><?= htmlspecialchars($pl['marketing_nama'] ?: '-') ?></td>
                            <td>
                                <small class="text-muted d-block"><?= htmlspecialchars($pl['prospect_code'] ?: '-') ?></small>
                                <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$pl['prospect_id']) ?>" class="font-weight-bold text-dark">
                                    <?= htmlspecialchars($pl['prospect_nama'] ?: '-') ?>
                                </a>
                            </td>
                            <td class="text-nowrap"><?= htmlspecialchars($pl['nama_provinsi'] ?: '-') ?></td>
                            <td>
                                <?= htmlspecialchars($pl['pic_nama'] ?: '-') ?>
                                <?php if (!empty($pl['pic_jabatan'])): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($pl['pic_jabatan']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isSearching): ?>
                                    <span class="badge badge-light border">BARU MENCARI KEBUTUHAN</span>
                                    <span class="badge badge-secondary">-</span>
                                <?php elseif (!empty($plItems)): ?>
                                    <?php foreach ($plItems as $it):
                                        $st = strtoupper((string)($it['current_funnel_status'] ?: '-'));
                                    ?>
                                        <div class="mb-1">
                                            <span class="font-weight-bold"><?= htmlspecialchars($it['nama_produk']) ?></span>
                                            <span class="badge <?= $funnelBadges[$st] ?? 'badge-secondary' ?> ml-1"><?= htmlspecialchars($st) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div><?= htmlspecialchars($pl['produk_topik']) ?></div>
                                    <?php if (!empty($pl['funnel_status'])): ?>
                                        <span class="badge <?= $funnelBadges[strtoupper($pl['funnel_status'])] ?? 'badge-secondary' ?>"><?= htmlspecialchars($pl['funnel_status']) ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <span class="badge <?= strtoupper((string)$pl['activity_type']) === 'VISIT' ? 'badge-success' : 'badge-info' ?>">
                                    <?= htmlspecialchars($pl['activity_type']) ?>
                                </span>
                            </td>
                            <td style="min-width: 180px;">
                                <?php if (!empty($pl['is_reopen_hold'])): ?>
                                    <div class="mb-1">
                                        <span class="badge badge-warning"><i class="fas fa-unlock mr-1"></i>REOPEN FUNNEL HOLD &rarr; <?= htmlspecialchars($pl['reopen_target_status'] ?: 'WARM') ?></span>
                                    </div>
                                    <?php if (!empty($pl['reopen_reason'])): ?>
                                        <div class="small text-danger mb-1"><strong>Alasan Reopen:</strong> <?= htmlspecialchars($pl['reopen_reason']) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <div class="small"><strong>Tujuan:</strong> <?= htmlspecialchars($pl['objective']) ?></div>
                                <?php if (!empty($pl['expected_output'])): ?>
                                    <div class="small text-muted mt-1"><strong>Expected:</strong> <?= htmlspecialchars($pl['expected_output']) ?></div>
                                <?php endif; ?>
                            </td>
                            <?php $hasDailyAct = !empty($pl['realized_activity_id']) || !empty($pl['latest_activity_id']); ?>
                            <td style="min-width: 145px;">
                                <span class="badge <?= $statusBadges[$pl['status']] ?? 'badge-secondary' ?>"><?= htmlspecialchars($pl['status']) ?></span>
                                <?php if (!empty($pl['realized_activity_id'])): ?>
                                    <span class="badge badge-success ml-1"><i class="fas fa-check"></i> Terealisasi</span>
                                <?php elseif (!empty($pl['latest_activity_id'])):
                                    $laCat = (string)($pl['latest_execution_category'] ?? '');
                                    $laVer = (string)($pl['latest_verification_status'] ?? '');
                                ?>
                                    <?php if ($laCat === 'Rescheduled'): ?>
                                        <span class="badge badge-warning ml-1"><i class="fas fa-calendar-alt"></i> Rescheduled<?= !empty($pl['latest_reschedule_date']) ? (' (' . htmlspecialchars($pl['latest_reschedule_date']) . ')') : '' ?></span>
                                    <?php elseif ($laCat === 'Not Realized'): ?>
                                        <span class="badge badge-dark ml-1">Not Realized</span>
                                    <?php elseif ($laVer === 'Verified'): ?>
                                        <span class="badge badge-success ml-1"><i class="fas fa-check"></i> Terealisasi</span>
                                    <?php else: ?>
                                        <span class="badge badge-info ml-1"><i class="fas fa-clock"></i> Sudah Update Daily</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if (!empty($pl['approver_nama'])): ?>
                                    <div class="small text-muted mt-1">Oleh: <?= htmlspecialchars($pl['approver_nama']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($pl['approval_notes'])): ?>
                                    <div class="small text-info mt-1"><i class="fas fa-comment-dots mr-1"></i><?= htmlspecialchars($pl['approval_notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <div class="btn-group-vertical btn-group-sm">
                                    <?php if (in_array($pl['status'], ['Draft', 'Revision'], true) && ((int)$pl['marketing_id'] === (int)sessPenggunaId() || $is_manager)): ?>
                                        <button type="button" class="btn btn-xs btn-outline-primary btn-edit-plan mb-1" data-plan='<?= htmlspecialchars(json_encode($pl), ENT_QUOTES, 'UTF-8') ?>'><i class="fas fa-edit"></i> Edit</button>
                                        <button type="button" class="btn btn-xs btn-primary btn-submit-plan mb-1" data-id="<?= (int)$pl['id'] ?>"><i class="fas fa-paper-plane"></i> Submit GM</button>
                                    <?php endif; ?>

                                    <?php if ($can_approve && in_array($pl['status'], ['Submitted', 'Revision'], true)): ?>
                                        <button type="button" class="btn btn-xs btn-success btn-decide-plan mb-1" data-id="<?= (int)$pl['id'] ?>" data-code="<?= htmlspecialchars($pl['plan_code']) ?>" data-decision="Approved"><i class="fas fa-check"></i> Approve</button>
                                        <button type="button" class="btn btn-xs btn-info btn-decide-plan mb-1" data-id="<?= (int)$pl['id'] ?>" data-code="<?= htmlspecialchars($pl['plan_code']) ?>" data-decision="Revision"><i class="fas fa-undo"></i> Revisi</button>
                                        <button type="button" class="btn btn-xs btn-danger btn-decide-plan mb-1" data-id="<?= (int)$pl['id'] ?>" data-code="<?= htmlspecialchars($pl['plan_code']) ?>" data-decision="Rejected"><i class="fas fa-times"></i> Tolak</button>
                                    <?php endif; ?>

                                    <?php if ($pl['status'] === 'Approved' && !$hasDailyAct): ?>
                                        <a href="<?= base_url('marketing_plan/daily?plan_id=' . (int)$pl['id']) ?>" class="btn btn-xs btn-success mb-1"><i class="fas fa-clipboard-check"></i> Update Daily</a>
                                        <button type="button" class="btn btn-xs btn-outline-info btn-edit-approved mb-1" data-id="<?= (int)$pl['id'] ?>" data-code="<?= htmlspecialchars($pl['plan_code']) ?>" data-date="<?= htmlspecialchars($pl['planned_date']) ?>" data-prospect="<?= (int)$pl['prospect_id'] ?>" data-pic="<?= (int)$pl['pic_id'] ?>"><i class="fas fa-calendar-alt"></i> Ubah Tgl/PIC</button>
                                    <?php endif; ?>

                                    <?php
                                        $rowOppStatus = strtoupper((string)($pl['funnel_status'] ?? ''));
                                        $canFollowupAgain = !(in_array($rowOppStatus, ['CLOSED-LOST', 'CLOSED-WON', 'HOLD'], true) && count($plItems) <= 1);
                                    ?>
                                    <?php if ($canFollowupAgain): ?>
                                        <button type="button" class="btn btn-xs btn-outline-secondary btn-clone-plan mb-1" data-plan='<?= htmlspecialchars(json_encode($pl), ENT_QUOTES, 'UTF-8') ?>' title="Lanjutkan ke minggu berikutnya"><i class="fas fa-copy"></i> Follow-up Lagi</button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-xs btn-light border btn-plan-history mb-1" data-id="<?= (int)$pl['id'] ?>" data-code="<?= htmlspecialchars($pl['plan_code']) ?>"><i class="fas fa-history"></i> Log</button>
                                    <?php if (!$hasDailyAct && ((int)$pl['marketing_id'] === (int)sessPenggunaId() || $is_manager)): ?>
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-delete-plan" data-id="<?= (int)$pl['id'] ?>" data-code="<?= htmlspecialchars($pl['plan_code']) ?>"><i class="fas fa-trash"></i> Hapus</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: TRANSFER REQUEST & RIWAYAT TRANSFER -->
        <div class="tab-pane fade" id="tabTransfers">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="small text-muted">
                    Transfer Funnel oleh GM (misal marketing resign / tidak produktif) juga dapat dilakukan langsung dari halaman <a href="<?= base_url('marketing_pipeline/funnel') ?>" class="font-weight-bold">Data Funnel</a>.
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Customer &amp; Opportunity</th>
                            <th>Marketing Lama &rarr; Baru</th>
                            <th>Alasan</th>
                            <th>Efektif</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($transfers)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">Belum ada riwayat Transfer Funnel.</td></tr>
                    <?php else: foreach ($transfers as $tr): ?>
                        <tr>
                            <td class="text-nowrap small"><?= htmlspecialchars(substr((string)$tr['created_at'], 0, 16)) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($tr['prospect_nama'] ?: '-') ?></strong><br>
                                <code><?= htmlspecialchars($tr['opportunity_code'] ?: '-') ?></code> &bull; <?= htmlspecialchars($tr['opp_title'] ?: '-') ?>
                            </td>
                            <td class="text-nowrap">
                                <?= htmlspecialchars($tr['previous_owner_nama'] ?: '-') ?> &rarr; <strong class="text-primary"><?= htmlspecialchars($tr['requested_owner_nama'] ?: '-') ?></strong>
                            </td>
                            <td class="small">
                                <?= htmlspecialchars($tr['reason']) ?>
                                <?php if (!empty($tr['decision_notes'])): ?>
                                    <br><span class="text-info">Catatan GM: <?= htmlspecialchars($tr['decision_notes']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap"><?= htmlspecialchars($tr['effective_date'] ?: '-') ?></td>
                            <td>
                                <span class="badge <?= $tr['status'] === 'Approved' ? 'badge-success' : ($tr['status'] === 'Rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($tr['status']) ?></span>
                            </td>
                            <td class="text-nowrap">
                                <?php if ($can_approve && $tr['status'] === 'Pending'): ?>
                                    <button type="button" class="btn btn-xs btn-success btn-decide-transfer" data-id="<?= (int)$tr['id'] ?>" data-decision="Approved"><i class="fas fa-check"></i> Setujui</button>
                                    <button type="button" class="btn btn-xs btn-danger btn-decide-transfer" data-id="<?= (int)$tr['id'] ?>" data-decision="Rejected"><i class="fas fa-times"></i> Tolak</button>
                                <?php else: ?>
                                    <small class="text-muted"><?= htmlspecialchars($tr['approver_nama'] ?: '-') ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL INPUT / EDIT WEEKLY PLAN (MULTI-PRODUK PER FUNNEL + CARRYOVER) -->
<div class="modal fade" id="modalPlan" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form id="formPlan">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalPlanTitle"><i class="fas fa-calendar-plus mr-1"></i> Input Rencana Aktivitas Mingguan</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="planId">
                    <input type="hidden" name="source_plan_id" id="planSourcePlanId">
                    <input type="hidden" name="source_activity_id" id="planSourceActId">
                    <input type="hidden" name="is_reopen_hold" id="planIsReopenHold" value="0">
                    <input type="hidden" name="reopen_opportunity_id" id="planReopenOppId" value="">

                    <!-- Mode Carry-over / Tarik dari Minggu Sebelumnya, Reschedule, atau Reopen Funnel HOLD -->
                    <div class="alert alert-light border py-2 mb-3" id="planCarryoverBox">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <label class="small font-weight-bold mb-1"><i class="fas fa-magic text-primary mr-1"></i> Sumber Perencanaan</label>
                                <select id="planSourceMode" class="form-control form-control-sm">
                                    <option value="new">Buat Aktivitas Baru</option>
                                    <option value="reschedule">Ambil dari Daftar Reschedule (<?= count($reschedActs) ?>)</option>
                                    <option value="prev_plan">Lanjutkan dari Weekly Plan Sebelumnya (<?= count($prevPlans) ?>)</option>
                                    <option value="reopen_hold">Reopen Funnel HOLD (<?= count($holdOpps) ?>)</option>
                                </select>
                            </div>
                            <div class="col-md-8 d-none" id="planSourcePickerWrap">
                                <label class="small font-weight-bold mb-1" id="planSourcePickerLabel">Pilih Aktivitas Referensi</label>
                                <select id="planSourcePicker" class="form-control form-control-sm"></select>
                            </div>
                        </div>
                        <div class="row mt-2 pt-2 border-top d-none" id="planReopenHoldWrap">
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-warning mb-1"><i class="fas fa-unlock mr-1"></i> Target Status Reopen</label>
                                <select name="reopen_target_status" id="planReopenTarget" class="form-control form-control-sm">
                                    <option value="WARM">WARM (Active Pipeline)</option>
                                    <option value="HOT">HOT (Active Pipeline)</option>
                                    <option value="COOL">COOL</option>
                                </select>
                            </div>
                            <div class="col-md-9">
                                <label class="small font-weight-bold text-danger mb-1">Alasan Reopen Funnel HOLD <span class="text-danger">*</span> <small class="text-muted font-weight-normal">(wajib diisi untuk approval GM)</small></label>
                                <input type="text" name="reopen_reason" id="planReopenReason" class="form-control form-control-sm border-warning" placeholder="Contoh: Anggaran RS sudah disetujui kembali / PIC meminta penawaran ulang">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <?php if ($is_manager):
                            $currUid = (int)sessPenggunaId();
                            $currInMkt = false;
                            foreach ($marketing_users as $muCheck) {
                                if ((int)$muCheck['pengguna_id'] === $currUid) {
                                    $currInMkt = true;
                                    break;
                                }
                            }
                        ?>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Nama Marketing <span class="text-danger">*</span></label>
                                <select name="marketing_id" id="planMarketing" class="form-control">
                                    <?php if (!$currInMkt && $currUid > 0): ?>
                                        <option value="<?= $currUid ?>" selected><?= htmlspecialchars((function_exists('sessNama') && sessNama() ? sessNama() : 'Akun Saya')) ?> (Akun Saya)</option>
                                    <?php endif; ?>
                                    <?php foreach ($marketing_users as $mu): ?>
                                        <option value="<?= (int)$mu['pengguna_id'] ?>" <?= (int)$mu['pengguna_id'] === $currUid ? 'selected' : '' ?>><?= htmlspecialchars($mu['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="<?= $is_manager ? 'col-md-5' : 'col-md-7' ?>">
                            <div class="form-group">
                                <label class="font-weight-bold">Nama Customer (Database Customer) <span class="text-danger">*</span></label>
                                <select name="prospect_id" id="planProspect" class="form-control select2-prospect-ajax" required>
                                    <option value="">-- Ketik nama RS / Klinik / Customer --</option>
                                </select>
                            </div>
                        </div>
                        <div class="<?= $is_manager ? 'col-md-3' : 'col-md-5' ?>">
                            <div class="form-group">
                                <label class="font-weight-bold">ID Customer &amp; Wilayah (Provinsi)</label>
                                <div class="form-control bg-light d-flex align-items-center justify-content-between" style="height:auto;min-height:38px;">
                                    <span id="planCustCode" class="small font-weight-bold text-primary">-</span>
                                    <span id="planCustProv" class="badge badge-info">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">PIC Customer <small class="text-muted">(otomatis dari database)</small></label>
                                <select name="pic_id" id="planPic" class="form-control">
                                    <option value="">-- Pilih Customer dulu --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Rencana Aktivitas <span class="text-danger">*</span></label>
                                <select name="activity_type" id="planActivityType" class="form-control" required>
                                    <?php foreach ($activity_types as $at): ?>
                                        <option value="<?= htmlspecialchars($at) ?>"><?= htmlspecialchars($at) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Tanggal Rencana <span class="text-danger">*</span></label>
                                <input type="date" name="planned_date" id="planDate" class="form-control" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="font-weight-bold">Jam</label>
                                <input type="time" name="planned_time" id="planTime" class="form-control">
                            </div>
                        </div>
                    </div>

                    <!-- MULTI-PRODUCT OPPORTUNITY & STATUS FUNNEL SAAT INI -->
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                            <div>
                                <label class="font-weight-bold mb-0"><i class="fas fa-boxes text-primary mr-1"></i> Product Opportunity &amp; Status Funnel Saat Ini (Per Produk)</label>
                                <div class="small text-muted">Bisa pilih lebih dari 1 produk. Jika customer ini sudah punya produk aktif milik marketing lain, produk yang sama tidak boleh dipilih.</div>
                            </div>
                            <div class="d-flex align-items-center" style="gap: 10px;">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="chkSearchingNeed" name="is_searching_need" value="1">
                                    <label class="custom-control-label font-weight-bold text-primary small" for="chkSearchingNeed">BARU MENCARI KEBUTUHAN</label>
                                </div>
                                <button type="button" class="btn btn-xs btn-primary" id="btnAddPlanProduct"><i class="fas fa-plus mr-1"></i> Tambah Produk</button>
                            </div>
                        </div>

                        <div id="planExistingOppsHint" class="alert alert-info py-1 px-2 small d-none mb-2"></div>

                        <div id="planProductsWrap">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered bg-white mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 42%;">Produk Opportunity (Office Inventory)</th>
                                            <th style="width: 28%;">Nama Produk (Manual / Auto)</th>
                                            <th style="width: 22%;">Status Funnel Saat Ini</th>
                                            <th style="width: 8%;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="planItemsBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold">Tujuan <span class="text-danger">*</span></label>
                                <textarea name="objective" id="planObjective" rows="2" class="form-control" required placeholder="Ketik tujuan aktivitas mingguan..."></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold">Expected Output</label>
                                <textarea name="expected_output" id="planExpectedOutput" rows="2" class="form-control" placeholder="Hasil yang diharapkan (misal: penawaran, jadwal demo, konfirmasi spesifikasi)"></textarea>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="submit_now" id="planSubmitNow" value="0">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-outline-primary" onclick="$('#planSubmitNow').val('0')">Simpan Draft</button>
                    <button type="submit" class="btn btn-primary" onclick="$('#planSubmitNow').val('1')"><i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Submit ke GM</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT TANGGAL / PIC PASCA-APPROVAL -->
<div class="modal fade" id="modalEditApproved" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formEditApproved">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">Ubah Tanggal / PIC (<span id="eaCode"></span>)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="eaId">
                    <div class="form-group">
                        <label class="font-weight-bold">Tanggal Rencana Baru <span class="text-danger">*</span></label>
                        <input type="date" name="planned_date" id="eaDate" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">PIC Baru <span class="text-danger">*</span></label>
                        <select name="pic_id" id="eaPic" class="form-control" required></select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Alasan Perubahan</label>
                        <textarea name="reason" rows="2" class="form-control" placeholder="Misal: Penyesuaian jadwal PIC RS"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL AUDIT LOG -->
<div class="modal fade" id="modalPlanHistory" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Riwayat Plan &mdash; <span id="histPlanCode"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="histPlanBody">Memuat...</div>
        </div>
    </div>
</div>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const escHtml = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    const products = <?= json_encode(array_map(function ($p) use ($stock_map) {
        $bid = (int)$p['id_barang'];
        return [
            'id_barang'   => $bid,
            'nama_barang' => (string)$p['nama_barang'],
            'nama_satuan' => (string)($p['nama_satuan'] ?: 'unit'),
            'stock'       => (float)($stock_map['items'][$bid]['available_stock'] ?? 0),
        ];
    }, $products), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const prevPlans   = <?= json_encode($prevPlans, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const reschedActs = <?= json_encode($reschedActs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const holdOpps    = <?= json_encode($holdOpps, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    let currentProspectOpps = [];

    function buildProductSelectOptions(selectedBarangId) {
        let h = '<option value="">-- Pilih Produk Inventory / Manual --</option>';
        products.forEach(p => {
            const sel = (selectedBarangId && parseInt(selectedBarangId) === p.id_barang) ? 'selected' : '';
            h += `<option value="${p.id_barang}" data-nama="${escHtml(p.nama_barang)}" ${sel}>${escHtml(p.nama_barang)} [Stok: ${p.stock} ${escHtml(p.nama_satuan)}]</option>`;
        });
        return h;
    }

    function addPlanItemRow(item) {
        const it = item || {};
        const st = String(it.current_funnel_status || it.funnel_status || '-').toUpperCase();
        const tr = $(`<tr>
            <td>
                <input type="hidden" name="item_opportunity_id[]" value="${it.opportunity_id ? parseInt(it.opportunity_id) : ''}">
                <input type="hidden" name="item_opp_value[]" value="${Number(it.opportunity_value || 0)}">
                <select name="item_id_barang[]" class="form-control form-control-sm plan-item-barang">${buildProductSelectOptions(it.id_barang)}</select>
            </td>
            <td><input type="text" name="item_nama_produk[]" class="form-control form-control-sm plan-item-nama" value="${escHtml(it.nama_produk || '')}" placeholder="Nama produk"></td>
            <td>
                <select name="item_funnel_status[]" class="form-control form-control-sm">
                    <option value="-" ${st === '-' ? 'selected' : ''}>- (Baru)</option>
                    <option value="COOL" ${st === 'COOL' ? 'selected' : ''}>COOL</option>
                    <option value="WARM" ${st === 'WARM' ? 'selected' : ''}>WARM</option>
                    <option value="HOT" ${st === 'HOT' ? 'selected' : ''}>HOT</option>
                    <option value="HOLD" ${st === 'HOLD' ? 'selected' : ''}>HOLD</option>
                </select>
            </td>
            <td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger btn-del-plan-row">&times;</button></td>
        </tr>`);
        $('#planItemsBody').append(tr);
        if ($.fn.select2) {
            tr.find('.plan-item-barang').select2({ dropdownParent: $('#modalPlan'), width: '100%' });
        }
    }

    $(document).on('change', '.plan-item-barang', function() {
        const $tr = $(this).closest('tr');
        const bid = parseInt($(this).val() || 0);
        const nama = $(this).find(':selected').data('nama') || '';
        if (nama) $tr.find('.plan-item-nama').val(nama);
        // Auto-detect current funnel status from customer's existing opportunities
        const match = currentProspectOpps.find(o => (bid > 0 && parseInt(o.id_barang || 0) === bid) || (nama && String(o.nama_produk || '').toLowerCase() === nama.toLowerCase()));
        if (match) {
            if (!match.is_mine) {
                Swal.fire('Perhatian Produk Bentrok', `Produk "${match.nama_produk}" di customer ini sedang digarap oleh ${match.owner_nama} (${match.funnel_status}). Silakan pilih produk lain atau minta GM melakukan Transfer Funnel.`, 'warning');
                $(this).val('').trigger('change.select2');
                $tr.find('.plan-item-nama').val('');
                return;
            }
            if (String(match.funnel_status || '').toUpperCase() === 'HOLD' && $('#planIsReopenHold').val() !== '1') {
                Swal.fire('Funnel Berstatus HOLD', `Produk "${match.nama_produk}" pada customer ini sedang berstatus HOLD. Pilih Sumber Perencanaan "Reopen Funnel HOLD" (isi alasan & ajukan approval GM) untuk membukanya kembali.`, 'info');
                $(this).val('').trigger('change.select2');
                $tr.find('.plan-item-nama').val('');
                return;
            }
            $tr.find('[name="item_opportunity_id[]"]').val(match.id);
            $tr.find('[name="item_opp_value[]"]').val(match.opportunity_value || 0);
            $tr.find('[name="item_funnel_status[]"]').val(match.funnel_status);
        }
    });

    $(document).on('click', '.btn-del-plan-row', function() {
        $(this).closest('tr').remove();
    });

    $('#btnAddPlanProduct').on('click', function() {
        $('#chkSearchingNeed').prop('checked', false).trigger('change');
        addPlanItemRow({});
    });

    $('#chkSearchingNeed').on('change', function() {
        const checked = $(this).is(':checked');
        $('#planProductsWrap').toggleClass('d-none', checked);
    });

    function loadProspectContext(prospectId, selectedPic, autoPopulateIfEmpty) {
        if (!prospectId) return;
        const $opt = $('#planProspect option:selected');
        $('#planCustCode').text($opt.data('code') || '-');
        $('#planCustProv').text($opt.data('prov') || '-');
        $('#planPic').html('<option value="">Memuat PIC...</option>');
        $('#planExistingOppsHint').addClass('d-none').html('');

        const mktId = $('#planMarketing').length ? ($('#planMarketing').val() || '') : '';
        const ctxUrl = '<?= base_url('marketing_plan/get_prospect_activity_context/') ?>' + prospectId + (mktId ? ('?marketing_id=' + encodeURIComponent(mktId)) : '');
        $.getJSON(ctxUrl, function(res) {
            const data = (res && res.data) ? res.data : {};
            if (data.prospect) {
                $('#planCustCode').text(data.prospect.kodecaloncustomer || '-');
                $('#planCustProv').text(data.prospect.nama_provinsi || '-');
            }
            let picHtml = '<option value="">-- Pilih PIC (Otomatis) --</option>';
            (data.pics || []).forEach((p, idx) => {
                const sel = (selectedPic && parseInt(selectedPic) === parseInt(p.id)) || (!selectedPic && idx === 0) ? 'selected' : '';
                picHtml += `<option value="${parseInt(p.id)}" ${sel}>${escHtml(p.namapic)} (${escHtml(p.jabatanpic || '-')})</option>`;
            });
            $('#planPic').html(picHtml);

            currentProspectOpps = data.opportunities || [];
            if (currentProspectOpps.length) {
                const pills = currentProspectOpps.map(o => {
                    const ownerTag = o.is_mine ? '' : ` <span class="text-danger">[Milik ${escHtml(o.owner_nama)}]</span>`;
                    return `<span class="badge badge-white border mr-1 mb-1">${escHtml(o.nama_produk)} <strong>(${escHtml(o.funnel_status)})</strong>${ownerTag}</span>`;
                }).join('');
                $('#planExistingOppsHint').removeClass('d-none').html('<strong>Opportunity eksisting customer ini:</strong> ' + pills);
                if (autoPopulateIfEmpty && $('#planItemsBody tr').length === 0 && !$('#chkSearchingNeed').is(':checked')) {
                    const myOpps = currentProspectOpps.filter(o => o.is_mine && ['COOL', 'WARM', 'HOT'].includes(String(o.funnel_status || '').toUpperCase()));
                    if (myOpps.length) {
                        myOpps.forEach(o => addPlanItemRow({
                            opportunity_id: o.id,
                            id_barang: o.id_barang,
                            nama_produk: o.nama_produk,
                            current_funnel_status: o.funnel_status,
                            opportunity_value: o.opportunity_value
                        }));
                    }
                }
            }
        });
    }

    $('#planProspect').on('change', function() {
        const pid = $(this).val();
        if (pid) loadProspectContext(pid, null, true);
    });

    $('#planMarketing').on('change', function() {
        const pid = $('#planProspect').val();
        if (pid) loadProspectContext(pid, $('#planPic').val(), false);
    });

    function initProspectSelect2() {
        if (!$.fn.select2) return;
        const $sel = $('#planProspect');
        if ($sel.hasClass('select2-hidden-accessible')) return;
        $sel.select2({
            dropdownParent: $('#modalPlan'),
            width: '100%',
            placeholder: '-- Ketik nama RS / Klinik / Customer --',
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

    function setPlanProspect(id, nama, prov, code) {
        const $sel = $('#planProspect');
        if (!id) {
            $sel.val(null).trigger('change.select2');
            return;
        }
        const label = (nama || ('Customer #' + id)) + (prov ? (' (' + prov + ')') : '');
        $sel.find('option[value="' + id + '"]').remove();
        const opt = new Option(label, id, true, true);
        $(opt).attr('data-code', code || '-').attr('data-prov', prov || '-');
        $sel.append(opt).trigger('change.select2');
    }

    function setPlanMarketingValue(mktId, mktName) {
        const $sel = $('#planMarketing');
        if (!$sel.length || !mktId) return;
        const valStr = String(mktId);
        if (!$sel.find('option[value="' + valStr + '"]').length) {
            $sel.append(new Option(mktName || ('User #' + valStr), valStr, false, false));
        }
        $sel.val(valStr);
    }

    function initSourcePickerSelect2(placeholderText) {
        if (!$.fn.select2) return;
        const $sp = $('#planSourcePicker');
        if ($sp.hasClass('select2-hidden-accessible')) {
            $sp.select2('destroy');
        }
        $sp.select2({
            dropdownParent: $('#modalPlan'),
            width: '100%',
            placeholder: placeholderText || '-- Ketik nama RS / Prospek / Produk untuk mencari --',
            allowClear: true
        });
    }

    function openNewPlanModal(defaultSourceMode) {
        $('#formPlan')[0].reset();
        $('#planId, #planSourcePlanId, #planSourceActId, #planReopenOppId, #planReopenReason').val('');
        $('#planIsReopenHold').val('0');
        $('#planReopenTarget').val('WARM');
        $('#planReopenHoldWrap').addClass('d-none');
        $('#planReopenReason').prop('required', false);
        $('#planCustCode, #planCustProv').text('-');
        $('#planPic').html('<option value="">-- Pilih Customer dulu --</option>');
        $('#planItemsBody').empty();
        $('#planExistingOppsHint').addClass('d-none');
        $('#chkSearchingNeed').prop('checked', false).trigger('change');
        $('#modalPlanTitle').html('<i class="fas fa-calendar-plus mr-1"></i> Input Rencana Aktivitas Mingguan');
        if ($('#planMarketing').length) {
            $('#planMarketing').val('<?= (int)sessPenggunaId() ?>');
        }
        $('#modalPlan').modal('show');
        initProspectSelect2();
        setPlanProspect(null);
        $('#planSourceMode').val(defaultSourceMode || 'new').trigger('change');
    }

    $('#btnNewPlan').on('click', () => openNewPlanModal('new'));
    $('#btnOpenCarryover').on('click', () => openNewPlanModal('reschedule'));

    $('#planSourceMode').on('change', function() {
        const mode = $(this).val();
        const $sp = $('#planSourcePicker');
        if ($sp.hasClass('select2-hidden-accessible')) {
            $sp.select2('destroy');
        }
        const isReopenMode = (mode === 'reopen_hold');
        $('#planIsReopenHold').val(isReopenMode ? '1' : '0');
        $('#planReopenHoldWrap').toggleClass('d-none', !isReopenMode);
        $('#planReopenReason').prop('required', isReopenMode);
        if (!isReopenMode) {
            $('#planReopenOppId').val('');
            $('#planReopenReason').val('');
        }
        if (mode === 'new') {
            $sp.empty();
            $('#planSourcePickerWrap').addClass('d-none');
            return;
        }
        $('#planSourcePickerWrap').removeClass('d-none');
        let h = '<option value=""></option>';
        let ph = '-- Ketik nama RS / Prospek / Produk untuk mencari --';
        if (mode === 'reschedule') {
            $('#planSourcePickerLabel').text('Pilih / Cari dari Aktivitas Reschedule');
            ph = '-- Ketik nama prospek / RS / produk reschedule --';
            reschedActs.forEach(r => {
                const mktTag = r.marketing_nama ? ` [${r.marketing_nama}]` : '';
                h += `<option value="${r.id}">${escHtml(r.reschedule_date || r.actual_date)} | ${escHtml(r.prospect_nama)} (${escHtml(r.nama_provinsi || '-')})${escHtml(mktTag)} — ${escHtml(r.produk_topik || '-')}</option>`;
            });
        } else if (mode === 'reopen_hold') {
            $('#planSourcePickerLabel').text('Pilih / Cari Funnel HOLD yang Akan Di-Reopen');
            ph = '-- Ketik nama RS / prospek / produk HOLD --';
            holdOpps.forEach(o => {
                const mktTag = o.owner_nama ? ` [${o.owner_nama}]` : '';
                const valTag = Number(o.opportunity_value || 0) > 0 ? (' • Rp ' + Math.round(Number(o.opportunity_value)).toLocaleString('id-ID')) : '';
                h += `<option value="${o.id}">${escHtml(o.opportunity_code)} | ${escHtml(o.prospect_nama)} (${escHtml(o.nama_provinsi || '-')})${escHtml(mktTag)} — ${escHtml(o.nama_produk || o.title)} [HOLD${valTag}]</option>`;
            });
        } else {
            $('#planSourcePickerLabel').text('Pilih / Cari dari Weekly Plan Minggu Sebelumnya');
            ph = '-- Ketik nama prospek / RS / produk weekly plan --';
            prevPlans.forEach(p => {
                const mktTag = p.marketing_nama ? ` [${p.marketing_nama}]` : '';
                h += `<option value="${p.id}">${escHtml(p.planned_date)} | ${escHtml(p.prospect_nama)} (${escHtml(p.nama_provinsi || '-')})${escHtml(mktTag)} — ${escHtml(p.produk_topik || '-')}</option>`;
            });
        }
        $sp.html(h);
        initSourcePickerSelect2(ph);
    });

    function populateFromPlanObj(pl, isEdit) {
        $('#planItemsBody').empty();
        if (isEdit) {
            $('#planId').val(pl.id || '');
            $('#modalPlanTitle').html('<i class="fas fa-edit mr-1"></i> Edit Weekly Plan ' + escHtml(pl.plan_code || ''));
            if (pl.marketing_id) {
                setPlanMarketingValue(pl.marketing_id, pl.marketing_nama);
            }
            if (parseInt(pl.is_reopen_hold || 0) === 1) {
                $('#planIsReopenHold').val('1');
                $('#planReopenOppId').val(pl.opportunity_id || '');
                $('#planReopenTarget').val(pl.reopen_target_status || 'WARM');
                $('#planReopenReason').val(pl.reopen_reason || '').prop('required', true);
                $('#planReopenHoldWrap').removeClass('d-none');
            }
        } else {
            $('#planId').val('');
            $('#planSourcePlanId').val(pl.id || '');
            $('#modalPlanTitle').html('<i class="fas fa-redo mr-1"></i> Lanjutkan Follow-up dari ' + escHtml(pl.plan_code || ''));
        }
        setPlanProspect(pl.prospect_id, pl.prospect_nama, pl.nama_provinsi, pl.prospect_code);
        $('#planDate').val(isEdit ? (pl.planned_date || '') : '<?= date('Y-m-d', strtotime('+7 days')) ?>');
        $('#planActivityType').val(pl.activity_type || 'FU BY PHONE');
        $('#planObjective').val(pl.objective || '');
        $('#planExpectedOutput').val(pl.expected_output || '');

        const isSearch = parseInt(pl.is_searching_need || 0) === 1 || String(pl.produk_topik || '').toUpperCase() === 'BARU MENCARI KEBUTUHAN';
        $('#chkSearchingNeed').prop('checked', isSearch).trigger('change');
        if (!isSearch && pl.items && pl.items.length) {
            pl.items.forEach(it => addPlanItemRow(it));
        }
        if (pl.prospect_id) {
            loadProspectContext(pl.prospect_id, pl.pic_id, false);
        }
    }

    $('#planSourcePicker').on('change', function() {
        const id = parseInt($(this).val() || 0);
        if (!id) return;
        const mode = $('#planSourceMode').val();
        if (mode === 'reschedule') {
            const r = reschedActs.find(x => parseInt(x.id) === id);
            if (!r) return;
            $('#planSourceActId').val(r.id);
            $('#planSourcePlanId').val(r.plan_id || '');
            setPlanProspect(r.prospect_id, r.prospect_nama, r.nama_provinsi, r.prospect_code);
            $('#planDate').val(r.reschedule_date || '<?= date('Y-m-d', strtotime('+1 day')) ?>');
            $('#planActivityType').val(r.activity_type || 'FU BY PHONE');
            $('#planObjective').val(r.next_action ? ('Follow-up reschedule: ' + r.next_action) : 'Follow-up aktivitas reschedule');
            $('#planItemsBody').empty();
            $('#chkSearchingNeed').prop('checked', false).trigger('change');
            (r.items || []).forEach(it => addPlanItemRow({
                opportunity_id: it.opportunity_id,
                id_barang: it.id_barang,
                nama_produk: it.nama_produk,
                current_funnel_status: it.funnel_status,
                opportunity_value: it.opportunity_value
            }));
            loadProspectContext(r.prospect_id, r.actual_pic_id, false);
        } else if (mode === 'reopen_hold') {
            const o = holdOpps.find(x => parseInt(x.id) === id);
            if (!o) return;
            $('#planIsReopenHold').val('1');
            $('#planReopenOppId').val(o.id);
            $('#modalPlanTitle').html('<i class="fas fa-unlock mr-1"></i> Pengajuan Reopen Funnel HOLD — ' + escHtml(o.opportunity_code || ''));
            if (o.marketing_owner_id && $('#planMarketing').length) {
                setPlanMarketingValue(o.marketing_owner_id, o.owner_nama);
            }
            setPlanProspect(o.prospect_id, o.prospect_nama, o.nama_provinsi, o.prospect_code);
            $('#planDate').val('<?= date('Y-m-d', strtotime('+1 day')) ?>');
            $('#planObjective').val('Reopen Funnel HOLD: ' + (o.nama_produk || o.title || ''));
            $('#planItemsBody').empty();
            $('#chkSearchingNeed').prop('checked', false).trigger('change');
            addPlanItemRow({
                opportunity_id: o.id,
                id_barang: o.id_barang,
                nama_produk: o.nama_produk || o.title,
                current_funnel_status: 'HOLD',
                opportunity_value: o.opportunity_value || 0
            });
            loadProspectContext(o.prospect_id, o.pic_id, false);
            $('#planReopenReason').focus();
        } else {
            const p = prevPlans.find(x => parseInt(x.id) === id);
            if (p) populateFromPlanObj(p, false);
        }
    });

    $(document).on('click', '.btn-edit-plan', function() {
        const pl = $(this).data('plan');
        openNewPlanModal('new');
        populateFromPlanObj(pl, true);
    });

    $(document).on('click', '.btn-clone-plan', function() {
        const pl = $(this).data('plan');
        openNewPlanModal('new');
        populateFromPlanObj(pl, false);
    });

    $('#formPlan').on('submit', function(e) {
        e.preventDefault();
        const planDateVal = ($('#planDate').val() || '').trim();
        $.post('<?= base_url('marketing_plan/save_plan') ?>', $(this).serialize(), function(res) {
            if (res && res.status === 'success') {
                Swal.fire('Berhasil', res.message, 'success').then(() => {
                    if (/^\d{4}-\d{2}-\d{2}$/.test(planDateVal)) {
                        const parts = planDateVal.split('-');
                        window.location.href = '<?= base_url('marketing_plan') ?>?tahun=' + parseInt(parts[0], 10) + '&bulan=' + parseInt(parts[1], 10);
                    } else {
                        location.reload();
                    }
                });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan Weekly Plan.', 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-submit-plan', function() {
        const id = $(this).data('id');
        Swal.fire({ title: 'Submit Weekly Plan ke GM?', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, Submit' }).then(r => {
            if (!r.isConfirmed && !r.value) return;
            $.post('<?= base_url('marketing_plan/submit_plan') ?>', { id: id }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });

    $(document).on('click', '.btn-decide-plan', function() {
        const id = $(this).data('id'), code = $(this).data('code'), decision = $(this).data('decision');
        Swal.fire({
            title: `${decision} Weekly Plan ${code}?`,
            input: 'textarea',
            inputPlaceholder: 'Catatan GM (masuk ke notifikasi marketing)',
            showCancelButton: true,
            confirmButtonText: `Ya, ${decision}`
        }).then(r => {
            if (!r.isConfirmed && r.dismiss) return;
            $.post('<?= base_url('marketing_plan/approve_plan') ?>', { id: id, decision: decision, notes: r.value || '' }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });

    $(document).on('click', '.btn-delete-plan', function() {
        const id = $(this).data('id'), code = $(this).data('code');
        Swal.fire({
            title: `Hapus Weekly Plan ${code}?`,
            text: 'Rencana mingguan yang belum direalisasikan ini akan dihapus.',
            input: 'text',
            inputPlaceholder: 'Alasan hapus (opsional)',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Ya, Hapus'
        }).then(r => {
            if (!r.isConfirmed && r.dismiss) return;
            $.post('<?= base_url('marketing_plan/delete_plan') ?>', { id: id, reason: r.value || '' }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });

    $(document).on('click', '.btn-edit-approved', function() {
        const pid = $(this).data('prospect'), selPic = $(this).data('pic');
        $('#eaId').val($(this).data('id'));
        $('#eaCode').text($(this).data('code'));
        $('#eaDate').val($(this).data('date'));
        $('#eaPic').html('<option value="">Memuat PIC...</option>');
        $.getJSON('<?= base_url('marketing_plan/get_pics_by_prospect/') ?>' + pid, function(res) {
            let h = '<option value="">-- Pilih PIC --</option>';
            (res.data || []).forEach(p => {
                const s = parseInt(p.id) === parseInt(selPic) ? 'selected' : '';
                h += `<option value="${parseInt(p.id)}" ${s}>${escHtml(p.namapic)} (${escHtml(p.jabatanpic || '-')})</option>`;
            });
            $('#eaPic').html(h);
        });
        $('#modalEditApproved').modal('show');
    });

    $('#formEditApproved').on('submit', function(e) {
        e.preventDefault();
        $.post('<?= base_url('marketing_plan/edit_approved_plan') ?>', $(this).serialize(), function(res) {
            Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
        }, 'json');
    });

    $(document).on('click', '.btn-decide-transfer', function() {
        const id = $(this).data('id'), decision = $(this).data('decision');
        Swal.fire({
            title: `${decision} Transfer Funnel?`,
            html: decision === 'Approved' ? '<label class="small">Tanggal Efektif:</label><input type="date" id="swalEffDate" class="swal2-input" value="<?= date('Y-m-d') ?>"><input type="text" id="swalTrNotes" class="swal2-input" placeholder="Catatan GM">' : '<input type="text" id="swalTrNotes" class="swal2-input" placeholder="Alasan penolakan">',
            showCancelButton: true,
            confirmButtonText: decision,
            preConfirm: () => ({ effective_date: $('#swalEffDate').val() || '<?= date('Y-m-d') ?>', notes: $('#swalTrNotes').val() || '' })
        }).then(r => {
            if (!r.isConfirmed && !r.value) return;
            $.post('<?= base_url('marketing_plan/decide_transfer') ?>', { id: id, decision: decision, effective_date: r.value.effective_date, notes: r.value.notes }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });

    $(document).on('click', '.btn-plan-history', function() {
        const id = $(this).data('id');
        $('#histPlanCode').text($(this).data('code'));
        $('#histPlanBody').html('Memuat...');
        $('#modalPlanHistory').modal('show');
        $.getJSON('<?= base_url('marketing_plan/get_plan_history/') ?>' + id, function(res) {
            const rows = res.data || [];
            if (!rows.length) { $('#histPlanBody').html('<p class="text-muted">Belum ada histori.</p>'); return; }
            let h = '<table class="table table-sm table-bordered"><thead><tr><th>Waktu</th><th>User</th><th>Event</th><th>Perubahan</th><th>Catatan</th></tr></thead><tbody>';
            rows.forEach(r => {
                h += `<tr><td class="text-nowrap small">${escHtml(r.changed_at)}</td><td>${escHtml(r.changed_by_name || '-')}</td><td><code>${escHtml(r.event_type)}</code></td><td>${escHtml(r.old_value || '-')} &rarr; <strong>${escHtml(r.new_value || '-')}</strong></td><td class="small">${escHtml(r.reason || '-')}</td></tr>`;
            });
            $('#histPlanBody').html(h + '</tbody></table>');
        });
    });
});
</script>
