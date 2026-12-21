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
$leadBadges = [
    'COOL' => 'badge-info',
    'WARM' => 'badge-warning',
    'HOT'  => 'badge-danger',
];
$preselectedPlanId = (int)$this->input->get('plan_id');
?>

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
                    <option value="">Semua Status</option>
                    <?php foreach (array_keys($verifBadges) as $vs): ?>
                        <option value="<?= $vs ?>" <?= $verif_filter === $vs ? 'selected' : '' ?>><?= $vs ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Status Prospek</label>
                <select name="lead_status" class="form-control form-control-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (array_keys($leadBadges) as $ls): ?>
                        <option value="<?= $ls ?>" <?= ($lead_status_filter ?? '') === $ls ? 'selected' : '' ?>><?= $ls ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex mb-2 mb-md-0" style="gap: 6px;">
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
                        <th>Status &amp; Kebutuhan</th>
                        <th>Jenis &amp; Hasil</th>
                        <th>Next Action</th>
                        <th>Evidence</th>
                        <th>Verifikasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($activities)): ?>
                    <tr><td colspan="11" class="text-center text-muted py-3">Belum ada Daily Activity pada periode ini.</td></tr>
                <?php else: foreach ($activities as $a):
                    $ls = strtoupper(trim((string)($a['lead_status'] ?? '')));
                    $actItems = !empty($a['items']) && is_array($a['items']) ? $a['items'] : [];
                ?>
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
                                <?php if (!empty($a['opp_funnel_status']) && in_array($a['opp_funnel_status'], ['COOL', 'WARM'], true)): ?>
                                    <span class="badge badge-light border text-muted" title="Keluar dari Pipeline aktif">Non-Pipeline</span>
                                <?php endif; ?>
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
                            <?php if ($ls !== ''): ?>
                                <span class="badge <?= $leadBadges[$ls] ?? 'badge-secondary' ?>"><?= htmlspecialchars($ls) ?></span>
                                <?php if ($ls === 'HOT'): ?>
                                    <span class="badge badge-outline-danger border border-danger text-danger">Pipeline</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                            <?php if (!empty($actItems)): ?>
                                <div class="mt-1">
                                    <?php foreach ($actItems as $it):
                                        $qVal = (float)$it['qty'];
                                        $qFmt = abs($qVal - round($qVal)) < 0.001 ? (string)(int)round($qVal) : rtrim(rtrim(number_format($qVal, 2, '.', ''), '0'), '.');
                                    ?>
                                        <small class="d-block">&bull; <?= htmlspecialchars($it['nama_produk']) ?> <strong>(<?= $qFmt ?> <?= htmlspecialchars($it['uom'] ?: 'unit') ?>)</strong></small>
                                    <?php endforeach; ?>
                                </div>
                            <?php elseif (!empty($a['produk_topik'])): ?>
                                <small class="d-block text-muted mt-1"><?= htmlspecialchars($a['produk_topik']) ?></small>
                            <?php endif; ?>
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
                                            data-barang="<?= (int)($ap['id_barang'] ?: 0) ?>"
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
                                <label class="font-weight-bold">Opportunity Terkait (Opsional — untuk Follow-up)</label>
                                <select name="opportunity_id" id="actOpp" class="form-control">
                                    <option value="">-- Baru / Tidak terikat Opportunity --</option>
                                </select>
                                <small class="text-muted">Kosongkan bila kebutuhan baru; jika dipilih status <strong>HOT</strong> akan otomatis membuat Opportunity di Pipeline.</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">PIC Aktual</label>
                                <select name="actual_pic_id" id="actPic" class="form-control">
                                    <option value="">-- Pilih PIC --</option>
                                </select>
                                <input type="text" name="actual_pic_name" class="form-control form-control-sm mt-1" placeholder="Atau tulis nama PIC ditemui">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Jenis Aktivitas <span class="text-danger">*</span></label>
                                <select name="activity_type" id="actType" class="form-control" required>
                                    <?php foreach ($activity_types as $at): ?>
                                        <option value="<?= htmlspecialchars($at) ?>"><?= htmlspecialchars($at) ?></option>
                                    <?php endforeach; ?>
                                </select>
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

                    <!-- STATUS PROSPEK (COOL/WARM/HOT) & MULTI-PRODUK KEBUTUHAN -->
                    <div class="border rounded p-3 mb-3 bg-light" id="actLeadNeedBox">
                        <div class="row align-items-center mb-2">
                            <div class="col-md-5">
                                <label class="font-weight-bold mb-1 d-block">Status Prospek <span class="text-danger" id="leadReqStar">*</span></label>
                                <div class="btn-group btn-group-sm w-100" role="group">
                                    <label class="btn btn-outline-info mb-0 font-weight-bold act-lead-pill" data-val="COOL">
                                        <input type="radio" name="lead_status" value="COOL" class="d-none"> COOL
                                    </label>
                                    <label class="btn btn-outline-warning mb-0 font-weight-bold act-lead-pill" data-val="WARM">
                                        <input type="radio" name="lead_status" value="WARM" class="d-none"> WARM
                                    </label>
                                    <label class="btn btn-outline-danger mb-0 font-weight-bold act-lead-pill" data-val="HOT">
                                        <input type="radio" name="lead_status" value="HOT" class="d-none"> HOT
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-7 mt-2 mt-md-0">
                                <div id="leadStatusHint" class="small text-muted">
                                    Pilih <strong>COOL / WARM</strong> untuk pemantauan di Daily Activity, atau <strong>HOT</strong> untuk otomatis masuk ke <strong>Pipeline</strong>.
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3 mb-2">
                            <label class="font-weight-bold mb-0"><i class="fas fa-boxes mr-1"></i> Kebutuhan Produk &amp; Jumlah <small class="text-muted font-weight-normal">(bisa lebih dari 1 produk; wajib min. 1 jika HOT)</small></label>
                            <button type="button" class="btn btn-xs btn-outline-primary" id="btnAddActItem"><i class="fas fa-plus mr-1"></i> Tambah Produk</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white mb-0" id="tblActItems">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 44%;">Produk Master</th>
                                        <th style="width: 31%;">Nama Produk (Manual / Auto)</th>
                                        <th style="width: 20%;">Kebutuhan (Qty)</th>
                                        <th style="width: 5%;"></th>
                                    </tr>
                                </thead>
                                <tbody id="actItemsBody"></tbody>
                            </table>
                        </div>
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
    const actProducts = <?= json_encode(array_map(function ($p) {
        return [
            'id_barang'   => (int)$p['id_barang'],
            'nama_barang' => (string)$p['nama_barang'],
            'nama_satuan' => (string)($p['nama_satuan'] ?: 'unit'),
        ];
    }, $products), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    let oppMap = {};
    let isEditingAct = false;

    function buildProductOptions(selectedId) {
        let h = '<option value="">-- Pilih Master Barang / Ketik Manual --</option>';
        actProducts.forEach(p => {
            const sel = (selectedId && parseInt(selectedId) === p.id_barang) ? 'selected' : '';
            h += `<option value="${p.id_barang}" data-nama="${escHtml(p.nama_barang)}" data-uom="${escHtml(p.nama_satuan)}" ${sel}>${escHtml(p.nama_barang)}</option>`;
        });
        return h;
    }

    function addActItemRow(item) {
        const it = item || {};
        const uom = it.uom || 'unit';
        const qty = (it.qty !== undefined && it.qty !== null && it.qty !== '') ? it.qty : 1;
        const $tr = $(`
            <tr class="act-item-row">
                <td>
                    <select name="item_id_barang[]" class="form-control form-control-sm sel-act-barang">${buildProductOptions(it.id_barang)}</select>
                </td>
                <td>
                    <input type="text" name="item_nama_produk[]" class="form-control form-control-sm inp-act-nama" value="${escHtml(it.nama_produk || '')}" placeholder="Nama produk">
                    <input type="hidden" name="item_uom[]" class="inp-act-uom" value="${escHtml(uom)}">
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="number" step="0.01" min="0.01" name="item_qty[]" class="form-control inp-act-qty" value="${escHtml(qty)}">
                        <div class="input-group-append"><span class="input-group-text lbl-act-uom">${escHtml(uom)}</span></div>
                    </div>
                </td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-xs btn-outline-danger btn-rm-act-item" title="Hapus baris">&times;</button>
                </td>
            </tr>
        `);
        $('#actItemsBody').append($tr);
        if ($.fn.select2) {
            $tr.find('.sel-act-barang').select2({ dropdownParent: $('#modalActivity'), width: '100%' });
        }
    }

    function renderActItems(items) {
        $('#actItemsBody .sel-act-barang').each(function() {
            if ($(this).hasClass('select2-hidden-accessible')) {
                $(this).select2('destroy');
            }
        });
        $('#actItemsBody').empty();
        if (items && items.length) {
            items.forEach(it => addActItemRow(it));
        } else {
            addActItemRow({});
        }
    }

    function setLeadStatus(val) {
        const v = String(val || '').toUpperCase();
        $('input[name="lead_status"]').prop('checked', false);
        $('.act-lead-pill').removeClass('active btn-info btn-warning btn-danger text-white')
            .each(function() {
                const pv = $(this).data('val');
                $(this).addClass(pv === 'COOL' ? 'btn-outline-info' : (pv === 'WARM' ? 'btn-outline-warning' : 'btn-outline-danger'));
            });
        if (v) {
            const $inp = $(`input[name="lead_status"][value="${v}"]`);
            $inp.prop('checked', true);
            const $lbl = $inp.closest('.act-lead-pill');
            $lbl.removeClass('btn-outline-info btn-outline-warning btn-outline-danger')
                .addClass('active ' + (v === 'COOL' ? 'btn-info text-white' : (v === 'WARM' ? 'btn-warning' : 'btn-danger text-white')));
        }
        updateLeadHint();
    }

    function updateLeadHint() {
        const cat = $('#actCategory').val();
        const isNotRealized = (cat === 'Not Realized');
        $('#leadReqStar').toggleClass('d-none', isNotRealized);
        const v = $('input[name="lead_status"]:checked').val() || '';
        const hasOpp = !!$('#actOpp').val();
        let msg = 'Pilih <strong>COOL / WARM</strong> untuk pemantauan di Daily Activity, atau <strong>HOT</strong> untuk otomatis masuk ke <strong>Pipeline</strong>.';
        if (isNotRealized) {
            msg = 'Aktivitas <strong>Not Realized</strong> tidak mengubah status Pipeline.';
        } else if (v === 'HOT' && !hasOpp) {
            msg = '<span class="text-danger font-weight-bold"><i class="fas fa-fire mr-1"></i>HOT:</span> Peluang &amp; daftar produk akan <strong>otomatis masuk ke Pipeline</strong> saat disimpan.';
        } else if (v === 'HOT' && hasOpp) {
            msg = '<span class="text-danger font-weight-bold"><i class="fas fa-sync mr-1"></i>HOT (Follow-up):</span> Opportunity tetap/kembali aktif di Pipeline &amp; daftar produk ikut tersinkron.';
        } else if ((v === 'COOL' || v === 'WARM') && hasOpp) {
            msg = '<span class="text-warning font-weight-bold"><i class="fas fa-sign-out-alt mr-1"></i>Turun Status:</span> Opportunity terkait akan turun ke <strong>' + v + '</strong> dan <strong>otomatis keluar dari Pipeline aktif</strong>.';
        } else if (v === 'COOL' || v === 'WARM') {
            msg = '<span class="text-info font-weight-bold"><i class="fas fa-info-circle mr-1"></i>' + v + ':</span> Tersimpan di Daily Activity beserta kebutuhan produknya (belum masuk Pipeline).';
        }
        $('#leadStatusHint').html(msg);
    }

    function loadProspectContext(pid, selectedPic, selectedOpp, allowAutoPrefill, fallbackPlanItem) {
        if (!pid) return;
        oppMap = {};
        $.getJSON('<?= base_url('marketing_plan/get_prospect_activity_context/') ?>' + pid, function(res) {
            const d = (res && res.data) ? res.data : {};
            let hPic = '<option value="">-- Pilih PIC --</option>';
            (d.pics || []).forEach(p => {
                const s = (selectedPic && parseInt(selectedPic) === parseInt(p.id)) ? 'selected' : '';
                hPic += `<option value="${parseInt(p.id)}" ${s}>${escHtml(p.namapic)} (${escHtml(p.jabatanpic || '-')})</option>`;
            });
            $('#actPic').html(hPic);

            let hOpp = '<option value="">-- Baru / Tidak terikat Opportunity --</option>';
            (d.opportunities || []).forEach(o => {
                oppMap[String(o.id)] = o;
                const s = (selectedOpp && parseInt(selectedOpp) === parseInt(o.id)) ? 'selected' : '';
                const tag = o.funnel_status === 'HOT' ? '[HOT - Pipeline]' : ('[' + o.funnel_status + ' - Non-Pipeline]');
                hOpp += `<option value="${parseInt(o.id)}" ${s}>${escHtml(o.opportunity_code)} - ${escHtml(o.title)} ${escHtml(tag)}</option>`;
            });
            $('#actOpp').html(hOpp);

            if (allowAutoPrefill) {
                if (selectedOpp && oppMap[String(selectedOpp)]) {
                    const o = oppMap[String(selectedOpp)];
                    setLeadStatus(o.funnel_status || 'HOT');
                    if (o.lines && o.lines.length) {
                        renderActItems(o.lines);
                    }
                } else {
                    if (d.last_lead_status) {
                        setLeadStatus(d.last_lead_status);
                    }
                    if (d.last_items && d.last_items.length) {
                        renderActItems(d.last_items);
                    } else if (fallbackPlanItem && (fallbackPlanItem.id_barang || fallbackPlanItem.nama_produk)) {
                        renderActItems([fallbackPlanItem]);
                    }
                }
            }
            updateLeadHint();
        });
    }

    function openActivityModal() {
        isEditingAct = false;
        $('#formActivity')[0].reset();
        $('#actId').val('');
        $('#modalActivityTitle').html('<i class="fas fa-clipboard-list mr-1"></i> Catat Daily Activity Aktual');
        $('#actPlan option[data-temp="1"]').remove();
        $('#actPic').html('<option value="">-- Pilih PIC --</option>');
        $('#actOpp').html('<option value="">-- Baru / Tidak terikat Opportunity --</option>');
        setLeadStatus('');
        renderActItems([]);
        $('#modalActivity').modal('show');
        if ($.fn.select2) {
            $('.select2-act').select2({ dropdownParent: $('#modalActivity'), width: '100%' }).trigger('change.select2');
        }
        $('#actPlan').trigger('change');
    }

    $('#btnNewActivity').on('click', openActivityModal);

    $(document).on('click', '.act-lead-pill', function() {
        setLeadStatus($(this).data('val'));
    });

    $('#btnAddActItem').on('click', function() {
        addActItemRow({});
    });

    $(document).on('click', '.btn-rm-act-item', function() {
        const $tr = $(this).closest('tr');
        const $sel = $tr.find('.sel-act-barang');
        if ($('#actItemsBody tr').length > 1) {
            if ($sel.hasClass('select2-hidden-accessible')) $sel.select2('destroy');
            $tr.remove();
        } else {
            $sel.val('').trigger('change');
            $tr.find('.inp-act-nama').val('');
            $tr.find('.inp-act-uom').val('unit');
            $tr.find('.lbl-act-uom').text('unit');
            $tr.find('.inp-act-qty').val('1');
        }
    });

    $(document).on('change', '.sel-act-barang', function() {
        const $tr = $(this).closest('tr');
        const $opt = $(this).find(':selected');
        if ($opt.val()) {
            $tr.find('.inp-act-nama').val($opt.data('nama') || '');
            const uom = $opt.data('uom') || 'unit';
            $tr.find('.inp-act-uom').val(uom);
            $tr.find('.lbl-act-uom').text(uom);
        }
    });

    $('#actCategory').on('change', updateLeadHint);

    $('#actOpp').on('change', function() {
        if (isEditingAct) {
            updateLeadHint();
            return;
        }
        const oid = $(this).val();
        if (oid && oppMap[String(oid)]) {
            const o = oppMap[String(oid)];
            setLeadStatus(o.funnel_status || 'HOT');
            if (o.lines && o.lines.length) {
                renderActItems(o.lines);
            }
        }
        updateLeadHint();
    });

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
        $('#formActivity [name="actual_pic_name"]').val(a.actual_pic_name || '');
        $('#formActivity [name="activity_owner_id"]').val(a.activity_owner_id || '');
        $('#formActivity [name="followup_owner_id"]').val(a.followup_owner_id || '');
        $('#formActivity [name="is_actual_contact"]').val(String(a.is_actual_contact !== undefined ? a.is_actual_contact : '1'));
        $('#formActivity [name="result_summary"]').val(a.result_summary || '');
        $('#formActivity [name="next_action"]').val(a.next_action || '');
        $('#formActivity [name="next_followup_date"]').val(a.next_followup_date || '');
        $('#formActivity [name="evidence_notes"]').val(a.evidence_notes || '');
        setLeadStatus(a.lead_status || '');
        const editItems = (a.items && a.items.length)
            ? a.items
            : (a.produk_topik ? [{ id_barang: a.id_barang || '', nama_produk: a.produk_topik, uom: 'unit', qty: 1 }] : []);
        $('#modalActivity').modal('show');
        renderActItems(editItems);
        if ($.fn.select2) {
            $('.select2-act').select2({ dropdownParent: $('#modalActivity'), width: '100%' }).trigger('change.select2');
        }
        if (a.prospect_id) {
            loadProspectContext(a.prospect_id, a.actual_pic_id, a.opportunity_id, false, null);
        }
        setTimeout(() => { isEditingAct = false; updateLeadHint(); }, 150);
    });

    $('#actPlan').on('change', function() {
        if (isEditingAct) return;
        const opt = $(this).find(':selected');
        if ($(this).val()) {
            $('#actCategory').val('Planned');
            if (opt.data('prospect')) {
                $('#actProspect').val(opt.data('prospect')).trigger('change.select2');
                $('#actType').val(opt.data('type'));
                const planItem = (opt.data('barang') || opt.data('produk'))
                    ? { id_barang: opt.data('barang') || '', nama_produk: opt.data('produk') || '', uom: 'unit', qty: 1 }
                    : null;
                loadProspectContext(opt.data('prospect'), opt.data('pic'), opt.data('opp'), true, planItem);
            }
        } else {
            $('#actCategory').val('Unplanned');
            updateLeadHint();
        }
    });

    $('#actProspect').on('change', function() {
        if (isEditingAct) return;
        if (!$('#actPlan').val()) {
            loadProspectContext($(this).val(), null, null, true, null);
        }
    });

    <?php if ($preselectedPlanId > 0): ?>
    openActivityModal();
    <?php endif; ?>

    $('#formActivity').on('submit', function(e) {
        e.preventDefault();
        const cat = $('#actCategory').val();
        const lead = $('input[name="lead_status"]:checked').val() || '';
        if (cat !== 'Not Realized' && !lead) {
            Swal.fire('Perhatian', 'Silakan pilih status prospek (COOL / WARM / HOT).', 'warning');
            return;
        }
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
