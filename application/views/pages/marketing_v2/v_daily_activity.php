<?php
$mkt_hero_icon  = 'fas fa-clipboard-check';
$mkt_hero_badge = 'Daily Activity & Verifikasi';
include __DIR__ . '/_ui_theme.php';
?>

<?php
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
$preselectedPlanId = (int)$this->input->get('plan_id');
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
            <?php if ($is_manager || $can_verify): ?>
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
                <label class="small font-weight-bold mb-1">Verifikasi</label>
                <select name="verification_status" class="form-control form-control-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (array_keys($verifBadges) as $vs): ?>
                        <option value="<?= $vs ?>" <?= $verif_filter === $vs ? 'selected' : '' ?>><?= $vs ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex" style="gap: 6px;">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                <button type="button" class="btn btn-sm btn-success" id="btnNewActivity"><i class="fas fa-plus mr-1"></i> Catat Aktivitas</button>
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
                        <th>Activity ID</th>
                        <th>Tanggal Aktual</th>
                        <th>Kategori &amp; Plan</th>
                        <th>Prospect / Opportunity</th>
                        <th>Pelaksana &amp; Peran</th>
                        <th>Jenis &amp; Hasil</th>
                        <th>Next Action</th>
                        <th>Evidence</th>
                        <th>Verifikasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($activities)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-3">Belum ada Daily Activity pada periode ini.</td></tr>
                <?php else: foreach ($activities as $a): ?>
                    <tr>
                        <td class="text-nowrap"><code><?= htmlspecialchars($a['activity_code']) ?></code></td>
                        <td class="text-nowrap">
                            <strong><?= htmlspecialchars($a['actual_date']) ?></strong>
                            <?= $a['actual_time'] ? '<br><small>' . substr($a['actual_time'], 0, 5) . '</small>' : '' ?>
                        </td>
                        <td>
                            <span class="badge <?= $catBadges[$a['execution_category']] ?? 'badge-secondary' ?>"><?= htmlspecialchars($a['execution_category']) ?></span>
                            <?php if (!empty($a['plan_code'])): ?>
                                <br><small>Plan: <code><?= htmlspecialchars($a['plan_code']) ?></code></small>
                                <?= (int)$a['is_on_schedule'] === 1 ? ' <span class="badge badge-success">On Schedule</span>' : '' ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$a['prospect_id']) ?>" class="font-weight-bold"><?= htmlspecialchars($a['prospect_nama'] ?: '-') ?></a>
                            <?php if (!empty($a['opportunity_code'])): ?>
                                <br><a href="<?= base_url('marketing_pipeline/detail/' . (int)$a['opportunity_id']) ?>"><code><?= htmlspecialchars($a['opportunity_code']) ?></code></a>
                            <?php endif; ?>
                            <br><small class="text-muted">PIC: <?= htmlspecialchars($a['actual_pic_name'] ?: $a['pic_master_nama'] ?: '-') ?></small>
                        </td>
                        <td>
                            <small>
                                <strong>Act:</strong> <?= htmlspecialchars($a['activity_owner_nama'] ?: '-') ?><br>
                                <strong>Owner:</strong> <?= htmlspecialchars($a['marketing_assignment_nama'] ?: '-') ?><br>
                                <strong>FU:</strong> <?= htmlspecialchars($a['followup_owner_nama'] ?: '-') ?>
                            </small>
                        </td>
                        <td>
                            <span class="badge badge-info"><?= htmlspecialchars($a['activity_type']) ?></span>
                            <small class="d-block mt-1"><?= htmlspecialchars(mb_strimwidth((string)$a['result_summary'], 0, 90, '...')) ?></small>
                        </td>
                        <td>
                            <small><?= htmlspecialchars($a['next_action'] ?: '-') ?></small>
                            <?= $a['next_followup_date'] ? '<br><span class="badge badge-light border">' . htmlspecialchars($a['next_followup_date']) . '</span>' : '' ?>
                        </td>
                        <td class="text-center">
                            <?php if (!empty($a['evidence_path'])): ?>
                                <a href="<?= base_url($a['evidence_path']) ?>" target="_blank" class="btn btn-xs btn-outline-primary"><i class="fas fa-paperclip"></i> File</a>
                            <?php else: ?>
                                <small class="text-muted"><?= htmlspecialchars(mb_strimwidth((string)$a['evidence_notes'], 0, 30, '...')) ?: '-' ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $verifBadges[$a['verification_status']] ?? 'badge-secondary' ?>"><?= htmlspecialchars($a['verification_status']) ?></span>
                            <?php if (!empty($a['verifier_nama'])): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($a['verifier_nama']) ?></small>
                            <?php endif; ?>
                            <?php if (!empty($a['verification_notes'])): ?>
                                <br><small class="text-info"><?= htmlspecialchars(mb_strimwidth((string)$a['verification_notes'], 0, 50, '...')) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <?php
                            $canEditAct = in_array($a['verification_status'], ['Submitted', 'Revision Required'], true)
                                && ((int)$a['activity_owner_id'] === (int)sessPenggunaId() || $is_manager);
                            ?>
                            <?php if ($canEditAct): ?>
                                <button type="button" class="btn btn-xs btn-outline-info btn-edit-act" data-act='<?= htmlspecialchars(json_encode($a), ENT_QUOTES, 'UTF-8') ?>' title="Edit / Perbaiki Daily Activity"><i class="fas fa-edit"></i></button>
                            <?php endif; ?>
                            <?php if ($can_verify && in_array($a['verification_status'], ['Submitted', 'Revision Required'], true)): ?>
                                <button type="button" class="btn btn-xs btn-success btn-verify-act" data-id="<?= (int)$a['id'] ?>" data-code="<?= htmlspecialchars($a['activity_code']) ?>" data-decision="Verified" title="Verify (Sah masuk KPI)"><i class="fas fa-check"></i></button>
                                <button type="button" class="btn btn-xs btn-info btn-verify-act" data-id="<?= (int)$a['id'] ?>" data-code="<?= htmlspecialchars($a['activity_code']) ?>" data-decision="Revision Required" title="Minta Perbaikan"><i class="fas fa-undo"></i></button>
                                <button type="button" class="btn btn-xs btn-danger btn-verify-act" data-id="<?= (int)$a['id'] ?>" data-code="<?= htmlspecialchars($a['activity_code']) ?>" data-decision="Rejected" title="Tolak"><i class="fas fa-times"></i></button>
                            <?php elseif (!$canEditAct): ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL CATAT DAILY ACTIVITY -->
<div class="modal fade" id="modalActivity" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="formActivity" enctype="multipart/form-data">
                <input type="hidden" name="id" id="actId" value="">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="modalActivityTitle"><i class="fas fa-clipboard-list mr-1"></i> Catat Daily Activity Aktual</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Hubungkan ke Weekly Plan Approved (Opsional)</label>
                                <select name="plan_id" id="actPlan" class="form-control">
                                    <option value="">-- Aktivitas Tidak Terencana (Unplanned / Additional) --</option>
                                    <?php foreach ($approved_plans as $ap): ?>
                                        <option value="<?= (int)$ap['id'] ?>"
                                            data-prospect="<?= (int)$ap['prospect_id'] ?>"
                                            data-pic="<?= (int)$ap['pic_id'] ?>"
                                            data-opp="<?= (int)($ap['opportunity_id'] ?: 0) ?>"
                                            data-type="<?= htmlspecialchars($ap['activity_type']) ?>"
                                            data-produk="<?= htmlspecialchars($ap['produk_topik']) ?>"
                                            data-date="<?= htmlspecialchars($ap['planned_date']) ?>"
                                            <?= $preselectedPlanId === (int)$ap['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($ap['plan_code'] . ' | ' . $ap['planned_date'] . ' | ' . $ap['prospect_nama'] . ' (' . $ap['activity_type'] . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Unplanned Verified dihitung di Customer Engagement, bukan Plan Realization (Spec D2).</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Kategori Pelaksanaan</label>
                                <select name="execution_category" id="actCategory" class="form-control">
                                    <option value="Planned">Planned (Sesuai Plan)</option>
                                    <option value="Rescheduled">Rescheduled</option>
                                    <option value="Replaced">Replaced</option>
                                    <option value="Not Realized">Not Realized (Batal)</option>
                                    <option value="Unplanned">Unplanned</option>
                                    <option value="Additional">Additional</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Tanggal Aktual <span class="text-danger">*</span></label>
                                <input type="date" name="actual_date" id="actDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Prospect / Institusi <span class="text-danger">*</span></label>
                                <select name="prospect_id" id="actProspect" class="form-control select2-act" required>
                                    <option value="">-- Pilih Prospect --</option>
                                    <?php foreach ($prospects as $pr): ?>
                                        <option value="<?= (int)$pr['id'] ?>"><?= htmlspecialchars($pr['namacaloncustomer']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Opportunity Terkait (Opsional)</label>
                                <select name="opportunity_id" id="actOpp" class="form-control">
                                    <option value="">-- Tidak terikat Opportunity --</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">PIC Aktual</label>
                                <select name="actual_pic_id" id="actPic" class="form-control">
                                    <option value="">-- Pilih PIC --</option>
                                </select>
                                <input type="text" name="actual_pic_name" class="form-control form-control-sm mt-1" placeholder="Atau tulis nama PIC ditemui">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Jenis Aktivitas <span class="text-danger">*</span></label>
                                <select name="activity_type" id="actType" class="form-control" required>
                                    <?php foreach ($activity_types as $at): ?>
                                        <option value="<?= htmlspecialchars($at) ?>"><?= htmlspecialchars($at) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Produk / Topik</label>
                                <input type="text" name="produk_topik" id="actProduk" class="form-control" placeholder="Produk yang dibahas">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Activity Owner (Pelaksana)</label>
                                <select name="activity_owner_id" class="form-control">
                                    <?php foreach ($active_users as $u): ?>
                                        <option value="<?= (int)$u['pengguna_id'] ?>" <?= (int)$u['pengguna_id'] === (int)sessPenggunaId() ? 'selected' : '' ?>><?= htmlspecialchars($u['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Follow-up Owner</label>
                                <select name="followup_owner_id" class="form-control">
                                    <?php foreach ($active_users as $u): ?>
                                        <option value="<?= (int)$u['pengguna_id'] ?>" <?= (int)$u['pengguna_id'] === (int)sessPenggunaId() ? 'selected' : '' ?>><?= htmlspecialchars($u['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Kontak Aktual Customer?</label>
                                <select name="is_actual_contact" class="form-control">
                                    <option value="1">Ya (Perbarui Tanggal Kontak Terakhir)</option>
                                    <option value="0">Tidak (Catatan Internal / Reschedule)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Hasil &amp; Respons Customer <span class="text-danger">*</span></label>
                        <textarea name="result_summary" rows="2" class="form-control" required placeholder="Kebutuhan, minat, keberatan, dan hasil pembahasan"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label class="font-weight-bold">Next Action</label>
                                <input type="text" name="next_action" class="form-control" placeholder="Tindakan berikutnya">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Tanggal Follow-up</label>
                                <input type="date" name="next_followup_date" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Lampiran Evidence (Foto / PDF / Dokumen)</label>
                                <input type="file" name="evidence_file" class="form-control-file">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Catatan Evidence</label>
                                <input type="text" name="evidence_notes" class="form-control" placeholder="Keterangan bukti aktivitas">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-paper-plane mr-1"></i> Kirim untuk Verifikasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const escHtml = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    function loadProspectRelations(pid, selectedPic, selectedOpp) {
        if (!pid) return;
        $.getJSON('<?= base_url('marketing_plan/get_pics_by_prospect/') ?>' + pid, function(res) {
            let h = '<option value="">-- Pilih PIC --</option>';
            (res.data || []).forEach(p => {
                const s = (selectedPic && parseInt(selectedPic) === parseInt(p.id)) ? 'selected' : '';
                h += `<option value="${parseInt(p.id)}" ${s}>${escHtml(p.namapic)} (${escHtml(p.jabatanpic || '-')})</option>`;
            });
            $('#actPic').html(h);
        });
        $.getJSON('<?= base_url('marketing_plan/get_opportunities_by_prospect/') ?>' + pid, function(res) {
            let h = '<option value="">-- Tidak terikat Opportunity --</option>';
            (res.data || []).forEach(o => {
                const s = (selectedOpp && parseInt(selectedOpp) === parseInt(o.id)) ? 'selected' : '';
                h += `<option value="${parseInt(o.id)}" ${s}>${escHtml(o.opportunity_code)} - ${escHtml(o.title)} [${escHtml(o.funnel_status)}]</option>`;
            });
            $('#actOpp').html(h);
        });
    }

    let isEditingAct = false;
    function openActivityModal() {
        isEditingAct = false;
        $('#formActivity')[0].reset();
        $('#actId').val('');
        $('#modalActivityTitle').html('<i class="fas fa-clipboard-list mr-1"></i> Catat Daily Activity Aktual');
        $('#actPlan option[data-temp="1"]').remove();
        $('#modalActivity').modal('show');
        if ($.fn.select2) {
            $('.select2-act').select2({ dropdownParent: $('#modalActivity'), width: '100%' }).trigger('change.select2');
        }
        $('#actPlan').trigger('change');
    }

    $('#btnNewActivity').on('click', openActivityModal);

    $(document).on('click', '.btn-edit-act', function() {
        const a = $(this).data('act');
        isEditingAct = true;
        $('#formActivity')[0].reset();
        $('#actPlan option[data-temp="1"]').remove();
        $('#actId').val(a.id || '');
        $('#modalActivityTitle').html('<i class="fas fa-edit mr-1"></i> Edit / Perbaiki Daily Activity ' + escHtml(a.activity_code || ''));
        if (a.plan_id) {
            if ($('#actPlan option[value="' + parseInt(a.plan_id) + '"]').length === 0) {
                $('#actPlan').append(`<option value="${parseInt(a.plan_id)}" data-temp="1">${escHtml((a.plan_code || ('Plan #' + a.plan_id)) + ' | ' + (a.planned_date || '') + ' | ' + (a.prospect_nama || ''))}</option>`);
            }
            $('#actPlan').val(a.plan_id);
        } else {
            $('#actPlan').val('');
        }
        $('#actCategory').val(a.execution_category || 'Planned');
        $('#actDate').val(a.actual_date || '');
        $('#actProspect').val(a.prospect_id || '');
        $('#actType').val(a.activity_type || 'Visit');
        $('#actProduk').val(a.produk_topik || '');
        $('#formActivity [name="actual_pic_name"]').val(a.actual_pic_name || '');
        $('#formActivity [name="activity_owner_id"]').val(a.activity_owner_id || '');
        $('#formActivity [name="followup_owner_id"]').val(a.followup_owner_id || '');
        $('#formActivity [name="is_actual_contact"]').val(String(a.is_actual_contact !== undefined ? a.is_actual_contact : '1'));
        $('#formActivity [name="result_summary"]').val(a.result_summary || '');
        $('#formActivity [name="next_action"]').val(a.next_action || '');
        $('#formActivity [name="next_followup_date"]').val(a.next_followup_date || '');
        $('#formActivity [name="evidence_notes"]').val(a.evidence_notes || '');
        $('#modalActivity').modal('show');
        if ($.fn.select2) {
            $('.select2-act').select2({ dropdownParent: $('#modalActivity'), width: '100%' }).trigger('change.select2');
        }
        if (a.prospect_id) {
            loadProspectRelations(a.prospect_id, a.actual_pic_id, a.opportunity_id);
        }
        setTimeout(() => { isEditingAct = false; }, 100);
    });

    $('#actPlan').on('change', function() {
        if (isEditingAct) return;
        const opt = $(this).find(':selected');
        if ($(this).val()) {
            $('#actCategory').val('Planned');
            if (opt.data('prospect')) {
                $('#actProspect').val(opt.data('prospect')).trigger('change.select2');
                $('#actType').val(opt.data('type'));
                $('#actProduk').val(opt.data('produk'));
                loadProspectRelations(opt.data('prospect'), opt.data('pic'), opt.data('opp'));
            }
        } else {
            $('#actCategory').val('Unplanned');
        }
    });

    $('#actProspect').on('change', function() {
        if (isEditingAct) return;
        if (!$('#actPlan').val()) {
            loadProspectRelations($(this).val(), null, null);
        }
    });

    <?php if ($preselectedPlanId > 0): ?>
    openActivityModal();
    <?php endif; ?>

    $('#formActivity').on('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(this);
        $.ajax({
            url: '<?= base_url('marketing_plan/save_activity') ?>',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => {
                    if (res.status === 'success') location.href = '<?= base_url('marketing_plan/daily') ?>';
                });
            }
        });
    });

    $(document).on('click', '.btn-verify-act', function() {
        const id = $(this).data('id'), code = $(this).data('code'), decision = $(this).data('decision');
        Swal.fire({
            title: `${decision} Daily Activity ${code}?`,
            input: 'text',
            inputPlaceholder: 'Catatan Verifikator (opsional)',
            showCancelButton: true,
            confirmButtonText: `Ya, ${decision}`
        }).then(r => {
            if (!r.isConfirmed && r.dismiss) return;
            $.post('<?= base_url('marketing_plan/verify_activity') ?>', { id: id, decision: decision, notes: r.value || '' }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });
});
</script>
