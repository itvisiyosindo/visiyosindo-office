<?php
$mkt_hero_icon  = 'fas fa-sliders-h';
$mkt_hero_badge = 'Master Konfigurasi Go-Live';
include __DIR__ . '/_ui_theme.php';
?>

<?php
$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$isProbReady = !empty($prob_master['configured']);
$activeTab = $active_tab ?? 'prob';
$selectedMktId = (int)($marketing_id ?? 0);
$configuredMktIds = $configured_mkt_ids ?? [];
$selectedMktNama = 'Standar Default (Semua Marketing)';
foreach (($marketing_users ?? []) as $mu) {
    if ((int)$mu['pengguna_id'] === $selectedMktId) {
        $selectedMktNama = (string)$mu['nama'];
        break;
    }
}
$hasCustomForSelected = $selectedMktId > 0 && !empty($kpi_targets_year);
?>
<style>
#tblKpiTargets th, #tblKpiTargets td { vertical-align: middle; }
#tblKpiTargets .kpi-col-bulan { position: sticky; left: 0; background: #fff; z-index: 2; min-width: 96px; }
#tblKpiTargets thead .kpi-col-bulan { background: #f8fafc; z-index: 3; }
#tblKpiTargets .kpi-num { min-width: 88px; text-align: right; }
#tblKpiTargets .kpi-sel { min-width: 108px; }
#tblKpiTargets .kpi-money { min-width: 150px; text-align: right; }
</style>

<?php if (!$isProbReady): ?>
<div class="alert alert-warning border-left" style="border-left-width: 4px;">
    <strong><i class="fas fa-exclamation-triangle mr-1"></i> Pengesahan Parameter Go-Live Diperlukan (Spec I):</strong>
    Probabilitas resmi <strong>COOL / WARM / HOT</strong> belum disahkan manajemen. Silakan isi nilai resmi dan centang konfirmasi pengesahan di tab <em>Funnel Probability Master</em> agar perhitungan Weighted Pipeline &amp; Weighted Demand Forecast aktif secara resmi.
</div>
<?php else: ?>
<div class="alert alert-success border-left" style="border-left-width: 4px;">
    <strong><i class="fas fa-check-circle mr-1"></i> Funnel Probability Master Aktif:</strong>
    COOL <strong><?= number_format($prob_master['COOL'], 1) ?>%</strong> •
    WARM <strong><?= number_format($prob_master['WARM'], 1) ?>%</strong> •
    HOT <strong><?= number_format($prob_master['HOT'], 1) ?>%</strong>
</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header bg-white pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'prob' ? 'active' : '' ?> font-weight-bold" data-toggle="tab" href="#tabProb"><i class="fas fa-percentage mr-1"></i> Funnel Probability Master</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'targets' ? 'active' : '' ?> font-weight-bold" data-toggle="tab" href="#tabTargets"><i class="fas fa-bullseye mr-1"></i> Target KPI Bulanan (<?= (int)$tahun ?>)</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'ops' ? 'active' : '' ?> font-weight-bold" data-toggle="tab" href="#tabOps"><i class="fas fa-user-shield mr-1"></i> Kewenangan &amp; Aturan Operasional</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'audit' ? 'active' : '' ?> font-weight-bold" data-toggle="tab" href="#tabAudit"><i class="fas fa-history mr-1"></i> Audit Log Konfigurasi</a>
            </li>
        </ul>
    </div>
    <div class="card-body tab-content">
        <!-- TAB 1: FUNNEL PROBABILITY MASTER -->
        <div class="tab-pane fade <?= $activeTab === 'prob' ? 'show active' : '' ?>" id="tabProb">
            <form id="formProbability">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-bold text-info">Probabilitas COOL (%)</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" name="prob_cool" value="<?= htmlspecialchars($cfg['prob_cool']) ?>" placeholder="Misal: 10" required>
                            <textarea class="form-control mt-2" rows="2" name="funnel_criteria_cool" placeholder="Kriteria operasional COOL"><?= htmlspecialchars($cfg['funnel_criteria_cool']) ?></textarea>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-bold text-warning">Probabilitas WARM (%)</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" name="prob_warm" value="<?= htmlspecialchars($cfg['prob_warm']) ?>" placeholder="Misal: 30" required>
                            <textarea class="form-control mt-2" rows="2" name="funnel_criteria_warm" placeholder="Kriteria operasional WARM"><?= htmlspecialchars($cfg['funnel_criteria_warm']) ?></textarea>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-bold text-danger">Probabilitas HOT (%)</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" name="prob_hot" value="<?= htmlspecialchars($cfg['prob_hot']) ?>" placeholder="Misal: 60" required>
                            <textarea class="form-control mt-2" rows="2" name="funnel_criteria_hot" placeholder="Kriteria operasional HOT"><?= htmlspecialchars($cfg['funnel_criteria_hot']) ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="custom-control custom-checkbox mb-2">
                    <input type="checkbox" class="custom-control-input" id="prob_confirmed" name="prob_confirmed" value="1" <?= $cfg['prob_confirmed'] === '1' ? 'checked' : '' ?>>
                    <label class="custom-control-label font-weight-bold" for="prob_confirmed">Disahkan Manajemen sebagai Probabilitas Resmi Go-Live (Spec I.2)</label>
                </div>
                <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" class="custom-control-input" id="sync_active_opportunities" name="sync_active_opportunities" value="1" checked>
                    <label class="custom-control-label" for="sync_active_opportunities">Terapkan probabilitas baru ke seluruh Opportunity aktif (COOL/WARM/HOT) saat ini</label>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Probabilitas Funnel</button>
            </form>
        </div>

        <!-- TAB 2: TARGET KPI MASTER PER MARKETING -->
        <div class="tab-pane fade <?= $activeTab === 'targets' ? 'show active' : '' ?>" id="tabTargets">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
                <div>
                    <h5 class="mb-1 font-weight-bold">
                        Target KPI Bulanan &mdash;
                        <span class="text-primary"><?= htmlspecialchars($selectedMktNama) ?></span>
                        (Tahun <?= (int)$tahun ?>)
                    </h5>
                    <small class="text-muted">
                        <?php if ($selectedMktId > 0): ?>
                            Target khusus untuk <strong><?= htmlspecialchars($selectedMktNama) ?></strong> akan menggantikan Standar Default pada perhitungan KPI &amp; Omzet. Kosongkan indikator yang tidak diberlakukan agar bobot KPI otomatis disesuaikan secara proporsional.
                        <?php else: ?>
                            Pilih nama marketing di sebelah kanan untuk menetapkan target KPI berbeda per marketing. Nilai di <strong>Standar Default</strong> otomatis dipakai sebagai fallback bagi marketing yang belum diatur target khususnya.
                        <?php endif; ?>
                    </small>
                </div>
                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <select id="selectMarketingTarget" class="form-control form-control-sm" style="min-width: 240px;">
                        <option value="0" <?= $selectedMktId === 0 ? 'selected' : '' ?>>Standar Default (Semua Marketing)</option>
                        <?php foreach (($marketing_users ?? []) as $mu):
                            $muId = (int)$mu['pengguna_id'];
                            $isCfg = in_array($muId, $configuredMktIds, true);
                        ?>
                            <option value="<?= $muId ?>" <?= $muId === $selectedMktId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($mu['nama']) ?><?= $isCfg ? ' ★ (Target Khusus)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="selectTahunTarget" class="form-control form-control-sm" style="width: 95px;">
                        <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 2; $y++): ?>
                            <option value="<?= $y ?>" <?= $y === (int)$tahun ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <?php if ($selectedMktId > 0 && !empty($default_targets_year)): ?>
                        <button type="button" id="btnCopyFromDefault" class="btn btn-sm btn-outline-info" title="Tarik angka dari Standar Default ke form marketing ini"><i class="fas fa-download mr-1"></i> Salin dari Default</button>
                    <?php endif; ?>
                    <button type="button" id="btnCopyJanToAll" class="btn btn-sm btn-outline-secondary" title="Salin nilai baris Januari ke seluruh bulan"><i class="fas fa-copy mr-1"></i> Salin Jan ke 12 Bulan</button>
                </div>
            </div>

            <?php if ($selectedMktId > 0 && !$hasCustomForSelected): ?>
                <div class="alert alert-info py-2 px-3 small mb-3">
                    <i class="fas fa-info-circle mr-1"></i>
                    <strong><?= htmlspecialchars($selectedMktNama) ?></strong> belum memiliki target khusus di tahun <?= (int)$tahun ?> (saat ini mengikuti Standar Default). Isi angka di bawah lalu klik <strong>Simpan Target KPI</strong> untuk menetapkan target khusus marketing ini.
                </div>
            <?php endif; ?>

            <form id="formKpiTargets">
                <input type="hidden" name="tahun" value="<?= (int)$tahun ?>">
                <input type="hidden" name="marketing_id" value="<?= $selectedMktId ?>">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm table-striped" id="tblKpiTargets">
                        <thead class="thead-light">
                            <tr class="text-center">
                                <th class="kpi-col-bulan">Bulan</th>
                                <th class="table-primary">Laporan Funnel</th>
                                <th class="table-primary">Penawaran (Min 40)</th>
                                <th class="table-primary">Demo / Pres (Min 4)</th>
                                <th class="table-primary">Closing (Min 4)</th>
                                <th class="table-primary">New Cust (Min 4)</th>
                                <th class="table-primary">Target Omzet (Rp)</th>
                                <th>Visit</th>
                                <th>Consult / FU</th>
                                <th>New Prospect</th>
                                <th>Mode Pipeline</th>
                                <th>Active Pipe (Jml)</th>
                                <th>Active Pipe (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $sumOmzetYear = 0.0;
                        for ($m = 1; $m <= 12; $m++):
                            $r = $kpi_targets_year[$m] ?? [];
                            $pipeValDisp = (isset($r['target_active_pipeline_value']) && $r['target_active_pipeline_value'] !== null && $r['target_active_pipeline_value'] !== '')
                                ? number_format((float)$r['target_active_pipeline_value'], 0, ',', '.')
                                : '';
                            $omzNum = (isset($r['target_omzet']) && $r['target_omzet'] !== null && $r['target_omzet'] !== '') ? (float)$r['target_omzet'] : null;
                            $omzDisp = $omzNum !== null ? number_format($omzNum, 0, ',', '.') : '';
                            if ($omzNum !== null) {
                                $sumOmzetYear += $omzNum;
                            }
                        ?>
                            <tr data-month="<?= $m ?>">
                                <td class="font-weight-bold text-nowrap kpi-col-bulan"><?= $namaBulan[$m] ?></td>
                                <td><input type="number" min="0" step="1" class="form-control form-control-sm kpi-inp kpi-num" data-col="target_laporan_funnel" name="months[<?= $m ?>][target_laporan_funnel]" value="<?= htmlspecialchars((string)($r['target_laporan_funnel'] ?? '')) ?>" placeholder="22"></td>
                                <td><input type="number" min="0" step="1" class="form-control form-control-sm kpi-inp kpi-num" data-col="target_penawaran" name="months[<?= $m ?>][target_penawaran]" value="<?= htmlspecialchars((string)($r['target_penawaran'] ?? '')) ?>" placeholder="40"></td>
                                <td><input type="number" min="0" step="1" class="form-control form-control-sm kpi-inp kpi-num" data-col="target_presentation_demo" name="months[<?= $m ?>][target_presentation_demo]" value="<?= htmlspecialchars((string)($r['target_presentation_demo'] ?? '')) ?>" placeholder="4"></td>
                                <td><input type="number" min="0" step="1" class="form-control form-control-sm kpi-inp kpi-num" data-col="target_closing_count" name="months[<?= $m ?>][target_closing_count]" value="<?= htmlspecialchars((string)($r['target_closing_count'] ?? '')) ?>" placeholder="4"></td>
                                <td><input type="number" min="0" step="1" class="form-control form-control-sm kpi-inp kpi-num" data-col="target_new_customer" name="months[<?= $m ?>][target_new_customer]" value="<?= htmlspecialchars((string)($r['target_new_customer'] ?? '')) ?>" placeholder="4"></td>
                                <td><input type="text" inputmode="numeric" class="form-control form-control-sm kpi-inp kpi-money omzet-month-inp" data-col="target_omzet" name="months[<?= $m ?>][target_omzet]" value="<?= htmlspecialchars($omzDisp) ?>" placeholder="0"></td>
                                <td><input type="number" min="0" step="1" class="form-control form-control-sm kpi-inp kpi-num" data-col="target_visit" name="months[<?= $m ?>][target_visit]" value="<?= htmlspecialchars((string)($r['target_visit'] ?? '')) ?>" placeholder="0"></td>
                                <td><input type="number" min="0" step="1" class="form-control form-control-sm kpi-inp kpi-num" data-col="target_consultation_followup" name="months[<?= $m ?>][target_consultation_followup]" value="<?= htmlspecialchars((string)($r['target_consultation_followup'] ?? '')) ?>" placeholder="0"></td>
                                <td><input type="number" min="0" step="1" class="form-control form-control-sm kpi-inp kpi-num" data-col="target_new_prospect" name="months[<?= $m ?>][target_new_prospect]" value="<?= htmlspecialchars((string)($r['target_new_prospect'] ?? '')) ?>" placeholder="0"></td>
                                <td>
                                    <select class="form-control form-control-sm kpi-inp kpi-sel" data-col="active_pipeline_mode" name="months[<?= $m ?>][active_pipeline_mode]">
                                        <option value="count" <?= ($r['active_pipeline_mode'] ?? 'count') === 'count' ? 'selected' : '' ?>>Jumlah</option>
                                        <option value="value" <?= ($r['active_pipeline_mode'] ?? 'count') === 'value' ? 'selected' : '' ?>>Nilai Rp</option>
                                    </select>
                                </td>
                                <td><input type="number" min="0" step="1" class="form-control form-control-sm kpi-inp kpi-num" data-col="target_active_pipeline_count" name="months[<?= $m ?>][target_active_pipeline_count]" value="<?= htmlspecialchars((string)($r['target_active_pipeline_count'] ?? '')) ?>" placeholder="0"></td>
                                <td><input type="text" inputmode="numeric" class="form-control form-control-sm kpi-inp kpi-money" data-col="target_active_pipeline_value" name="months[<?= $m ?>][target_active_pipeline_value]" value="<?= htmlspecialchars($pipeValDisp) ?>" placeholder="0"></td>
                            </tr>
                        <?php endfor; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-light font-weight-bold">
                                <td colspan="6" class="text-right">Total Target Omzet Tahunan &mdash; <?= htmlspecialchars($selectedMktNama) ?>:</td>
                                <td id="totalOmzetTahunanLabel" class="text-right text-primary">Rp <?= rupiah($sumOmzetYear) ?: '0' ?></td>
                                <td colspan="6"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1"></i> Simpan Target KPI <?= htmlspecialchars($selectedMktNama) ?> (<?= (int)$tahun ?>)</button>
            </form>
        </div>

        <!-- TAB 3: KEWENANGAN & ATURAN OPERASIONAL -->
        <div class="tab-pane fade <?= $activeTab === 'ops' ? 'show active' : '' ?>" id="tabOps">
            <form id="formOperational">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Pejabat Verifikator Daily Activity (Spec D2 &amp; I.4)</label>
                            <select name="verifier_user_ids[]" class="form-control select2-multi" multiple>
                                <?php foreach ($active_users as $u): ?>
                                    <option value="<?= (int)$u['pengguna_id'] ?>" <?= in_array((int)$u['pengguna_id'], $verifier_ids, true) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($u['nama'] . ($u['jabatan'] ? ' — ' . $u['jabatan'] : '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Jika kosong, default otomatis diberikan kepada Admin / GM / Eksekutif.</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Pejabat Validator Closing CLOSED-WON (Spec D6 &amp; I.5)</label>
                            <select name="closing_validator_user_ids[]" class="form-control select2-multi" multiple>
                                <?php foreach ($active_users as $u): ?>
                                    <option value="<?= (int)$u['pengguna_id'] ?>" <?= in_array((int)$u['pengguna_id'], $validator_ids, true) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($u['nama'] . ($u['jabatan'] ? ' — ' . $u['jabatan'] : '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Menyetujui pengajuan CLOSED-WON sebelum Opportunity keluar pipeline aktif.</small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-bold">Metode Alokasi Target Harian (Spec I.3)</label>
                            <select name="daily_target_method" class="form-control">
                                <option value="working_days" <?= $cfg['daily_target_method'] === 'working_days' ? 'selected' : '' ?>>Hari Kerja (Senin–Jumat)</option>
                                <option value="calendar_days" <?= $cfg['daily_target_method'] === 'calendar_days' ? 'selected' : '' ?>>Hari Kalender (28–31 hari)</option>
                                <option value="custom_days" <?= $cfg['daily_target_method'] === 'custom_days' ? 'selected' : '' ?>>Jumlah Hari Kustom</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label class="font-weight-bold">Hari Kustom</label>
                            <input type="number" min="1" max="31" name="daily_target_custom_days" class="form-control" value="<?= htmlspecialchars($cfg['daily_target_custom_days']) ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label class="font-weight-bold">Overdue Alert (Hari)</label>
                            <input type="number" min="1" max="365" name="overdue_days_threshold" class="form-control" value="<?= htmlspecialchars($cfg['overdue_days_threshold']) ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label class="font-weight-bold">Cap Maks KPI (%)</label>
                            <input type="number" min="100" max="200" name="kpi_cap_max" class="form-control" value="<?= htmlspecialchars($cfg['kpi_cap_max']) ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label class="font-weight-bold">Tanggal Cut-Off</label>
                            <input type="number" min="1" max="31" name="cutoff_day" class="form-control" value="<?= htmlspecialchars($cfg['cutoff_day']) ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Jenis Dokumen Bukti Closing Resmi (1 per baris, Spec D6)</label>
                            <textarea name="closing_doc_types_text" rows="4" class="form-control"><?= htmlspecialchars(implode("\n", $closing_doc_types)) ?></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Kebijakan Pengakuan Omzet Realisasi (Spec I.6 &amp; M)</label>
                            <textarea name="revenue_recognition_note" rows="4" class="form-control"><?= htmlspecialchars($cfg['revenue_recognition_note']) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="enable_wa_notif" name="enable_wa_notif" value="1" <?= ($cfg['enable_wa_notif'] ?? '1') === '1' ? 'checked' : '' ?>>
                                <label class="custom-control-label font-weight-bold" for="enable_wa_notif"><i class="fab fa-whatsapp text-success mr-1"></i> Aktifkan Notifikasi WhatsApp (Approval Weekly Plan, Transfer, Closing, Revisi &amp; Overdue)</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Token Cron Rekap Overdue (&gt;30 Hari)</label>
                            <input type="text" name="cron_overdue_token" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($cfg['cron_overdue_token'] ?? 'vym_mkt_overdue_2026')) ?>">
                            <small class="text-muted">URL Cron: <code><?= base_url('marketing_dashboard/cron_overdue_wa?token=' . urlencode((string)($cfg['cron_overdue_token'] ?? 'vym_mkt_overdue_2026'))) ?></code></small>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Parameter Operasional</button>
            </form>
        </div>

        <!-- TAB 4: AUDIT LOG -->
        <div class="tab-pane fade" id="tabAudit">
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Event</th>
                            <th>Parameter</th>
                            <th>Nilai Lama</th>
                            <th>Nilai Baru</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($audit_logs)): ?>
                        <tr><td colspan="6" class="text-center text-muted">Belum ada perubahan konfigurasi tercatat.</td></tr>
                    <?php else: foreach ($audit_logs as $log): ?>
                        <tr>
                            <td class="text-nowrap"><?= htmlspecialchars($log['changed_at']) ?></td>
                            <td><?= htmlspecialchars($log['changed_by_name'] ?: '-') ?></td>
                            <td><span class="badge badge-info"><?= htmlspecialchars($log['event_type']) ?></span></td>
                            <td><code><?= htmlspecialchars((string)$log['field_name']) ?></code></td>
                            <td><small><?= htmlspecialchars(substr((string)$log['old_value'], 0, 120)) ?></small></td>
                            <td><small><?= htmlspecialchars(substr((string)$log['new_value'], 0, 120)) ?></small></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery && $.fn.select2) {
        $('.select2-multi').select2({ width: '100%', placeholder: 'Pilih pejabat...' });
    }

    const defaultTargetsYear = <?= json_encode($default_targets_year ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function parseRpInput(v) {
        const s = String(v || '').replace(/[^0-9]/g, '');
        return s === '' ? 0 : parseInt(s, 10);
    }
    function fmtRpInput(v) {
        const s = String(v || '').replace(/[^0-9]/g, '');
        if (s === '') return '';
        return parseInt(s, 10).toLocaleString('id-ID');
    }

    function navigateTargets() {
        const thn = $('#selectTahunTarget').val();
        const mkt = $('#selectMarketingTarget').val() || '0';
        window.location.href = '<?= base_url('marketing_config') ?>?tahun=' + encodeURIComponent(thn) + '&marketing_id=' + encodeURIComponent(mkt) + '&tab=targets';
    }
    $('#selectTahunTarget, #selectMarketingTarget').on('change', navigateTargets);

    $(document).on('input', '.kpi-money', function() {
        const raw = $(this).val();
        const fmt = fmtRpInput(raw);
        if (raw !== fmt) $(this).val(fmt);
    });

    function recalcYearOmzet() {
        let sum = 0;
        $('.omzet-month-inp').each(function() {
            sum += parseRpInput($(this).val());
        });
        $('#totalOmzetTahunanLabel').text('Rp ' + Math.round(sum).toLocaleString('id-ID'));
    }
    $(document).on('input', '.omzet-month-inp', recalcYearOmzet);

    $('#btnCopyFromDefault').on('click', function() {
        for (let m = 1; m <= 12; m++) {
            const d = defaultTargetsYear[m] || {};
            const $tr = $('tr[data-month="' + m + '"]');
            ['target_laporan_funnel', 'target_penawaran', 'target_visit', 'target_presentation_demo', 'target_consultation_followup', 'target_new_prospect', 'target_active_pipeline_count', 'target_closing_count', 'target_new_customer'].forEach(col => {
                $tr.find('.kpi-inp[data-col="' + col + '"]').val(d[col] != null ? d[col] : '');
            });
            $tr.find('.kpi-inp[data-col="active_pipeline_mode"]').val(d.active_pipeline_mode || 'count');
            ['target_active_pipeline_value', 'target_omzet'].forEach(col => {
                const n = d[col] != null && d[col] !== '' ? Math.round(Number(d[col])) : '';
                $tr.find('.kpi-inp[data-col="' + col + '"]').val(n !== '' ? n.toLocaleString('id-ID') : '');
            });
        }
        recalcYearOmzet();
    });

    $('#btnCopyJanToAll').on('click', function() {
        const janRow = $('tr[data-month="1"]');
        janRow.find('.kpi-inp').each(function() {
            const col = $(this).data('col');
            const val = $(this).val();
            $('tr[data-month]').not('[data-month="1"]').find('.kpi-inp[data-col="' + col + '"]').val(val);
        });
        recalcYearOmzet();
    });

    function bindAjaxForm(selector, url, reloadUrl) {
        $(selector).on('submit', function(e) {
            e.preventDefault();
            $.post(url, $(this).serialize(), function(res) {
                if (res && res.status === 'success') {
                    Swal.fire('Berhasil', res.message, 'success').then(() => {
                        if (reloadUrl) {
                            window.location.href = reloadUrl();
                        } else {
                            location.reload();
                        }
                    });
                } else {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Terjadi kesalahan', 'error');
                }
            }, 'json').fail(function() {
                Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
            });
        });
    }

    bindAjaxForm('#formProbability', '<?= base_url('marketing_config/save_probability') ?>');
    bindAjaxForm('#formOperational', '<?= base_url('marketing_config/save_operational') ?>');
    bindAjaxForm('#formKpiTargets', '<?= base_url('marketing_config/save_kpi_targets') ?>', () => {
        const thn = $('#selectTahunTarget').val();
        const mkt = $('#selectMarketingTarget').val() || '0';
        return '<?= base_url('marketing_config') ?>?tahun=' + encodeURIComponent(thn) + '&marketing_id=' + encodeURIComponent(mkt) + '&tab=targets';
    });
});
</script>
