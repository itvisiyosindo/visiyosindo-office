<?php
$mkt_hero_icon  = 'fas fa-calendar-week';
$mkt_hero_badge = 'Weekly Plan & Approval GM';
include __DIR__ . '/_ui_theme.php';
?>

<?php
$statusBadges = [
    'Draft'     => 'badge-secondary',
    'Submitted' => 'badge-warning',
    'Approved'  => 'badge-success',
    'Revision'  => 'badge-info',
    'Rejected'  => 'badge-danger',
    'Cancelled' => 'badge-dark',
];
$pendingTransfers = array_filter($transfers, function ($t) { return $t['status'] === 'Pending'; });
?>

<div class="card mb-3">
    <div class="card-body py-3">
        <form method="get" class="form-row align-items-end">
            <div class="col-md-2">
                <label class="small font-weight-bold mb-1">Tahun</label>
                <select name="tahun" class="form-control form-control-sm">
                    <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 2; $y++): ?>
                        <option value="<?= $y ?>" <?= $y === (int)$tahun ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="small font-weight-bold mb-1">Bulan</label>
                <select name="bulan" class="form-control form-control-sm">
                    <option value="0" <?= (int)$bulan === 0 ? 'selected' : '' ?>>Semua Bulan</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m === (int)$bulan ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <?php if ($is_manager): ?>
            <div class="col-md-3">
                <label class="small font-weight-bold mb-1">Marketing</label>
                <select name="marketing_id" class="form-control form-control-sm">
                    <option value="0">Semua Marketing</option>
                    <?php foreach ($marketing_users as $mu): ?>
                        <option value="<?= (int)$mu['pengguna_id'] ?>" <?= (int)$marketing_filter === (int)$mu['pengguna_id'] ? 'selected' : '' ?>><?= htmlspecialchars($mu['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-2">
                <label class="small font-weight-bold mb-1">Status</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (array_keys($statusBadges) as $st): ?>
                        <option value="<?= $st ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex" style="gap: 6px;">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                <button type="button" class="btn btn-sm btn-success" id="btnNewPlan"><i class="fas fa-plus mr-1"></i> Buat Weekly Plan</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active font-weight-bold" data-toggle="tab" href="#tabPlans">
                    <i class="fas fa-list mr-1"></i> Daftar Weekly Plan (<?= count($plans) ?>)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link font-weight-bold" data-toggle="tab" href="#tabTransfers">
                    <i class="fas fa-exchange-alt mr-1"></i> Transfer Request Opportunity
                    <?php if (count($pendingTransfers) > 0): ?>
                        <span class="badge badge-danger ml-1"><?= count($pendingTransfers) ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body tab-content">
        <div class="tab-pane fade show active" id="tabPlans">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm" id="tblPlans">
                    <thead class="thead-light">
                        <tr>
                            <th>Plan ID</th>
                            <th>Minggu / Tanggal</th>
                            <th>Marketing</th>
                            <th>Prospect &amp; PIC</th>
                            <th>Opportunity</th>
                            <th>Aktivitas &amp; Produk</th>
                            <th>Objective</th>
                            <th>Status</th>
                            <th>Realisasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($plans)): ?>
                        <tr><td colspan="10" class="text-center text-muted py-3">Belum ada Weekly Plan pada periode ini.</td></tr>
                    <?php else: foreach ($plans as $pl): ?>
                        <tr>
                            <td class="text-nowrap"><code><?= htmlspecialchars($pl['plan_code']) ?></code></td>
                            <td class="text-nowrap">
                                <small class="text-muted">W<?= (int)$pl['minggu_ke'] ?>/<?= (int)$pl['tahun'] ?></small><br>
                                <strong><?= htmlspecialchars($pl['planned_date']) ?></strong>
                                <?= $pl['planned_time'] ? '<small>' . substr($pl['planned_time'], 0, 5) . '</small>' : '' ?>
                            </td>
                            <td><?= htmlspecialchars($pl['marketing_nama'] ?: '-') ?></td>
                            <td>
                                <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$pl['prospect_id']) ?>" class="font-weight-bold"><?= htmlspecialchars($pl['prospect_nama'] ?: '-') ?></a><br>
                                <small class="text-muted">PIC: <?= htmlspecialchars($pl['pic_nama'] ?: '-') ?></small>
                            </td>
                            <td>
                                <?php if (!empty($pl['opportunity_id'])): ?>
                                    <a href="<?= base_url('marketing_pipeline/detail/' . (int)$pl['opportunity_id']) ?>">
                                        <code><?= htmlspecialchars($pl['opportunity_code']) ?></code>
                                    </a>
                                    <?php if (!empty($pl['transfer_status'])): ?>
                                        <br><span class="badge badge-info">Transfer: <?= htmlspecialchars($pl['transfer_status']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-primary"><?= htmlspecialchars($pl['activity_type']) ?></span><br>
                                <small><?= htmlspecialchars($pl['produk_topik']) ?></small>
                            </td>
                            <td><small><?= htmlspecialchars(mb_strimwidth((string)$pl['objective'], 0, 90, '...')) ?></small></td>
                            <td>
                                <span class="badge <?= $statusBadges[$pl['status']] ?? 'badge-secondary' ?>"><?= htmlspecialchars($pl['status']) ?></span>
                                <?php if (!empty($pl['approval_notes'])): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars(mb_strimwidth($pl['approval_notes'], 0, 45, '...')) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if (!empty($pl['realized_activity_id'])): ?>
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Verified</span>
                                <?php elseif ($pl['status'] === 'Approved'): ?>
                                    <a href="<?= base_url('marketing_plan/daily?plan_id=' . (int)$pl['id']) ?>" class="btn btn-xs btn-outline-success">Catat Realisasi</a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if (in_array($pl['status'], ['Draft', 'Revision'], true) && ((int)$pl['marketing_id'] === (int)sessPenggunaId() || $is_manager)): ?>
                                    <button type="button" class="btn btn-xs btn-outline-info btn-edit-plan" data-plan='<?= htmlspecialchars(json_encode($pl), ENT_QUOTES, 'UTF-8') ?>' title="Edit / Perbaiki Weekly Plan"><i class="fas fa-edit"></i></button>
                                    <button type="button" class="btn btn-xs btn-warning btn-submit-plan" data-id="<?= (int)$pl['id'] ?>" title="Kirim ke GM"><i class="fas fa-paper-plane"></i></button>
                                <?php endif; ?>
                                <?php if ($can_approve && $pl['status'] === 'Submitted'): ?>
                                    <button type="button" class="btn btn-xs btn-success btn-decide-plan" data-id="<?= (int)$pl['id'] ?>" data-code="<?= htmlspecialchars($pl['plan_code']) ?>" data-decision="Approved" title="Approve GM"><i class="fas fa-check"></i></button>
                                    <button type="button" class="btn btn-xs btn-info btn-decide-plan" data-id="<?= (int)$pl['id'] ?>" data-code="<?= htmlspecialchars($pl['plan_code']) ?>" data-decision="Revision" title="Minta Revisi"><i class="fas fa-undo"></i></button>
                                    <button type="button" class="btn btn-xs btn-danger btn-decide-plan" data-id="<?= (int)$pl['id'] ?>" data-code="<?= htmlspecialchars($pl['plan_code']) ?>" data-decision="Rejected" title="Tolak"><i class="fas fa-times"></i></button>
                                <?php endif; ?>
                                <?php if ($pl['status'] === 'Approved'): ?>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-edit-approved"
                                        data-id="<?= (int)$pl['id'] ?>"
                                        data-code="<?= htmlspecialchars($pl['plan_code']) ?>"
                                        data-prospect="<?= (int)$pl['prospect_id'] ?>"
                                        data-pic="<?= (int)$pl['pic_id'] ?>"
                                        data-date="<?= htmlspecialchars($pl['planned_date']) ?>"
                                        title="Ubah Tanggal/PIC (Tanpa Approval Ulang, Audit Log)"><i class="fas fa-calendar-alt"></i></button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-plan-history" data-id="<?= (int)$pl['id'] ?>" data-code="<?= htmlspecialchars($pl['plan_code']) ?>" title="Audit History"><i class="fas fa-history"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="tabTransfers">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>Opportunity</th>
                            <th>Prospect</th>
                            <th>Owner Lama</th>
                            <th>Pemohon Baru</th>
                            <th>Alasan</th>
                            <th>Status / Efektif</th>
                            <th>Aksi GM</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($transfers)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">Belum ada Transfer Request Opportunity.</td></tr>
                    <?php else: foreach ($transfers as $tr): ?>
                        <tr>
                            <td><a href="<?= base_url('marketing_pipeline/detail/' . (int)$tr['opportunity_id']) ?>"><code><?= htmlspecialchars($tr['opportunity_code']) ?></code></a><br><small><?= htmlspecialchars($tr['opp_title']) ?></small></td>
                            <td><?= htmlspecialchars($tr['prospect_nama'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($tr['previous_owner_nama'] ?: '-') ?></td>
                            <td><strong><?= htmlspecialchars($tr['requested_owner_nama'] ?: '-') ?></strong></td>
                            <td><small><?= htmlspecialchars($tr['reason']) ?></small></td>
                            <td>
                                <span class="badge <?= $tr['status'] === 'Approved' ? 'badge-success' : ($tr['status'] === 'Rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($tr['status']) ?></span>
                                <?= $tr['effective_date'] ? '<br><small>Efektif: ' . htmlspecialchars($tr['effective_date']) . '</small>' : '' ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if ($can_approve && $tr['status'] === 'Pending'): ?>
                                    <button type="button" class="btn btn-xs btn-success btn-decide-transfer" data-id="<?= (int)$tr['id'] ?>" data-decision="Approved"><i class="fas fa-check"></i> Approve</button>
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

<!-- MODAL BUAT WEEKLY PLAN -->
<div class="modal fade" id="modalPlan" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="formPlan">
                <input type="hidden" name="id" id="planId" value="">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalPlanTitle"><i class="fas fa-calendar-plus mr-1"></i> Buat Weekly Plan Marketing</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Prospect / Institusi <span class="text-danger">*</span></label>
                                <select name="prospect_id" id="planProspect" class="form-control select2-modal" required>
                                    <option value="">-- Pilih Prospect --</option>
                                    <?php foreach ($prospects as $pr): ?>
                                        <option value="<?= (int)$pr['id'] ?>"><?= htmlspecialchars($pr['namacaloncustomer'] . ($pr['nama_kota'] ? ' (' . $pr['nama_kota'] . ')' : '')) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">PIC Tujuan <span class="text-danger">*</span></label>
                                <select name="pic_id" id="planPic" class="form-control" required>
                                    <option value="">-- Pilih Prospect dulu --</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Opportunity (Opsional)</label>
                                <select name="opportunity_id" id="planOpportunity" class="form-control">
                                    <option value="">-- Belum/Tanpa Opportunity Spesifik --</option>
                                </select>
                                <small id="transferWarn" class="text-warning d-none font-weight-bold"><i class="fas fa-exclamation-triangle"></i> Opportunity milik marketing lain — Transfer Request ke GM akan dibuat otomatis!</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Tanggal Rencana <span class="text-danger">*</span></label>
                                <input type="date" name="planned_date" class="form-control" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Jam Rencana</label>
                                <input type="time" name="planned_time" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Jenis Aktivitas <span class="text-danger">*</span></label>
                                <select name="activity_type" class="form-control" required>
                                    <?php foreach ($activity_types as $at): ?>
                                        <option value="<?= htmlspecialchars($at) ?>"><?= htmlspecialchars($at) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Produk Master (Info Stok Read-Only)</label>
                                <select name="id_barang" id="planBarang" class="form-control select2-modal">
                                    <option value="">-- Pilih Produk (opsional) --</option>
                                    <?php foreach ($products as $prod):
                                        $stQty = $stock_map['items'][(int)$prod['id_barang']]['available_stock'] ?? 0;
                                    ?>
                                        <option value="<?= (int)$prod['id_barang'] ?>" data-nama="<?= htmlspecialchars($prod['nama_barang']) ?>" data-stock="<?= $stQty ?>">
                                            <?= htmlspecialchars($prod['nama_barang']) ?> [Stok: <?= $stQty ?> <?= htmlspecialchars($prod['nama_satuan']) ?>]
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Stok bersifat read-only (tidak mereservasi stok, Spec G).</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Produk / Topik Pembahasan <span class="text-danger">*</span></label>
                                <input type="text" name="produk_topik" id="planProdukTopik" class="form-control" placeholder="Misal: Mobile X-Ray / Pengenalan Produk" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Objective / Tujuan <span class="text-danger">*</span></label>
                        <textarea name="objective" rows="2" class="form-control" required placeholder="Tujuan aktivitas yang ingin dicapai"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Expected Output</label>
                        <textarea name="expected_output" rows="2" class="form-control" placeholder="Hasil yang diharapkan (misal: jadwal demo / spesifikasi kebutuhan)"></textarea>
                    </div>
                    <div class="form-group d-none" id="transferReasonWrap">
                        <label class="font-weight-bold text-warning">Alasan Transfer Request Opportunity</label>
                        <input type="text" name="transfer_reason" class="form-control" placeholder="Alasan meminta alih follow-up Opportunity ini">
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

<!-- MODAL EDIT TANGGAL/PIC PASCA-APPROVAL (SPEC D1 / H3) -->
<div class="modal fade" id="modalEditApproved" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formEditApproved">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">Ubah Tanggal / PIC Pasca-Approval (<span id="eaCode"></span>)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small">
                        Sesuai Spec D1: Perubahan tanggal atau PIC pada Weekly Plan yang sudah <strong>Approved</strong> tidak memerlukan approval ulang GM, namun wajib tercatat pada audit trail.
                    </div>
                    <input type="hidden" name="id" id="eaId">
                    <div class="form-group">
                        <label class="font-weight-bold">Tanggal Rencana Baru <span class="text-danger">*</span></label>
                        <input type="date" name="planned_date" id="eaDate" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">PIC Baru <span class="text-danger">*</span></label>
                        <select name="pic_id" id="eaPic" class="form-control" required></select>
                    </div>
                    <div class="form-group">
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

<!-- MODAL AUDIT HISTORY -->
<div class="modal fade" id="modalPlanHistory" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Audit History — <span id="histPlanCode"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="histPlanBody">Memuat...</div>
        </div>
    </div>
</div>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const myUserId = <?= (int)sessPenggunaId() ?>;
    const escHtml = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

    $('#btnNewPlan').on('click', function() {
        $('#formPlan')[0].reset();
        $('#planId').val('');
        $('#modalPlanTitle').html('<i class="fas fa-calendar-plus mr-1"></i> Buat Weekly Plan Marketing');
        $('#planPic').html('<option value="">-- Pilih Prospect dulu --</option>');
        $('#planOpportunity').html('<option value="">-- Belum/Tanpa Opportunity Spesifik --</option>');
        $('#transferWarn').addClass('d-none');
        $('#transferReasonWrap').addClass('d-none');
        $('#modalPlan').modal('show');
        if ($.fn.select2) {
            $('.select2-modal').select2({ dropdownParent: $('#modalPlan'), width: '100%' }).trigger('change.select2');
        }
    });

    function loadPlanOpportunities(prospectId, selectedOpp) {
        $('#planOpportunity').html('<option value="">Memuat Opportunity...</option>');
        $.getJSON('<?= base_url('marketing_plan/get_opportunities_by_prospect/') ?>' + prospectId, function(res) {
            let html = '<option value="">-- Belum/Tanpa Opportunity Spesifik --</option>';
            (res.data || []).forEach(function(o) {
                const sel = (selectedOpp && parseInt(selectedOpp) === parseInt(o.id)) ? 'selected' : '';
                html += `<option value="${parseInt(o.id)}" data-owner="${parseInt(o.marketing_owner_id)}" ${sel}>${escHtml(o.opportunity_code)} - ${escHtml(o.title)} [${escHtml(o.funnel_status)}] (Owner: ${escHtml(o.owner_nama || '-')})</option>`;
            });
            $('#planOpportunity').html(html).trigger('change');
        });
    }

    $(document).on('click', '.btn-edit-plan', function() {
        const pl = $(this).data('plan');
        $('#formPlan')[0].reset();
        $('#planId').val(pl.id || '');
        $('#modalPlanTitle').html('<i class="fas fa-edit mr-1"></i> Edit / Perbaiki Weekly Plan ' + escHtml(pl.plan_code || ''));
        $('#planProspect').val(pl.prospect_id || '');
        $('#formPlan [name="planned_date"]').val(pl.planned_date || '');
        $('#formPlan [name="planned_time"]').val(pl.planned_time ? String(pl.planned_time).substring(0, 5) : '');
        $('#formPlan [name="activity_type"]').val(pl.activity_type || 'Visit');
        $('#planBarang').val(pl.id_barang || '');
        $('#planProdukTopik').val(pl.produk_topik || '');
        $('#formPlan [name="objective"]').val(pl.objective || '');
        $('#formPlan [name="expected_output"]').val(pl.expected_output || '');
        $('#modalPlan').modal('show');
        if ($.fn.select2) {
            $('.select2-modal').select2({ dropdownParent: $('#modalPlan'), width: '100%' }).trigger('change.select2');
        }
        if (pl.prospect_id) {
            loadPics(pl.prospect_id, '#planPic', pl.pic_id);
            loadPlanOpportunities(pl.prospect_id, pl.opportunity_id);
        }
    });

    $('#planBarang').on('change', function() {
        const nama = $(this).find(':selected').data('nama');
        if (nama && !$('#planProdukTopik').val()) {
            $('#planProdukTopik').val(nama);
        }
    });

    function loadPics(prospectId, targetSel, selectedPic) {
        $(targetSel).html('<option value="">Memuat PIC...</option>');
        $.getJSON('<?= base_url('marketing_plan/get_pics_by_prospect/') ?>' + prospectId, function(res) {
            let html = '<option value="">-- Pilih PIC --</option>';
            (res.data || []).forEach(function(p) {
                const sel = (selectedPic && parseInt(selectedPic) === parseInt(p.id)) ? 'selected' : '';
                html += `<option value="${parseInt(p.id)}" ${sel}>${escHtml(p.namapic)} (${escHtml(p.jabatanpic || '-')})</option>`;
            });
            $(targetSel).html(html);
        });
    }

    $('#planProspect').on('change', function() {
        const pid = $(this).val();
        if (!pid) return;
        loadPics(pid, '#planPic', null);
        loadPlanOpportunities(pid, null);
    });

    $('#planOpportunity').on('change', function() {
        const owner = parseInt($(this).find(':selected').data('owner') || 0);
        if (owner > 0 && owner !== myUserId) {
            $('#transferWarn').removeClass('d-none');
            $('#transferReasonWrap').removeClass('d-none');
        } else {
            $('#transferWarn').addClass('d-none');
            $('#transferReasonWrap').addClass('d-none');
        }
    });

    $('#formPlan').on('submit', function(e) {
        e.preventDefault();
        $.post('<?= base_url('marketing_plan/save_plan') ?>', $(this).serialize(), function(res) {
            if (res && res.status === 'success') {
                Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Gagal', res.message || 'Gagal menyimpan', 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-submit-plan', function() {
        const id = $(this).data('id');
        Swal.fire({ title: 'Kirim Weekly Plan ke GM?', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, Kirim' }).then(r => {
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
            input: 'text',
            inputPlaceholder: 'Catatan GM (opsional)',
            showCancelButton: true,
            confirmButtonText: `Ya, ${decision}`
        }).then(r => {
            if (!r.isConfirmed && r.dismiss) return;
            $.post('<?= base_url('marketing_plan/approve_plan') ?>', { id: id, decision: decision, notes: r.value || '' }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });

    $(document).on('click', '.btn-edit-approved', function() {
        $('#eaId').val($(this).data('id'));
        $('#eaCode').text($(this).data('code'));
        $('#eaDate').val($(this).data('date'));
        loadPics($(this).data('prospect'), '#eaPic', $(this).data('pic'));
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
            title: `${decision} Transfer Request?`,
            html: decision === 'Approved' ? '<label class="small">Tanggal Efektif Transfer:</label><input type="date" id="swalEffDate" class="swal2-input" value="<?= date('Y-m-d') ?>"><input type="text" id="swalTrNotes" class="swal2-input" placeholder="Catatan GM">' : '<input type="text" id="swalTrNotes" class="swal2-input" placeholder="Alasan penolakan">',
            showCancelButton: true,
            confirmButtonText: decision,
            preConfirm: () => ({
                effective_date: $('#swalEffDate').val() || '<?= date('Y-m-d') ?>',
                notes: $('#swalTrNotes').val() || ''
            })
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
        $('#histPlanBody').html('Memuat histori...');
        $('#modalPlanHistory').modal('show');
        $.getJSON('<?= base_url('marketing_plan/get_plan_history/') ?>' + id, function(res) {
            const rows = res.data || [];
            if (!rows.length) { $('#histPlanBody').html('<p class="text-muted">Belum ada histori.</p>'); return; }
            let h = '<table class="table table-sm table-bordered"><thead><tr><th>Waktu</th><th>User</th><th>Event</th><th>Field</th><th>Lama → Baru</th><th>Alasan</th></tr></thead><tbody>';
            rows.forEach(r => {
                h += `<tr><td class="text-nowrap">${escHtml(r.changed_at)}</td><td>${escHtml(r.changed_by_name || '-')}</td><td>${escHtml(r.event_type)}</td><td>${escHtml(r.field_name || '-')}</td><td>${escHtml(r.old_value || '-')} → <strong>${escHtml(r.new_value || '-')}</strong></td><td>${escHtml(r.reason || '-')}</td></tr>`;
            });
            h += '</tbody></table>';
            $('#histPlanBody').html(h);
        });
    });
});
</script>
