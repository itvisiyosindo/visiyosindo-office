<?php
$mkt_hero_icon  = 'fas fa-clipboard-check';
$mkt_hero_badge = 'Daily Activity & Verifikasi';
include __DIR__ . '/_ui_theme.php';

$verifBadges = [
    'Submitted'         => 'badge-warning',
    'Verified'          => 'badge-success',
    'Revision Required' => 'badge-info',
    'Rejected'          => 'badge-danger',
];
$catBadges = [
    'Planned'      => 'badge-primary',
    'Rescheduled'  => 'badge-warning',
    'Replaced'     => 'badge-secondary',
    'Not Realized' => 'badge-danger',
    'Unplanned'    => 'badge-info',
    'Additional'   => 'badge-dark',
];
$funnelBadges = [
    'HOT'         => 'badge-danger',
    'WARM'        => 'badge-warning',
    'COOL'        => 'badge-info',
    'HOLD'        => 'badge-dark',
    'CLOSED-WON'  => 'badge-success',
    'CLOSED-LOST' => 'badge-secondary',
];
$preselectedPlanId = (int)$this->input->get('plan_id');
?>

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
            <?php if ($is_manager || $can_verify): ?>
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
                <label class="small font-weight-bold mb-1">Verifikasi</label>
                <select name="verification_status" class="form-control form-control-sm">
                    <option value="">Semua Verifikasi</option>
                    <?php foreach (array_keys($verifBadges) as $vs): ?>
                        <option value="<?= $vs ?>" <?= $verif_filter === $vs ? 'selected' : '' ?>><?= $vs ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Status Funnel</label>
                <select name="lead_status" class="form-control form-control-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (array_keys($funnelBadges) as $ls): ?>
                        <option value="<?= $ls ?>" <?= ($lead_status_filter ?? '') === $ls ? 'selected' : '' ?>><?= $ls ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex flex-wrap" style="gap: 6px;">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                <button type="button" class="btn btn-sm btn-success" id="btnNewActivity"><i class="fas fa-plus mr-1"></i> Input Daily Activity</button>
            </div>
        </form>
    </div>
</div>

<!-- ANTREAN WEEKLY PLAN APPROVED YANG BELUM DILAPORKAN -->
<?php if (!empty($approved_plans)): ?>
<div class="card mb-3 border-primary">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
        <span class="font-weight-bold text-primary small"><i class="fas fa-calendar-check mr-1"></i> Rencana Mingguan Approved — Siap Update Realisasi Harian (<?= count($approved_plans) ?>)</span>
        <small class="text-muted">Klik tombol "Update Realisasi" untuk menarik otomatis data Weekly Plan</small>
    </div>
    <div class="card-body p-2">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th>Tgl Rencana</th>
                        <th>Marketing</th>
                        <th>Customer &amp; Provinsi</th>
                        <th>Produk Opportunity</th>
                        <th>Aktivitas &amp; Tujuan</th>
                        <th>Catatan GM</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (array_slice($approved_plans, 0, 12) as $ap): ?>
                    <tr>
                        <td class="text-nowrap"><strong><?= htmlspecialchars($ap['planned_date']) ?></strong><br><small><code><?= htmlspecialchars($ap['plan_code']) ?></code></small></td>
                        <td class="small font-weight-bold"><?= htmlspecialchars($ap['marketing_nama'] ?: '-') ?></td>
                        <td class="small"><strong><?= htmlspecialchars($ap['prospect_nama']) ?></strong><br><span class="text-muted"><?= htmlspecialchars($ap['nama_provinsi'] ?: '-') ?></span></td>
                        <td class="small">
                            <?php if (!empty($ap['items'])): foreach ($ap['items'] as $it): ?>
                                <div><?= htmlspecialchars($it['nama_produk']) ?> <span class="badge <?= $funnelBadges[strtoupper($it['current_funnel_status'] ?? '')] ?? 'badge-light border' ?>"><?= htmlspecialchars($it['current_funnel_status'] ?: '-') ?></span></div>
                            <?php endforeach; else: ?>
                                <?= htmlspecialchars($ap['produk_topik']) ?>
                            <?php endif; ?>
                        </td>
                        <td class="small"><span class="badge badge-info"><?= htmlspecialchars($ap['activity_type']) ?></span> <?= htmlspecialchars(strlen((string)$ap['objective']) > 70 ? substr((string)$ap['objective'], 0, 67) . '...' : (string)$ap['objective']) ?></td>
                        <td class="small text-info"><?= htmlspecialchars($ap['approval_notes'] ?: '-') ?></td>
                        <td class="text-right text-nowrap">
                            <button type="button" class="btn btn-xs btn-success btn-realize-plan" data-plan-id="<?= (int)$ap['id'] ?>">
                                <i class="fas fa-edit mr-1"></i> Update Realisasi
                            </button>
                            <?php if ((int)$ap['marketing_id'] === (int)sessPenggunaId() || $is_manager): ?>
                                <button type="button" class="btn btn-xs btn-outline-danger btn-delete-plan ml-1" data-id="<?= (int)$ap['id'] ?>" data-code="<?= htmlspecialchars($ap['plan_code']) ?>" title="Hapus Weekly Plan">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- TABEL DAFTAR DAILY ACTIVITY & VERIFIKASI -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Tanggal &amp; Status Realisasi</th>
                        <th>Marketing &amp; Customer</th>
                        <th>Rencana Mingguan</th>
                        <th>Update Produk Opportunity (Per Produk)</th>
                        <th>Respon Customer, Output &amp; Next Action</th>
                        <th>Kompetitor, Modality &amp; GDrive</th>
                        <th>Verifikasi &amp; Catatan GM</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($activities)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada Daily Activity pada periode ini.</td></tr>
                <?php else: foreach ($activities as $a):
                    $actItems = !empty($a['items']) && is_array($a['items']) ? $a['items'] : [];
                ?>
                    <tr>
                        <td class="text-nowrap">
                            <code><?= htmlspecialchars($a['activity_code']) ?></code><br>
                            <span class="badge <?= $catBadges[$a['execution_category']] ?? 'badge-secondary' ?> mt-1"><?= htmlspecialchars($a['execution_category']) ?></span><br>
                            <small class="font-weight-bold">Aktual: <?= htmlspecialchars($a['actual_date']) ?></small>
                            <?php if (!empty($a['reschedule_date'])): ?>
                                <br><span class="badge badge-warning">Reschedule: <?= htmlspecialchars($a['reschedule_date']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="font-weight-bold"><?= htmlspecialchars($a['activity_owner_nama'] ?: '-') ?></div>
                            <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$a['prospect_id']) ?>" class="font-weight-bold text-primary"><?= htmlspecialchars($a['prospect_nama'] ?: '-') ?></a><br>
                            <small class="text-muted"><?= htmlspecialchars($a['nama_provinsi'] ?: '-') ?></small>
                            <?php if (!empty($a['pic_master_nama']) || !empty($a['actual_pic_name'])): ?>
                                <br><small class="text-muted">PIC: <?= htmlspecialchars($a['pic_master_nama'] ?: $a['actual_pic_name']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="small" style="min-width: 130px;">
                            <span class="badge badge-light border"><?= htmlspecialchars($a['activity_type']) ?></span>
                            <?php if (!empty($a['plan_code'])): ?>
                                <div class="mt-1"><code><?= htmlspecialchars($a['plan_code']) ?></code></div>
                                <div class="text-muted"><?= htmlspecialchars(strlen((string)($a['plan_objective'] ?? '')) > 60 ? substr((string)$a['plan_objective'], 0, 57) . '...' : (string)($a['plan_objective'] ?? '')) ?></div>
                            <?php else: ?>
                                <div class="text-muted mt-1">Unplanned</div>
                            <?php endif; ?>
                        </td>
                        <td style="min-width: 240px;">
                            <?php if (empty($actItems)): ?>
                                <span class="text-muted small"><?= htmlspecialchars($a['produk_topik'] ?: '-') ?></span>
                            <?php else: foreach ($actItems as $it):
                                $st = strtoupper((string)($it['funnel_status'] ?: ''));
                                $prev = strtoupper((string)($it['prev_funnel_status'] ?: ''));
                            ?>
                                <div class="border rounded p-1 px-2 mb-1 bg-light">
                                    <div class="d-flex justify-content-between align-items-center" style="gap:4px;">
                                        <strong class="small"><?= htmlspecialchars($it['nama_produk']) ?></strong>
                                        <span class="badge <?= $funnelBadges[$st] ?? 'badge-secondary' ?>">
                                            <?= ($prev !== '' && $prev !== $st) ? (htmlspecialchars($prev) . ' &rarr; ') : '' ?><?= htmlspecialchars($st ?: '-') ?>
                                        </span>
                                    </div>
                                    <div class="small text-muted">
                                        Qty: <strong><?= number_format((float)$it['qty'], 0) ?> <?= htmlspecialchars($it['uom'] ?: 'unit') ?></strong>
                                        &bull; Nilai: <strong>Rp <?= number_format((float)$it['opportunity_value'], 0, ',', '.') ?></strong>
                                        &bull; Peluang: <strong><?= number_format((float)$it['closing_probability'], 0) ?>%</strong>
                                        <?php if (!empty($it['expected_closing_month'])): ?>
                                            &bull; Exp: <strong><?= htmlspecialchars($it['expected_closing_month']) ?></strong>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($st === 'CLOSED-LOST' && !empty($it['lost_reason_code'])): ?>
                                        <div class="small text-danger mt-1"><i class="fas fa-times-circle mr-1"></i><?= htmlspecialchars($it['lost_reason_code']) ?><?= (!empty($it['lost_description']) && $it['lost_description'] !== $it['lost_reason_code']) ? (': ' . htmlspecialchars($it['lost_description'])) : '' ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; endif; ?>
                        </td>
                        <td class="small" style="min-width: 200px;">
                            <div><?= htmlspecialchars($a['result_summary']) ?></div>
                            <?php if (!empty($a['output_tags'])): ?>
                                <div class="mt-1">
                                    <?php foreach (explode(',', (string)$a['output_tags']) as $ot): ?>
                                        <span class="badge badge-primary mr-1"><?= htmlspecialchars(trim($ot)) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($a['next_action'])): ?>
                                <div class="text-dark mt-1"><strong>Next:</strong> <?= htmlspecialchars($a['next_action']) ?> <?= $a['next_followup_date'] ? ('(' . htmlspecialchars($a['next_followup_date']) . ')') : '' ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="small" style="min-width: 150px;">
                            <?php if (!empty($a['competitor_name'])): ?>
                                <div><i class="fas fa-chess-knight text-warning mr-1"></i><strong><?= htmlspecialchars($a['competitor_name']) ?></strong><?= (float)$a['competitor_value'] > 0 ? ('<br>Rp ' . number_format((float)$a['competitor_value'], 0, ',', '.')) : '' ?></div>
                            <?php endif; ?>
                            <?php if (!empty($a['added_modality_label'])): ?>
                                <div class="text-info mt-1"><i class="fas fa-microscope mr-1"></i><?= htmlspecialchars($a['added_modality_label']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($a['gdrive_link'])): ?>
                                <div class="mt-1"><a href="<?= htmlspecialchars($a['gdrive_link']) ?>" target="_blank" rel="noopener" class="font-weight-bold text-success"><i class="fab fa-google-drive mr-1"></i>Link GDrive</a></div>
                            <?php endif; ?>
                            <?php if (!empty($a['evidence_path'])): ?>
                                <div class="mt-1"><a href="<?= base_url($a['evidence_path']) ?>" target="_blank" class="font-weight-bold"><i class="fas fa-paperclip mr-1"></i>File</a></div>
                            <?php endif; ?>
                        </td>
                        <td style="min-width: 135px;">
                            <span class="badge <?= $verifBadges[$a['verification_status']] ?? 'badge-secondary' ?>"><?= htmlspecialchars($a['verification_status']) ?></span>
                            <?php if (!empty($a['verifier_nama'])): ?>
                                <div class="small text-muted mt-1"><?= htmlspecialchars($a['verifier_nama']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($a['verification_notes'])): ?>
                                <div class="small text-info mt-1"><i class="fas fa-comment mr-1"></i><?= htmlspecialchars($a['verification_notes']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <?php if ($a['verification_status'] !== 'Verified' && ((int)$a['activity_owner_id'] === (int)sessPenggunaId() || $is_manager)): ?>
                                <button type="button" class="btn btn-xs btn-outline-primary btn-edit-act mb-1 d-block" data-act='<?= htmlspecialchars(json_encode($a), ENT_QUOTES, 'UTF-8') ?>'><i class="fas fa-edit"></i> Edit</button>
                            <?php endif; ?>
                            <?php if ($can_verify && $a['verification_status'] !== 'Verified'): ?>
                                <button type="button" class="btn btn-xs btn-success btn-verify-act mb-1 d-block" data-id="<?= (int)$a['id'] ?>" data-code="<?= htmlspecialchars($a['activity_code']) ?>" data-decision="Verified"><i class="fas fa-check"></i> Verifikasi</button>
                                <button type="button" class="btn btn-xs btn-info btn-verify-act mb-1 d-block" data-id="<?= (int)$a['id'] ?>" data-code="<?= htmlspecialchars($a['activity_code']) ?>" data-decision="Revision Required"><i class="fas fa-undo"></i> Revisi</button>
                                <button type="button" class="btn btn-xs btn-danger btn-verify-act mb-1 d-block" data-id="<?= (int)$a['id'] ?>" data-code="<?= htmlspecialchars($a['activity_code']) ?>" data-decision="Rejected"><i class="fas fa-times"></i> Tolak</button>
                            <?php endif; ?>
                            <?php if (($a['verification_status'] !== 'Verified' && (int)$a['activity_owner_id'] === (int)sessPenggunaId()) || $is_manager): ?>
                                <button type="button" class="btn btn-xs btn-outline-danger btn-delete-act d-block" data-id="<?= (int)$a['id'] ?>" data-code="<?= htmlspecialchars($a['activity_code']) ?>"><i class="fas fa-trash"></i> Hapus</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL INPUT / EDIT DAILY ACTIVITY (LENGKAP SESUAI TAB 3 GOOGLE SHEET) -->
<div class="modal fade" id="modalActivity" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form id="formActivity" enctype="multipart/form-data">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="modalActTitle"><i class="fas fa-clipboard-check mr-1"></i> Input Daily Activity Marketing</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="actId">

                    <!-- Baris 1: Plan Approved, Status Realisasi, Tanggal Aktual / Reschedule -->
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label class="font-weight-bold">Weekly Plan Approved <small class="text-muted">(kosongkan jika Unplanned)</small></label>
                                <select name="plan_id" id="actPlan" class="form-control">
                                    <option value="">-- Unplanned (Tanpa Weekly Plan) --</option>
                                    <?php foreach ($approved_plans as $ap): ?>
                                        <option value="<?= (int)$ap['id'] ?>"><?= htmlspecialchars($ap['plan_code'] . ' | ' . $ap['planned_date'] . ' | ' . $ap['prospect_nama'] . ' (' . $ap['activity_type'] . ')') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="font-weight-bold">Status Realisasi <span class="text-danger">*</span></label>
                                <select name="execution_category" id="actCategory" class="form-control">
                                    <option value="Planned">Planned</option>
                                    <option value="Unplanned">Unplanned</option>
                                    <option value="Rescheduled">Rescheduled</option>
                                    <option value="Not Realized">Not Realized</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="font-weight-bold" id="lblActDate">Tanggal Aktual <span class="text-danger">*</span></label>
                                <input type="date" name="actual_date" id="actDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                        <div class="col-md-3 d-none" id="wrapRescheduleDate">
                            <div class="form-group">
                                <label class="font-weight-bold text-warning">Tanggal Reschedule <span class="text-danger">*</span></label>
                                <input type="date" name="reschedule_date" id="actRescheduleDate" class="form-control border-warning">
                            </div>
                        </div>
                    </div>

                    <!-- Baris 2: Customer, Wilayah, PIC, Jenis Aktivitas -->
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label class="font-weight-bold">Nama Customer <span class="text-danger">*</span></label>
                                <select name="prospect_id" id="actProspect" class="form-control select2-act-ajax" required>
                                    <option value="">-- Ketik nama RS / Klinik / Customer --</option>
                                </select>
                                <small class="text-muted">Wilayah: <strong id="actCustProv">-</strong> &bull; ID: <strong id="actCustCode">-</strong></small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">PIC Customer</label>
                                <select name="actual_pic_id" id="actPic" class="form-control">
                                    <option value="">-- Pilih PIC --</option>
                                </select>
                                <input type="text" name="actual_pic_name" id="actPicName" class="form-control form-control-sm mt-1" placeholder="Atau ketik nama PIC ditemui">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Aktivitas <span class="text-danger">*</span></label>
                                <select name="activity_type" id="actType" class="form-control" required>
                                    <?php foreach ($activity_types as $at): ?>
                                        <option value="<?= htmlspecialchars($at) ?>"><?= htmlspecialchars($at) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Hasil Respon Customer -->
                    <div class="form-group">
                        <label class="font-weight-bold">Hasil Respon Customer <span class="text-danger">*</span></label>
                        <textarea name="result_summary" id="actResultSummary" rows="2" class="form-control" required placeholder="Tulis hasil respon customer, pembahasan kebutuhan, kendala, dll..."></textarea>
                    </div>

                    <!-- DATA OPPORTUNITY YANG DILAPORKAN (PER PRODUK!) -->
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                            <div>
                                <label class="font-weight-bold mb-0"><i class="fas fa-boxes text-success mr-1"></i> Data Opportunity yang Dilaporkan (Per Produk)</label>
                                <div class="small text-muted">Pilih semua atau sebagian produk. Update status prospek per produk; jika <strong>LOSE / BATAL</strong> wajib isi alasan! Peluang (%) terisi otomatis dari Master Konfigurasi &amp; dapat diubah.</div>
                            </div>
                            <button type="button" class="btn btn-xs btn-success" id="btnAddActProduct"><i class="fas fa-plus mr-1"></i> Tambah Produk / Ada Kebutuhan</button>
                        </div>
                        <div id="actItemsContainer"></div>
                    </div>

                    <!-- Output (Multi-Select) & Next Action -->
                    <div class="row">
                        <div class="col-md-12 mb-2">
                            <label class="font-weight-bold d-block mb-1">Output Hari Ini <small class="text-muted">(boleh pilih lebih dari 1)</small></label>
                            <div class="d-flex flex-wrap" style="gap: 8px;">
                                <?php foreach ($output_options as $idx => $opt): ?>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input act-output-chk" id="outChk<?= $idx ?>" name="output_tags[]" value="<?= htmlspecialchars($opt) ?>">
                                        <label class="custom-control-label small font-weight-bold" for="outChk<?= $idx ?>"><?= htmlspecialchars($opt) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-2">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label class="font-weight-bold">Next Action</label>
                                <input type="text" name="next_action" id="actNextAction" class="form-control" placeholder="Contoh: Presentasi produk / kirim penawaran final">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Jadwal Follow-up Berikutnya</label>
                                <input type="date" name="next_followup_date" id="actNextFollowup" class="form-control">
                            </div>
                        </div>
                    </div>

                    <!-- Kompetitor & Lampiran GDrive -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Kompetitor <small class="text-muted">(jika ditemukan)</small></label>
                                <input type="text" name="competitor_name" id="actCompName" list="kompetitorDatalist" class="form-control" placeholder="Nama kompetitor / brand">
                                <datalist id="kompetitorDatalist">
                                    <?php foreach (($kompetitor_names ?? []) as $kn): ?>
                                        <option value="<?= htmlspecialchars($kn) ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Nilai Kompetitor (Rp)</label>
                                <input type="text" inputmode="numeric" name="competitor_value" id="actCompVal" class="form-control mkt-rp-input" placeholder="0" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label class="font-weight-bold"><i class="fab fa-google-drive text-success mr-1"></i> Lampiran (Link Google Drive)</label>
                                <input type="url" name="gdrive_link" id="actGdrive" class="form-control" placeholder="https://drive.google.com/...">
                            </div>
                        </div>
                    </div>

                    <!-- Tambah Modality (Terintegrasi ke Master Data Modality Customer!) -->
                    <div class="border rounded p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="font-weight-bold mb-0 text-info"><i class="fas fa-microscope mr-1"></i> Tambah Modality Customer <small class="text-muted font-weight-normal">(otomatis tersimpan ke Master Modality Pelanggan)</small></label>
                            <span class="small text-muted" id="actExistingModInfo"></span>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <select name="mod_kategori" id="actModKat" class="form-control form-control-sm">
                                    <option value="">-- Kategori Modality (opsional) --</option>
                                    <?php foreach (($modality_categories ?? []) as $mc): ?>
                                        <option value="<?= (int)$mc['id'] ?>"><?= htmlspecialchars($mc['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mt-2 mt-md-0">
                                <input type="text" name="mod_merk" id="actModMerk" class="form-control form-control-sm" placeholder="Merk alat (misal: Siemens / Philips)">
                            </div>
                            <div class="col-md-4 mt-2 mt-md-0">
                                <input type="text" name="mod_nama" id="actModNama" class="form-control form-control-sm" placeholder="Nama / Tipe Modality">
                            </div>
                        </div>
                    </div>

                    <?php if ($is_manager): ?>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold">Pelaksana (Activity Owner)</label>
                                <select name="activity_owner_id" id="actOwner" class="form-control form-control-sm">
                                    <?php foreach ($active_users as $u): ?>
                                        <option value="<?= (int)$u['pengguna_id'] ?>" <?= (int)$u['pengguna_id'] === (int)sessPenggunaId() ? 'selected' : '' ?>><?= htmlspecialchars($u['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Kirim Verifikasi GM</button>
                </div>
            </form>
        </div>
    </div>
</div>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const escHtml = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    function fmtRpFromNum(val) {
        if (val === null || val === undefined || val === '') return '';
        const n = Math.round(Number(val) || 0);
        return n > 0 ? n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    }
    function fmtRpLive(raw) {
        const cleaned = String(raw == null ? '' : raw).replace(/,\d{1,2}$/, '').replace(/[^\d]/g, '').replace(/^0+(?=\d)/, '');
        return cleaned ? cleaned.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    }
    $(document).on('input', '.mkt-rp-input', function() {
        const formatted = fmtRpLive($(this).val());
        if ($(this).val() !== formatted) $(this).val(formatted);
    });
    const products = <?= json_encode(array_map(function ($p) use ($stock_map) {
        $bid = (int)$p['id_barang'];
        return [
            'id_barang'   => $bid,
            'nama_barang' => (string)$p['nama_barang'],
            'nama_satuan' => (string)($p['nama_satuan'] ?: 'unit'),
            'stock'       => (float)($stock_map['items'][$bid]['available_stock'] ?? 0),
        ];
    }, $products), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const approvedPlans = <?= json_encode($approved_plans, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const probMaster    = <?= json_encode($prob_master) ?>;
    const lostReasons   = <?= json_encode($lost_reason_options) ?>;

    let currentProspectOpps = [];

    function buildProdOpts(selectedBid) {
        let h = '<option value="">-- Pilih Produk Inventory / Manual --</option>';
        products.forEach(p => {
            const sel = (selectedBid && parseInt(selectedBid) === p.id_barang) ? 'selected' : '';
            h += `<option value="${p.id_barang}" data-nama="${escHtml(p.nama_barang)}" data-uom="${escHtml(p.nama_satuan)}" ${sel}>${escHtml(p.nama_barang)} [Stok: ${p.stock} ${escHtml(p.nama_satuan)}]</option>`;
        });
        return h;
    }

    function buildLostOpts(selectedCode) {
        let h = '<option value="">-- Pilih Alasan LOSE / BATAL (Wajib) --</option>';
        lostReasons.forEach(r => {
            const sel = (selectedCode && selectedCode === r) ? 'selected' : '';
            h += `<option value="${escHtml(r)}" ${sel}>${escHtml(r)}</option>`;
        });
        return h;
    }

    function defaultProbFor(st) {
        const s = String(st || '').toUpperCase();
        if (s === 'CLOSED-WON') return 100;
        if (s === 'CLOSED-LOST' || s === 'HOLD') return 0;
        return Number(probMaster[s] || 0);
    }

    function addActItemCard(item) {
        const it = item || {};
        const st = String(it.funnel_status || it.current_funnel_status || 'COOL').toUpperCase();
        const normSt = ['COOL','WARM','HOT','HOLD','CLOSED-WON','CLOSED-LOST'].includes(st) ? st : 'COOL';
        const probVal = (it.closing_probability !== undefined && it.closing_probability !== '' && it.closing_probability !== null)
            ? Number(it.closing_probability) : defaultProbFor(normSt);
        const isLost = normSt === 'CLOSED-LOST';

        const $card = $(`
        <div class="card mb-2 border act-item-card">
            <div class="card-body p-2">
                <input type="hidden" name="item_opportunity_id[]" value="${it.opportunity_id ? parseInt(it.opportunity_id) : ''}">
                <input type="hidden" name="item_uom[]" class="ai-uom" value="${escHtml(it.uom || 'unit')}">
                <div class="form-row align-items-end">
                    <div class="col-md-4 mb-1">
                        <label class="small font-weight-bold mb-0">Produk Opportunity (Inventory)</label>
                        <select name="item_id_barang[]" class="form-control form-control-sm ai-barang">${buildProdOpts(it.id_barang)}</select>
                    </div>
                    <div class="col-md-3 mb-1">
                        <label class="small font-weight-bold mb-0">Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" name="item_nama_produk[]" class="form-control form-control-sm ai-nama" value="${escHtml(it.nama_produk || '')}" placeholder="Nama produk" required>
                    </div>
                    <div class="col-md-3 mb-1">
                        <label class="small font-weight-bold mb-0">Status Prospek Lanjutan <span class="text-danger">*</span></label>
                        <select name="item_funnel_status[]" class="form-control form-control-sm ai-status font-weight-bold" required>
                            <option value="COOL" ${normSt === 'COOL' ? 'selected' : ''}>COOL</option>
                            <option value="WARM" ${normSt === 'WARM' ? 'selected' : ''}>WARM (Active Pipeline)</option>
                            <option value="HOT" ${normSt === 'HOT' ? 'selected' : ''}>HOT (Active Pipeline)</option>
                            <option value="HOLD" ${normSt === 'HOLD' ? 'selected' : ''}>HOLD</option>
                            <option value="CLOSED-WON" ${normSt === 'CLOSED-WON' ? 'selected' : ''}>CLOSSING DEAL (WON)</option>
                            <option value="CLOSED-LOST" ${normSt === 'CLOSED-LOST' ? 'selected' : ''}>LOSE / BATAL (Wajib Alasan)</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-1 text-right">
                        <button type="button" class="btn btn-xs btn-outline-danger btn-del-act-item"><i class="fas fa-trash"></i> Hapus</button>
                    </div>
                </div>
                <div class="form-row align-items-end mt-1">
                    <div class="col-md-2 mb-1">
                        <label class="small font-weight-bold mb-0">Qty</label>
                        <input type="number" step="0.01" min="0" name="item_qty[]" class="form-control form-control-sm" value="${it.qty !== undefined && it.qty !== '' ? it.qty : 1}">
                    </div>
                    <div class="col-md-4 mb-1">
                        <label class="small font-weight-bold mb-0">Nilai Opportunity (Rp)</label>
                        <input type="text" inputmode="numeric" name="item_opp_value[]" class="form-control form-control-sm mkt-rp-input" value="${escHtml(fmtRpFromNum(it.opportunity_value))}" placeholder="Contoh: 500.000.000" autocomplete="off">
                    </div>
                    <div class="col-md-3 mb-1">
                        <label class="small font-weight-bold mb-0">Peluang Keberhasilan (%)</label>
                        <input type="number" step="1" min="0" max="100" name="item_probability[]" class="form-control form-control-sm ai-prob" value="${probVal}">
                    </div>
                    <div class="col-md-3 mb-1">
                        <label class="small font-weight-bold mb-0">Exp. Closing (Bulan/Tahun)</label>
                        <input type="month" name="item_exp_closing[]" class="form-control form-control-sm" value="${escHtml(it.expected_closing_month || '<?= date('Y-m') ?>')}">
                    </div>
                </div>
                <div class="form-row mt-2 pt-2 border-top ai-lost-wrap ${isLost ? '' : 'd-none'}">
                    <div class="col-md-5 mb-1">
                        <label class="small font-weight-bold text-danger mb-0">Alasan LOSE / BATAL <span class="text-danger">*</span></label>
                        <select name="item_lost_reason[]" class="form-control form-control-sm border-danger ai-lost-code">${buildLostOpts(it.lost_reason_code || '')}</select>
                    </div>
                    <div class="col-md-7 mb-1">
                        <label class="small font-weight-bold text-danger mb-0">Detail / Keterangan Alasan LOSE</label>
                        <input type="text" name="item_lost_desc[]" class="form-control form-control-sm border-danger" value="${escHtml(it.lost_description || '')}" placeholder="Keterangan tambahan (wajib jika pilih LAINNYA)">
                    </div>
                </div>
            </div>
        </div>`);

        $('#actItemsContainer').append($card);
        if ($.fn.select2) {
            $card.find('.ai-barang').select2({ dropdownParent: $('#modalActivity'), width: '100%' });
        }
    }

    $(document).on('change', '.ai-barang', function() {
        const $c = $(this).closest('.act-item-card');
        const bid = parseInt($(this).val() || 0);
        const $opt = $(this).find(':selected');
        const nama = $opt.data('nama') || '';
        const uom  = $opt.data('uom') || 'unit';
        if (nama) $c.find('.ai-nama').val(nama);
        $c.find('.ai-uom').val(uom);

        const match = currentProspectOpps.find(o => (bid > 0 && parseInt(o.id_barang || 0) === bid) || (nama && String(o.nama_produk || '').toLowerCase() === nama.toLowerCase()));
        if (match) {
            if (!match.is_mine) {
                Swal.fire('Produk Milik Marketing Lain', `Produk "${match.nama_produk}" di customer ini sedang digarap oleh ${match.owner_nama} (${match.funnel_status}).`, 'warning');
                $(this).val('').trigger('change.select2');
                $c.find('.ai-nama').val('');
                return;
            }
            $c.find('[name="item_opportunity_id[]"]').val(match.id);
            if (Number(match.opportunity_value || 0) > 0) $c.find('[name="item_opp_value[]"]').val(fmtRpFromNum(match.opportunity_value));
            if (match.expected_closing_month) $c.find('[name="item_exp_closing[]"]').val(match.expected_closing_month);
        }
    });

    $(document).on('change', '.ai-status', function() {
        const $c = $(this).closest('.act-item-card');
        const st = $(this).val();
        $c.find('.ai-prob').val(defaultProbFor(st));
        $c.find('.ai-lost-wrap').toggleClass('d-none', st !== 'CLOSED-LOST');
    });

    $(document).on('click', '.btn-del-act-item', function() {
        $(this).closest('.act-item-card').remove();
    });

    $('#btnAddActProduct').on('click', () => addActItemCard({}));

    $('#actCategory').on('change', function() {
        const isResched = $(this).val() === 'Rescheduled';
        $('#wrapRescheduleDate').toggleClass('d-none', !isResched);
        $('#actRescheduleDate').prop('required', isResched);
    });

    function loadActProspectContext(prospectId, selectedPic, autoPopulateItems) {
        if (!prospectId) return;
        const $opt = $('#actProspect option:selected');
        $('#actCustCode').text($opt.data('code') || '-');
        $('#actCustProv').text($opt.data('prov') || '-');
        $('#actPic').html('<option value="">Memuat PIC...</option>');
        $('#actExistingModInfo').text('');

        const ownerId = $('#actOwner').length ? ($('#actOwner').val() || '') : '';
        const ctxUrl = '<?= base_url('marketing_plan/get_prospect_activity_context/') ?>' + prospectId + (ownerId ? ('?marketing_id=' + encodeURIComponent(ownerId)) : '');
        $.getJSON(ctxUrl, function(res) {
            const d = (res && res.data) ? res.data : {};
            if (d.prospect) {
                $('#actCustCode').text(d.prospect.kodecaloncustomer || '-');
                $('#actCustProv').text(d.prospect.nama_provinsi || '-');
            }
            let ph = '<option value="">-- Pilih PIC --</option>';
            (d.pics || []).forEach((p, i) => {
                const sel = (selectedPic && parseInt(selectedPic) === parseInt(p.id)) || (!selectedPic && i === 0) ? 'selected' : '';
                ph += `<option value="${parseInt(p.id)}" ${sel}>${escHtml(p.namapic)} (${escHtml(p.jabatanpic || '-')})</option>`;
            });
            $('#actPic').html(ph);

            currentProspectOpps = d.opportunities || [];
            if ((d.modalities || []).length) {
                $('#actExistingModInfo').text(`${d.modalities.length} modality tercatat di Master Customer`);
            }
            if (autoPopulateItems && $('#actItemsContainer .act-item-card').length === 0) {
                const mine = currentProspectOpps.filter(o => o.is_mine && ['COOL', 'WARM', 'HOT'].includes(String(o.funnel_status || '').toUpperCase()));
                if (mine.length) {
                    mine.forEach(o => addActItemCard({
                        opportunity_id: o.id,
                        id_barang: o.id_barang,
                        nama_produk: o.nama_produk,
                        uom: o.uom,
                        qty: o.qty,
                        funnel_status: o.funnel_status,
                        opportunity_value: o.opportunity_value,
                        closing_probability: o.closing_probability,
                        expected_closing_month: o.expected_closing_month
                    }));
                } else {
                    addActItemCard({});
                }
            } else if (currentProspectOpps.length) {
                // Backfill nilai opportunity & ID eksisting ke kartu yang berasal dari Weekly Plan
                $('#actItemsContainer .act-item-card').each(function() {
                    const $c = $(this);
                    const bid = parseInt($c.find('.ai-barang').val() || 0);
                    const nama = ($c.find('.ai-nama').val() || '').trim().toLowerCase();
                    const match = currentProspectOpps.find(o => o.is_mine && ((bid > 0 && parseInt(o.id_barang || 0) === bid) || (nama && String(o.nama_produk || '').toLowerCase() === nama)));
                    if (match) {
                        if (!$c.find('[name="item_opportunity_id[]"]').val()) {
                            $c.find('[name="item_opportunity_id[]"]').val(match.id);
                        }
                        const $valInp = $c.find('[name="item_opp_value[]"]');
                        if (!$valInp.val().trim() && Number(match.opportunity_value || 0) > 0) {
                            $valInp.val(fmtRpFromNum(match.opportunity_value));
                        }
                        if (match.expected_closing_month && !$c.find('[name="item_exp_closing[]"]').val()) {
                            $c.find('[name="item_exp_closing[]"]').val(match.expected_closing_month);
                        }
                    }
                });
            }
        });
    }

    $('#actProspect').on('change', function() {
        const pid = $(this).val();
        if (pid) loadActProspectContext(pid, null, true);
    });

    function initActProspectSelect2() {
        if (!$.fn.select2) return;
        const $sel = $('#actProspect');
        if ($sel.hasClass('select2-hidden-accessible')) return;
        $sel.select2({
            dropdownParent: $('#modalActivity'),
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

    function setActProspect(id, nama, prov, code) {
        const $sel = $('#actProspect');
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

    function openActivityFromPlan(planId) {
        openNewActModal();
        const pl = approvedPlans.find(x => parseInt(x.id) === parseInt(planId));
        if (!pl) return;
        $('#actPlan').val(pl.id);
        $('#actCategory').val('Planned').trigger('change');
        setActProspect(pl.prospect_id, pl.prospect_nama, pl.nama_provinsi, pl.prospect_code);
        $('#actType').val(pl.activity_type || 'FU BY PHONE');
        $('#actItemsContainer').empty();
        if (pl.items && pl.items.length) {
            pl.items.forEach(it => addActItemCard({
                opportunity_id: it.opportunity_id,
                id_barang: it.id_barang,
                nama_produk: it.nama_produk,
                funnel_status: (it.current_funnel_status && it.current_funnel_status !== '-') ? it.current_funnel_status : 'COOL',
                opportunity_value: it.opportunity_value || 0
            }));
            loadActProspectContext(pl.prospect_id, pl.pic_id, false);
        } else {
            loadActProspectContext(pl.prospect_id, pl.pic_id, true);
        }
    }

    $('#actPlan').on('change', function() {
        const pid = parseInt($(this).val() || 0);
        if (pid > 0) {
            const pl = approvedPlans.find(x => parseInt(x.id) === pid);
            if (pl) {
                $('#actCategory').val('Planned').trigger('change');
                setActProspect(pl.prospect_id, pl.prospect_nama, pl.nama_provinsi, pl.prospect_code);
                $('#actType').val(pl.activity_type || 'FU BY PHONE');
                $('#actItemsContainer').empty();
                if (pl.items && pl.items.length) {
                    pl.items.forEach(it => addActItemCard({
                        opportunity_id: it.opportunity_id,
                        id_barang: it.id_barang,
                        nama_produk: it.nama_produk,
                        funnel_status: (it.current_funnel_status && it.current_funnel_status !== '-') ? it.current_funnel_status : 'COOL',
                        opportunity_value: it.opportunity_value || 0
                    }));
                    loadActProspectContext(pl.prospect_id, pl.pic_id, false);
                } else {
                    loadActProspectContext(pl.prospect_id, pl.pic_id, true);
                }
            }
        } else {
            $('#actCategory').val('Unplanned').trigger('change');
        }
    });

    function openNewActModal() {
        $('#formActivity')[0].reset();
        $('#actId').val('');
        $('#actItemsContainer').empty();
        $('.act-output-chk').prop('checked', false);
        $('#actCategory').val('Unplanned').trigger('change');
        $('#actCustCode, #actCustProv').text('-');
        $('#modalActTitle').html('<i class="fas fa-clipboard-check mr-1"></i> Input Daily Activity Marketing');
        $('#modalActivity').modal('show');
        initActProspectSelect2();
        setActProspect(null);
    }

    $('#btnNewActivity').on('click', () => {
        openNewActModal();
        addActItemCard({});
    });

    $(document).on('click', '.btn-realize-plan', function() {
        openActivityFromPlan($(this).data('plan-id'));
    });

    $(document).on('click', '.btn-edit-act', function() {
        const a = $(this).data('act');
        openNewActModal();
        $('#actId').val(a.id || '');
        $('#modalActTitle').html('<i class="fas fa-edit mr-1"></i> Edit Daily Activity ' + escHtml(a.activity_code || ''));
        $('#actPlan').val(a.plan_id || '');
        $('#actCategory').val(a.execution_category || 'Planned').trigger('change');
        $('#actDate').val(a.actual_date || '');
        $('#actRescheduleDate').val(a.reschedule_date || '');
        setActProspect(a.prospect_id, a.prospect_nama, a.nama_provinsi, a.prospect_code);
        $('#actType').val(a.activity_type || 'FU BY PHONE');
        $('#actPicName').val(a.actual_pic_name || '');
        $('#actResultSummary').val(a.result_summary || '');
        $('#actNextAction').val(a.next_action || '');
        $('#actNextFollowup').val(a.next_followup_date || '');
        $('#actCompName').val(a.competitor_name || '');
        $('#actCompVal').val(fmtRpFromNum(a.competitor_value));
        $('#actGdrive').val(a.gdrive_link || '');

        const outs = String(a.output_tags || '').split(',').map(x => x.trim().toUpperCase());
        $('.act-output-chk').each(function() {
            $(this).prop('checked', outs.includes(String($(this).val()).toUpperCase()));
        });

        $('#actItemsContainer').empty();
        if (a.items && a.items.length) {
            a.items.forEach(it => addActItemCard(it));
        } else {
            addActItemCard({});
        }
        if (a.prospect_id) {
            loadActProspectContext(a.prospect_id, a.actual_pic_id, false);
        }
    });

    $('#formActivity').on('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(this);
        $.ajax({
            url: '<?= base_url('marketing_plan/save_activity') ?>',
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res && res.status === 'success') {
                    Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan Daily Activity.', 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
            }
        });
    });

    $(document).on('click', '.btn-verify-act', function() {
        const id = $(this).data('id'), code = $(this).data('code'), decision = $(this).data('decision');
        Swal.fire({
            title: `${decision} Daily Activity ${code}?`,
            input: 'textarea',
            inputPlaceholder: 'Catatan GM (dikirim ke notifikasi marketing)',
            showCancelButton: true,
            confirmButtonText: `Ya, ${decision}`
        }).then(r => {
            if (!r.isConfirmed && r.dismiss) return;
            $.post('<?= base_url('marketing_plan/verify_activity') ?>', { id: id, decision: decision, notes: r.value || '' }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });

    $(document).on('click', '.btn-delete-plan', function() {
        const id = $(this).data('id'), code = $(this).data('code');
        Swal.fire({
            title: `Hapus Weekly Plan ${code}?`,
            text: 'Rencana mingguan yang belum direalisasikan ini akan dihapus dari antrean.',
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

    $(document).on('click', '.btn-delete-act', function() {
        const id = $(this).data('id'), code = $(this).data('code');
        Swal.fire({
            title: `Hapus Daily Activity ${code}?`,
            text: 'Data aktivitas harian ini akan dihapus (soft-delete & tercatat di audit log).',
            input: 'text',
            inputPlaceholder: 'Alasan hapus (opsional)',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Ya, Hapus'
        }).then(r => {
            if (!r.isConfirmed && r.dismiss) return;
            $.post('<?= base_url('marketing_plan/delete_activity') ?>', { id: id, reason: r.value || '' }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });

    <?php if ($preselectedPlanId > 0): ?>
    openActivityFromPlan(<?= $preselectedPlanId ?>);
    <?php endif; ?>
});
</script>
