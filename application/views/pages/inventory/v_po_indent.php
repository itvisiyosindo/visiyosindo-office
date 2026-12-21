<header class="page-header">
    <h2><i class="fas fa-layer-group mr-1"></i> <?= htmlspecialchars($page_title) ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= htmlspecialchars($page_desc) ?></span></li>
        </ol>
    </div>
</header>

<style>
    .pi-stat-card { background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:14px 16px; }
    .pi-stat-label { font-size:11px; text-transform:uppercase; font-weight:700; color:#64748b; letter-spacing:.4px; }
    .pi-stat-val { font-size:24px; font-weight:800; color:#0f172a; line-height:1.2; margin-top:4px; }
    .pi-badge { display:inline-block; padding:3px 8px; border-radius:12px; font-size:11px; font-weight:700; }
    .pi-st-0 { background:#fef3c7; color:#92400e; }
    .pi-st-1 { background:#dbeafe; color:#1e40af; }
    .pi-st-2 { background:#dcfce7; color:#166534; }
    .pi-st-9 { background:#fee2e2; color:#991b1b; }
    .pi-guide-flow { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; margin-bottom:16px; }
    .pi-guide-flow-item { display:flex; align-items:center; gap:6px; font-size:12px; font-weight:700; color:#1e293b; }
    .pi-guide-flow-num { width:22px; height:22px; border-radius:50%; background:#2563eb; color:#fff; display:inline-flex; align-items:center; justify-content:center; font-size:11px; font-weight:800; flex-shrink:0; }
    .pi-guide-flow-arrow { color:#94a3b8; font-size:12px; }
    .pi-guide-step { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px 16px; margin-bottom:12px; }
    .pi-guide-step-head { display:flex; align-items:center; gap:10px; margin-bottom:10px; }
    .pi-guide-step-num { width:28px; height:28px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; font-weight:800; font-size:13px; color:#fff; flex-shrink:0; }
    .pi-guide-step-title { font-size:14.5px; font-weight:700; color:#0f172a; margin:0; }
    .pi-guide-subcard { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; height:100%; font-size:13px; color:#334155; }
    .pi-guide-list { margin:0; padding-left:18px; color:#334155; font-size:13.2px; line-height:1.7; }
    .pi-guide-list li { margin-bottom:4px; }
    .pi-guide-list li:last-child { margin-bottom:0; }
</style>

<!-- RINGKASAN -->
<div class="row mb-3">
    <div class="col-md-3 col-sm-6 mb-2">
        <div class="pi-stat-card" style="border-left:4px solid #f59e0b;">
            <div class="pi-stat-label">Menunggu Konfirmasi Forecast</div>
            <div class="pi-stat-val text-warning"><?= (int) ($statCounts['waiting_fc'] ?? 0) ?> <small style="font-size:12px;color:#64748b;font-weight:600;">PO Indent</small></div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-2">
        <div class="pi-stat-card" style="border-left:4px solid #0284c7;">
            <div class="pi-stat-label">Proses / Siap PO Supplier</div>
            <div class="pi-stat-val text-info"><?= (int) ($statCounts['in_fc'] ?? 0) ?> / <?= (int) ($statCounts['ready_po'] ?? 0) ?> <small style="font-size:12px;color:#64748b;font-weight:600;">Forecast / Siap</small></div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-2">
        <div class="pi-stat-card" style="border-left:4px solid #2563eb;">
            <div class="pi-stat-label">Sudah Masuk PO Supplier</div>
            <div class="pi-stat-val text-primary"><?= (int) $statCounts['in_po'] ?> <small style="font-size:12px;color:#64748b;font-weight:600;">PO terkunci</small></div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-2">
        <div class="pi-stat-card" style="border-left:4px solid #16a34a;">
            <div class="pi-stat-label">Selesai / Diterima</div>
            <div class="pi-stat-val text-success"><?= (int) $statCounts['done'] ?> <small style="font-size:12px;color:#64748b;font-weight:600;">PO</small></div>
        </div>
    </div>
</div>

<!-- REKAP KONSOLIDASI PER BARANG -->
<?php if (!empty($rekapBarang)): ?>
<div class="card mb-3" style="border:1px solid #cbd5e1;">
    <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap" style="background:#f8fafc;">
        <strong class="text-dark"><i class="fas fa-boxes text-success mr-1"></i> Rekap Barang Indent — Tidak Ada Forecast (Siap Langsung ke PO Supplier)</strong>
        <small class="text-muted">Klik "Pilih" pada baris barang untuk langsung mencentang seluruh PO Indent terkait</small>
    </div>
    <div class="card-body p-2">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12.5px;">
                <thead class="thead-light">
                    <tr>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th class="text-center">Jml PO</th>
                        <th class="text-center">Total Qty</th>
                        <th>Rincian Customer</th>
                        <th class="text-center" style="width:110px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekapBarang as $rb): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($rb['kode_barang']) ?></code></td>
                        <td><strong><?= htmlspecialchars($rb['nama_barang']) ?></strong></td>
                        <td><?= htmlspecialchars($rb['kategori_indent']) ?></td>
                        <td class="text-center"><?= (int) $rb['jumlah_po'] ?></td>
                        <td class="text-center"><span class="badge badge-warning text-dark" style="font-size:12px;"><?= (int) $rb['total_qty'] ?></span></td>
                        <td><small><?= htmlspecialchars(implode(', ', $rb['customers'])) ?></small></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-xs btn-outline-primary btn-select-group" data-ids="<?= htmlspecialchars(implode(',', $rb['indent_ids'])) ?>">
                                <i class="fas fa-check-double mr-1"></i> Pilih
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- TABEL DAFTAR PO INDENT -->
<div class="card">
    <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap" style="gap:8px; background:#fff;">
        <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
            <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnAjukanKePoSupplier" disabled>
                <i class="fas fa-file-export mr-1"></i> Ajukan ke 1 PO Supplier (<span id="lblSelectedCount">0</span> dipilih)
            </button>
            <?php if (!empty($can_add_manual_indent)): ?>
            <button type="button" class="btn btn-sm btn-success font-weight-bold" id="btnTambahIndent">
                <i class="fas fa-plus mr-1"></i> Tambah Manual
            </button>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-info font-weight-bold" id="btnTarikPoPending">
                <i class="fas fa-download mr-1"></i> Tarik dari Arsip Lama
            </button>
            <a href="<?= base_url('inventory_new/show/list/po_pending') ?>" class="btn btn-sm btn-outline-secondary font-weight-bold" title="Buka halaman arsip PO Pending manual sebelumnya">
                <i class="fas fa-archive mr-1"></i> Arsip PO Pending Lama
            </a>
            <a href="<?= base_url('forecast/show/list') ?>" class="btn btn-sm btn-warning font-weight-bold text-dark" title="Buka halaman Konfirmasi / Approval PO Forecast">
                <i class="fas fa-chart-line mr-1"></i> Konfirmasi PO Forecast
            </a>
            <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold" data-toggle="modal" data-target="#modalPanduanPoIndent">
                <i class="fas fa-question-circle mr-1"></i> Panduan
            </button>
        </div>
        <form method="get" action="<?= site_url('po_indent') ?>" class="form-inline" style="gap:6px;">
            <select name="forecast_status" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="all" <?= ($filterFcStatus ?? 'all') === 'all' ? 'selected' : '' ?>>Semua Status Forecast</option>
                <option value="menunggu_konfirmasi" <?= ($filterFcStatus ?? 'all') === 'menunggu_konfirmasi' ? 'selected' : '' ?>>Menunggu Konfirmasi Forecast</option>
                <option value="proses_forecast" <?= ($filterFcStatus ?? 'all') === 'proses_forecast' ? 'selected' : '' ?>>Proses TTD Forecast</option>
                <option value="disetujui_forecast" <?= ($filterFcStatus ?? 'all') === 'disetujui_forecast' ? 'selected' : '' ?>>Sudah Masuk PO Forecast</option>
                <option value="tanpa_forecast" <?= ($filterFcStatus ?? 'all') === 'tanpa_forecast' ? 'selected' : '' ?>>Tidak Ada Forecast (Siap PO Supplier)</option>
            </select>
            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="0" <?= $filterStatus === '0' ? 'selected' : '' ?>>Menunggu Konsolidasi</option>
                <option value="1" <?= $filterStatus === '1' ? 'selected' : '' ?>>Sudah Masuk PO Supplier</option>
                <option value="2" <?= $filterStatus === '2' ? 'selected' : '' ?>>Selesai</option>
                <option value="9" <?= $filterStatus === '9' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
            <select name="kategori" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriList as $kl): ?>
                    <option value="<?= htmlspecialchars($kl->kat) ?>" <?= $filterKategori === $kl->kat ? 'selected' : '' ?>><?= htmlspecialchars($kl->kat) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="card-body p-2">
        <div class="table-responsive">
            <table class="table table-striped table-sm table-bordered table-hover" id="tblPoIndent" style="font-size:12.5px;">
                <thead class="thead-light">
                    <tr>
                        <th class="text-center" style="width:32px;">
                            <input type="checkbox" id="chkAllIndent" title="Pilih semua yang menunggu konsolidasi">
                        </th>
                        <th>Kode Indent</th>
                        <th>Customer &amp; PO Cust</th>
                        <th>Barang &amp; Kode</th>
                        <th class="text-center">Qty</th>
                        <th>Kategori / Estimasi Impor</th>
                        <th>Rencana Supplier</th>
                        <th class="text-center">Status Forecast / Ref PO</th>
                        <th class="text-center" style="width:130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Belum ada data PO Indent.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r):
                            $st = (int) $r->status;
                            $fcSt = (string) ($r->forecast_status ?? 'menunggu_konfirmasi');
                            $stLabels = [0 => 'Terbuka', 1 => 'Sudah di PO Supplier', 2 => 'Selesai', 9 => 'Dibatalkan'];
                            $stText = isset($stLabels[$st]) ? $stLabels[$st] : '-';
                            $canSelectDirectPo = ($st === 0 && $fcSt === 'tanpa_forecast');
                        ?>
                        <tr>
                            <td class="text-center align-middle">
                                <?php if ($canSelectDirectPo): ?>
                                    <input type="checkbox" class="chk-indent-row" value="<?= (int) $r->id ?>">
                                <?php elseif ($st === 0 && $fcSt === 'disetujui_forecast'): ?>
                                    <i class="fas fa-chart-line text-primary" title="Ikut PO Forecast <?= htmlspecialchars($r->kode_forecast ?: '') ?>"></i>
                                <?php elseif ($st === 0): ?>
                                    <i class="fas fa-hourglass-half text-warning" title="Menunggu konfirmasi / TTD PO Forecast"></i>
                                <?php else: ?>
                                    <i class="fas fa-lock text-muted" title="Terkunci"></i>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle">
                                <strong><?= htmlspecialchars($r->kode_indent) ?></strong>
                                <?php if (!empty($r->id_po_masuk)): ?>
                                    <a href="<?= base_url('po_system/detail/' . encrypt($r->id_po_masuk)) ?>" target="_blank" class="badge badge-success ml-1" title="Otomatis dari PO Masuk CRO — klik untuk lihat detail PO">
                                        <i class="fas fa-sync-alt mr-1"></i>PO CRO
                                    </a>
                                <?php endif; ?>
                                <div class="text-muted" style="font-size:11px;"><?= !empty($r->tgl_po_customer) ? date('d-m-Y', strtotime($r->tgl_po_customer)) : date('d-m-Y', strtotime($r->created_at)) ?></div>
                            </td>
                            <td class="align-middle">
                                <strong><?= htmlspecialchars($r->nama_customer) ?></strong>
                                <?php if (!empty($r->no_po_customer)): ?>
                                    <div class="text-muted" style="font-size:11px;">PO Cust: <?= htmlspecialchars($r->no_po_customer) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($r->nama_marketing)): ?>
                                    <div class="text-muted" style="font-size:11px;">Mkt: <?= htmlspecialchars($r->nama_marketing) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle">
                                <strong><?= htmlspecialchars($r->nama_barang) ?></strong>
                                <?php if (!empty($r->kode_barang)): ?>
                                    <div><code><?= htmlspecialchars($r->kode_barang) ?></code></div>
                                <?php endif; ?>
                                <?php if (!empty($r->keterangan)): ?>
                                    <div class="text-muted" style="font-size:11px;"><?= htmlspecialchars($r->keterangan) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge badge-dark" style="font-size:12px;"><?= (int) $r->qty ?></span>
                            </td>
                            <td class="align-middle">
                                <?php if (!empty($r->kategori_indent)): ?>
                                    <span class="badge badge-info"><?= htmlspecialchars($r->kategori_indent) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($r->estimasi_impor)): ?>
                                    <div class="text-muted" style="font-size:11px;"><i class="far fa-clock mr-1"></i><?= htmlspecialchars($r->estimasi_impor) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle"><?= htmlspecialchars($r->supplier_rencana ?: '-') ?></td>
                            <td class="text-center align-middle">
                                <?php if ($st === 0): ?>
                                    <?php if ($fcSt === 'menunggu_konfirmasi'): ?>
                                        <span class="pi-badge pi-st-0">Menunggu Konfirmasi Forecast</span>
                                    <?php elseif ($fcSt === 'proses_forecast'): ?>
                                        <span class="badge badge-info">Proses TTD Forecast</span>
                                    <?php elseif ($fcSt === 'disetujui_forecast'): ?>
                                        <span class="badge badge-primary">Sudah Masuk PO Forecast</span>
                                    <?php elseif ($fcSt === 'tanpa_forecast'): ?>
                                        <span class="badge badge-success">Tidak Ada Forecast (Siap PO Supplier)</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="pi-badge pi-st-<?= $st ?>"><?= $stText ?></span>
                                <?php endif; ?>
                                <?php if (!empty($r->id_forecast) && !empty($r->kode_forecast)): ?>
                                    <div class="mt-1">
                                        <a href="<?= base_url('forecast/show/detail_data/' . (int) ($r->forecast_id_kategori ?? 0) . '/' . (int) $r->id_forecast) ?>" target="_blank" class="badge badge-info" style="font-size:10.5px;">
                                            <i class="fas fa-chart-line mr-1"></i><?= htmlspecialchars($r->kode_forecast) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($r->id_po_supplier) && !empty($r->kode_po_supplier)): ?>
                                    <div class="mt-1">
                                        <a href="<?= base_url('purchase_order/show/detail/purchase_order/' . (int) $r->id_po_supplier) ?>" target="_blank" class="badge badge-primary" style="font-size:10.5px;">
                                            <i class="fas fa-external-link-alt mr-1"></i><?= htmlspecialchars($r->kode_po_supplier) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center align-middle">
                                <?php if ($st === 0 && $fcSt === 'menunggu_konfirmasi'): ?>
                                    <button type="button" class="btn btn-xs btn-warning btn-edit-indent"
                                        data-row='<?= htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8') ?>' title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-danger btn-del-indent" data-id="<?= (int) $r->id ?>" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php elseif ($st === 0 && $fcSt === 'disetujui_forecast' && !empty($r->id_forecast)): ?>
                                    <a href="<?= base_url('purchase_order/show/pengajuan/purchase_order?from_forecast=' . (int) $r->id_forecast) ?>" class="btn btn-xs btn-primary font-weight-bold" title="Ajukan PO Supplier mengikuti PO Forecast disetujui">
                                        <i class="fas fa-shopping-cart"></i> Via Forecast
                                    </a>
                                <?php elseif ($st === 0 && $fcSt === 'tanpa_forecast'): ?>
                                    <a href="<?= base_url('purchase_order/show/pengajuan/purchase_order?from_indent=' . (int) $r->id) ?>" class="btn btn-xs btn-success font-weight-bold" title="Ajukan PO Supplier langsung">
                                        <i class="fas fa-shopping-cart"></i> PO Supplier
                                    </a>
                                <?php elseif ($st === 1): ?>
                                    <button type="button" class="btn btn-xs btn-success btn-status-indent" data-id="<?= (int) $r->id ?>" data-status="2" title="Tandai Selesai / Barang Diterima">
                                        <i class="fas fa-check"></i> Selesai
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH / EDIT PO INDENT -->
<div class="modal fade" id="modalPoIndent" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="formPoIndent">
                <div class="modal-header py-2 bg-light">
                    <h5 class="modal-title font-weight-bold" id="modalPoIndentTitle">Tambah PO Indent Customer</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="pi_id" value="0">
                    <input type="hidden" name="id_po_pending" id="pi_id_po_pending" value="0">
                    <input type="hidden" name="po_pending_slot" id="pi_po_pending_slot" value="0">
                    <div id="pi_from_pending_badge" class="alert alert-info py-1 px-2 small mb-2" style="display:none;">
                        <i class="fas fa-link mr-1"></i> Ditarik dari <strong>PO Pending</strong>. Lengkapi Qty, Kode Barang &amp; Kategori lalu simpan.
                    </div>
                    <div id="pi_manual_info_badge" class="alert alert-warning py-1 px-2 small mb-2" style="display:none;">
                        <i class="fas fa-info-circle mr-1"></i> Barang indent dari <strong>PO Masuk CRO</strong> sudah masuk otomatis ke tabel. Gunakan <em>Tambah Manual</em> hanya untuk PO Customer di luar sistem PO Masuk CRO (kebutuhan stok marketing diinput lewat <strong>Form Forecast</strong>).
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold">Nama Customer <span class="text-danger">*</span></label>
                            <input type="text" name="nama_customer" id="pi_nama_customer" class="form-control form-control-sm" placeholder="Contoh: RS Ciputra Surabaya" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold">No. PO Customer</label>
                            <input type="text" name="no_po_customer" id="pi_no_po_customer" class="form-control form-control-sm" placeholder="Opsional">
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold">Tgl PO Customer</label>
                            <input type="date" name="tgl_po_customer" id="pi_tgl_po_customer" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold">Nama Barang / Jasa <span class="text-danger">*</span></label>
                            <input type="text" name="nama_barang" id="pi_nama_barang" class="form-control form-control-sm" placeholder="Contoh: Double Sided Apron - Cross, 0.50mmpb, Size XL" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold">Kode Barang</label>
                            <input type="text" name="kode_barang" id="pi_kode_barang" class="form-control form-control-sm" placeholder="Contoh: 101840">
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold">Qty <span class="text-danger">*</span></label>
                            <input type="number" name="qty" id="pi_qty" class="form-control form-control-sm" min="1" value="1" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Kategori Indent</label>
                            <input type="text" name="kategori_indent" id="pi_kategori_indent" class="form-control form-control-sm" list="listKategoriIndent" placeholder="Contoh: Apron, Aksesoris, Unit">
                            <datalist id="listKategoriIndent">
                                <option value="Apron">
                                <option value="Aksesoris">
                                <option value="Sparepart">
                                <option value="Unit X-Ray">
                            </datalist>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Estimasi Impor / AKL</label>
                            <input type="text" name="estimasi_impor" id="pi_estimasi_impor" class="form-control form-control-sm" placeholder="Contoh: Setelah AKL terbit (2027)">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Rencana Supplier</label>
                            <select name="supplier_rencana" id="pi_supplier_rencana" class="form-control form-control-sm">
                                <option value="">-- Pilih Supplier --</option>
                                <?php foreach ($list_supplier as $sp): ?>
                                    <option value="<?= htmlspecialchars($sp->nama_pemasok) ?>"><?= htmlspecialchars($sp->nama_pemasok) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Marketing / PIC</label>
                            <select name="nama_marketing" id="pi_nama_marketing" class="form-control form-control-sm">
                                <option value="">-- Pilih Marketing --</option>
                                <?php foreach ($list_marketing as $mk): ?>
                                    <option value="<?= htmlspecialchars($mk->nama) ?>"><?= htmlspecialchars($mk->nama) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-8">
                            <label class="small font-weight-bold">Keterangan / Spesifikasi Tambahan</label>
                            <input type="text" name="keterangan" id="pi_keterangan" class="form-control form-control-sm" placeholder="Warna, ukuran, catatan khusus...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success font-weight-bold" id="btnSimpanIndent">
                        <i class="fas fa-save mr-1"></i> Simpan PO Indent
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL TARIK DARI PO PENDING -->
<div class="modal fade" id="modalTarikPoPending" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header py-2 bg-light">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-download text-info mr-1"></i> Tarik Item dari PO Pending</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="input-group input-group-sm mb-2">
                    <input type="text" id="searchPoPendingInput" class="form-control" placeholder="Cari nama customer, marketing, atau nama barang (misal: Apron)...">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-info" id="btnCariPoPending"><i class="fas fa-search"></i> Cari</button>
                    </div>
                </div>
                <div class="table-responsive" style="max-height:380px; overflow-y:auto;">
                    <table class="table table-sm table-bordered table-hover mb-0" style="font-size:12px;">
                        <thead class="thead-light">
                            <tr>
                                <th>Customer &amp; Tgl PO</th>
                                <th>Item Barang (PO Pending)</th>
                                <th>Marketing</th>
                                <th class="text-center" style="width:120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyTarikPoPending">
                            <tr><td colspan="4" class="text-center text-muted py-3">Memuat data PO Pending...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PANDUAN PENGGUNAAN PO INDENT -->
<div class="modal fade" id="modalPanduanPoIndent" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius:12px; overflow:hidden;">
            <div class="modal-header py-3 px-4" style="background:linear-gradient(135deg, #1e3a8a, #2563eb); color:#fff;">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0"><i class="fas fa-book-open mr-2"></i>Panduan Penggunaan PO Indent Customer</h5>
                    <small style="opacity:.88;">Kumpulkan PO Customer yang indent terlebih dahulu agar pengajuan PO Supplier tidak double</small>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" style="opacity:.9;">&times;</button>
            </div>
            <div class="modal-body p-4" style="background:#f1f5f9;">

                <!-- ALUR SINGKAT -->
                <div class="pi-guide-flow">
                    <div class="pi-guide-flow-item"><span class="pi-guide-flow-num">1</span> PO Masuk &rarr; PO Indent</div>
                    <i class="fas fa-chevron-right pi-guide-flow-arrow"></i>
                    <div class="pi-guide-flow-item"><span class="pi-guide-flow-num" style="background:#d97706;">2</span> Konfirmasi PIC Forecast</div>
                    <i class="fas fa-chevron-right pi-guide-flow-arrow"></i>
                    <div class="pi-guide-flow-item"><span class="pi-guide-flow-num" style="background:#0284c7;">3</span> Buat Forecast / Tanpa Forecast</div>
                    <i class="fas fa-chevron-right pi-guide-flow-arrow"></i>
                    <div class="pi-guide-flow-item"><span class="pi-guide-flow-num" style="background:#16a34a;">4</span> Notif Warehouse &rarr; PO Supplier</div>
                </div>

                <!-- LANGKAH 1 -->
                <div class="pi-guide-step">
                    <div class="pi-guide-step-head">
                        <span class="pi-guide-step-num" style="background:#2563eb;">1</span>
                        <h6 class="pi-guide-step-title">Memasukkan Data PO Customer yang Indent</h6>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <div class="pi-guide-subcard" style="border-left:3px solid #0284c7;">
                                <div class="font-weight-bold text-dark mb-1">
                                    <i class="fas fa-download text-info mr-1"></i> Cara A: Tarik dari PO Pending <span class="badge badge-info ml-1">Disarankan</span>
                                </div>
                                <ol class="pi-guide-list">
                                    <li>Klik tombol <strong>Tarik dari PO Pending</strong>.</li>
                                    <li>Cari customer/barang (misal <code>Apron</code>), lalu klik <strong>Tarik</strong>.</li>
                                    <li>Lengkapi <em>Qty, Kode Barang, Kategori, Estimasi Impor</em>, lalu klik <strong>Simpan</strong>.</li>
                                </ol>
                                <div class="small text-muted mt-2"><i class="fas fa-shield-alt text-info mr-1"></i>Item yang sudah ditarik otomatis ditandai agar tidak ditarik 2x.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="pi-guide-subcard" style="border-left:3px solid #16a34a;">
                                <div class="font-weight-bold text-dark mb-1">
                                    <i class="fas fa-plus text-success mr-1"></i> Cara B: Input Manual
                                </div>
                                <ol class="pi-guide-list">
                                    <li>Gunakan jika PO belum tercatat di PO Pending.</li>
                                    <li>Klik tombol <strong>Tambah PO Indent</strong>.</li>
                                    <li>Isi <em>Nama Customer, Nama Barang, Qty</em>, dan keterangan, lalu klik <strong>Simpan</strong>.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- LANGKAH 2 -->
                <div class="pi-guide-step">
                    <div class="pi-guide-step-head">
                        <span class="pi-guide-step-num" style="background:#d97706;">2</span>
                        <h6 class="pi-guide-step-title">Pantau Rekap Total Kebutuhan per Barang</h6>
                    </div>
                    <ul class="pi-guide-list">
                        <li>Tabel <strong>Rekap Kebutuhan Barang Indent</strong> di bagian atas otomatis menjumlahkan <strong>Total Qty</strong> &amp; daftar customer untuk seluruh PO Indent yang masih <em>Menunggu Konsolidasi</em>.</li>
                        <li>Gunakan filter <strong>Status</strong> atau <strong>Kategori</strong> (misal <code>Apron</code>) di kanan atas tabel untuk fokus ke kategori tertentu.</li>
                    </ul>
                </div>

                <!-- LANGKAH 3 -->
                <div class="pi-guide-step">
                    <div class="pi-guide-step-head">
                        <span class="pi-guide-step-num" style="background:#0284c7;">3</span>
                        <h6 class="pi-guide-step-title">Ajukan Sekaligus ke 1 PO Supplier (Saat Siap Impor)</h6>
                    </div>
                    <ol class="pi-guide-list">
                        <li>Centang PO Indent yang akan diimpor bersamaan, atau klik <strong>Pilih</strong> di tabel Rekap Barang untuk langsung mencentang seluruh PO Indent barang tersebut.</li>
                        <li>Klik tombol <strong>Ajukan ke 1 PO Supplier</strong>.</li>
                        <li>Form <strong>Pengajuan PO Supplier</strong> otomatis terisi dengan total qty tergabung per SKU beserta rincian customer &amp; kode indent di kolom <em>Detail</em>.</li>
                        <li>Lengkapi link lampiran warehouse &amp; data stok, lalu klik <strong>Ajukan Purchase Order</strong>.</li>
                    </ol>
                </div>

                <!-- LANGKAH 4 -->
                <div class="pi-guide-step mb-0">
                    <div class="pi-guide-step-head">
                        <span class="pi-guide-step-num" style="background:#16a34a;">4</span>
                        <h6 class="pi-guide-step-title">Arti Status &amp; Proteksi Anti-Double</h6>
                    </div>
                    <div class="d-flex flex-column" style="gap:8px; font-size:13px; color:#334155;">
                        <div><span class="pi-badge pi-st-0 mr-2">Menunggu Konsolidasi</span> Masih terbuka &amp; siap digabungkan ke PO Supplier.</div>
                        <div><span class="pi-badge pi-st-1 mr-2">Sudah di PO Supplier</span> Otomatis <strong>terkunci</strong> beserta link nomor PO Supplier agar tidak diajukan ulang. Jika PO Supplier <strong>ditolak</strong> approver, status otomatis terbuka kembali.</div>
                        <div><span class="pi-badge pi-st-2 mr-2">Selesai</span> Klik tombol <strong>Selesai</strong> pada baris PO Indent setelah barang impor diterima.</div>
                    </div>
                </div>

            </div>
            <div class="modal-footer py-2 px-4 bg-white">
                <button type="button" class="btn btn-sm btn-primary font-weight-bold px-3" data-dismiss="modal">
                    <i class="fas fa-check mr-1"></i> Mengerti
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function syncSelectedCount() {
        var cnt = $('.chk-indent-row:checked').length;
        $('#lblSelectedCount').text(cnt);
        $('#btnAjukanKePoSupplier').prop('disabled', cnt === 0);
    }

    $('#chkAllIndent').on('change', function() {
        $('.chk-indent-row').prop('checked', $(this).is(':checked'));
        syncSelectedCount();
    });

    $(document).on('change', '.chk-indent-row', syncSelectedCount);

    $(document).on('click', '.btn-select-group', function() {
        var ids = String($(this).data('ids') || '').split(',');
        ids.forEach(function(id) {
            $('.chk-indent-row[value="' + id.trim() + '"]').prop('checked', true);
        });
        syncSelectedCount();
    });

    $('#btnAjukanKePoSupplier').on('click', function() {
        var ids = $('.chk-indent-row:checked').map(function() { return $(this).val(); }).get();
        if (!ids.length) return;
        window.location.href = '<?= base_url('purchase_order/show/pengajuan/purchase_order') ?>?from_indent=' + encodeURIComponent(ids.join(','));
    });

    $('#btnTambahIndent').on('click', function() {
        $('#formPoIndent')[0].reset();
        $('#pi_id').val('0');
        $('#pi_id_po_pending').val('0');
        $('#pi_po_pending_slot').val('0');
        $('#pi_from_pending_badge').hide();
        $('#pi_manual_info_badge').show();
        $('#pi_tgl_po_customer').val('<?= date('Y-m-d') ?>');
        $('#modalPoIndentTitle').text('Tambah PO Indent Customer');
        $('#modalPoIndent').modal('show');
    });

    function loadPoPendingItems(q) {
        $('#tbodyTarikPoPending').html('<tr><td colspan="4" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat data PO Pending...</td></tr>');
        $.getJSON('<?= site_url('po_indent/get_po_pending_items') ?>', { q: q || '' }, function(res) {
            var items = (res && Array.isArray(res.items)) ? res.items : [];
            if (!items.length) {
                $('#tbodyTarikPoPending').html('<tr><td colspan="4" class="text-center text-muted py-3">Tidak ada item PO Pending ditemukan.</td></tr>');
                return;
            }
            var html = '';
            items.forEach(function(it) {
                var btnHtml = it.imported_kode
                    ? '<span class="badge badge-secondary"><i class="fas fa-check mr-1"></i>' + $('<div>').text(it.imported_kode).html() + '</span>'
                    : '<button type="button" class="btn btn-xs btn-info font-weight-bold btn-pick-pending" data-item="' + $('<div>').text(JSON.stringify(it)).html() + '"><i class="fas fa-plus mr-1"></i> Tarik</button>';
                html += '<tr>' +
                    '<td><strong>' + $('<div>').text(it.nama_customer).html() + '</strong><div class="text-muted" style="font-size:11px;">' + $('<div>').text(it.tanggal_po_fmt).html() + '</div></td>' +
                    '<td>' + $('<div>').text(it.nama_barang).html() + '</td>' +
                    '<td>' + $('<div>').text(it.nama_marketing || '-').html() + '</td>' +
                    '<td class="text-center align-middle">' + btnHtml + '</td>' +
                '</tr>';
            });
            $('#tbodyTarikPoPending').html(html);
        }).fail(function() {
            $('#tbodyTarikPoPending').html('<tr><td colspan="4" class="text-center text-danger py-3">Gagal memuat data PO Pending.</td></tr>');
        });
    }

    $('#btnTarikPoPending').on('click', function() {
        $('#searchPoPendingInput').val('');
        $('#modalTarikPoPending').modal('show');
        loadPoPendingItems('');
    });

    $('#btnCariPoPending').on('click', function() {
        loadPoPendingItems($('#searchPoPendingInput').val());
    });
    $('#searchPoPendingInput').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            loadPoPendingItems($(this).val());
        }
    });

    $(document).on('click', '.btn-pick-pending', function() {
        var it = $(this).data('item');
        if (typeof it === 'string') {
            try { it = JSON.parse(it); } catch (e) { it = {}; }
        }
        $('#modalTarikPoPending').modal('hide');
        $('#formPoIndent')[0].reset();
        $('#pi_id').val('0');
        $('#pi_id_po_pending').val(it.id_po_pending || 0);
        $('#pi_po_pending_slot').val(it.slot || 0);
        $('#pi_nama_customer').val(it.nama_customer || '');
        $('#pi_tgl_po_customer').val(it.tanggal_po || '<?= date('Y-m-d') ?>');
        $('#pi_nama_marketing').val(it.nama_marketing || '');
        $('#pi_nama_barang').val(it.nama_barang || '');
        $('#pi_qty').val(1);
        $('#pi_manual_info_badge').hide();
        $('#pi_from_pending_badge').show();
        $('#modalPoIndentTitle').text('Tarik PO Pending ke PO Indent');
        $('#modalPoIndent').modal('show');
    });

    $(document).on('click', '.btn-edit-indent', function() {
        var r = $(this).data('row');
        if (typeof r === 'string') {
            try { r = JSON.parse(r); } catch (e) { r = {}; }
        }
        $('#pi_from_pending_badge').hide();
        $('#pi_manual_info_badge').hide();
        $('#pi_id').val(r.id || 0);
        $('#pi_nama_customer').val(r.nama_customer || '');
        $('#pi_no_po_customer').val(r.no_po_customer || '');
        $('#pi_tgl_po_customer').val(r.tgl_po_customer || '');
        $('#pi_nama_marketing').val(r.nama_marketing || '');
        $('#pi_kategori_indent').val(r.kategori_indent || '');
        $('#pi_nama_barang').val(r.nama_barang || '');
        $('#pi_kode_barang').val(r.kode_barang || '');
        $('#pi_qty').val(r.qty || 1);
        $('#pi_estimasi_impor').val(r.estimasi_impor || '');
        $('#pi_supplier_rencana').val(r.supplier_rencana || '');
        $('#pi_keterangan').val(r.keterangan || '');
        $('#modalPoIndentTitle').text('Edit PO Indent (' + (r.kode_indent || '') + ')');
        $('#modalPoIndent').modal('show');
    });

    $('#formPoIndent').on('submit', function(e) {
        e.preventDefault();
        var data = $(this).serializeArray();
        data.push({ name: 'csrf_token', value: token });
        $.ajax({
            url: '<?= site_url('po_indent/save') ?>',
            type: 'POST',
            data: $.param(data),
            dataType: 'json',
            beforeSend: function() { $('#btnSimpanIndent').prop('disabled', true); },
            success: function(res) {
                $('#btnSimpanIndent').prop('disabled', false);
                if (res && res.status === 'success') {
                    $('#modalPoIndent').modal('hide');
                    Swal.fire('Berhasil', res.msg || 'Tersimpan', 'success').then(function() { location.reload(); });
                } else {
                    Swal.fire('Gagal', (res && res.msg) ? res.msg : 'Gagal menyimpan PO Indent.', 'error');
                }
            },
            error: function() {
                $('#btnSimpanIndent').prop('disabled', false);
                Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
            }
        });
    });

    $(document).on('click', '.btn-status-indent', function() {
        var id = $(this).data('id');
        var st = $(this).data('status');
        Swal.fire({
            title: 'Konfirmasi',
            text: 'Tandai PO Indent ini sebagai Selesai / Barang Diterima?',
            type: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Selesai',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.value) return;
            $.post('<?= site_url('po_indent/update_status') ?>', { id: id, status: st, csrf_token: token }, function(res) {
                if (res && res.status === 'success') {
                    location.reload();
                } else {
                    Swal.fire('Gagal', (res && res.msg) ? res.msg : 'Gagal mengubah status.', 'error');
                }
            }, 'json');
        });
    });

    $(document).on('click', '.btn-del-indent', function() {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Hapus PO Indent?',
            text: 'Data PO Indent yang dihapus tidak akan muncul lagi.',
            type: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.value) return;
            $.post('<?= site_url('po_indent/delete') ?>', { id: id, csrf_token: token }, function(res) {
                if (res && res.status === 'success') {
                    location.reload();
                } else {
                    Swal.fire('Gagal', (res && res.msg) ? res.msg : 'Gagal menghapus.', 'error');
                }
            }, 'json');
        });
    });
});
</script>
