<header class="page-header">
    <h2><i class="fas fa-shopping-cart"></i>&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
</header>

<style>
    .po-form-wrap {
        max-width: 1180px;
        margin: 0 auto 30px;
    }

    .po-section-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        margin-bottom: 18px;
        overflow: hidden;
    }

    .po-section-header {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);
        color: #ffffff;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }

    .po-section-header h4 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #ffffff;
    }

    .po-section-body {
        padding: 18px;
        color: #1e293b;
    }

    .po-form-label {
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 4px;
        display: block;
    }

    .po-input {
        width: 100%;
        min-height: 38px;
        font-size: 14px !important;
        border-radius: 7px !important;
        border: 1px solid #cbd5e1 !important;
        padding: 6px 10px !important;
        background-color: #ffffff;
        color: #0f172a;
        transition: border-color 0.15s, box-shadow 0.15s;
    }

    .po-input:focus {
        border-color: #2563eb !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
        outline: none;
    }

    .po-month-box {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 10px;
        padding: 14px;
        margin-top: 10px;
    }

    .po-item-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-left: 4px solid #2563eb;
        border-radius: 10px;
        margin-bottom: 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .po-item-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .po-item-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 700;
        font-size: 14px;
        color: #0f172a;
    }

    .po-item-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 999px;
        background: #2563eb;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        flex-shrink: 0;
    }

    .po-item-body {
        padding: 14px;
    }

    .po-stock-grid {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px 10px 4px;
        margin-top: 8px;
        margin-bottom: 10px;
    }

    .po-highlight-rencana {
        background: #fffbeb !important;
        border-color: #f59e0b !important;
        font-weight: 700;
    }

    .po-highlight-detail {
        background: #fefce8 !important;
        border-color: #eab308 !important;
    }

    .po-ttd-box {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 16px;
        text-align: center;
        max-width: 280px;
        margin-left: auto;
    }

    .po-actions-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 16px;
    }

    @media (max-width: 767.98px) {
        .po-section-body {
            padding: 12px;
        }
        .po-item-body {
            padding: 12px;
        }
        .po-ttd-box {
            max-width: 100%;
            margin-left: 0;
            margin-top: 12px;
        }
        .po-actions-bar .btn-action-mobile {
            width: 100%;
            padding: 11px 16px;
            font-size: 15px;
        }
    }
</style>

<div class="po-form-wrap">
    <?= form_open('#', array('id' => 'a-gc-form', 'autocomplete' => 'off')); ?>
    <input type="hidden" id="po_indent_ids" value="<?= !empty($prefill_indent_ids) ? htmlspecialchars(implode(',', $prefill_indent_ids)) : '' ?>">
    <input type="hidden" id="po_forecast_id" value="<?= !empty($prefill_forecast) ? (int) $prefill_forecast->id : '' ?>">

    <?php if (!empty($prefill_forecast)): ?>
    <div class="alert alert-primary py-2 px-3 mb-3" style="border-left:4px solid #1d4ed8; font-size:13px;">
        <i class="fas fa-chart-line mr-1"></i>
        <strong>Pengajuan PO Supplier dari PO Forecast Disetujui:</strong>
        <a href="<?= base_url('forecast/show/detail_data/' . (int) $prefill_forecast->id_kategori . '/' . (int) $prefill_forecast->id) ?>" target="_blank" class="font-weight-bold text-primary">
            <?= htmlspecialchars($prefill_forecast->kode) ?>
        </a>
        (Kategori: <?= htmlspecialchars($prefill_forecast->nama_kategori ?: '-') ?>, <?= count($prefill_indent_items) ?> item).
        <?php if (!empty($prefill_indent_ids)): ?>
            Sekaligus mengunci <strong><?= count($prefill_indent_ids) ?> PO Indent</strong> terhubung agar tidak double.
        <?php endif; ?>
    </div>
    <?php elseif (!empty($prefill_indent_items)): ?>
    <div class="alert alert-info py-2 px-3 mb-3" style="border-left:4px solid #2563eb; font-size:13px;">
        <i class="fas fa-layer-group mr-1"></i>
        <strong>Konsolidasi dari PO Indent (Tanpa Forecast):</strong> Form ini otomatis diisi dari <strong><?= count($prefill_indent_ids) ?> PO Indent</strong> (dirangkum menjadi <?= count($prefill_indent_items) ?> item barang). Setelah diajukan, PO Indent terkait otomatis terkunci agar tidak diajukan ulang.
    </div>
    <?php endif; ?>
    <?php if (!empty($skipped_unconfirmed_indent_count)): ?>
    <div class="alert alert-warning py-2 px-3 mb-3" style="border-left:4px solid #d97706; font-size:13px;">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        <strong><?= (int) $skipped_unconfirmed_indent_count ?> PO Indent</strong> dilewati karena belum dikonfirmasi oleh PIC PO Forecast (masih menunggu konfirmasi / proses TTD Forecast).
    </div>
    <?php endif; ?>

    <!-- 1. INFORMASI PENGAJU & PERIODE -->
    <div class="po-section-card">
        <div class="po-section-header">
            <h4><i class="fas fa-file-invoice mr-2"></i>Form Pengajuan Purchase Order</h4>
            <span class="badge badge-light text-dark px-2 py-1">Pengajuan Baru</span>
        </div>
        <div class="po-section-body">
            <div class="row">
                <div class="col-md-3 col-sm-6 mb-3">
                    <label class="po-form-label">Nama Pengaju</label>
                    <input type="text" class="form-control po-input bg-light" value="<?= htmlspecialchars($pengguna[0]->nama ?? '-') ?>" readonly>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <label class="po-form-label">Jabatan</label>
                    <input type="text" class="form-control po-input bg-light" value="<?= htmlspecialchars($pengguna[0]->jabatan ?? '-') ?>" readonly>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <label class="po-form-label" for="jenis_po">PO Supplier Impor / Domestik <span class="text-danger">*</span></label>
                    <select id="jenis_po" class="form-control po-input" required>
                        <option value="">-- Pilih Jenis PO Supplier --</option>
                        <option value="PO Supplier Impor">PO Supplier Impor</option>
                        <option value="PO Supplier Domestik">PO Supplier Domestik</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <label class="po-form-label" for="nama_gudang_tujuan">Gudang Tujuan VYM <span class="text-danger">*</span></label>
                    <select id="nama_gudang_tujuan" class="form-control po-input" required>
                        <option value="">-- Pilih Gudang Tujuan --</option>
                        <option value="Gudang Pusat">Gudang Pusat</option>
                        <option value="Gudang Jakarta">Gudang Jakarta</option>
                        <option value="Gudang Jogja">Gudang Jogja</option>
                    </select>
                </div>
                <div class="col-md-12 mb-3">
                    <label class="po-form-label" for="lampiran">Lampiran Warehouse (Link) <span class="text-danger">*</span></label>
                    <input id="lampiran" type="text" class="form-control po-input" placeholder="Tempel link Google Drive / lampiran warehouse" required>
                </div>
            </div>

            <div class="po-month-box">
                <div class="small font-weight-bold text-success mb-2">
                    <i class="fas fa-calendar-alt mr-1"></i> Nama 3 Bulan Stock Keluar (Judul Kolom Stock Keluar):
                </div>
                <div class="row">
                    <div class="col-md-4 col-12 mb-2 mb-md-0">
                        <label class="po-form-label" for="bulan_1">Bulan Ke-1 <span class="text-danger">*</span></label>
                        <input id="bulan_1" type="text" class="form-control po-input month-label-input" data-target="1" placeholder="Contoh: Agustus" required>
                    </div>
                    <div class="col-md-4 col-12 mb-2 mb-md-0">
                        <label class="po-form-label" for="bulan_2">Bulan Ke-2 <span class="text-danger">*</span></label>
                        <input id="bulan_2" type="text" class="form-control po-input month-label-input" data-target="2" placeholder="Contoh: September" required>
                    </div>
                    <div class="col-md-4 col-12">
                        <label class="po-form-label" for="bulan_3">Bulan Ke-3 <span class="text-danger">*</span></label>
                        <input id="bulan_3" type="text" class="form-control po-input month-label-input" data-target="3" placeholder="Contoh: Oktober" required>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. DAFTAR ITEM BARANG / JASA -->
    <div class="po-section-card">
        <div class="po-section-header">
            <h4><i class="fas fa-boxes mr-2"></i>Daftar Barang / Jasa yang Diajukan (<span id="po-item-count">1</span> Item)</h4>
            <div class="d-flex flex-wrap" style="gap:6px;">
                <button type="button" class="btn btn-sm btn-warning font-weight-bold text-dark" id="btnBukaTarikPoPending">
                    <i class="fas fa-download mr-1"></i> Tarik dari PO Pending
                </button>
                <button type="button" class="btn btn-sm btn-success font-weight-bold" onclick="addPoItemRow()">
                    <i class="fas fa-plus mr-1"></i> Tambah Barang Manual
                </button>
            </div>
        </div>
        <div class="po-section-body">
            <div id="po-items-container"></div>
            <input type="hidden" id="itung" value="0">

            <div class="d-flex flex-wrap justify-content-between align-items-center mt-2" style="gap: 8px;">
                <button type="button" class="btn btn-success font-weight-bold" onclick="addPoItemRow()">
                    <i class="fas fa-plus-circle mr-1"></i> Tambah Baris Barang
                </button>
                <span class="small text-muted">
                    <i class="fas fa-info-circle mr-1"></i> Tampilan otomatis menyesuaikan layar HP maupun desktop agar mudah diisi.
                </span>
            </div>
        </div>
    </div>

    <!-- 3. PENGESAHAN & TANGGAL PENGAJUAN -->
    <div class="po-section-card">
        <div class="po-section-body">
            <div class="row align-items-center">
                <div class="col-md-7 col-12">
                    <div class="row">
                        <div class="col-sm-6 col-12 mb-3">
                            <label class="po-form-label" for="drop_kota">Kota Pengajuan <span class="text-danger">*</span></label>
                            <select id="drop_kota" class="form-control po-input" required>
                                <option value="">- Pilih Kota -</option>
                                <?php foreach ($list_kota as $row) { ?>
                                    <option value="<?= htmlspecialchars($row->id . 'PengHubunG' . $row->nama) ?>"><?= htmlspecialchars($row->nama) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-sm-6 col-12 mb-3">
                            <label class="po-form-label" for="pengajuan">Tanggal Pengajuan <span class="text-danger">*</span></label>
                            <input type="text" data-plugin-datepicker data-plugin-options='{"orientation":"top", "format":"dd-mm-yyyy"}' id="pengajuan" class="form-control po-input" value="<?= date('d-m-Y') ?>" placeholder="dd-mm-yyyy" required>
                        </div>
                    </div>
                </div>
                <div class="col-md-5 col-12">
                    <?php
                        $img_path = "uploads/file_karyawan/ttd/";
                        $ttdaju   = $img_path . "ttd_" . $pengguna[0]->pengguna_id . ".png";
                    ?>
                    <div class="po-ttd-box">
                        <div class="small text-muted mb-1">Diajukan Oleh,</div>
                        <img src="<?= base_url($ttdaju) ?>" height="65" alt="TTD Pengaju" onerror="this.style.display='none'">
                        <div class="font-weight-bold text-dark mt-1" style="border-bottom: 1px solid #334155; padding-bottom: 3px;">
                            <?= htmlspecialchars($pengguna[0]->short_name ?: $pengguna[0]->nama) ?>
                        </div>
                        <div class="small font-italic text-muted mt-1"><?= htmlspecialchars($pengguna[0]->jabatan ?? '-') ?></div>
                    </div>
                </div>
            </div>

            <div class="po-actions-bar">
                <button type="button" onclick="goBack()" class="btn btn-secondary btn-action-mobile">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </button>
                <button type="button" class="btn btn-success btn-save btn-ajukan font-weight-bold btn-action-mobile">
                    <i class="fas fa-check mr-1"></i> Ajukan Purchase Order
                </button>
            </div>
        </div>
    </div>

    <?= form_close(); ?>
</div>

<!-- MODAL TARIK DATA DARI PO PENDING (BARANG INDEN) -->
<div class="modal fade" id="modalTarikPoPendingAju" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header py-2 bg-dark text-white">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-download text-warning mr-1"></i> Tarik Data dari PO Pending (Barang Inden)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
                    <div class="input-group input-group-sm" style="max-width:440px;">
                        <input type="text" id="searchPoPendingAju" class="form-control" placeholder="Cari customer, No. PO, nama barang, kode, atau supplier...">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-primary" id="btnCariPoPendingAju"><i class="fas fa-search"></i> Cari</button>
                        </div>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="chkGroupSameBarang" checked>
                        <label class="custom-control-label small font-weight-bold text-dark" for="chkGroupSameBarang">
                            Gabungkan barang yang sama menjadi 1 baris
                        </label>
                    </div>
                </div>
                <div class="table-responsive" style="max-height:380px; overflow-y:auto;">
                    <table class="table table-sm table-bordered table-hover mb-0" style="font-size:12.5px;">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width:34px;">
                                    <input type="checkbox" id="chkAllModalPending" title="Pilih semua">
                                </th>
                                <th>Kode &amp; Tgl</th>
                                <th>Customer &amp; PO Cust</th>
                                <th>Barang &amp; Kode</th>
                                <th class="text-center">Qty</th>
                                <th>Rencana Supplier</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyModalPoPendingAju">
                            <tr><td colspan="7" class="text-center text-muted py-3">Memuat data PO Pending...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2 d-flex justify-content-between align-items-center">
                <small class="text-muted">Bisa pilih beberapa PO Customer sekaligus, lalu tetap tambah barang manual di form.</small>
                <div>
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnMasukkanPoPending" disabled>
                        <i class="fas fa-check mr-1"></i> Masukkan ke Pengajuan (<span id="lblModalPendingCount">0</span>)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<template id="po-supplier-options-tpl">
    <option value="">- Pilih Supplier -</option>
    <?php foreach ($list_supplier as $row) { ?>
        <option value="<?= htmlspecialchars($row->nama_pemasok) ?>"><?= htmlspecialchars($row->nama_pemasok) ?></option>
    <?php } ?>
</template>

<script>
var poRowCounter = 0;

function getMonthLabel(num) {
    var val = ($('#bulan_' + num).val() || '').trim();
    return val ? val : ('Bulan ' + num);
}

function syncAllMonthLabels() {
    var b1 = getMonthLabel(1);
    var b2 = getMonthLabel(2);
    var b3 = getMonthLabel(3);
    $('.lbl-bulan-1').text('Stock Keluar (' + b1 + ')');
    $('.lbl-bulan-2').text('Stock Keluar (' + b2 + ')');
    $('.lbl-bulan-3').text('Stock Keluar (' + b3 + ')');
}

function updateItemOrderNumbers() {
    var cards = $('#po-items-container .po-item-card');
    cards.each(function(idx) {
        $(this).find('.po-item-num').text(idx + 1);
    });
    $('#po-item-count').text(cards.length);
}

function addPoItemRow(prefill) {
    poRowCounter++;
    var idx = poRowCounter;
    var supplierOptions = $('#po-supplier-options-tpl').html();
    var b1 = getMonthLabel(1);
    var b2 = getMonthLabel(2);
    var b3 = getMonthLabel(3);

    var html = `
    <div class="po-item-card" data-row-idx="${idx}" id="po-card-${idx}">
        <div class="po-item-header">
            <div class="po-item-badge">
                <span class="po-item-num">${idx}</span>
                <span class="po-item-title-preview">Item Barang / Jasa</span>
            </div>
            <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold" onclick="removePoItemRow(${idx})">
                <i class="fas fa-trash-alt mr-1"></i> Hapus
            </button>
        </div>
        <div class="po-item-body">
            <div class="row">
                <div class="col-md-5 col-12 mb-2">
                    <label class="po-form-label" for="nama_${idx}">Nama Barang / Jasa <span class="text-danger">*</span></label>
                    <input type="text" class="form-control po-input po-nama-input" id="nama_${idx}" placeholder="Masukkan nama barang / jasa" required>
                </div>
                <div class="col-md-3 col-sm-6 col-12 mb-2">
                    <label class="po-form-label" for="kodebarang_${idx}">Kode Barang / Jasa</label>
                    <input type="text" class="form-control po-input" id="kodebarang_${idx}" placeholder="Kode barang">
                </div>
                <div class="col-md-4 col-sm-6 col-12 mb-2">
                    <label class="po-form-label" for="supplier_${idx}">Supplier</label>
                    <select class="form-control po-input" id="supplier_${idx}">
                        ${supplierOptions}
                    </select>
                </div>
            </div>

            <div class="po-stock-grid">
                <div class="row">
                    <div class="col-md-2 col-4 mb-2">
                        <label class="po-form-label lbl-bulan-1" for="bulan1_${idx}">Stock Keluar (${b1})</label>
                        <input type="number" class="form-control po-input text-center" id="bulan1_${idx}" placeholder="0">
                    </div>
                    <div class="col-md-2 col-4 mb-2">
                        <label class="po-form-label lbl-bulan-2" for="bulan2_${idx}">Stock Keluar (${b2})</label>
                        <input type="number" class="form-control po-input text-center" id="bulan2_${idx}" placeholder="0">
                    </div>
                    <div class="col-md-2 col-4 mb-2">
                        <label class="po-form-label lbl-bulan-3" for="bulan3_${idx}">Stock Keluar (${b3})</label>
                        <input type="number" class="form-control po-input text-center" id="bulan3_${idx}" placeholder="0">
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <label class="po-form-label" for="gudang_${idx}">Stock Gudang Saat Ini</label>
                        <input type="number" class="form-control po-input text-center" id="gudang_${idx}" placeholder="0">
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <label class="po-form-label" for="stokpo_${idx}">Stock Sudah di-PO</label>
                        <input type="number" class="form-control po-input text-center" id="stokpo_${idx}" placeholder="0">
                    </div>
                    <div class="col-md-2 col-12 mb-2">
                        <label class="po-form-label" for="kebutuhan_${idx}">Kebutuhan PO Pending</label>
                        <input type="number" class="form-control po-input text-center" id="kebutuhan_${idx}" placeholder="0">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3 col-12 mb-2 mb-md-0">
                    <label class="po-form-label text-dark" for="rencana_${idx}"><i class="fas fa-star text-warning mr-1"></i>Rencana PO Baru (Gudang) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control po-input text-center po-highlight-rencana" id="rencana_${idx}" placeholder="Qty PO baru" required>
                </div>
                <div class="col-md-9 col-12">
                    <label class="po-form-label" for="detail_${idx}">Detail / Keterangan</label>
                    <input type="text" class="form-control po-input po-highlight-detail" id="detail_${idx}" placeholder="Spesifikasi, satuan, atau keterangan tambahan">
                </div>
            </div>
        </div>
    </div>`;

    $('#po-items-container').append(html);
    if (prefill && typeof prefill === 'object') {
        if (prefill.nama_barang) {
            $('#nama_' + idx).val(prefill.nama_barang);
            $('#po-card-' + idx).find('.po-item-title-preview').text(prefill.nama_barang);
        }
        if (prefill.kode_barang) $('#kodebarang_' + idx).val(prefill.kode_barang);
        if (prefill.supplier) $('#supplier_' + idx).val(prefill.supplier);
        if (prefill.stok_gudang !== undefined) $('#gudang_' + idx).val(prefill.stok_gudang);
        if (prefill.kebutuhan !== undefined) $('#kebutuhan_' + idx).val(prefill.kebutuhan);
        if (prefill.rencana !== undefined) $('#rencana_' + idx).val(prefill.rencana);
        if (prefill.detail) $('#detail_' + idx).val(prefill.detail);
        if (prefill.from_forecast) {
            $('#po-card-' + idx).find('.po-item-badge').append('<span class="badge badge-primary ml-1" style="font-size:11px;">PO Forecast</span>');
        } else if (Array.isArray(prefill.indent_ids) && prefill.indent_ids.length > 0) {
            $('#po-card-' + idx).attr('data-indent-ids', prefill.indent_ids.join(','));
            $('#po-card-' + idx).find('.po-item-badge').append('<span class="badge badge-warning text-dark ml-1" style="font-size:11px;">PO Pending</span>');
        }
    }
    $('#itung').val(poRowCounter);
    updateItemOrderNumbers();
    syncHiddenIndentIds();
}

function collectActiveIndentIds() {
    var ids = [];
    $('#po-items-container .po-item-card').each(function() {
        var raw = ($(this).attr('data-indent-ids') || '').trim();
        if (!raw) return;
        raw.split(',').forEach(function(part) {
            var n = parseInt(part, 10);
            if (n > 0 && ids.indexOf(n) === -1) {
                ids.push(n);
            }
        });
    });
    return ids;
}

function syncHiddenIndentIds() {
    var active = collectActiveIndentIds();
    var hasForecast = ($('#po_forecast_id').val() || '').trim() !== '';
    if (hasForecast && active.length === 0) {
        return;
    }
    $('#po_indent_ids').val(active.join(','));
}

function removePoItemRow(idx) {
    var totalCards = $('#po-items-container .po-item-card').length;
    if (totalCards <= 1) {
        Swal.fire('Perhatian', 'Minimal harus terdapat 1 baris item barang.', 'info');
        return;
    }
    $('#po-card-' + idx).remove();
    updateItemOrderNumbers();
    syncHiddenIndentIds();
}

document.addEventListener('DOMContentLoaded', function() {
    var prefillIndentItems = <?= json_encode(!empty($prefill_indent_items) ? $prefill_indent_items : []) ?>;
    if (Array.isArray(prefillIndentItems) && prefillIndentItems.length > 0) {
        prefillIndentItems.forEach(function(item) {
            addPoItemRow(item);
        });
    } else {
        // Inisialisasi 3 item card awal agar ringkas namun siap pakai di HP & Desktop
        for (var i = 0; i < 3; i++) {
            addPoItemRow();
        }
    }

    $(document).on('input', '.month-label-input', function() {
        syncAllMonthLabels();
    });

    $(document).on('input', '.po-nama-input', function() {
        var card = $(this).closest('.po-item-card');
        var val = ($(this).val() || '').trim();
        card.find('.po-item-title-preview').text(val ? val : 'Item Barang / Jasa');
    });

    // === MODAL TARIK DATA DARI PO PENDING (BARANG INDEN) ===
    var modalPendingCache = [];
    function escHtmlAju(s) {
        return $('<div>').text(s == null ? '' : String(s)).html();
    }
    function updateModalPendingBtn() {
        var cnt = $('.chk-modal-pending:checked').length;
        $('#lblModalPendingCount').text(cnt);
        $('#btnMasukkanPoPending').prop('disabled', cnt === 0);
    }
    function loadOpenPoPending(q) {
        $('#tbodyModalPoPendingAju').html('<tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat data PO Pending...</td></tr>');
        $('#chkAllModalPending').prop('checked', false);
        updateModalPendingBtn();
        $.getJSON('<?= site_url('po_indent/get_open_indents') ?>', { q: q || '' }, function(res) {
            if (!res || res.status !== 'success') {
                $('#tbodyModalPoPendingAju').html('<tr><td colspan="7" class="text-center text-danger py-3">Gagal memuat data PO Pending.</td></tr>');
                return;
            }
            modalPendingCache = res.items || [];
            if (modalPendingCache.length === 0) {
                $('#tbodyModalPoPendingAju').html('<tr><td colspan="7" class="text-center text-muted py-3">Tidak ada PO Pending (Barang Inden) yang menunggu pengajuan.</td></tr>');
                return;
            }
            var alreadyIds = collectActiveIndentIds();
            var html = '';
            modalPendingCache.forEach(function(it, idx) {
                var used = alreadyIds.indexOf(it.id) !== -1;
                var chkHtml = used
                    ? '<i class="fas fa-check-circle text-success" title="Sudah ada di form"></i>'
                    : '<input type="checkbox" class="chk-modal-pending" data-idx="' + idx + '">';
                var srcBadge = it.is_auto_cro ? ' <span class="badge badge-success" style="font-size:10px;">PO CRO</span>' : '';
                var stHtml = used
                    ? '<span class="badge badge-secondary">Sudah di Form</span>'
                    : '<span class="badge badge-warning text-dark">Tersedia</span>';
                html += '<tr class="' + (used ? 'table-light text-muted' : '') + '">'
                    + '<td class="text-center align-middle">' + chkHtml + '</td>'
                    + '<td class="align-middle"><strong>' + escHtmlAju(it.kode_indent) + '</strong>' + srcBadge
                    + '<div class="small text-muted">' + escHtmlAju(it.tgl_po_fmt) + '</div></td>'
                    + '<td class="align-middle"><strong>' + escHtmlAju(it.nama_customer) + '</strong>'
                    + (it.no_po_customer ? '<div class="small text-muted">PO: ' + escHtmlAju(it.no_po_customer) + '</div>' : '') + '</td>'
                    + '<td class="align-middle"><strong>' + escHtmlAju(it.nama_barang) + '</strong>'
                    + (it.kode_barang ? '<div><code>' + escHtmlAju(it.kode_barang) + '</code></div>' : '')
                    + (it.keterangan ? '<div class="small text-muted">' + escHtmlAju(it.keterangan) + '</div>' : '') + '</td>'
                    + '<td class="text-center align-middle"><span class="badge badge-dark">' + it.qty + '</span></td>'
                    + '<td class="align-middle">' + escHtmlAju(it.supplier_rencana || '-') + '</td>'
                    + '<td class="text-center align-middle">' + stHtml + '</td>'
                    + '</tr>';
            });
            $('#tbodyModalPoPendingAju').html(html);
        }).fail(function() {
            $('#tbodyModalPoPendingAju').html('<tr><td colspan="7" class="text-center text-danger py-3">Terjadi kesalahan koneksi saat memuat PO Pending.</td></tr>');
        });
    }

    $('#btnBukaTarikPoPending').on('click', function() {
        $('#modalTarikPoPendingAju').modal('show');
        loadOpenPoPending($('#searchPoPendingAju').val());
    });
    $('#btnCariPoPendingAju').on('click', function() {
        loadOpenPoPending($('#searchPoPendingAju').val());
    });
    $('#searchPoPendingAju').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            loadOpenPoPending($(this).val());
        }
    });
    $('#chkAllModalPending').on('change', function() {
        $('.chk-modal-pending').prop('checked', $(this).is(':checked'));
        updateModalPendingBtn();
    });
    $(document).on('change', '.chk-modal-pending', function() {
        updateModalPendingBtn();
    });
    $('#btnMasukkanPoPending').on('click', function() {
        var selected = [];
        $('.chk-modal-pending:checked').each(function() {
            var item = modalPendingCache[parseInt($(this).data('idx'), 10)];
            if (item) selected.push(item);
        });
        if (selected.length === 0) return;

        // Hapus kartu kosong awal agar tidak menyisakan baris kosong yang tidak perlu
        $('#po-items-container .po-item-card').each(function() {
            var rIdx = $(this).data('row-idx');
            var isBlank = !($('#nama_' + rIdx).val() || '').trim()
                && !($('#kodebarang_' + rIdx).val() || '').trim()
                && !($('#rencana_' + rIdx).val() || '').trim()
                && !($('#detail_' + rIdx).val() || '').trim()
                && !($(this).attr('data-indent-ids') || '').trim();
            if (isBlank) {
                $(this).remove();
            }
        });

        var doGroup = $('#chkGroupSameBarang').is(':checked');
        if (doGroup) {
            var grouped = {};
            var orderKeys = [];
            selected.forEach(function(it) {
                var key = (it.kode_barang || '').trim().toLowerCase() + '||' + (it.nama_barang || '').trim().toLowerCase();
                if (!grouped[key]) {
                    grouped[key] = {
                        nama_barang: it.nama_barang,
                        kode_barang: it.kode_barang || '',
                        supplier: it.supplier_rencana || '',
                        qty: 0,
                        notes: [],
                        indent_ids: []
                    };
                    orderKeys.push(key);
                }
                grouped[key].qty += parseInt(it.qty, 10) || 1;
                if (!grouped[key].supplier && it.supplier_rencana) grouped[key].supplier = it.supplier_rencana;
                var nPart = it.nama_customer + ' (' + it.qty + ')';
                if (it.no_po_customer) nPart += ' [PO: ' + it.no_po_customer + ']';
                nPart += ' #' + it.kode_indent;
                grouped[key].notes.push(nPart);
                grouped[key].indent_ids.push(it.id);
            });
            orderKeys.forEach(function(k) {
                var g = grouped[k];
                addPoItemRow({
                    nama_barang: g.nama_barang,
                    kode_barang: g.kode_barang,
                    supplier: g.supplier,
                    kebutuhan: g.qty,
                    rencana: g.qty,
                    detail: 'PO Pending: ' + g.notes.join('; '),
                    indent_ids: g.indent_ids
                });
            });
        } else {
            selected.forEach(function(it) {
                var nPart = it.nama_customer + ' (' + it.qty + ')';
                if (it.no_po_customer) nPart += ' [PO: ' + it.no_po_customer + ']';
                nPart += ' #' + it.kode_indent;
                addPoItemRow({
                    nama_barang: it.nama_barang,
                    kode_barang: it.kode_barang || '',
                    supplier: it.supplier_rencana || '',
                    kebutuhan: it.qty,
                    rencana: it.qty,
                    detail: 'PO Pending: ' + nPart,
                    indent_ids: [it.id]
                });
            });
        }

        $('#modalTarikPoPendingAju').modal('hide');
    });

    $(document).on('click', '.btn-ajukan', function() {
        var lampiran  = ($('#lampiran').val() || '').trim();
        var jenisPo   = ($('#jenis_po').val() || '').trim();
        var gudangTujuan = ($('#nama_gudang_tujuan').val() || '').trim();
        var bulan_1   = ($('#bulan_1').val() || '').trim();
        var bulan_2   = ($('#bulan_2').val() || '').trim();
        var bulan_3   = ($('#bulan_3').val() || '').trim();
        var kotaRaw   = ($('#drop_kota').val() || '').trim();
        var pengajuan = ($('#pengajuan').val() || '').trim();

        if (!jenisPo) {
            Swal.fire('Data Belum Lengkap', 'Silakan pilih jenis PO Supplier Impor / PO Supplier Domestik terlebih dahulu.', 'warning');
            $('#jenis_po').focus();
            return;
        }
        if (!gudangTujuan) {
            Swal.fire('Data Belum Lengkap', 'Silakan pilih Gudang Tujuan VYM terlebih dahulu.', 'warning');
            $('#nama_gudang_tujuan').focus();
            return;
        }
        if (!lampiran) {
            Swal.fire('Data Belum Lengkap', 'Silakan masukkan link Lampiran Warehouse terlebih dahulu.', 'warning');
            $('#lampiran').focus();
            return;
        }
        if (!bulan_1 || !bulan_2 || !bulan_3) {
            Swal.fire('Data Belum Lengkap', 'Silakan lengkapi nama 3 bulan Stock Keluar terlebih dahulu.', 'warning');
            return;
        }
        if (!kotaRaw || kotaRaw.indexOf('PengHubunG') === -1) {
            Swal.fire('Data Belum Lengkap', 'Silakan pilih Kota Pengajuan terlebih dahulu.', 'warning');
            $('#drop_kota').focus();
            return;
        }
        if (!pengajuan) {
            Swal.fire('Data Belum Lengkap', 'Silakan isi Tanggal Pengajuan.', 'warning');
            $('#pengajuan').focus();
            return;
        }

        var isi      = kotaRaw.split('PengHubunG');
        var kota_aju = isi[1] || '';

        var nam = [], kod = [], bu1 = [], bu2 = [], bu3 = [], gud = [], sto = [], keb = [], ren = [], sup = [], det = [];
        var packedIdx = 1;

        $('#po-items-container .po-item-card').each(function() {
            var idx = $(this).data('row-idx');
            var namaVal = ($('#nama_' + idx).val() || '').trim();
            if (namaVal !== '') {
                nam[packedIdx] = namaVal;
                kod[packedIdx] = $('#kodebarang_' + idx).val() || '';
                bu1[packedIdx] = $('#bulan1_' + idx).val() || 0;
                bu2[packedIdx] = $('#bulan2_' + idx).val() || 0;
                bu3[packedIdx] = $('#bulan3_' + idx).val() || 0;
                gud[packedIdx] = $('#gudang_' + idx).val() || 0;
                sto[packedIdx] = $('#stokpo_' + idx).val() || 0;
                keb[packedIdx] = $('#kebutuhan_' + idx).val() || 0;
                ren[packedIdx] = $('#rencana_' + idx).val() || 0;
                sup[packedIdx] = $('#supplier_' + idx).val() || '';
                det[packedIdx] = $('#detail_' + idx).val() || '';
                packedIdx++;
            }
        });

        var itung = nam.length;
        if (itung <= 1) {
            Swal.fire('Belum Ada Item', 'Silakan isi minimal 1 Nama Barang / Jasa terlebih dahulu.', 'warning');
            return;
        }

        Swal.fire({
            title: 'Ajukan Purchase Order?',
            text: 'Total ' + (itung - 1) + ' item barang akan diajukan.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Ajukan',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.value) {
                return;
            }

            $.ajax({
                method: 'POST',
                url: 'purchase_order/add',
                dataType: 'JSON',
                data: {
                    kota_aju: kota_aju,
                    pengajuan: pengajuan,
                    bulan_1: bulan_1,
                    bulan_2: bulan_2,
                    bulan_3: bulan_3,
                    lampiran: lampiran,
                    jenis_po: jenisPo,
                    nama_gudang_tujuan: gudangTujuan,
                    itung: itung,
                    nama: nam,
                    kodebarang: kod,
                    bulan1: bu1,
                    bulan2: bu2,
                    bulan3: bu3,
                    gudang: gud,
                    stokpo: sto,
                    kebutuhan: keb,
                    rencana: ren,
                    supplier: sup,
                    detail: det,
                    id_forecast: $('#po_forecast_id').val() || '',
                    indent_ids: $('#po_indent_ids').val() || '',
                    csrf_token: token
                },
                beforeSend: function() {
                    $('.btn-ajukan').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim...');
                },
                success: function(resp) {
                    $('.btn-ajukan').prop('disabled', false).html('<i class="fas fa-check mr-1"></i> Ajukan Purchase Order');
                    handleResponse(resp);
                },
                error: function() {
                    $('.btn-ajukan').prop('disabled', false).html('<i class="fas fa-check mr-1"></i> Ajukan Purchase Order');
                    Swal.fire('Gagal', 'Terjadi kesalahan saat mengirim pengajuan PO.', 'error');
                }
            });
        });
    });
});

function goBack() {
    window.history.back();
}
</script>
