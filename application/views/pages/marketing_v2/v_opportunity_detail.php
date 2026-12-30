<?php
$mkt_hero_icon  = 'fas fa-briefcase';
$mkt_hero_badge = 'Opportunity 360';
include __DIR__ . '/_ui_theme.php';
?>

<?php
$opp = $detail['opportunity'];
$lines = $detail['lines'];
$stockInfo = $detail['stock_info'];
$quotations = $detail['quotations'];
$activities = $detail['activities'];
$auditLogs = $detail['audit_logs'];
$snapshots = $detail['snapshots'];
$badgeMap = [
    'COOL' => 'badge-info', 'WARM' => 'badge-warning', 'HOT' => 'badge-danger',
    'CLOSED-WON' => 'badge-success', 'CLOSED-LOST' => 'badge-secondary'
];
$isClosedWon  = ($opp['funnel_status'] === 'CLOSED-WON' && $opp['closing_validation_status'] === 'VALIDATED');
$isClosedLost = ($opp['funnel_status'] === 'CLOSED-LOST');
$isLocked     = ($isClosedWon || $isClosedLost);
?>

<?php if (!empty($opp['is_overdue'])): ?>
<div class="alert alert-danger py-2">
    <i class="fas fa-exclamation-circle mr-1"></i> <strong>Follow-up Overdue Alert (Spec D3/H11):</strong>
    Opportunity ini tidak memiliki kontak aktual tercatat selama <strong><?= (int)$opp['days_since_contact'] ?> hari kalender</strong>. Hanya kontak aktual melalui Daily Activity Verified yang memperbarui tanggal kontak terakhir.
</div>
<?php endif; ?>

<!-- HEADER RINGKASAN OPPORTUNITY -->
<div class="card mb-3">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-7">
                <div class="d-flex align-items-center mb-1" style="gap: 8px;">
                    <span class="badge <?= $badgeMap[$opp['funnel_status']] ?? 'badge-secondary' ?> px-2 py-1"><?= htmlspecialchars($opp['funnel_status']) ?> (<?= number_format((float)$opp['closing_probability'], 0) ?>%)</span>
                    <code><?= htmlspecialchars($opp['opportunity_code']) ?></code>
                    <?php if (!empty($opp['customer_code'])): ?>
                        <span class="badge badge-success">Customer: <?= htmlspecialchars($opp['customer_code']) ?></span>
                    <?php endif; ?>
                </div>
                <h4 class="font-weight-bold mb-1"><?= htmlspecialchars($opp['title']) ?></h4>
                <div class="text-muted small">
                    Prospect: <a href="<?= base_url('marketing_pipeline/prospect_360/' . (int)$opp['prospect_id']) ?>" class="font-weight-bold"><?= htmlspecialchars($opp['prospect_nama']) ?></a>
                    • Owner: <strong><?= htmlspecialchars($opp['owner_nama'] ?: '-') ?></strong>
                    • Expected Closing: <strong><?= htmlspecialchars($opp['expected_closing_date'] ?: '-') ?></strong>
                    • Kontak Aktual Terakhir: <strong><?= htmlspecialchars($opp['last_actual_contact_date'] ?: 'Belum ada') ?></strong>
                </div>
                <?php if (!empty($opp['next_action'])): ?>
                    <div class="mt-2 small"><span class="badge badge-light border">Next Action:</span> <?= htmlspecialchars($opp['next_action']) ?> <?= $opp['next_followup_date'] ? '(' . htmlspecialchars($opp['next_followup_date']) . ')' : '' ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-5 text-md-right mt-3 mt-md-0">
                <div class="small text-muted">Gross Opportunity Value</div>
                <h3 class="font-weight-bold text-dark mb-0">Rp <?= rupiah($opp['opportunity_value']) ?: '0' ?></h3>
                <div class="small text-primary font-weight-bold mb-2">Weighted Value: Rp <?= rupiah($opp['weighted_value']) ?: '0' ?></div>
                <?php if ($is_owner_or_mgr && !$isLocked): ?>
                    <button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#modalFunnel"><i class="fas fa-exchange-alt mr-1"></i> Update Funnel</button>
                    <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#modalShiftClosing"><i class="fas fa-calendar-alt mr-1"></i> Geser Closing</button>
                    <button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#modalSubmitClosing"><i class="fas fa-trophy mr-1"></i> Ajukan Closing</button>
                <?php elseif ($isClosedLost): ?>
                    <span class="badge badge-secondary px-2 py-1"><i class="fas fa-lock mr-1"></i> CLOSED-LOST (Final — buat aktivitas baru jika ada kebutuhan lagi)</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($opp['closing_validation_status'] === 'PENDING'): ?>
        <div class="alert alert-warning mt-3 mb-0 d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <strong><i class="fas fa-hourglass-half mr-1"></i> Pengajuan Closing Menunggu Validasi:</strong>
                Dokumen: <strong><?= htmlspecialchars($opp['closing_doc_type']) ?></strong> • Nilai: <strong>Rp <?= rupiah($opp['closing_validated_value']) ?></strong> • Tgl: <?= htmlspecialchars($opp['closing_date']) ?>
                <?php if (!empty($opp['closing_evidence_path'])): ?>
                    • <a href="<?= base_url($opp['closing_evidence_path']) ?>" target="_blank" class="font-weight-bold">Lihat Bukti</a>
                <?php endif; ?>
            </div>
            <?php if ($can_validate): ?>
            <div class="mt-2 mt-md-0">
                <button type="button" class="btn btn-sm btn-success btn-validate-closing" data-decision="VALIDATED"><i class="fas fa-check mr-1"></i> Validasi CLOSED-WON</button>
                <button type="button" class="btn btn-sm btn-danger btn-validate-closing" data-decision="REJECTED"><i class="fas fa-times mr-1"></i> Tolak</button>
            </div>
            <?php endif; ?>
        </div>
        <?php elseif ($isClosedWon): ?>
        <div class="alert alert-success mt-3 mb-0">
            <i class="fas fa-check-circle mr-1"></i> <strong>CLOSED-WON Tervalidasi</strong> oleh <?= htmlspecialchars($opp['validator_nama'] ?: '-') ?> pada <?= htmlspecialchars($opp['closing_validated_at']) ?> (Nilai Validated: Rp <?= rupiah($opp['closing_validated_value']) ?>).
            <span class="d-block small mt-1">Sesuai Spec M: Status CLOSED-WON telah memindahkan kebutuhan ke Confirmed Orders dan keluar dari pipeline aktif. <strong>Omzet realisasi</strong> hanya bertambah setelah Invoice POSTED diinput oleh Accounting.</span>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- DETAIL TABS -->
<div class="card">
    <div class="card-header bg-white pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item"><a class="nav-link active font-weight-bold" data-toggle="tab" href="#tabLines"><i class="fas fa-boxes mr-1"></i> Rencana Kebutuhan Order (<?= count($lines) ?>)</a></li>
            <li class="nav-item"><a class="nav-link font-weight-bold" data-toggle="tab" href="#tabQuotes"><i class="fas fa-file-invoice mr-1"></i> Quotations / SPH (<?= count($quotations) ?>)</a></li>
            <li class="nav-item"><a class="nav-link font-weight-bold" data-toggle="tab" href="#tabActs"><i class="fas fa-tasks mr-1"></i> Aktivitas (<?= count($activities) ?>)</a></li>
            <li class="nav-item"><a class="nav-link font-weight-bold" data-toggle="tab" href="#tabHistory"><i class="fas fa-history mr-1"></i> Funnel &amp; Forecast History (<?= count($auditLogs) ?>)</a></li>
        </ul>
    </div>
    <div class="card-body tab-content">
        <!-- TAB 1: PRODUCT LINES & DELIVERY SCHEDULE (SPEC L) -->
        <div class="tab-pane fade show active" id="tabLines">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <small class="text-muted">Stok ditampilkan read-only (sync: <?= htmlspecialchars($stockInfo['synced_at'] ?: '-') ?>) dan tidak otomatis mereservasi stok (Spec G &amp; L8).</small>
                <?php if ($is_owner_or_mgr && !$isClosedWon): ?>
                    <button type="button" class="btn btn-sm btn-success" id="btnAddLine"><i class="fas fa-plus mr-1"></i> Tambah / Edit Produk</button>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>Produk &amp; Kategori</th>
                            <th class="text-right">Rencana / Conf Qty</th>
                            <th class="text-right">Stok Read-Only</th>
                            <th class="text-right">Est. Harga / Total</th>
                            <th>Target Order vs Delivery</th>
                            <th>Budget &amp; Pengadaan</th>
                            <th>Status Kebutuhan</th>
                            <th>Delivery Schedule</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($lines)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-3">Belum ada rencana kebutuhan produk.</td></tr>
                    <?php else: foreach ($lines as $ln):
                        $avail = !empty($ln['id_barang']) ? ($stockInfo['items'][(int)$ln['id_barang']]['available_stock'] ?? 0) : null;
                        $stockLow = ($avail !== null && $avail < (float)$ln['rencana_qty']);
                    ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($ln['nama_produk']) ?></strong>
                                <?php if (!empty($ln['brand'])): ?>
                                    <span class="badge badge-light border ml-1"><?= htmlspecialchars($ln['brand']) ?></span>
                                <?php endif; ?><br>
                                <small class="text-muted"><?= htmlspecialchars($ln['kategori'] ?: '-') ?> • <?= htmlspecialchars($ln['alasan_order'] ?: '-') ?></small>
                                <?php if (!empty($ln['catatan_kesiapan'])):
                                    $ckTxt = (string)$ln['catatan_kesiapan'];
                                    $ckShort = strlen($ckTxt) > 70 ? substr($ckTxt, 0, 67) . '...' : $ckTxt;
                                ?>
                                    <br><small class="text-info"><i class="fas fa-info-circle"></i> <?= htmlspecialchars($ckShort) ?></small>
                                <?php endif; ?>
                                <?php if (!empty($ln['evidence_path'])): ?>
                                    <br><a href="<?= base_url($ln['evidence_path']) ?>" target="_blank" class="badge badge-outline-primary"><i class="fas fa-paperclip"></i> Evidence</a>
                                <?php endif; ?>
                            </td>
                            <td class="text-right text-nowrap">
                                <strong><?= number_format((float)$ln['rencana_qty'], 2) ?></strong> <?= htmlspecialchars($ln['uom']) ?>
                                <?php if ((float)$ln['confirmed_qty'] > 0): ?>
                                    <br><span class="badge badge-success">Conf: <?= number_format((float)$ln['confirmed_qty'], 2) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right text-nowrap">
                                <?php if ($avail !== null): ?>
                                    <span class="badge <?= $stockLow ? 'badge-danger' : 'badge-success' ?>"><?= number_format($avail, 0) ?> <?= htmlspecialchars($ln['uom']) ?></span>
                                    <?= $stockLow ? '<br><small class="text-danger">Risiko stok kurang</small>' : '' ?>
                                <?php else: ?>
                                    <small class="text-muted">Non-katalog</small>
                                <?php endif; ?>
                            </td>
                            <td class="text-right text-nowrap">
                                <small>@ Rp <?= rupiah($ln['est_unit_price']) ?: '0' ?></small><br>
                                <strong>Rp <?= rupiah($ln['est_total_value']) ?: '0' ?></strong>
                            </td>
                            <td class="text-nowrap">
                                <small>Order: <strong><?= htmlspecialchars($ln['target_order_date'] ?: '-') ?></strong></small><br>
                                <small>Delivery: <strong><?= htmlspecialchars($ln['expected_delivery_date'] ?: '-') ?></strong></small>
                                <?= $ln['lead_time_days'] !== null ? '<br><small class="text-muted">LT: ' . (int)$ln['lead_time_days'] . ' hr</small>' : '' ?>
                            </td>
                            <td>
                                <span class="badge badge-light border"><?= htmlspecialchars($ln['budget_status']) ?></span>
                                <?php if (!empty($ln['sumber_anggaran'])): ?>
                                    <br><small class="text-dark">Sumber: <?= htmlspecialchars($ln['sumber_anggaran']) ?></small>
                                <?php endif; ?><br>
                                <small class="text-muted"><?= htmlspecialchars($ln['proses_pengadaan'] ?: '-') ?></small>
                            </td>
                            <td>
                                <span class="badge badge-info"><?= htmlspecialchars($ln['status_kebutuhan']) ?></span><br>
                                <small class="text-muted">Konf: <?= htmlspecialchars($ln['last_confirmation_date'] ?: '-') ?></small>
                            </td>
                            <td>
                                <?php if (!empty($ln['schedules'])): ?>
                                    <?php foreach ($ln['schedules'] as $sc): ?>
                                        <small class="d-block"><?= htmlspecialchars($sc['delivery_date']) ?>: <strong><?= number_format((float)$sc['qty'], 2) ?></strong> (<?= htmlspecialchars($sc['status']) ?>)</small>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <small class="text-muted">Single delivery</small>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if ($is_owner_or_mgr): ?>
                                    <button type="button" class="btn btn-xs btn-outline-info btn-schedule"
                                        data-line='<?= htmlspecialchars(json_encode($ln), ENT_QUOTES, 'UTF-8') ?>'
                                        title="Atur Pengiriman Bertahap (Spec L4/L6)"><i class="fas fa-truck"></i></button>
                                    <?php if (!$isClosedWon): ?>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-edit-line"
                                        data-line='<?= htmlspecialchars(json_encode($ln), ENT_QUOTES, 'UTF-8') ?>' title="Edit Line"><i class="fas fa-edit"></i></button>
                                    <button type="button" class="btn btn-xs btn-outline-danger btn-del-line" data-id="<?= (int)$ln['id'] ?>" title="Hapus"><i class="fas fa-trash"></i></button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: QUOTATIONS / SPH (SPEC D6) -->
        <div class="tab-pane fade" id="tabQuotes">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <small class="text-muted">Hubungkan SPH yang sudah ada atau catat Quotation beserta histori revisi.</small>
                <?php if ($is_owner_or_mgr): ?>
                    <button type="button" class="btn btn-sm btn-primary" id="btnNewQuotation"><i class="fas fa-plus mr-1"></i> Catat / Tautkan Quotation</button>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>Kode &amp; No Quotation</th>
                            <th>Rev</th>
                            <th>Tanggal / Berlaku</th>
                            <th class="text-right">Subtotal / Diskon / Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($quotations)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Belum ada Quotation terkait Opportunity ini.</td></tr>
                    <?php else: foreach ($quotations as $q): ?>
                        <tr>
                            <td>
                                <code><?= htmlspecialchars($q['quotation_code']) ?></code> — <strong><?= htmlspecialchars($q['quotation_no']) ?></strong>
                                <?php if (!empty($q['sph_id'])): ?>
                                    <a href="<?= base_url('sph/detail/' . encrypt($q['sph_id'])) ?>" target="_blank" class="badge badge-info ml-1">Buka SPH</a>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><span class="badge badge-light border">Rev <?= (int)$q['revision_no'] ?></span></td>
                            <td class="text-nowrap"><?= htmlspecialchars($q['quotation_date']) ?> s/d <?= htmlspecialchars($q['valid_until'] ?: '-') ?></td>
                            <td class="text-right text-nowrap">
                                <small class="text-muted">Sub: Rp <?= rupiah($q['subtotal']) ?: '0' ?> | Disk: Rp <?= rupiah($q['discount']) ?: '0' ?></small><br>
                                <strong>Rp <?= rupiah($q['total_amount']) ?: '0' ?></strong>
                            </td>
                            <td><span class="badge badge-primary"><?= htmlspecialchars($q['status']) ?></span></td>
                            <td class="text-nowrap">
                                <?php if ($is_owner_or_mgr): ?>
                                    <select class="form-control form-control-sm d-inline-block sel-qt-status" data-id="<?= (int)$q['id'] ?>" style="width: 110px;">
                                        <?php foreach (['Draft', 'Sent', 'Revised', 'Won', 'Lost', 'Expired'] as $qs): ?>
                                            <option value="<?= $qs ?>" <?= $q['status'] === $qs ? 'selected' : '' ?>><?= $qs ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn btn-xs btn-outline-info btn-revise-qt ml-1"
                                        data-qt='<?= htmlspecialchars(json_encode($q), ENT_QUOTES, 'UTF-8') ?>'
                                        title="Buat Revisi Baru (Spec D6)"><i class="fas fa-code-branch"></i> Revisi</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 3: AKTIVITAS -->
        <div class="tab-pane fade" id="tabActs">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr><th>Kode</th><th>Tanggal</th><th>Pelaksana</th><th>Jenis / Kategori</th><th>Hasil</th><th>Verifikasi</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($activities)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Belum ada Daily Activity terkait Opportunity ini.</td></tr>
                    <?php else: foreach ($activities as $a): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($a['activity_code']) ?></code></td>
                            <td class="text-nowrap"><?= htmlspecialchars($a['actual_date']) ?></td>
                            <td><?= htmlspecialchars($a['activity_owner_nama'] ?: '-') ?></td>
                            <td><span class="badge badge-info"><?= htmlspecialchars($a['activity_type']) ?></span> <span class="badge badge-light border"><?= htmlspecialchars($a['execution_category']) ?></span><?= !empty($a['lead_status']) ? ' <span class="badge ' . ($a['lead_status'] === 'HOT' ? 'badge-danger' : ($a['lead_status'] === 'WARM' ? 'badge-warning' : 'badge-info')) . '">' . htmlspecialchars($a['lead_status']) . '</span>' : '' ?></td>
                            <td><small><?= htmlspecialchars($a['result_summary']) ?></small></td>
                            <td><span class="badge <?= $a['verification_status'] === 'Verified' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars($a['verification_status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 4: AUDIT & SNAPSHOT HISTORY -->
        <div class="tab-pane fade" id="tabHistory">
            <h6 class="font-weight-bold">Audit Trail &amp; Funnel History (Immutable — Spec G)</h6>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr><th>Waktu</th><th>User</th><th>Event</th><th>Field</th><th>Nilai Lama → Baru</th><th>Alasan</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($auditLogs as $log): ?>
                        <tr>
                            <td class="text-nowrap"><?= htmlspecialchars($log['changed_at']) ?></td>
                            <td><?= htmlspecialchars($log['changed_by_name'] ?: '-') ?></td>
                            <td><span class="badge badge-secondary"><?= htmlspecialchars($log['event_type']) ?></span></td>
                            <td><code><?= htmlspecialchars((string)$log['field_name']) ?></code></td>
                            <td><small><?= htmlspecialchars((string)$log['old_value']) ?> → <strong><?= htmlspecialchars((string)$log['new_value']) ?></strong></small></td>
                            <td><small><?= htmlspecialchars((string)$log['reason']) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h6 class="font-weight-bold">Forecast Snapshots (Spec L4 &amp; L7)</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr><th>Tanggal Snapshot</th><th>Trigger</th><th>Produk</th><th>Funnel</th><th class="text-right">Qty / Weighted</th><th class="text-right">Value / Weighted</th><th>Closing / Order / Delivery</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($snapshots as $sn): ?>
                        <tr>
                            <td class="text-nowrap"><?= htmlspecialchars($sn['snapshot_date']) ?></td>
                            <td><small><?= htmlspecialchars((string)$sn['snapshot_reason']) ?></small></td>
                            <td><small><?= htmlspecialchars((string)$sn['nama_produk']) ?></small></td>
                            <td><span class="badge badge-light border"><?= htmlspecialchars($sn['funnel_status']) ?> (<?= number_format((float)$sn['closing_probability'], 0) ?>%)</span></td>
                            <td class="text-right text-nowrap"><?= number_format((float)$sn['rencana_qty'], 2) ?> / <?= number_format((float)$sn['weighted_qty'], 2) ?></td>
                            <td class="text-right text-nowrap">Rp <?= rupiah($sn['est_total_value']) ?: '0' ?> / Rp <?= rupiah($sn['weighted_value']) ?: '0' ?></td>
                            <td class="text-nowrap"><small>Cls: <?= $sn['expected_closing_month'] ?: '-' ?> | Ord: <?= $sn['target_order_month'] ?: '-' ?> | Del: <?= $sn['expected_delivery_month'] ?: '-' ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL UPDATE FUNNEL -->
<div class="modal fade" id="modalFunnel" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formFunnel">
                <input type="hidden" name="opportunity_id" value="<?= (int)$opp['id'] ?>">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title font-weight-bold">Update Tahap Funnel — <?= htmlspecialchars($opp['opportunity_code']) ?></h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Tahap Funnel Baru</label>
                        <select name="funnel_status" id="ufStatus" class="form-control" required>
                            <option value="HOT" <?= $opp['funnel_status'] === 'HOT' ? 'selected' : '' ?>>HOT — Aktif di Pipeline (<?= number_format($prob_master['HOT'], 0) ?>%)</option>
                            <option value="WARM" <?= $opp['funnel_status'] === 'WARM' ? 'selected' : '' ?>>WARM — Turun &amp; Keluar dari Pipeline</option>
                            <option value="COOL" <?= $opp['funnel_status'] === 'COOL' ? 'selected' : '' ?>>COOL — Turun &amp; Keluar dari Pipeline</option>
                            <option value="CLOSED-LOST" <?= $opp['funnel_status'] === 'CLOSED-LOST' ? 'selected' : '' ?>>CLOSED-LOST (Gagal)</option>
                        </select>
                        <small class="text-muted">Menurunkan ke COOL/WARM mengeluarkan peluang dari Pipeline aktif. Untuk CLOSED-WON wajib gunakan tombol "Ajukan Closing".</small>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Alasan Perubahan Status</label>
                        <input type="text" name="reason" class="form-control" placeholder="Misal: RS meminta quotation resmi & bahas anggaran">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Next Action (Wajib jika HOT)</label>
                        <input type="text" name="next_action" class="form-control" value="<?= htmlspecialchars((string)$opp['next_action']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Next Follow-up Date (Wajib jika HOT)</label>
                        <input type="date" name="next_followup_date" class="form-control" value="<?= htmlspecialchars((string)$opp['next_followup_date']) ?>">
                    </div>
                    <div class="form-group d-none" id="ufLossWrap">
                        <label class="font-weight-bold text-danger">Loss Reason (Wajib jika CLOSED-LOST)</label>
                        <textarea name="loss_reason" rows="2" class="form-control" placeholder="Catat alasan peluang gagal"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning font-weight-bold">Simpan Funnel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL GESER EXPECTED CLOSING -->
<div class="modal fade" id="modalShiftClosing" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formShiftClosing">
                <input type="hidden" name="opportunity_id" value="<?= (int)$opp['id'] ?>">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">Geser Expected Closing Date (Spec D4/K6)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Tanggal Expected Closing Baru <span class="text-danger">*</span></label>
                        <input type="date" name="expected_closing_date" class="form-control" value="<?= htmlspecialchars((string)$opp['expected_closing_date']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Alasan Pergeseran Bulan Forecast <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="2" class="form-control" required placeholder="Misal: Penyesuaian jadwal anggaran customer"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info">Simpan Pergeseran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL PRODUCT LINE (SPEC L2) -->
<div class="modal fade" id="modalLine" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="formLine" enctype="multipart/form-data">
                <input type="hidden" name="opportunity_id" value="<?= (int)$opp['id'] ?>">
                <input type="hidden" name="id" id="lnId">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Rencana Kebutuhan Order (Opportunity Product Line)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label class="font-weight-bold">Produk Master</label>
                                <select name="id_barang" id="lnBarang" class="form-control">
                                    <option value="">-- Pilih dari Master Barang (opsional) --</option>
                                    <?php foreach ($products as $p): ?>
                                        <option value="<?= (int)$p['id_barang'] ?>" data-nama="<?= htmlspecialchars($p['nama_barang']) ?>" data-kat="<?= htmlspecialchars($p['nama_kategori']) ?>" data-uom="<?= htmlspecialchars($p['nama_satuan']) ?>"><?= htmlspecialchars($p['nama_barang']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Nama Produk <span class="text-danger">*</span></label>
                                <input type="text" name="nama_produk" id="lnNama" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Brand / Merk</label>
                                <input type="text" name="brand" id="lnBrand" class="form-control" placeholder="Misal: Mindray / GE">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Rencana Qty <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="rencana_qty" id="lnQty" class="form-control" value="1" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Satuan (UoM)</label>
                                <input type="text" name="uom" id="lnUom" class="form-control" value="unit">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Estimasi Harga / Unit (Rp)</label>
                                <input type="text" inputmode="numeric" name="est_unit_price" id="lnPrice" class="form-control mkt-rp-input" value="" placeholder="Contoh: 500.000.000" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Target Order Date</label>
                                <input type="date" name="target_order_date" id="lnOrderDate" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Expected Delivery Date</label>
                                <input type="date" name="expected_delivery_date" id="lnDeliveryDate" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Lead Time (Hari)</label>
                                <input type="number" min="0" name="lead_time_days" id="lnLeadTime" class="form-control" placeholder="Misal: 45">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Tgl Konfirmasi Terakhir</label>
                                <input type="date" name="last_confirmation_date" id="lnLastConf" class="form-control" value="<?= date('Y-m-d') ?>">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Alasan Order</label>
                                <select name="alasan_order" id="lnAlasan" class="form-control">
                                    <option value="Pembelian Baru">Pembelian Baru</option>
                                    <option value="Penggantian Alat">Penggantian Alat</option>
                                    <option value="Penambahan Kapasitas">Penambahan Kapasitas</option>
                                    <option value="Ekspansi Ruangan/Cabang">Ekspansi Ruangan/Cabang</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Status Kebutuhan</label>
                                <select name="status_kebutuhan" id="lnStatusKeb" class="form-control">
                                    <option value="Belum Terkonfirmasi">Belum Terkonfirmasi</option>
                                    <option value="Terindikasi">Terindikasi</option>
                                    <option value="Terkonfirmasi">Terkonfirmasi</option>
                                    <option value="Berubah">Berubah</option>
                                    <option value="Ditunda">Ditunda</option>
                                    <option value="Dibatalkan">Dibatalkan</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Status Budget</label>
                                <select name="budget_status" id="lnBudget" class="form-control">
                                    <option value="Belum Diketahui">Belum Diketahui</option>
                                    <option value="Pengajuan">Pengajuan</option>
                                    <option value="Tersedia/Disetujui">Tersedia/Disetujui</option>
                                    <option value="Tidak Tersedia">Tidak Tersedia</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Sumber Anggaran</label>
                                <input type="text" name="sumber_anggaran" id="lnSumberAnggaran" class="form-control" placeholder="Misal: APBD / DAK / BLUD / Internal RS">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Proses Pengadaan</label>
                                <select name="proses_pengadaan" id="lnPengadaan" class="form-control">
                                    <option value="Swasta/Direct Purchase">Swasta / Direct Purchase</option>
                                    <option value="Tender/E-Purchasing">Tender / E-Purchasing</option>
                                    <option value="Pengadaan Pemerintah">Pengadaan Pemerintah</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Activity ID Terkait</label>
                                <select name="last_activity_id" id="lnLastAct" class="form-control">
                                    <option value="">-- Opsional --</option>
                                    <?php foreach ($activities as $ac): ?>
                                        <option value="<?= (int)$ac['id'] ?>"><?= htmlspecialchars($ac['activity_code'] . ' (' . $ac['actual_date'] . ')') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Catatan Kesiapan (Ruangan / Listrik / Perizinan)</label>
                                <input type="text" name="catatan_kesiapan" id="lnCatatanKesiapan" class="form-control" placeholder="Misal: Ruangan radiologi siap, perizinan BAPETEN proses">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Alasan Perubahan (Audit Log)</label>
                                <input type="text" name="reason" id="lnReason" class="form-control" placeholder="Alasan perubahan qty/harga/jadwal (bila edit)">
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Lampiran Evidence Kebutuhan (Opsional)</label>
                        <input type="file" name="line_evidence" class="form-control-file">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan Product Line</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL DELIVERY SCHEDULE BERTAHAP (SPEC L4/L6) -->
<div class="modal fade" id="modalSchedule" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="formSchedule">
                <input type="hidden" name="opportunity_line_id" id="schLineId">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">Jadwal Pengiriman Bertahap — <span id="schProdName"></span></h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small">Total kuantitas seluruh jadwal pengiriman tidak boleh melebihi <strong id="schMaxQty"></strong> (Spec L4 &amp; L9.5).</div>
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Tanggal Delivery</th><th>Qty</th><th>Status</th><th>Catatan</th><th></th></tr></thead>
                        <tbody id="schBody"></tbody>
                    </table>
                    <button type="button" class="btn btn-xs btn-outline-primary" id="btnAddSchRow"><i class="fas fa-plus"></i> Tambah Tahap</button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info">Simpan Jadwal Pengiriman</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL QUOTATION (SPEC D6) -->
<div class="modal fade" id="modalQuotation" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formQuotation">
                <input type="hidden" name="opportunity_id" value="<?= (int)$opp['id'] ?>">
                <input type="hidden" name="parent_quotation_id" id="qtParentId" value="">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalQuotationTitle">Catat / Tautkan Quotation (SPH)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small d-none" id="qtRevInfo"></div>
                    <div class="form-group">
                        <label class="font-weight-bold">Tautkan SPH Eksisting (Opsional)</label>
                        <select name="sph_id" id="qtSph" class="form-control">
                            <option value="">-- Tanpa link SPH / Input Manual --</option>
                            <?php foreach ($sph_list as $sp): ?>
                                <option value="<?= (int)$sp['id'] ?>" data-no="<?= htmlspecialchars($sp['nomor_surat']) ?>" data-tgl="<?= htmlspecialchars($sp['tanggal_surat']) ?>">
                                    <?= htmlspecialchars($sp['nomor_surat'] . ' - ' . $sp['nama_penerima'] . ' (' . $sp['tanggal_surat'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Nomor Quotation / SPH <span class="text-danger">*</span></label>
                        <input type="text" name="quotation_no" id="qtNo" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Tanggal Quotation</label>
                                <input type="date" name="quotation_date" id="qtDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Berlaku Hingga</label>
                                <input type="date" name="valid_until" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Subtotal (Rp)</label>
                                <input type="text" inputmode="numeric" name="subtotal" class="form-control mkt-rp-input" value="<?= (float)$opp['opportunity_value'] > 0 ? number_format((float)$opp['opportunity_value'], 0, ',', '.') : '' ?>" placeholder="0" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Diskon (Rp)</label>
                                <input type="text" inputmode="numeric" name="discount" class="form-control mkt-rp-input" value="" placeholder="0" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Status</label>
                        <select name="status" class="form-control">
                            <option value="Sent">Sent</option>
                            <option value="Draft">Draft</option>
                            <option value="Won">Won</option>
                            <option value="Lost">Lost</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Catatan</label>
                        <input type="text" name="notes" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Quotation</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL AJUKAN CLOSING (SPEC D6) -->
<div class="modal fade" id="modalSubmitClosing" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formSubmitClosing" enctype="multipart/form-data">
                <input type="hidden" name="opportunity_id" value="<?= (int)$opp['id'] ?>">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-trophy mr-1"></i> Ajukan Closing (Pending Validasi)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small">
                        Pengajuan closing akan masuk antrean Validator Closing. Status <strong>CLOSED-WON</strong> menandai peluang berhasil di sistem Marketing — pencatatan omzet realisasi tetap terpisah melalui Invoice POSTED Accounting (Spec M).
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Jenis Dokumen Bukti Closing <span class="text-danger">*</span></label>
                        <select name="closing_doc_type" class="form-control" required>
                            <?php foreach ($closing_doc_types as $dt): ?>
                                <option value="<?= htmlspecialchars($dt) ?>"><?= htmlspecialchars($dt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Nilai Transaksi Closing (Rp) <span class="text-danger">*</span></label>
                        <input type="text" inputmode="numeric" name="closing_validated_value" class="form-control mkt-rp-input" value="<?= (float)$opp['opportunity_value'] > 0 ? number_format((float)$opp['opportunity_value'], 0, ',', '.') : '' ?>" placeholder="Contoh: 500.000.000" autocomplete="off" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Tanggal Closing</label>
                        <input type="date" name="closing_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Unggah Dokumen Pendukung (PO/Kontrak/SPK)</label>
                        <input type="file" name="closing_evidence" class="form-control-file">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Catatan Closing</label>
                        <textarea name="closing_notes" rows="2" class="form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Kirim Pengajuan Closing</button>
                </div>
            </form>
        </div>
    </div>
</div>
</div><!-- /.mkt-v2 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    $('#ufStatus').on('change', function() {
        $('#ufLossWrap').toggleClass('d-none', $(this).val() !== 'CLOSED-LOST');
    });

    function postReload(sel, url) {
        $(sel).on('submit', function(e) {
            e.preventDefault();
            $.post(url, $(this).serialize(), function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    }
    postReload('#formFunnel', '<?= base_url('marketing_pipeline/update_funnel') ?>');
    postReload('#formShiftClosing', '<?= base_url('marketing_pipeline/shift_closing') ?>');
    postReload('#formSchedule', '<?= base_url('marketing_pipeline/save_schedules') ?>');
    postReload('#formQuotation', '<?= base_url('marketing_pipeline/save_quotation') ?>');

    $('#formLine').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '<?= base_url('marketing_pipeline/save_line') ?>',
            type: 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }
        });
    });

    $('#btnAddLine').on('click', function() {
        $('#formLine')[0].reset();
        $('#lnId').val('');
        $('#lnLastConf').val('<?= date('Y-m-d') ?>');
        $('#modalLine').modal('show');
    });

    $('#lnBarang').on('change', function() {
        const opt = $(this).find(':selected');
        if (opt.val()) {
            $('#lnNama').val(opt.data('nama'));
            $('#lnUom').val(opt.data('uom') || 'unit');
        }
    });

    $(document).on('click', '.btn-edit-line', function() {
        const ln = $(this).data('line');
        $('#lnId').val(ln.id);
        $('#lnBarang').val(ln.id_barang || '');
        $('#lnNama').val(ln.nama_produk);
        $('#lnBrand').val(ln.brand || '');
        $('#lnQty').val(ln.rencana_qty);
        $('#lnUom').val(ln.uom || 'unit');
        const prNum = Math.round(Number(ln.est_unit_price) || 0);
        $('#lnPrice').val(prNum > 0 ? prNum.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '');
        $('#lnOrderDate').val(ln.target_order_date || '');
        $('#lnDeliveryDate').val(ln.expected_delivery_date || '');
        $('#lnLeadTime').val(ln.lead_time_days !== null ? ln.lead_time_days : '');
        $('#lnLastConf').val(ln.last_confirmation_date || '<?= date('Y-m-d') ?>');
        $('#lnAlasan').val(ln.alasan_order || 'Pembelian Baru');
        $('#lnStatusKeb').val(ln.status_kebutuhan || 'Belum Terkonfirmasi');
        $('#lnBudget').val(ln.budget_status || 'Belum Diketahui');
        $('#lnSumberAnggaran').val(ln.sumber_anggaran || '');
        $('#lnPengadaan').val(ln.proses_pengadaan || 'Swasta/Direct Purchase');
        $('#lnLastAct').val(ln.last_activity_id || '');
        $('#lnCatatanKesiapan').val(ln.catatan_kesiapan || '');
        $('#lnReason').val('');
        $('#modalLine').modal('show');
    });

    $(document).on('click', '.btn-del-line', function() {
        const id = $(this).data('id');
        Swal.fire({ title: 'Hapus produk ini dari Opportunity?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus' }).then(r => {
            if (!r.isConfirmed && !r.value) return;
            $.post('<?= base_url('marketing_pipeline/delete_line') ?>', { line_id: id }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });

    const escHtml = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    $(document).on('input', '.mkt-rp-input', function() {
        const cleaned = String($(this).val() || '').replace(/,\d{1,2}$/, '').replace(/[^\d]/g, '').replace(/^0+(?=\d)/, '');
        const formatted = cleaned ? cleaned.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
        if ($(this).val() !== formatted) $(this).val(formatted);
    });
    function appendSchRow(d, q, st, n) {
        $('#schBody').append(`<tr>
            <td><input type="date" name="delivery_date[]" class="form-control form-control-sm" value="${escHtml(d || '')}" required></td>
            <td><input type="number" step="0.01" min="0.01" name="qty[]" class="form-control form-control-sm" value="${escHtml(q || '')}" required></td>
            <td><select name="status[]" class="form-control form-control-sm">
                <option value="Planned" ${st === 'Planned' ? 'selected' : ''}>Planned</option>
                <option value="Confirmed" ${st === 'Confirmed' ? 'selected' : ''}>Confirmed</option>
                <option value="Delivered" ${st === 'Delivered' ? 'selected' : ''}>Delivered</option>
            </select></td>
            <td><input type="text" name="notes[]" class="form-control form-control-sm" value="${escHtml(n || '')}"></td>
            <td><button type="button" class="btn btn-xs btn-outline-danger" onclick="$(this).closest('tr').remove()">&times;</button></td>
        </tr>`);
    }

    $(document).on('click', '.btn-schedule', function() {
        const ln = $(this).data('line');
        $('#schLineId').val(ln.id);
        $('#schProdName').text(ln.nama_produk);
        $('#schMaxQty').text(ln.rencana_qty + ' ' + (ln.uom || 'unit'));
        $('#schBody').empty();
        if (ln.schedules && ln.schedules.length) {
            ln.schedules.forEach(s => appendSchRow(s.delivery_date, s.qty, s.status, s.notes));
        } else {
            appendSchRow(ln.expected_delivery_date || '', ln.rencana_qty, 'Planned', '');
        }
        $('#modalSchedule').modal('show');
    });
    $('#btnAddSchRow').on('click', () => appendSchRow('', '', 'Planned', ''));

    $('#btnNewQuotation').on('click', function() {
        $('#formQuotation')[0].reset();
        $('#qtParentId').val('');
        $('#modalQuotationTitle').text('Catat / Tautkan Quotation (SPH)');
        $('#qtRevInfo').addClass('d-none').text('');
        $('#modalQuotation').modal('show');
    });

    $(document).on('click', '.btn-revise-qt', function() {
        const q = $(this).data('qt');
        $('#formQuotation')[0].reset();
        $('#qtParentId').val(q.id || '');
        $('#modalQuotationTitle').text('Buat Revisi Quotation ' + (q.quotation_no || ''));
        $('#qtRevInfo').removeClass('d-none').html('Membuat <strong>Rev ' + ((parseInt(q.revision_no || 1) + 1)) + '</strong> dari <code>' + escHtml(q.quotation_code) + '</code>. Versi sebelumnya akan otomatis ditandai <strong>Revised</strong>.');
        $('#qtSph').val(q.sph_id || '');
        $('#qtNo').val(q.quotation_no || '');
        $('#qtDate').val('<?= date('Y-m-d') ?>');
        $('#formQuotation [name="subtotal"]').val(q.subtotal || 0);
        $('#formQuotation [name="discount"]').val(q.discount || 0);
        $('#formQuotation [name="status"]').val('Sent');
        $('#formQuotation [name="notes"]').val('');
        $('#modalQuotation').modal('show');
    });

    $('#qtSph').on('change', function() {
        const o = $(this).find(':selected');
        if (o.val()) {
            $('#qtNo').val(o.data('no'));
            if (o.data('tgl')) $('#qtDate').val(o.data('tgl'));
        }
    });

    $(document).on('change', '.sel-qt-status', function() {
        $.post('<?= base_url('marketing_pipeline/update_quotation_status') ?>', { id: $(this).data('id'), status: $(this).val() }, function(res) {
            Swal.fire(res.status === 'success' ? 'Diperbarui' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error');
        }, 'json');
    });

    $('#formSubmitClosing').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '<?= base_url('marketing_pipeline/submit_closing') ?>',
            type: 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }
        });
    });

    $(document).on('click', '.btn-validate-closing', function() {
        const dec = $(this).data('decision');
        Swal.fire({
            title: dec === 'VALIDATED' ? 'Validasi CLOSED-WON Opportunity ini?' : 'Tolak Pengajuan Closing?',
            input: 'text',
            inputPlaceholder: 'Catatan Validator',
            showCancelButton: true,
            confirmButtonText: dec === 'VALIDATED' ? 'Ya, Validasi CLOSED-WON' : 'Ya, Tolak'
        }).then(r => {
            if (!r.isConfirmed && r.dismiss) return;
            $.post('<?= base_url('marketing_pipeline/validate_closing') ?>', {
                opportunity_id: <?= (int)$opp['id'] ?>,
                decision: dec,
                notes: r.value || ''
            }, function(res) {
                Swal.fire(res.status === 'success' ? 'Berhasil' : 'Gagal', res.message, res.status === 'success' ? 'success' : 'error').then(() => { if (res.status === 'success') location.reload(); });
            }, 'json');
        });
    });
});
</script>
