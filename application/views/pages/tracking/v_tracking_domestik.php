<?php
$total_domestik = count($domestik_list);
$phase_counts   = [1 => 0, 2 => 0, 3 => 0];
$cnt_selesai    = 0;
$cnt_batal      = 0;

foreach ($domestik_list as $r) {
    if (!empty($r->is_batal)) {
        $cnt_batal++;
        continue;
    }
    $m = $metrics_map[$r->id_domestik];
    if ($m['is_all_done']) {
        $cnt_selesai++;
    } else {
        $ap = (int)$m['active_phase'];
        if (isset($phase_counts[$ap])) {
            $phase_counts[$ap]++;
        }
    }
}
?>

<style>
    .dom-kpi-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        text-decoration: none !important;
        display: block;
    }
    .dom-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
    }
    .dom-filter-pill {
        border-radius: 8px;
        font-size: 0.81rem;
        font-weight: 600;
        padding: 5px 12px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #475569;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        transition: all 0.15s ease;
    }
    .dom-filter-pill:hover {
        background: #e2e8f0;
        color: #1e293b;
    }
    .dom-filter-pill.active {
        background: #1e3a8a;
        color: #fff !important;
        border-color: #1e3a8a;
    }
    .stage-mini-dots {
        display: flex;
        gap: 3px;
        margin-top: 5px;
    }
    .stage-mini-dot {
        height: 7px;
        flex: 1;
        border-radius: 2px;
        background: #e2e8f0;
    }
    .stage-mini-dot.selesai { background: #10b981; }
    .stage-mini-dot.proses  { background: #2563eb; }
</style>

<header class="page-header">
    <h2><i class="icons fas fa-truck"></i>&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
</header>

<!-- RINGKASAN KPI 3 FASE + SELESAI -->
<div class="row mb-3">
    <?php foreach ($phase_defs as $pNum => $pDef):
        $isActive = ((string)$filter_phase === (string)$pNum);
        $phaseUrl = base_url('tracking/tracking_domestik?phase=' . $pNum . (!empty($filter_gudang) ? '&gudang=' . urlencode($filter_gudang) : ''));
    ?>
        <div class="col-xl-3 col-md-6 mb-2">
            <a href="<?= $phaseUrl ?>" class="dom-kpi-card" style="border-left: 4px solid <?= $pDef['color'] ?>; <?= $isActive ? 'background:#f0f9ff; border-color:' . $pDef['color'] . ';' : '' ?>">
                <div class="text-muted font-weight-bold" style="font-size:0.74rem; letter-spacing:0.2px;">
                    FASE <?= $pNum ?>: <?= strtoupper($pDef['short']) ?>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <h4 class="mb-0 font-weight-bold" style="color:<?= $pDef['color'] ?>;">
                        <?= $phase_counts[$pNum] ?> <small class="text-muted" style="font-size:0.74rem;">PO</small>
                    </h4>
                    <i class="fas <?= $pDef['icon'] ?>" style="color:<?= $pDef['color'] ?>; opacity:0.65;"></i>
                </div>
                <div class="text-muted" style="font-size:0.72rem;">
                    Tahap <?= min($pDef['stages']) ?><?= count($pDef['stages']) > 1 ? ('–' . max($pDef['stages'])) : '' ?>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
    <div class="col-xl-3 col-md-6 mb-2">
        <a href="<?= base_url('tracking/tracking_domestik' . (!empty($filter_gudang) ? '?gudang=' . urlencode($filter_gudang) : '')) ?>" class="dom-kpi-card" style="border-left: 4px solid #059669;">
            <div class="text-muted font-weight-bold" style="font-size:0.74rem;">SELESAI 6/6</div>
            <div class="d-flex justify-content-between align-items-center mt-1">
                <h4 class="mb-0 font-weight-bold text-success">
                    <?= $cnt_selesai ?> <small class="text-muted" style="font-size:0.74rem;">PO</small>
                </h4>
                <i class="fas fa-check-double text-success" style="opacity:0.7;"></i>
            </div>
            <div class="text-muted" style="font-size:0.72rem;">Total Data: <?= $total_domestik ?> PO</div>
        </a>
    </div>
</div>

<section class="card">
    <header class="card-header">
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap:10px;">
            <div>
                <button type="button" class="btn btn-primary btn-sm font-weight-bold" data-toggle="modal" data-target="#modalAddDomestik">
                    <i class="fas fa-plus-circle mr-1"></i> Tambah Tracking Domestik
                </button>
                <a href="<?= base_url('tracking/export_domestik?gudang=' . urlencode((string)$filter_gudang) . '&phase=' . urlencode((string)$filter_phase)) ?>" class="btn btn-success btn-sm font-weight-bold ml-1">
                    <i class="fas fa-file-excel mr-1"></i> Export Excel (6 Tahap)
                </a>
                <?php if (!empty($filter_phase) || !empty($filter_gudang)): ?>
                    <a href="<?= base_url('tracking/tracking_domestik') ?>" class="btn btn-outline-secondary btn-sm ml-1">
                        <i class="fas fa-times mr-1"></i> Reset Filter
                    </a>
                <?php endif; ?>
            </div>

            <!-- Filter Gudang Tujuan -->
            <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
                <span class="small font-weight-bold text-muted mr-1"><i class="fas fa-warehouse mr-1"></i>Gudang:</span>
                <a href="<?= base_url('tracking/tracking_domestik' . (!empty($filter_phase) ? '?phase=' . urlencode($filter_phase) : '')) ?>" class="dom-filter-pill <?= empty($filter_gudang) ? 'active' : '' ?>">
                    Semua (<?= $total_domestik ?>)
                </a>
                <?php foreach (['Gudang Pusat', 'Gudang Jakarta', 'Gudang Jogja'] as $gName): ?>
                    <a href="<?= base_url('tracking/tracking_domestik?gudang=' . urlencode($gName) . (!empty($filter_phase) ? '&phase=' . urlencode($filter_phase) : '')) ?>" class="dom-filter-pill <?= $filter_gudang === $gName ? 'active' : '' ?>">
                        <?= $gName ?>
                    </a>
                <?php endforeach; ?>
                <?php if ($cnt_batal > 0 || $filter_phase === 'batal'): ?>
                    <a href="<?= base_url('tracking/tracking_domestik?phase=batal' . (!empty($filter_gudang) ? '&gudang=' . urlencode($filter_gudang) : '')) ?>" class="dom-filter-pill <?= $filter_phase === 'batal' ? 'active' : '' ?>" style="<?= $filter_phase === 'batal' ? 'background:#dc2626;border-color:#dc2626;color:#fff;' : 'border-color:#fca5a5;color:#b91c1c;background:#fef2f2;' ?>">
                        <i class="fas fa-ban mr-1"></i> PO Batal (<?= $cnt_batal ?>)
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="card-body">
        <!-- Info Alur 6 Tahap -->
        <div class="mb-3 p-2 rounded" style="background:#f0fdf4; border:1px solid #bbf7d0; font-size:0.79rem; color:#166534;">
            <div>
                <strong><i class="fas fa-tasks text-success mr-1"></i> Alur 6 Tahap PO Supplier Domestik (Terintegrasi Office):</strong>
                Tahap 1 otomatis terhubung dengan <em>PO Supplier Domestik (Office)</em>, Tahap 5 terhubung dengan <em>Penerimaan Warehouse</em>, dan Tahap 6 dapat memilih <em>PBOK (Office)</em>. Semua dokumen mendukung <strong>Link Google Drive</strong>. Klik <strong>Detail (<i class="fas fa-folder-open"></i>)</strong> untuk update checklist tiap tahap.
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover mb-0" id="tableTrackingDomestik" style="font-size:0.83rem;">
                <thead class="thead-dark">
                    <tr>
                        <th width="32" class="text-center">No</th>
                        <th>Kode & PO Supplier</th>
                        <th>Daftar Unit / Barang</th>
                        <th>Ekspedisi & Resi</th>
                        <th width="210">Progress 6 Tahap</th>
                        <th>Gudang Tujuan</th>
                        <th width="190">Keterangan</th>
                        <th width="115" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($domestik_list as $row):
                        $id_enc    = encrypt($row->id_domestik);
                        $m         = $metrics_map[$row->id_domestik];
                        $activeSt  = $m['active_stage'];
                        $stageInfo = $stage_defs[$activeSt] ?? $stage_defs[1];
                        $phaseInfo = $phase_defs[$m['active_phase']] ?? $phase_defs[1];
                        $isBatal   = !empty($row->is_batal);
                    ?>
                        <tr <?= $isBatal ? 'style="background:#fef2f2;"' : '' ?>>
                            <td class="text-center"><?= $no++ ?></td>
                            <td>
                                <a href="<?= base_url('tracking/detail_domestik/' . $id_enc) ?>" class="font-weight-bold text-primary">
                                    <?= htmlspecialchars($row->kode_domestik) ?>
                                </a>
                                <div class="font-weight-bold text-dark mt-1">
                                    PO:
                                    <?php if (!empty($row->id_po_supplier)): ?>
                                        <a href="<?= base_url('purchase_order/show/detail/purchase_order/' . (int)$row->id_po_supplier) ?>" class="text-dark" style="text-decoration:underline;" title="Buka Detail PO Supplier di Office">
                                            <?= htmlspecialchars($row->no_po_supplier) ?> <i class="fas fa-external-link-alt text-primary" style="font-size:0.68rem;"></i>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars($row->no_po_supplier) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted small">
                                    <i class="fas fa-building mr-1"></i><?= htmlspecialchars($row->nama_supplier) ?>
                                </div>
                            </td>
                            <td>
                                <div style="max-width:230px; white-space:normal; line-height:1.35;">
                                    <?= nl2br(htmlspecialchars($row->daftar_unit)) ?>
                                </div>
                            </td>
                            <td>
                                <div class="small"><strong>Ekspedisi:</strong> <?= htmlspecialchars($row->nama_ekspedisi ?: '-') ?></div>
                                <div class="small"><strong>No. Resi:</strong> <?= htmlspecialchars($row->no_resi ?: '-') ?></div>
                            </td>
                            <td>
                                <?php if ($isBatal): ?>
                                    <span class="badge badge-danger p-1" style="font-size:0.75rem;">
                                        <i class="fas fa-ban mr-1"></i> PO BATAL
                                    </span>
                                <?php elseif ($m['is_all_done']): ?>
                                    <span class="badge badge-success p-1" style="font-size:0.75rem;">
                                        <i class="fas fa-check-double mr-1"></i> Selesai Lengkap (6/6)
                                    </span>
                                <?php else: ?>
                                    <span class="badge p-1 text-white" style="background:<?= $phaseInfo['color'] ?>; font-size:0.74rem; white-space:normal; text-align:left;">
                                        <?= htmlspecialchars($stageInfo['label']) ?>
                                    </span>
                                <?php endif; ?>

                                <div class="stage-mini-dots" title="Progress <?= $m['completed_cnt'] ?>/6 tahap (<?= $m['progress_pct'] ?>%)">
                                    <?php for ($s = 1; $s <= 6; $s++):
                                        $stState = $m['step_statuses'][$s] ?? 'belum';
                                    ?>
                                        <span class="stage-mini-dot <?= $stState ?>" title="<?= htmlspecialchars($stage_defs[$s]['label']) ?> (<?= strtoupper($stState) ?>)"></span>
                                    <?php endfor; ?>
                                </div>
                                <div class="d-flex justify-content-between small text-muted mt-1">
                                    <span><?= $m['completed_cnt'] ?>/6 Tahap</span>
                                    <strong><?= $m['progress_pct'] ?>%</strong>
                                </div>
                                <?php if ($m['dur_to_warehouse']['valid']): ?>
                                    <div class="small text-muted">
                                        <i class="fas fa-warehouse mr-1"></i>Ke WH: <strong><?= $m['dur_to_warehouse']['text'] ?></strong>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-info" style="font-size:0.76rem;">
                                    <i class="fas fa-warehouse mr-1"></i><?= htmlspecialchars($row->nama_gudang_tujuan ?: 'Gudang Pusat') ?>
                                </span>
                                <?php if (!empty($row->tgl_estimasi_sampai_gudang) && strpos((string)$row->tgl_estimasi_sampai_gudang, '0000-00-00') === false): ?>
                                    <div class="small text-muted mt-1">
                                        Estimasi WH: <strong><?= date('d/m/Y', strtotime($row->tgl_estimasi_sampai_gudang)) ?></strong>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="max-width:200px; white-space:normal; line-height:1.35; font-size:0.79rem;">
                                    <?php if ($isBatal): ?>
                                        <span class="badge badge-danger mb-1"><i class="fas fa-ban mr-1"></i>PO BATAL</span>
                                        <div class="text-danger font-weight-bold"><?= nl2br(htmlspecialchars($row->alasan_batal ?: '-')) ?></div>
                                        <?php if (!empty($row->batal_at) || !empty($row->nama_pembatal)): ?>
                                            <small class="text-muted d-block mt-1">
                                                <?= !empty($row->batal_at) ? date('d/m/Y H:i', strtotime($row->batal_at)) : '' ?>
                                                <?= !empty($row->nama_pembatal) ? (' • ' . htmlspecialchars($row->nama_pembatal)) : '' ?>
                                            </small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?= !empty($row->keterangan) ? nl2br(htmlspecialchars($row->keterangan)) : '<span class="text-muted">-</span>' ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <a href="<?= base_url('tracking/detail_domestik/' . $id_enc) ?>" class="btn btn-primary btn-sm" title="Buka Checklist 6 Tahap">
                                        <i class="fas fa-folder-open"></i>
                                    </a>
                                    <?php if ($isBatal): ?>
                                        <button type="button" class="btn btn-success btn-sm btn-aktifkan-domestik" data-id="<?= $id_enc ?>" data-kode="<?= htmlspecialchars($row->kode_domestik) ?>" title="Aktifkan Kembali (Batalkan PO Batal)">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-warning btn-sm text-dark btn-batal-domestik"
                                            data-id="<?= $id_enc ?>"
                                            data-kode="<?= htmlspecialchars($row->kode_domestik) ?>"
                                            data-nopo="<?= htmlspecialchars($row->no_po_supplier) ?>"
                                            title="Tandai PO Batal">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-danger btn-sm btn-delete-domestik" data-id="<?= $id_enc ?>" data-kode="<?= htmlspecialchars($row->kode_domestik) ?>" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- MODAL TAMBAH TRACKING DOMESTIK -->
<div class="modal fade" id="modalAddDomestik" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="formAddDomestik" action="<?= base_url('tracking/add_domestik') ?>" method="post">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-truck mr-1"></i> Tambah Data Tracking PO Supplier Domestik
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    <div class="form-group p-2 rounded" style="background:#f1f5f9; border:1px solid #cbd5e1;">
                        <label class="font-weight-bold small text-primary mb-1">
                            <i class="fas fa-link mr-1"></i> Tahap 1: Tarik Otomatis dari PO Supplier Domestik (Office) — Opsional
                        </label>
                        <select name="id_po_supplier" id="selectPoDomestik" class="form-control form-control-sm">
                            <option value="">-- Input Manual atau Pilih PO Supplier dari Office --</option>
                            <?php foreach ($list_po_supplier as $po):
                                $noPoText = !empty($po->no_po) ? $po->no_po : $po->kode_po;
                                $poUrl    = !empty($po->detail_url) ? $po->detail_url : base_url('purchase_order/show/detail/purchase_order/' . $po->id_po);
                                $optVal   = isset($po->select_value) ? $po->select_value : $po->id_po;
                                $srcLabel = !empty($po->source_label) ? $po->source_label : '';
                            ?>
                                <option value="<?= htmlspecialchars($optVal) ?>"
                                    data-nopo="<?= htmlspecialchars($noPoText) ?>"
                                    data-supplier="<?= htmlspecialchars($po->supplier ?: '') ?>"
                                    data-items="<?= htmlspecialchars($po->items_summary ?: '') ?>"
                                    data-items-json="<?= htmlspecialchars(json_encode($po->items ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
                                    data-url="<?= htmlspecialchars($poUrl) ?>">
                                    <?= htmlspecialchars($srcLabel . $noPoText) ?> <?= !empty($po->supplier) ? (' - ' . htmlspecialchars($po->supplier)) : '' ?> (<?= htmlspecialchars(mb_strimwidth((string)$po->items_summary, 0, 55, '...')) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <div id="domPoProductsPickerBox" class="mt-2 pt-2 border-top" style="display:none;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="font-weight-bold small text-dark mb-0">
                                    <i class="fas fa-boxes text-primary mr-1"></i> Pilih Produk dari PO Supplier:
                                </label>
                                <div>
                                    <button type="button" class="btn btn-link btn-sm p-0 mr-2 small" id="btnCheckAllDomItems">Pilih Semua</button>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-muted small" id="btnUncheckAllDomItems">Batal Semua</button>
                                </div>
                            </div>
                            <div id="domPoProductsList" class="bg-white border rounded p-2" style="max-height:170px; overflow-y:auto; font-size:0.82rem;"></div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label class="font-weight-bold">No. PO Supplier <span class="text-danger">*</span></label>
                                <input type="text" name="no_po_supplier" id="dom_no_po" class="form-control" placeholder="Contoh: 001/PPS/GDG/VYM/..." required>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="form-group">
                                <label class="font-weight-bold">Nama Supplier Domestik <span class="text-danger">*</span></label>
                                <input type="text" name="nama_supplier" id="dom_supplier" class="form-control" placeholder="Nama Supplier Domestik" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Daftar Unit / Barang <span class="text-danger">*</span></label>
                        <textarea name="daftar_unit" id="dom_daftar_unit" class="form-control" rows="2" placeholder="Contoh: 5 Unit ..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Link Dokumen PO Supplier (Office / Google Drive)</label>
                        <input type="text" name="doc_po_supplier" id="dom_doc_po" class="form-control form-control-sm" placeholder="Otomatis terisi jika pilih PO Office di atas, atau paste Link Drive...">
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Ekspedisi (Opsional)</label>
                                <input type="text" name="nama_ekspedisi" class="form-control" placeholder="JNE / Cargo / Kurir Internal">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Gudang Tujuan VYM <span class="text-danger">*</span></label>
                                <select name="nama_gudang_tujuan" class="form-control" required>
                                    <option value="Gudang Pusat">Gudang Pusat</option>
                                    <option value="Gudang Jakarta">Gudang Jakarta</option>
                                    <option value="Gudang Jogja">Gudang Jogja</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Estimasi Sampai Gudang</label>
                                <input type="date" name="tgl_estimasi_sampai_gudang" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Catatan Awal</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan tambahan pembelian domestik..."></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Simpan Tracking Domestik
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL PO BATAL -->
<div class="modal fade" id="modalBatalDomestik" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="formBatalDomestik" action="<?= base_url('tracking/batal_domestik') ?>" method="post">
                <input type="hidden" name="id_domestik" id="batal_id_domestik" value="">
                <input type="hidden" name="action" value="batal">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-ban mr-1"></i> Tandai PO Batal
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        <i class="fas fa-info-circle mr-1"></i>
                        Tracking Domestik <strong id="batal_dom_kode_label">-</strong> (PO: <strong id="batal_dom_nopo_label">-</strong>) akan ditandai sebagai <b>PO BATAL</b>.
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Keterangan / Alasan PO Batal <span class="text-danger">*</span></label>
                        <textarea name="alasan_batal" id="batal_dom_alasan_input" class="form-control" rows="3" placeholder="Tuliskan alasan pembatalan PO..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger btn-sm font-weight-bold">
                        <i class="fas fa-ban mr-1"></i> Simpan PO Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof $ !== 'undefined' && $.fn.DataTable) {
            $('#tableTrackingDomestik').DataTable({
                pageLength: 25,
                order: [[0, 'asc']]
            });
        }

        var selPo = document.getElementById('selectPoDomestik');
        var poProductsBox = document.getElementById('domPoProductsPickerBox');
        var poProductsList = document.getElementById('domPoProductsList');

        function syncSelectedDomProducts() {
            if (!poProductsList) return;
            var checked = poProductsList.querySelectorAll('input.chk-dom-product:checked');
            var parts = [];
            var firstSup = '';
            checked.forEach(function(cb) {
                var nama = cb.getAttribute('data-nama') || '';
                var qty = cb.getAttribute('data-qty') || '1';
                var sup = cb.getAttribute('data-sup') || '';
                if (nama) parts.push(nama + ' (' + qty + ')');
                if (!firstSup && sup) firstSup = sup;
            });
            document.getElementById('dom_daftar_unit').value = parts.join(', ');
            if (firstSup) {
                document.getElementById('dom_supplier').value = firstSup;
            }
        }

        if (selPo) {
            selPo.addEventListener('change', function() {
                var opt = selPo.options[selPo.selectedIndex];
                if (!opt || !opt.value) {
                    if (poProductsBox) poProductsBox.style.display = 'none';
                    if (poProductsList) poProductsList.innerHTML = '';
                    return;
                }
                document.getElementById('dom_no_po').value = opt.getAttribute('data-nopo') || '';
                document.getElementById('dom_supplier').value = opt.getAttribute('data-supplier') || '';
                document.getElementById('dom_doc_po').value = opt.getAttribute('data-url') || '';

                var items = [];
                try {
                    items = JSON.parse(opt.getAttribute('data-items-json') || '[]');
                } catch (e) {
                    items = [];
                }

                if (poProductsBox && poProductsList && items.length > 0) {
                    poProductsList.innerHTML = '';
                    items.forEach(function(item, idx) {
                        var wrap = document.createElement('div');
                        wrap.className = 'custom-control custom-checkbox mb-1';

                        var cb = document.createElement('input');
                        cb.type = 'checkbox';
                        cb.className = 'custom-control-input chk-dom-product';
                        cb.id = 'chkDomProd_' + idx;
                        cb.checked = true;
                        cb.setAttribute('data-nama', item.nama_barang || '');
                        cb.setAttribute('data-qty', item.qty || '1');
                        cb.setAttribute('data-sup', item.supplier || '');
                        cb.addEventListener('change', syncSelectedDomProducts);

                        var lbl = document.createElement('label');
                        lbl.className = 'custom-control-label d-block';
                        lbl.htmlFor = cb.id;
                        lbl.style.cursor = 'pointer';

                        var title = document.createElement('strong');
                        title.textContent = item.nama_barang || '-';
                        lbl.appendChild(title);

                        var meta = document.createElement('span');
                        meta.className = 'text-muted ml-1';
                        var metaTxt = '(Qty: ' + (item.qty || '1') + ')';
                        if (item.kode_barang) metaTxt += ' [' + item.kode_barang + ']';
                        if (item.supplier) metaTxt += ' — ' + item.supplier;
                        meta.textContent = metaTxt;
                        lbl.appendChild(meta);

                        wrap.appendChild(cb);
                        wrap.appendChild(lbl);
                        poProductsList.appendChild(wrap);
                    });
                    poProductsBox.style.display = 'block';
                    syncSelectedDomProducts();
                } else {
                    if (poProductsBox) poProductsBox.style.display = 'none';
                    document.getElementById('dom_daftar_unit').value = opt.getAttribute('data-items') || '';
                }
            });
        }

        var btnCheckAll = document.getElementById('btnCheckAllDomItems');
        if (btnCheckAll) {
            btnCheckAll.addEventListener('click', function() {
                if (!poProductsList) return;
                poProductsList.querySelectorAll('input.chk-dom-product').forEach(function(cb) { cb.checked = true; });
                syncSelectedDomProducts();
            });
        }
        var btnUncheckAll = document.getElementById('btnUncheckAllDomItems');
        if (btnUncheckAll) {
            btnUncheckAll.addEventListener('click', function() {
                if (!poProductsList) return;
                poProductsList.querySelectorAll('input.chk-dom-product').forEach(function(cb) { cb.checked = false; });
                syncSelectedDomProducts();
            });
        }

        $('#formAddDomestik').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = form.find('button[type="submit"]');
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        alert(res.msg || 'Berhasil ditambahkan!');
                        window.location.reload();
                    } else {
                        alert(res.msg || 'Gagal menyimpan data.');
                        btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Tracking Domestik');
                    }
                },
                error: function() {
                    alert('Terjadi kesalahan server.');
                    btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Tracking Domestik');
                }
            });
        });

        $(document).on('click', '.btn-batal-domestik', function() {
            $('#batal_id_domestik').val($(this).data('id'));
            $('#batal_dom_kode_label').text($(this).data('kode') || '-');
            $('#batal_dom_nopo_label').text($(this).data('nopo') || '-');
            $('#batal_dom_alasan_input').val('');
            $('#modalBatalDomestik').modal('show');
        });

        $('#formBatalDomestik').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var alasan = $.trim($('#batal_dom_alasan_input').val());
            if (!alasan) {
                alert('Keterangan / alasan PO Batal wajib diisi!');
                return;
            }
            var btn = form.find('button[type="submit"]');
            var origHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        alert(res.msg || 'PO berhasil ditandai sebagai PO BATAL.');
                        window.location.reload();
                    } else {
                        alert(res.msg || 'Gagal menandai PO Batal.');
                        btn.prop('disabled', false).html(origHtml);
                    }
                },
                error: function() {
                    alert('Terjadi kesalahan server.');
                    btn.prop('disabled', false).html(origHtml);
                }
            });
        });

        $(document).on('click', '.btn-aktifkan-domestik', function() {
            var idEnc = $(this).data('id');
            var kode  = $(this).data('kode');
            if (!confirm('Batalkan status PO Batal dan aktifkan kembali Tracking Domestik ' + kode + '?')) return;

            $.ajax({
                url: '<?= base_url('tracking/batal_domestik') ?>',
                type: 'POST',
                data: { id_domestik: idEnc, action: 'aktifkan' },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        alert(res.msg || 'Tracking Domestik diaktifkan kembali.');
                        window.location.reload();
                    } else {
                        alert(res.msg || 'Gagal mengaktifkan kembali.');
                    }
                },
                error: function() {
                    alert('Terjadi kesalahan server.');
                }
            });
        });

        $(document).on('click', '.btn-delete-domestik', function() {
            var idEnc = $(this).data('id');
            var kode  = $(this).data('kode');
            if (!confirm('Hapus data Tracking Domestik ' + kode + '?')) return;

            $.ajax({
                url: '<?= base_url('tracking/delete_domestik/') ?>' + idEnc,
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        window.location.reload();
                    } else {
                        alert(res.msg || 'Gagal menghapus data.');
                    }
                }
            });
        });
    });
</script>
