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
</style>

<!-- RINGKASAN -->
<div class="row mb-3">
    <div class="col-md-4 col-sm-6 mb-2">
        <div class="pi-stat-card" style="border-left:4px solid #f59e0b;">
            <div class="pi-stat-label">Menunggu Konsolidasi Impor</div>
            <div class="pi-stat-val text-warning"><?= (int) $statCounts['open'] ?> <small style="font-size:13px;color:#64748b;font-weight:600;">PO (<?= (int) $statCounts['total_qty_open'] ?> unit)</small></div>
        </div>
    </div>
    <div class="col-md-4 col-sm-6 mb-2">
        <div class="pi-stat-card" style="border-left:4px solid #2563eb;">
            <div class="pi-stat-label">Sudah Masuk PO Supplier</div>
            <div class="pi-stat-val text-primary"><?= (int) $statCounts['in_po'] ?> <small style="font-size:13px;color:#64748b;font-weight:600;">PO terkunci</small></div>
        </div>
    </div>
    <div class="col-md-4 col-sm-12 mb-2">
        <div class="pi-stat-card" style="border-left:4px solid #16a34a;">
            <div class="pi-stat-label">Selesai / Diterima</div>
            <div class="pi-stat-val text-success"><?= (int) $statCounts['done'] ?> <small style="font-size:13px;color:#64748b;font-weight:600;">PO</small></div>
        </div>
    </div>
</div>

<!-- REKAP KONSOLIDASI PER BARANG -->
<?php if (!empty($rekapBarang)): ?>
<div class="card mb-3" style="border:1px solid #cbd5e1;">
    <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap" style="background:#f8fafc;">
        <strong class="text-dark"><i class="fas fa-boxes text-warning mr-1"></i> Rekap Kebutuhan Barang Indent (Belum Diajukan ke PO Supplier)</strong>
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
            <button type="button" class="btn btn-sm btn-success font-weight-bold" id="btnTambahIndent">
                <i class="fas fa-plus mr-1"></i> Tambah PO Indent
            </button>
            <button type="button" class="btn btn-sm btn-info font-weight-bold" id="btnTarikPoPending">
                <i class="fas fa-download mr-1"></i> Tarik dari PO Pending
            </button>
            <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnAjukanKePoSupplier" disabled>
                <i class="fas fa-file-export mr-1"></i> Ajukan ke 1 PO Supplier (<span id="lblSelectedCount">0</span> dipilih)
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold" data-toggle="modal" data-target="#modalPanduanPoIndent">
                <i class="fas fa-question-circle mr-1"></i> Panduan Penggunaan
            </button>
        </div>
        <form method="get" action="<?= site_url('po_indent') ?>" class="form-inline" style="gap:6px;">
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
                        <th class="text-center">Status / Ref PO Supplier</th>
                        <th class="text-center" style="width:120px;">Aksi</th>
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
                            $stLabels = [0 => 'Menunggu Konsolidasi', 1 => 'Sudah di PO Supplier', 2 => 'Selesai', 9 => 'Dibatalkan'];
                            $stText = isset($stLabels[$st]) ? $stLabels[$st] : '-';
                        ?>
                        <tr>
                            <td class="text-center align-middle">
                                <?php if ($st === 0): ?>
                                    <input type="checkbox" class="chk-indent-row" value="<?= (int) $r->id ?>">
                                <?php else: ?>
                                    <i class="fas fa-lock text-muted" title="Terkunci"></i>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle">
                                <strong><?= htmlspecialchars($r->kode_indent) ?></strong>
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
                                <span class="pi-badge pi-st-<?= $st ?>"><?= $stText ?></span>
                                <?php if (!empty($r->id_po_supplier) && !empty($r->kode_po_supplier)): ?>
                                    <div class="mt-1">
                                        <a href="<?= base_url('purchase_order/show/detail/purchase_order/' . (int) $r->id_po_supplier) ?>" target="_blank" class="badge badge-primary" style="font-size:10.5px;">
                                            <i class="fas fa-external-link-alt mr-1"></i><?= htmlspecialchars($r->kode_po_supplier) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center align-middle">
                                <?php if ($st === 0): ?>
                                    <button type="button" class="btn btn-xs btn-warning btn-edit-indent"
                                        data-row='<?= htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8') ?>' title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-danger btn-del-indent" data-id="<?= (int) $r->id ?>" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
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
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header py-2 bg-light">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-book-open text-primary mr-1"></i> Panduan Penggunaan PO Indent Customer</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" style="font-size:13px; line-height:1.6;">
                <div class="alert alert-info py-2 px-3 mb-3">
                    <strong>Fungsi Menu:</strong> Menampung seluruh PO Customer yang sifatnya <em>indent / menunggu impor / menunggu AKL</em> agar terkumpul per barang terlebih dahulu sebelum diajukan sekaligus ke <strong>1 PO Supplier</strong> (mencegah PO Supplier double/berulang).
                </div>

                <h6 class="font-weight-bold text-dark mb-1">1. Memasukkan Data PO Customer yang Indent</h6>
                <ul class="pl-3 mb-3">
                    <li><strong>Tarik dari PO Pending (disarankan):</strong> Klik tombol <span class="badge badge-info">Tarik dari PO Pending</span> → cari customer atau barang (misal <code>Apron</code>) → klik <strong>Tarik</strong> → lengkapi <em>Qty, Kode Barang, Kategori, Estimasi Impor</em> → klik <strong>Simpan</strong>. Item yang sudah ditarik otomatis bertanda kode indent agar tidak ditarik 2x.</li>
                    <li><strong>Input Manual:</strong> Klik tombol <span class="badge badge-success">Tambah PO Indent</span> jika belum tercatat di PO Pending → isi Nama Customer, Nama Barang, Qty, dan keterangan lainnya → klik <strong>Simpan</strong>.</li>
                </ul>

                <h6 class="font-weight-bold text-dark mb-1">2. Melihat Rekap Total Kebutuhan</h6>
                <ul class="pl-3 mb-3">
                    <li>Tabel <strong>Rekap Kebutuhan Barang Indent</strong> di bagian atas otomatis menjumlahkan <strong>Total Qty</strong> per barang beserta rincian customer untuk seluruh PO Indent berstatus <em>Menunggu Konsolidasi</em>.</li>
                    <li>Gunakan filter <strong>Status</strong> atau <strong>Kategori</strong> (misal <code>Apron</code>) di kanan atas tabel untuk fokus pada kategori tertentu.</li>
                </ul>

                <h6 class="font-weight-bold text-dark mb-1">3. Mengajukan Sekaligus ke 1 PO Supplier (Saat Siap Impor)</h6>
                <ol class="pl-3 mb-3">
                    <li>Centang PO Indent yang akan diimpor bersamaan, atau klik tombol <strong>Pilih</strong> pada baris Rekap Barang untuk langsung mencentang seluruh PO Indent barang tersebut.</li>
                    <li>Klik tombol <span class="badge badge-primary">Ajukan ke 1 PO Supplier</span>.</li>
                    <li>Form <strong>Pengajuan PO Supplier</strong> akan otomatis terisi dengan total qty yang sudah tergabung per barang (rincian customer &amp; kode indent tercantum otomatis di kolom <em>Detail / Keterangan</em>).</li>
                    <li>Lengkapi link lampiran warehouse / data stok, lalu klik <strong>Ajukan Purchase Order</strong>.</li>
                </ol>

                <h6 class="font-weight-bold text-dark mb-1">4. Proteksi Anti-Double &amp; Penyelesaian</h6>
                <ul class="pl-3 mb-0">
                    <li>Setelah PO Supplier diajukan, PO Indent terkait otomatis terkunci berstatus <span class="badge badge-primary">Sudah di PO Supplier</span> beserta tautan ke nomor PO Supplier-nya sehingga tidak dapat diajukan ulang.</li>
                    <li>Jika PO Supplier <strong>ditolak</strong> oleh approver, status PO Indent terkait otomatis kembali ke <span class="badge badge-warning text-dark">Menunggu Konsolidasi</span> agar dapat digabungkan kembali nanti.</li>
                    <li>Saat barang sudah diterima, klik tombol <span class="badge badge-success">Selesai</span> pada baris PO Indent terkait.</li>
                </ul>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-primary" data-dismiss="modal">Mengerti</button>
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
        $('#pi_from_pending_badge').show();
        $('#modalPoIndentTitle').text('Tarik PO Pending ke PO Indent');
        $('#modalPoIndent').modal('show');
    });

    $(document).on('click', '.btn-edit-indent', function() {
        var r = $(this).data('row');
        if (typeof r === 'string') {
            try { r = JSON.parse(r); } catch (e) { r = {}; }
        }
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
