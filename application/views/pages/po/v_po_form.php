<?php
$home_dash = 'dashboard_helpdesk';
if (($switch ?? '') === 'marketing') $home_dash = 'dashboard_marketing';
elseif (($switch ?? '') === 'accounting') $home_dash = 'dashboard_accounting';
elseif (($switch ?? '') === 'inventory') $home_dash = 'dashboard_inventory';
elseif (($switch ?? '') === 'visilab') $home_dash = 'dashboard_visilab';

$from_qs   = !empty($switch) ? ('?from=' . urlencode($switch)) : '';
$is_edit   = !empty($po_edit);
$back_url  = $is_edit ? base_url('po_system/detail/' . ($id_encrypt ?? '')) : base_url('po_system' . $from_qs);
$kode_show = $is_edit ? ($po_edit->kode_masuk ?? $kode_masuk_auto) : $kode_masuk_auto;
?>

<style>
.po-form-page {
    font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: #1e293b;
    padding-bottom: 32px;
}

/* Hero Header */
.po-form-hero {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 58%, #0284c7 100%);
    color: #fff;
    border-radius: 16px;
    padding: 22px 26px 18px;
    margin-bottom: 18px;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
    position: relative;
    overflow: hidden;
}
.po-form-hero::after {
    content: '';
    position: absolute;
    right: -50px;
    top: -50px;
    width: 240px;
    height: 240px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(56, 189, 248, 0.24) 0%, rgba(56, 189, 248, 0) 70%);
    pointer-events: none;
}
.po-form-crumb {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11.5px;
    font-weight: 600;
    color: #bae6fd;
    margin-bottom: 6px;
}
.po-form-crumb a {
    color: #e0f2fe;
    text-decoration: none;
    opacity: 0.85;
    transition: opacity 0.15s;
}
.po-form-crumb a:hover { opacity: 1; }
.po-form-title {
    font-size: 1.4rem;
    font-weight: 800;
    color: #fff;
    margin: 0;
    letter-spacing: -0.015em;
}
.po-form-desc {
    font-size: 0.83rem;
    color: #cbd5e1;
    margin-top: 4px;
}
.po-form-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.24);
    color: #e0f2fe;
    padding: 3px 11px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}
.po-form-back {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 15px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    color: #f8fafc !important;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.24);
    text-decoration: none !important;
    transition: all 0.16s ease;
    position: relative;
    z-index: 1;
}
.po-form-back:hover {
    background: rgba(255, 255, 255, 0.22);
    transform: translateY(-1px);
}
.po-step-nav {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid rgba(255, 255, 255, 0.14);
    position: relative;
    z-index: 1;
}
.po-step-nav a {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    color: #e2e8f0;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.14);
    text-decoration: none !important;
    transition: all 0.15s ease;
}
.po-step-nav a:hover {
    background: rgba(255, 255, 255, 0.2);
    color: #fff;
}
.po-step-nav .sn-num {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    color: #fff;
    font-size: 10.5px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

/* Section Cards */
.po-form-page .card-modern {
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    background: #ffffff;
    margin-bottom: 18px;
    overflow: hidden;
    scroll-margin-top: 90px;
}
.po-form-page .card-header-modern {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 14px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.po-form-page .card-header-modern h5 {
    margin: 0;
    font-weight: 800;
    color: #0f172a;
    font-size: 0.96rem;
    letter-spacing: -0.01em;
    display: flex;
    align-items: center;
    gap: 10px;
}
.po-sec-num {
    width: 26px;
    height: 26px;
    border-radius: 8px;
    background: #dbeafe;
    color: #1d4ed8;
    font-size: 12.5px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.po-sec-sub {
    font-size: 12px;
    color: #64748b;
    font-weight: 500;
}

/* Labels & Inputs */
.po-form-page .form-label-custom {
    font-size: 12.5px;
    font-weight: 700;
    color: #334155;
    margin-bottom: 6px;
    display: block;
}
.po-form-page .form-label-custom .text-danger {
    font-size: 13px;
}
.po-form-page .form-control-custom {
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    padding: 8px 12px;
    font-size: 13px;
    color: #0f172a;
    transition: border-color 0.16s ease, box-shadow 0.16s ease;
    background-color: #fff;
    min-height: 39px;
}
.po-form-page .form-control-custom:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.14);
    outline: none;
}
.po-form-page .form-control-custom[readonly] {
    background-color: #f8fafc;
    color: #475569;
}
.po-form-page .input-group-text {
    border-radius: 9px;
    border-color: #cbd5e1;
    background: #f1f5f9;
    color: #334155;
    font-size: 12.5px;
}
.po-form-page .input-group > .form-control-custom:not(:last-child) {
    border-top-right-radius: 0;
    border-bottom-right-radius: 0;
}
.po-form-page .input-group > .form-control-custom:not(:first-child) {
    border-top-left-radius: 0;
    border-bottom-left-radius: 0;
}

/* Sub-panels */
.po-subpanel {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 16px;
}
.po-visilab-bar {
    background: #f5f3ff;
    border: 1px solid #ddd6fe;
    border-radius: 11px;
    padding: 11px 15px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}

/* Proteksi alignment & styling dropdown select & select2 */
select.form-control-custom,
select.form-control-custom option {
    text-align: left !important;
    direction: ltr !important;
    white-space: normal !important;
}
.select2-container--bootstrap .select2-selection--single {
    height: 40px !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 9px !important;
    padding: 7px 12px !important;
    font-size: 13px !important;
    color: #0f172a !important;
    background-color: #fff !important;
}
.select2-container--bootstrap .select2-selection--single .select2-selection__rendered {
    padding-left: 0 !important;
    padding-right: 24px !important;
    color: #0f172a !important;
    line-height: 24px !important;
    text-align: left !important;
}
.select2-container--bootstrap .select2-selection--single .select2-selection__arrow {
    height: 38px !important;
    right: 8px !important;
}
.select2-container--bootstrap.select2-container--focus .select2-selection,
.select2-container--bootstrap.select2-container--open .select2-selection {
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.14) !important;
}
.select2-dropdown {
    border: 1px solid #cbd5e1 !important;
    border-radius: 10px !important;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14) !important;
    z-index: 1060 !important;
}
.select2-results__option {
    padding: 8px 12px !important;
    font-size: 13px !important;
    line-height: 1.4 !important;
    text-align: left !important;
    white-space: normal !important;
    word-break: break-word !important;
}
.select2-container--bootstrap .select2-results__option--highlighted[aria-selected] {
    background-color: #2563eb !important;
    color: #ffffff !important;
}

/* Radio Option Cards */
.po-form-page .custom-radio-card {
    border: 1.5px solid #e2e8f0;
    border-radius: 11px;
    padding: 11px 13px;
    cursor: pointer;
    transition: all 0.16s ease;
    display: flex;
    align-items: center;
    background: #fff;
    height: 100%;
    margin-bottom: 0;
    font-size: 13px;
}
.po-form-page .custom-radio-card:hover {
    border-color: #93c5fd;
    background: #f8fafc;
}
.po-form-page .custom-radio-card input[type="radio"] {
    margin-right: 10px;
    accent-color: #2563eb;
    transform: scale(1.12);
    flex-shrink: 0;
}
.po-form-page .custom-radio-card.active,
.po-form-page .custom-radio-card:has(input[type="radio"]:checked) {
    border-color: #2563eb;
    background-color: #eff6ff;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}
.po-radio-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.po-radio-row .custom-radio-card {
    flex: 1 1 140px;
}

/* Checkbox Pills for Dokumen */
.po-doc-check {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 10px;
    border-radius: 8px;
    background: #fff;
    border: 1px solid #e2e8f0;
    font-size: 12.2px;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    margin-bottom: 0;
    transition: border-color 0.15s, background 0.15s;
}
.po-doc-check:hover {
    border-color: #93c5fd;
    background: #f8fafc;
}
.po-doc-check:has(input:checked) {
    border-color: #93c5fd;
    background: #eff6ff;
    color: #1e40af;
}
.po-doc-check input { accent-color: #2563eb; }

/* Items Table */
.po-form-page .table-items {
    font-variant-numeric: tabular-nums;
}
.po-form-page .table-items thead th {
    background: #f1f5f9;
    color: #334155;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.45px;
    font-weight: 800;
    padding: 11px 12px;
    border-top: 0;
    border-bottom: 2px solid #cbd5e1;
    white-space: nowrap;
}
.po-form-page .table-items tbody td {
    padding: 12px 10px;
    vertical-align: top;
    border-bottom: 1px solid #e2e8f0;
}
.po-form-page .table-items tbody tr:nth-child(even) td {
    background: #fafbfd;
}
.po-form-page .row-num {
    padding-top: 18px !important;
    color: #64748b;
    font-size: 12.5px;
}
.po-form-page .btn-hapus-row {
    width: 34px;
    height: 38px;
    border-radius: 8px;
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #dc2626;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
}
.po-form-page .btn-hapus-row:hover {
    background: #dc2626;
    border-color: #dc2626;
    color: #fff;
}

/* Summary Card */
.po-form-page .summary-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 20px;
    font-variant-numeric: tabular-nums;
}
.po-form-page .summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px dashed #cbd5e1;
    font-size: 13px;
}
.po-form-page .summary-row.total-row {
    border-bottom: none;
    border-top: 2px solid #93c5fd;
    margin-top: 8px;
    padding: 12px 14px 4px;
    margin-left: -14px;
    margin-right: -14px;
    font-size: 1.15rem;
    font-weight: 800;
    color: #1d4ed8;
}

.po-form-page .help-hint {
    font-size: 11.5px;
    color: #64748b;
    margin-top: 4px;
    display: block;
}
.po-form-page .badge-pill-soft {
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 700;
}
.po-submit-bar {
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    padding: 16px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}
.po-btn-submit {
    background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
    border: 0;
    color: #fff;
    font-weight: 700;
    font-size: 13.5px;
    padding: 10px 22px;
    border-radius: 10px;
    box-shadow: 0 4px 14px rgba(22, 163, 74, 0.28);
    transition: all 0.16s ease;
}
.po-btn-submit:hover {
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(22, 163, 74, 0.36);
}

/* Modal Polish */
.po-form-modal .modal-content {
    border-radius: 16px;
    overflow: hidden;
    border: 0;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.22);
}
.po-form-modal .modal-header {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
    color: #fff;
    padding: 15px 20px;
    border-bottom: 0;
}
.po-form-modal .modal-body { padding: 20px; }
.po-form-modal .modal-footer {
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    padding: 12px 20px;
}

@media (max-width: 767px) {
    .po-form-hero { padding: 18px; }
}
</style>

<div class="po-form-page">
    <!-- Hero Header -->
    <div class="po-form-hero">
        <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 14px;">
            <div style="position: relative; z-index: 1;">
                <div class="po-form-crumb">
                    <a href="<?= base_url($home_dash) ?>"><i class="fas fa-home mr-1"></i>Dashboard</a>
                    <span>/</span>
                    <a href="<?= base_url('po_system' . $from_qs) ?>">Daftar PO Masuk</a>
                    <span>/</span>
                    <span><?= htmlspecialchars($page_title) ?></span>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                    <h4 class="po-form-title"><i class="fas fa-file-invoice mr-2"></i><?= htmlspecialchars($page_title) ?></h4>
                    <span class="po-form-pill"><i class="fas fa-barcode"></i> <?= htmlspecialchars($kode_show) ?></span>
                </div>
                <div class="po-form-desc"><?= htmlspecialchars($page_desc ?? 'Lengkapi informasi Purchase Order customer untuk diteruskan ke tim CRO.') ?></div>
            </div>
            <a href="<?= $back_url ?>" class="po-form-back">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar PO
            </a>
        </div>
        <nav class="po-step-nav" aria-label="Bagian Form PO">
            <a href="#sec-po-customer"><span class="sn-num">1</span> PO &amp; Customer</a>
            <a href="#sec-bayar-pajak"><span class="sn-num">2</span> Pembayaran &amp; Pajak</a>
            <a href="#sec-rincian-barang"><span class="sn-num">3</span> Rincian Barang</a>
            <a href="#sec-lampiran-pengaju"><span class="sn-num">4</span> Lampiran &amp; Pengaju</a>
        </nav>
    </div>

    <div class="row">
        <div class="col-12">
        <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert" style="border-radius: 12px;">
                <i class="fas fa-exclamation-circle mr-2"></i><?= $this->session->flashdata('error') ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <?php
            $doc_checked = $is_edit && !empty($po_edit->dokumen_dilampirkan)
                ? array_map('trim', explode(',', $po_edit->dokumen_dilampirkan))
                : ['PO', 'Kwitansi', 'Faktur Pajak', 'Invoice'];
            $npwp_map = [];
            if (!empty($pelanggan_list)) {
                foreach ($pelanggan_list as $pl) {
                    if (!empty($pl->identitas_pelanggan) && !empty($pl->npwp)) {
                        $npwp_map[strtolower(trim($pl->identitas_pelanggan))] = trim($pl->npwp);
                    }
                }
            }
        ?>

        <?php $is_hold_pending_edit = ($is_edit && (($po_edit->cro_status ?? '') === 'hold_pending' || ($po_edit->status_proses ?? '') === 'HOLD PENDING')); ?>
        <?php if ($is_hold_pending_edit): ?>
            <div class="alert alert-info shadow-sm mb-3" style="border-radius: 12px; border-left: 4px solid #0891b2; background: #ecfeff; color: #155e75;">
                <div class="font-weight-bold mb-1">
                    <i class="fas fa-pause-circle mr-1"></i> PO Sedang Berstatus HOLD PENDING &mdash; Dokumen Belum Lengkap (Timer CRO Dijeda)
                </div>
                <div class="small">
                    <b>Catatan CRO:</b> "<?= nl2br(htmlspecialchars($po_edit->cro_catatan ?: 'Mohon lengkapi dokumen PO yang kurang.')) ?>"<br>
                    Setelah Anda melengkapi dokumen dan menekan tombol <b>Simpan</b>, timer SLA CRO akan otomatis <b>berjalan kembali</b> dan CRO menerima notifikasi.
                </div>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('po_system/simpan') ?>" method="post" enctype="multipart/form-data" id="formPoMasuk">
            <?php if ($is_edit): ?>
                <input type="hidden" name="id_po_edit" value="<?= htmlspecialchars($id_encrypt ?? '') ?>">
            <?php endif; ?>
            
            <!-- CARD 1: INFORMASI PO & DATA CUSTOMER -->
            <div class="card-modern" id="sec-po-customer">
                <div class="card-header-modern">
                    <h5><span class="po-sec-num">1</span> Informasi PO &amp; Data Customer</h5>
                    <span class="po-sec-sub">Data resmi surat PO, pelanggan &amp; PIC</span>
                </div>
                <div class="card-body p-4">
                    <div class="row">
                        <!-- Nomor PO -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label-custom">Nomor PO Customer <span class="text-danger">*</span></label>
                            <input type="text" name="no_po" class="form-control form-control-custom" placeholder="Contoh: 045/PO-RSUD/IX/2026" value="<?= htmlspecialchars($po_edit->no_po ?? '') ?>" required autofocus>
                            <small class="help-hint">Nomor resmi yang tertera pada lembar PO Customer</small>
                        </div>

                        <!-- Tanggal PO -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label-custom">Tanggal Surat PO <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_po" class="form-control form-control-custom" value="<?= htmlspecialchars($po_edit->tanggal_po ?? date('Y-m-d')) ?>" required>
                        </div>

                        <!-- Tanggal Diterima -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label-custom">Tanggal Diterima Marketing</label>
                            <input type="date" name="tanggal_terima" class="form-control form-control-custom" value="<?= htmlspecialchars($po_edit->tanggal_terima ?? date('Y-m-d')) ?>">
                        </div>
                    </div>

                    <div class="po-visilab-bar mb-3">
                        <label class="mb-0 d-flex align-items-center font-weight-bold" style="cursor: pointer; color: #5b21b6; font-size: 13px;">
                            <input type="checkbox" name="is_visilab" id="chkIsVisilab" value="1" class="mr-2" style="accent-color: #7c3aed; transform: scale(1.15);" <?= !empty($po_edit->is_visilab) ? 'checked' : '' ?>>
                            <i class="fas fa-flask mr-1"></i> PO Produk / Layanan Visilab (Kalibrasi, UKES, UPAR, TLD, dll.)
                        </label>
                        <small class="text-muted">Otomatis kirim notifikasi WA ke <b>Grup VISILAB</b> bila dicentang atau terdeteksi dari nama barang.</small>
                    </div>

                    <div class="row">
                        <!-- Pilih Customer dari Data Pelanggan & Master Data Customer -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label-custom">
                                Nama Customer / Pelanggan <span class="text-danger">*</span>
                                <span class="text-muted font-weight-normal">(Data Pelanggan &amp; Master Customer Inventory)</span>
                            </label>
                            <select name="id_customer" id="selectCustomer" data-plugin-selectTwo class="form-control form-control-custom select2" style="width: 100%;" data-placeholder="-- Ketik / Pilih Customer --" required>
                                <option value="">-- Ketik / Pilih Customer --</option>
                                <?php if (!empty($customer_list)): ?>
                                    <?php foreach ($customer_list as $cust): ?>
                                        <?php
                                            $nama_c = trim($cust->nama_customer ?? '');
                                            $npwp_c = !empty($cust->npwp) ? trim($cust->npwp) : ($npwp_map[strtolower($nama_c)] ?? '');
                                            $opt_val = $cust->option_value ?? $cust->id_customer;
                                            $contact_preview = '';
                                            if (!empty($cust->contact) && trim($cust->contact) !== '-') {
                                                $clean_c = preg_replace('/\s+/', ' ', trim($cust->contact));
                                                if (mb_strlen($clean_c) > 35) {
                                                    $clean_c = mb_substr($clean_c, 0, 32) . '...';
                                                }
                                                $contact_preview = ' — [' . $clean_c . ']';
                                            }
                                            $display_label = $nama_c . $contact_preview;
                                            $sel_cust = '';
                                            if ($is_edit) {
                                                if (!empty($po_edit->id_customer) && $po_edit->id_customer == ($cust->id_customer ?? '')) {
                                                    $sel_cust = 'selected';
                                                } elseif (!empty($po_edit->id_pelanggan) && $po_edit->id_pelanggan == ($cust->id_pelanggan ?? '')) {
                                                    $sel_cust = 'selected';
                                                } elseif (strcasecmp(trim($po_edit->nama_customer ?? ''), $nama_c) === 0) {
                                                    $sel_cust = 'selected';
                                                }
                                            }
                                        ?>
                                        <option value="<?= htmlspecialchars($opt_val) ?>" data-id-pelanggan="<?= htmlspecialchars($cust->id_pelanggan ?? '') ?>" data-nama="<?= htmlspecialchars($nama_c) ?>" data-alamat="<?= htmlspecialchars(trim($cust->alamat_customer ?? '')) ?>" data-contact="<?= htmlspecialchars(trim($cust->contact ?? '')) ?>" data-npwp="<?= htmlspecialchars($npwp_c) ?>" data-alamat-dokumen="<?= htmlspecialchars($cust->alamat_pengiriman_dokumen ?? '') ?>" <?= $sel_cust ?>><?= htmlspecialchars($display_label) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <input type="hidden" name="id_pelanggan" id="idPelangganInput" value="<?= htmlspecialchars($po_edit->id_pelanggan ?? '') ?>">
                            <input type="hidden" name="nama_customer" id="namaCustomerInput" value="<?= htmlspecialchars($po_edit->nama_customer ?? '') ?>">
                            <div class="mt-1">
                                <small class="text-warning font-italic">
                                    <i class="fas fa-info-circle mr-1"></i>Jika customer belum terdaftar, silakan tambahkan melalui menu <strong>Data Pelanggan</strong> atau <strong>Inventory &rarr; Master Data &rarr; Customer</strong>.
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Alamat Customer (Otomatis) -->
                        <div class="col-md-8 mb-3">
                            <label class="form-label-custom">Alamat Customer <span class="badge badge-secondary badge-pill-soft ml-1">Otomatis dari Master</span></label>
                            <textarea name="alamat_customer" id="alamatCustomer" class="form-control form-control-custom" rows="2" placeholder="Otomatis terisi dari data master customer..."><?= htmlspecialchars($po_edit->alamat_customer ?? '') ?></textarea>
                        </div>

                        <!-- NPWP Customer (Otomatis) -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label-custom">NPWP Customer <span class="badge badge-secondary badge-pill-soft ml-1">Otomatis</span></label>
                            <input type="text" name="npwp_customer" id="npwpCustomer" class="form-control form-control-custom" placeholder="Otomatis dari master..." value="<?= htmlspecialchars($po_edit->npwp_customer ?? '') ?>">
                        </div>
                    </div>

                    <div class="row">
                        <!-- Alamat Pengiriman (Input Sendiri) -->
                        <div class="col-md-12 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label-custom mb-0">Alamat Pengiriman Barang <span class="text-danger">*</span> <span class="text-muted font-weight-normal">(Input Sendiri)</span></label>
                                <button type="button" class="btn btn-xs btn-outline-primary" id="btnSalinAlamat">
                                    <i class="fas fa-copy mr-1"></i> Salin dari Alamat Customer
                                </button>
                            </div>
                            <textarea name="alamat_pengiriman" id="alamatPengiriman" class="form-control form-control-custom" rows="2" placeholder="Masukkan alamat lengkap tujuan pengiriman fisik barang (Rumah Sakit / Lab / Klinik / Ruangan / Gedung)..." required><?= htmlspecialchars($po_edit->alamat_pengiriman ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="row">
                        <!-- PIC Penerima Barang -->
                        <div class="col-md-6 mb-3">
                            <div class="po-subpanel h-100">
                                <label class="form-label-custom text-primary mb-2"><i class="fas fa-user-check mr-1"></i> PIC Penerima Barang</label>
                                <div class="row">
                                    <div class="col-sm-6 mb-2 mb-sm-0">
                                        <input type="text" name="pic_penerima_nama" class="form-control form-control-custom" placeholder="Nama PIC Penerima" value="<?= htmlspecialchars($po_edit->pic_penerima_nama ?? '') ?>" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="text" name="pic_penerima_nohp" class="form-control form-control-custom" placeholder="No. HP / WhatsApp PIC" value="<?= htmlspecialchars($po_edit->pic_penerima_nohp ?? '') ?>" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PIC Penagihan -->
                        <div class="col-md-6 mb-3">
                            <div class="po-subpanel h-100">
                                <label class="form-label-custom text-primary mb-2"><i class="fas fa-file-invoice-dollar mr-1"></i> PIC Penagihan / Keuangan</label>
                                <div class="row">
                                    <div class="col-sm-6 mb-2 mb-sm-0">
                                        <input type="text" name="pic_penagihan_nama" class="form-control form-control-custom" placeholder="Nama PIC Penagihan" value="<?= htmlspecialchars($po_edit->pic_penagihan_nama ?? '') ?>" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="text" name="pic_penagihan_nohp" class="form-control form-control-custom" placeholder="No. HP / WhatsApp Penagihan" value="<?= htmlspecialchars($po_edit->pic_penagihan_nohp ?? '') ?>" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CARD 2: SISTEM TRANSAKSI, PERPAJAKAN & PENGIRIMAN -->
            <div class="card-modern" id="sec-bayar-pajak">
                <div class="card-header-modern">
                    <h5><span class="po-sec-num">2</span> Sistem Pembayaran, Perpajakan &amp; Dokumen</h5>
                    <span class="po-sec-sub">Metode bayar, pajak, ongkir &amp; kelengkapan berkas</span>
                </div>
                <div class="card-body p-4">
                    <?php $cur_pay = $po_edit->sistem_pembayaran ?? 'Cash'; ?>
                    <!-- Sistem Pembayaran -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <label class="form-label-custom">Sistem Pembayaran <span class="text-danger">*</span></label>
                            <div class="row">
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <label class="custom-radio-card" id="cardPayCash">
                                        <input type="radio" name="sistem_pembayaran" value="Cash" <?= ($cur_pay === 'Cash') ? 'checked' : '' ?>>
                                        <div>
                                            <span class="font-weight-bold d-block">Cash / Lunas</span>
                                            <small class="text-muted">Pembayaran langsung / lunas di muka</small>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <label class="custom-radio-card" id="cardPayCod">
                                        <input type="radio" name="sistem_pembayaran" value="COD" <?= ($cur_pay === 'COD') ? 'checked' : '' ?>>
                                        <div>
                                            <span class="font-weight-bold d-block">COD</span>
                                            <small class="text-muted">Cash on Delivery (Bayar saat barang diterima)</small>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <label class="custom-radio-card" id="cardPayTempo">
                                        <input type="radio" name="sistem_pembayaran" value="Tempo" <?= ($cur_pay === 'Tempo') ? 'checked' : '' ?>>
                                        <div>
                                            <span class="font-weight-bold d-block">Tempo</span>
                                            <small class="text-muted">Pembayaran bertenggang (30 / 60 hari)</small>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <label class="custom-radio-card" id="cardPayCicilan">
                                        <input type="radio" name="sistem_pembayaran" value="Cicilan" <?= ($cur_pay === 'Cicilan') ? 'checked' : '' ?>>
                                        <div>
                                            <span class="font-weight-bold d-block">Cicilan / Bertahap</span>
                                            <small class="text-muted">Pembayaran dengan DP & beberapa kali termin</small>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Input Tambahan Jika Cicilan Dipilih -->
                    <?php
                        $cur_dp_tipe = $po_edit->cicilan_dp_tipe ?? ((!empty($po_edit->cicilan_dp_nominal) && (float)$po_edit->cicilan_dp_nominal > 0 && (float)($po_edit->cicilan_dp_persen ?? 0) <= 0) ? 'nominal' : 'persen');
                        $cur_dp_nominal_fmt = (!empty($po_edit->cicilan_dp_nominal) && (float)$po_edit->cicilan_dp_nominal > 0)
                            ? number_format((float)$po_edit->cicilan_dp_nominal, 0, ',', '.')
                            : '';
                    ?>
                    <div class="row mb-3 p-3 border rounded bg-light" id="boxCicilan" style="<?= ($cur_pay === 'Cicilan') ? 'display: flex;' : 'display: none;' ?>">
                        <div class="col-md-4 mb-2">
                            <label class="form-label-custom">Tipe Uang Muka (DP)</label>
                            <select name="cicilan_dp_tipe" id="cicilan_dp_tipe" class="form-control form-control-custom">
                                <option value="persen" <?= ($cur_dp_tipe === 'persen') ? 'selected' : '' ?>>Persen (%)</option>
                                <option value="nominal" <?= ($cur_dp_tipe === 'nominal') ? 'selected' : '' ?>>Nominal Rupiah (Rp)</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label-custom" id="labelDpInput"><?= ($cur_dp_tipe === 'nominal') ? 'Nominal Uang Muka / DP (Rp)' : 'Persentase Uang Muka / DP (%)' ?></label>
                            <div class="input-group" id="wrapDpPersen" style="<?= ($cur_dp_tipe === 'nominal') ? 'display: none;' : '' ?>">
                                <input type="number" step="0.01" min="0" max="100" name="cicilan_dp_persen" id="cicilan_dp_persen" class="form-control form-control-custom" placeholder="Contoh: 30" value="<?= htmlspecialchars($po_edit->cicilan_dp_persen ?? '0') ?>">
                                <div class="input-group-append"><span class="input-group-text font-weight-bold">%</span></div>
                            </div>
                            <div class="input-group" id="wrapDpNominal" style="<?= ($cur_dp_tipe === 'nominal') ? '' : 'display: none;' ?>">
                                <div class="input-group-prepend"><span class="input-group-text font-weight-bold">Rp</span></div>
                                <input type="text" name="cicilan_dp_nominal" id="cicilan_dp_nominal" class="form-control form-control-custom mask-rupiah" placeholder="Contoh: 15.000.000" value="<?= htmlspecialchars($cur_dp_nominal_fmt) ?>">
                            </div>
                            <small class="help-hint text-primary font-weight-bold" id="dpPreviewHint"></small>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label-custom">Jumlah Cicilan / Termin</label>
                            <div class="input-group">
                                <input type="number" min="0" name="cicilan_kali" class="form-control form-control-custom" placeholder="Contoh: 3" value="<?= htmlspecialchars($po_edit->cicilan_kali ?? '0') ?>">
                                <div class="input-group-append"><span class="input-group-text">Kali (X)</span></div>
                            </div>
                        </div>
                    </div>

                    <?php $cur_pajak = $po_edit->sistem_perpajakan ?? 'PPN'; ?>
                    <!-- Sistem Perpajakan -->
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label-custom">Sistem Perpajakan <span class="text-danger">*</span></label>
                            <div class="po-radio-row">
                                <label class="custom-radio-card" id="cardPajakPpn">
                                    <input type="radio" name="sistem_perpajakan" value="PPN" <?= ($cur_pajak === 'PPN') ? 'checked' : '' ?>>
                                    <span class="font-weight-bold">PPN (11%)</span>
                                </label>
                                <label class="custom-radio-card" id="cardPajakNonPpn">
                                    <input type="radio" name="sistem_perpajakan" value="NON PPN" <?= ($cur_pajak === 'NON PPN') ? 'checked' : '' ?>>
                                    <span class="font-weight-bold">NON PPN</span>
                                </label>
                                <label class="custom-radio-card" id="cardPajakEndorsement">
                                    <input type="radio" name="sistem_perpajakan" value="ENDORSEMENT" <?= ($cur_pajak === 'ENDORSEMENT') ? 'checked' : '' ?>>
                                    <span class="font-weight-bold">ENDORSEMENT</span>
                                </label>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label-custom">No. NPWP Pajak / KTP</label>
                            <input type="text" name="no_npwp_ktp" id="noNpwpKtp" class="form-control form-control-custom" placeholder="Masukkan nomor NPWP atau NIK KTP untuk faktur" value="<?= htmlspecialchars($po_edit->no_npwp_ktp ?? '') ?>">
                        </div>
                    </div>

                    <?php
                        $cur_faktur = $po_edit->info_pengiriman_faktur ?? 'DIMUKA';
                        $cur_ongkir = $po_edit->ongkir_ditanggung ?? 'PERUSAHAAN';
                        $cur_dok_tipe = $po_edit->dokumen_pembayaran_tipe ?? 'Hardfile';
                    ?>
                    <div class="row mb-3">
                        <!-- Informasi Pengiriman Faktur Pajak -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label-custom">Informasi Pengiriman Faktur Pajak</label>
                            <div class="po-radio-row">
                                <label class="custom-radio-card">
                                    <input type="radio" name="info_pengiriman_faktur" value="DIMUKA" <?= ($cur_faktur === 'DIMUKA') ? 'checked' : '' ?>>
                                    <span class="font-weight-bold">Di Muka</span>
                                </label>
                                <label class="custom-radio-card">
                                    <input type="radio" name="info_pengiriman_faktur" value="SAAT PELUNASAN" <?= ($cur_faktur === 'SAAT PELUNASAN') ? 'checked' : '' ?>>
                                    <span class="font-weight-bold">Saat Pelunasan</span>
                                </label>
                            </div>
                        </div>

                        <!-- Ongkos Kirim Ditanggung Oleh -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label-custom">Ongkos Kirim Ditanggung Oleh</label>
                            <div class="po-radio-row">
                                <label class="custom-radio-card" id="cardOngkirPerusahaan">
                                    <input type="radio" name="ongkir_ditanggung" value="PERUSAHAAN" <?= ($cur_ongkir === 'PERUSAHAAN') ? 'checked' : '' ?>>
                                    <span class="font-weight-bold">Perusahaan (Free Ongkir)</span>
                                </label>
                                <label class="custom-radio-card" id="cardOngkirCustomer">
                                    <input type="radio" name="ongkir_ditanggung" value="CUSTOMER" <?= ($cur_ongkir === 'CUSTOMER') ? 'checked' : '' ?>>
                                    <span class="font-weight-bold">Customer</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Sistem Dokumen Pembayaran -->
                    <div class="po-subpanel">
                        <label class="form-label-custom text-primary mb-2"><i class="fas fa-folder-open mr-1"></i> Sistem Dokumen Pembayaran</label>
                        <div class="row">
                            <div class="col-md-3 mb-3 mb-md-0">
                                <label class="form-label-custom">Bentuk Dokumen</label>
                                <div class="d-flex flex-column" style="gap: 8px;">
                                    <label class="po-doc-check">
                                        <input type="radio" name="dokumen_pembayaran_tipe" value="Hardfile" <?= ($cur_dok_tipe === 'Hardfile') ? 'checked' : '' ?>> <b>Hardfile</b> (Fisik)
                                    </label>
                                    <label class="po-doc-check">
                                        <input type="radio" name="dokumen_pembayaran_tipe" value="Softfile" <?= ($cur_dok_tipe === 'Softfile') ? 'checked' : '' ?>> <b>Softfile</b> (Digital)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-5 mb-3 mb-md-0">
                                <label class="form-label-custom">Detail Dokumen yang Dilampirkan</label>
                                <div class="d-flex flex-wrap" style="gap: 6px;">
                                    <label class="po-doc-check"><input type="checkbox" name="dokumen_dilampirkan[]" value="PO" <?= in_array('PO', $doc_checked) ? 'checked' : '' ?>> PO Customer</label>
                                    <label class="po-doc-check"><input type="checkbox" name="dokumen_dilampirkan[]" value="Kwitansi" <?= in_array('Kwitansi', $doc_checked) ? 'checked' : '' ?>> Kwitansi</label>
                                    <label class="po-doc-check"><input type="checkbox" name="dokumen_dilampirkan[]" value="Faktur Pajak" <?= in_array('Faktur Pajak', $doc_checked) ? 'checked' : '' ?>> Faktur Pajak</label>
                                    <label class="po-doc-check"><input type="checkbox" name="dokumen_dilampirkan[]" value="Invoice" <?= in_array('Invoice', $doc_checked) ? 'checked' : '' ?>> Invoice</label>
                                    <label class="po-doc-check"><input type="checkbox" name="dokumen_dilampirkan[]" value="Surat Jalan" <?= in_array('Surat Jalan', $doc_checked) ? 'checked' : '' ?>> Surat Jalan (SJ)</label>
                                    <label class="po-doc-check"><input type="checkbox" name="dokumen_dilampirkan[]" value="BAST/SSTB" <?= in_array('BAST/SSTB', $doc_checked) ? 'checked' : '' ?>> BAST / SSTB</label>
                                    <label class="po-doc-check"><input type="checkbox" name="dokumen_dilampirkan[]" value="Faktur Pajak sebagai Syarat Pembayaran" <?= (in_array('Faktur Pajak sebagai Syarat Pembayaran', $doc_checked) || in_array('Pembayaran Faktur Pajak sebagai Syarat Pembayaran', $doc_checked)) ? 'checked' : '' ?>> Faktur Pajak sbg Syarat Pembayaran</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label-custom">Alamat Pengiriman Dokumen</label>
                                <textarea name="alamat_pengiriman_dokumen" id="alamatPengirimanDokumen" class="form-control form-control-custom" rows="3" placeholder="Masukkan alamat pengiriman dokumen/invoice..."><?= htmlspecialchars($po_edit->alamat_pengiriman_dokumen ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CARD 3: RINCIAN BARANG PESANAN (INTEGRASI INVENTORY) -->
            <div class="card-modern" id="sec-rincian-barang">
                <div class="card-header-modern">
                    <h5><span class="po-sec-num">3</span> Rincian Barang / Modalitas <span class="po-sec-sub d-none d-md-inline ml-1">(Integrasi Stok Inventory)</span></h5>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" id="btnBukaCalcInclude" data-toggle="modal" data-target="#modalIncludePpn" style="border-radius: 8px;">
                            <i class="fas fa-calculator mr-1"></i> Hitung Include PPN (Nett)
                        </button>
                        <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnTambahBarang" style="border-radius: 8px;">
                            <i class="fas fa-plus mr-1"></i> Tambah Baris
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-items mb-0" id="tableItems">
                            <thead>
                                <tr>
                                    <th style="width: 4%; text-align: center;">No</th>
                                    <th style="width: 40%;">Nama Barang (Type, Ukuran, Warna)</th>
                                    <th style="width: 14%; text-align: right;">Harga Satuan (Rp)</th>
                                    <th style="width: 10%; text-align: center;">Qty</th>
                                    <th style="width: 10%;">Satuan</th>
                                    <th style="width: 17%; text-align: right;">Harga Total (Rp)</th>
                                    <th style="width: 5%; text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody">
                                <?php if ($is_edit && !empty($items_edit)): ?>
                                    <?php foreach ($items_edit as $idx => $it): ?>
                                        <?php
                                            $h_num = (float)($it->harga_satuan ?? 0);
                                            $h_str = (abs($h_num - round($h_num)) > 0.0001)
                                                ? rtrim(rtrim(number_format($h_num, 2, ',', '.'), '0'), ',')
                                                : number_format($h_num, 0, ',', '.');
                                        ?>
                                        <tr class="item-row" data-row="<?= $idx ?>">
                                            <td class="text-center font-weight-bold row-num"><?= $idx + 1 ?></td>
                                            <td>
                                                <input type="text" name="items[<?= $idx ?>][nama_barang]" list="listBarang" class="form-control form-control-custom item-nama" placeholder="Pilih / ketik nama barang..." value="<?= htmlspecialchars($it->nama_barang ?? '') ?>" required>
                                                <input type="hidden" name="items[<?= $idx ?>][id_barang]" class="item-id-barang" value="<?= htmlspecialchars($it->id_barang ?? '') ?>">
                                                <input type="hidden" name="items[<?= $idx ?>][tipe_barang]" class="item-tipe-barang" value="<?= htmlspecialchars($it->tipe_barang ?? '') ?>">
                                                <input type="text" name="items[<?= $idx ?>][catatan]" class="form-control form-control-custom mt-1" style="font-size: 0.78rem;" placeholder="Catatan spesifikasi / nomor seri (opsional)" value="<?= htmlspecialchars($it->catatan ?? '') ?>">
                                            </td>
                                            <td>
                                                <input type="text" name="items[<?= $idx ?>][harga]" class="form-control form-control-custom text-right item-harga mask-rupiah" placeholder="0" value="<?= $h_str ?>" required>
                                            </td>
                                            <td>
                                                <input type="number" step="any" min="1" name="items[<?= $idx ?>][qty]" class="form-control form-control-custom text-center item-qty" value="<?= (float)($it->qty ?? 1) ?>" required>
                                            </td>
                                            <td>
                                                <input type="text" name="items[<?= $idx ?>][satuan]" class="form-control form-control-custom" value="<?= htmlspecialchars($it->satuan ?? 'Unit') ?>">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-custom text-right item-total font-weight-bold" readonly value="Rp 0">
                                                <input type="hidden" name="items[<?= $idx ?>][total]" class="item-total-raw" value="0">
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-row" title="Hapus"><i class="fas fa-trash"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <!-- Baris Item 1 -->
                                    <tr class="item-row" data-row="0">
                                        <td class="text-center font-weight-bold row-num">1</td>
                                        <td>
                                            <input type="text" name="items[0][nama_barang]" list="listBarang" class="form-control form-control-custom item-nama" placeholder="Pilih / ketik nama barang..." required>
                                            <input type="hidden" name="items[0][id_barang]" class="item-id-barang">
                                            <input type="hidden" name="items[0][tipe_barang]" class="item-tipe-barang">
                                            <input type="text" name="items[0][catatan]" class="form-control form-control-custom mt-1" style="font-size: 0.78rem;" placeholder="Catatan spesifikasi / nomor seri (opsional)">
                                        </td>
                                        <td>
                                            <input type="text" name="items[0][harga]" class="form-control form-control-custom text-right item-harga mask-rupiah" placeholder="0" required>
                                        </td>
                                        <td>
                                            <input type="number" step="any" min="1" name="items[0][qty]" class="form-control form-control-custom text-center item-qty" value="1" required>
                                        </td>
                                        <td>
                                            <input type="text" name="items[0][satuan]" class="form-control form-control-custom" value="Unit">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-custom text-right item-total font-weight-bold" readonly value="Rp 0">
                                            <input type="hidden" name="items[0][total]" class="item-total-raw" value="0">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-row" title="Hapus"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Datalist Master Barang -->
                    <datalist id="listBarang">
                        <?php if (!empty($barang_list)): ?>
                            <?php foreach ($barang_list as $b): ?>
                                <option value="<?= htmlspecialchars($b->nama_barang . (!empty($b->tipe) ? ' - ' . $b->tipe : '')) ?>" data-id="<?= $b->id_barang ?>" data-tipe="<?= htmlspecialchars($b->tipe ?? '') ?>">
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </datalist>

                    <div class="px-4 py-2 bg-light border-top d-flex align-items-center justify-content-between flex-wrap">
                        <small class="text-muted py-1">
                            <i class="fas fa-info-circle text-primary mr-1"></i> <b>Tips Harga Include PPN:</b> Kolom <i>Harga Satuan</i> mendukung angka desimal/koma (contoh: <code>4.504.504,5</code>) atau klik tombol <b>"Hitung Include PPN (Nett)"</b> di atas agar total akhir pas genap (misal Rp 5.000.000).
                        </small>
                    </div>

                    <!-- CARD KALKULASI & TOTAL -->
                    <div class="p-4 border-top">
                        <div class="row justify-content-end">
                            <div class="col-md-6 col-lg-5">
                                <div class="summary-card">
                                    <div class="summary-row">
                                        <span class="text-muted font-weight-bold">Subtotal Barang:</span>
                                        <span class="font-weight-bold text-dark" id="displaySubtotal">Rp 0</span>
                                        <input type="hidden" name="nominal_subtotal" id="inputSubtotal" value="0">
                                    </div>
                                    <div class="summary-row" id="rowPpn">
                                        <span class="text-muted font-weight-bold" id="labelPpn">PPN (11%):</span>
                                        <span class="font-weight-bold text-dark" id="displayPpn">Rp 0</span>
                                        <input type="hidden" name="nominal_ppn" id="inputPpn" value="0">
                                    </div>
                                    <div class="summary-row" id="rowOngkir">
                                        <span class="text-muted font-weight-bold">Ongkos Kirim:</span>
                                        <div style="width: 150px;">
                                            <input type="text" name="nominal_ongkir" id="inputOngkir" class="form-control form-control-custom text-right mask-rupiah" placeholder="0" value="<?= $is_edit && !empty($po_edit->nominal_ongkir) ? number_format((float)$po_edit->nominal_ongkir, 0, ',', '.') : '0' ?>">
                                        </div>
                                    </div>
                                    <div class="summary-row total-row">
                                        <span class="text-primary font-weight-bold">TOTAL AKHIR:</span>
                                        <span class="text-primary font-weight-bold" id="displayTotalAkhir">Rp 0</span>
                                        <input type="hidden" name="nominal_total_akhir" id="inputTotalAkhir" value="0">
                                        <input type="hidden" name="nominal_po" id="inputNominalPo" value="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CARD 4: LAMPIRAN & DATA PENGAJU -->
            <div class="card-modern" id="sec-lampiran-pengaju">
                <div class="card-header-modern">
                    <h5><span class="po-sec-num">4</span> Lampiran Dokumen &amp; Penanggung Jawab</h5>
                    <span class="po-sec-sub">Tautan berkas PO, pengaju &amp; afiliasi</span>
                </div>
                <div class="card-body p-4">
                    <div class="row">
                        <!-- Link PO Customer (Wajib jika tidak upload file) -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label-custom">Link PO Customer (Google Drive / Cloud) <?= ($is_edit && !empty($po_edit->file_po)) ? '' : '<span class="text-danger">*</span>' ?></label>
                            <input type="url" name="link_po_customer" id="linkPoCustomer" class="form-control form-control-custom" placeholder="https://drive.google.com/file/d/..." value="<?= htmlspecialchars($po_edit->link_po_customer ?? '') ?>" <?= ($is_edit && !empty($po_edit->file_po)) ? '' : 'required' ?>>
                            <small class="help-hint">Scan dokumen PO bertanda tangan pihak Rumah Sakit / Pembeli</small>
                        </div>

                        <!-- Link Penawaran -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label-custom">Link Penawaran / SPH <span class="text-muted font-weight-normal">(Jika ada)</span></label>
                            <input type="url" name="link_penawaran" class="form-control form-control-custom" placeholder="https://drive.google.com/file/d/..." value="<?= htmlspecialchars($po_edit->link_penawaran ?? '') ?>">
                            <small class="help-hint">Surat Penawaran Harga acuan</small>
                        </div>

                        <!-- Link Approval Harga -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label-custom">Link Approval Harga <span class="text-muted font-weight-normal">(Jika ada)</span></label>
                            <input type="url" name="link_approval_harga" class="form-control form-control-custom" placeholder="https://drive.google.com/file/d/..." value="<?= htmlspecialchars($po_edit->link_approval_harga ?? '') ?>">
                            <small class="help-hint">Bukti persetujuan harga khusus jika ada diskon</small>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Upload File PO Fisik Alternatif -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label-custom">Atau Upload Berkas PO (PDF / Foto)</label>
                            <input type="file" name="file_po" id="filePoInput" class="form-control form-control-custom" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="help-hint">Format PDF, JPG, PNG (Maks 10MB)</small>
                        </div>

                        <!-- Diajukan Oleh (Tamrin / Tamrin Visilab / Nurdiansyah / Nurdiansyah Visilab / Kantor Pusat / After Sales / Visilab) -->
                        <?php
                            $raw_sales_id        = (int)($is_edit ? ($po_edit->id_sales ?? sessPenggunaId()) : sessPenggunaId());
                            $raw_sales_nama      = trim((string)($is_edit ? ($po_edit->nama_sales ?? '') : ''));
                            $raw_is_visilab      = $is_edit ? (int)($po_edit->is_visilab ?? 0) : 0;
                            $is_vis_entry        = ($raw_is_visilab === 1 || stripos($raw_sales_nama, 'visilab') !== false);
                            if ($raw_sales_id === 105 && $is_vis_entry) {
                                $selected_sales_id = '105_visilab';
                            } elseif ($raw_sales_id === 745 && $is_vis_entry) {
                                $selected_sales_id = '745_visilab';
                            } elseif ($is_vis_entry || $raw_sales_id === 754) {
                                $selected_sales_id = '754';
                            } elseif (in_array($raw_sales_id, [755, 737], true) || stripos($raw_sales_nama, 'after sales') !== false || stripos($raw_sales_nama, 'teknisi') !== false) {
                                $selected_sales_id = '755';
                            } elseif (in_array($raw_sales_id, [105, 745, 54, 33, 77], true)) {
                                $selected_sales_id = (string)$raw_sales_id;
                            } else {
                                $selected_sales_id = '725';
                            }
                            $selected_sales_nama = $raw_sales_nama;
                        ?>
                        <div class="col-md-4 mb-3">
                            <label class="form-label-custom">Diajukan Oleh <span class="text-danger">*</span></label>
                            <select name="id_sales" id="id_sales" data-plugin-selectTwo class="form-control form-control-custom select2" style="width: 100%;" data-placeholder="-- Pilih Marketing / Unit --" required>
                                <?php if (!empty($sales_list)): ?>
                                    <?php foreach ($sales_list as $s): ?>
                                        <?php
                                            $sLabel = $s->nama;
                                            if (!empty($s->jabatan) && stripos($s->nama, $s->jabatan) === false) {
                                                $sLabel .= ' (' . $s->jabatan . ')';
                                            }
                                            $is_sel = ((string)$s->pengguna_id === (string)$selected_sales_id);
                                        ?>
                                        <option value="<?= htmlspecialchars((string)$s->pengguna_id) ?>" data-nama="<?= htmlspecialchars($sLabel) ?>" <?= $is_sel ? 'selected' : '' ?>><?= htmlspecialchars($sLabel) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <input type="hidden" name="nama_sales" id="nama_sales_input" value="<?= htmlspecialchars($is_edit ? ($po_edit->nama_sales ?? '') : '') ?>">
                        </div>

                        <!-- Catatan Tambahan -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label-custom">Catatan Tambahan untuk CRO / Pengadaan</label>
                            <textarea name="keterangan" class="form-control form-control-custom" rows="2" placeholder="Catatan khusus terkait pengiriman, batas waktu, dll..."><?= htmlspecialchars($po_edit->keterangan ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Integrasi Program Visiyosindo Afiliasi (Opsional) -->
                    <?php
                        $selected_afiliator_id     = $is_edit ? (int)($po_edit->id_member_afiliasi ?? 0) : 0;
                        $selected_deal_afiliasi_id = $is_edit ? (int)($po_edit->id_deal_afiliasi ?? 0) : 0;
                        $persen_af_num             = ($is_edit && isset($po_edit->persen_komisi_afiliasi)) ? (float)$po_edit->persen_komisi_afiliasi : 2.0;
                        $persen_af_clean           = (fmod($persen_af_num, 1) == 0)
                            ? number_format($persen_af_num, 0, '.', '')
                            : rtrim(rtrim(number_format($persen_af_num, 2, '.', ''), '0'), '.');
                    ?>
                    <div class="mt-2 p-3 border rounded" style="background: #f8fafc; border-color: #cbd5e1 !important;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                            <label class="form-label-custom text-primary mb-0">
                                <i class="fas fa-handshake mr-1"></i> Program Visiyosindo Afiliasi <span class="text-muted font-weight-normal">(Opsional &mdash; jika PO berasal dari afiliator)</span>
                            </label>
                            <span class="badge badge-light border text-muted">Sinkron otomatis sebagai Pending &bull; Basis: Subtotal / DPP</span>
                        </div>
                        <div class="row">
                            <div class="col-md-5 mb-2">
                                <label class="form-label-custom">Pilih Afiliator</label>
                                <select name="id_member_afiliasi" id="selectAfiliator" data-plugin-selectTwo class="form-control form-control-custom select2" style="width: 100%;" data-placeholder="-- Tanpa Afiliator --">
                                    <option value="">-- Tanpa Afiliator --</option>
                                    <?php if (!empty($afiliator_list)): ?>
                                        <?php foreach ($afiliator_list as $af): ?>
                                            <?php
                                                $afLabel = ($af['nama_member'] ?? '-') . ' (' . ($af['kode_member'] ?? '-') . ')';
                                                if (!empty($af['institusi_asal'])) {
                                                    $afLabel .= ' - ' . $af['institusi_asal'];
                                                }
                                                if (($af['status'] ?? 'aktif') !== 'aktif') {
                                                    $afLabel .= ' [Nonaktif]';
                                                }
                                            ?>
                                            <option value="<?= (int)$af['id_member'] ?>" <?= ((int)$af['id_member'] === $selected_afiliator_id) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($afLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-2" id="wrapProspekAfiliasi" style="display: <?= $selected_afiliator_id > 0 ? 'block' : 'none' ?>;">
                                <label class="form-label-custom">Hubungkan ke Prospek Portal (Pending)</label>
                                <select name="id_deal_afiliasi" id="selectDealAfiliasi" class="form-control form-control-custom">
                                    <option value="">+ Buat Entri Deal Baru dari PO ini</option>
                                </select>
                                <small class="help-hint">Pilih prospek jika afiliator sudah input di portal <code>visiyosindo.id</code> agar tidak dobel.</small>
                            </div>
                            <div class="col-md-3 mb-2" id="wrapKomisiAfiliasi" style="display: <?= $selected_afiliator_id > 0 ? 'block' : 'none' ?>;">
                                <label class="form-label-custom">Komisi Afiliasi (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="persen_komisi_afiliasi" id="inputPersenAfiliasi" class="form-control form-control-custom" value="<?= htmlspecialchars($persen_af_clean) ?>">
                                <small class="help-hint">Default 2% dari Subtotal (DPP).</small>
                            </div>
                        </div>
                        <div id="boxPreviewAfiliasi" class="alert alert-info py-2 px-3 mt-2 mb-0" style="border-radius: 8px; display: <?= $selected_afiliator_id > 0 ? 'block' : 'none' ?>;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 12px;">
                                <div class="small">
                                    <i class="fas fa-calculator text-primary mr-1"></i>
                                    Dasar Komisi (Subtotal / DPP): <strong id="previewDppAfiliasi">Rp 0</strong>
                                    &times; <strong id="previewPersenAfiliasi"><?= htmlspecialchars($persen_af_clean) ?>%</strong>
                                    = Estimasi Komisi: <strong class="text-success" id="previewNominalAfiliasi" style="font-size: 0.95rem;">Rp 0</strong>
                                </div>
                                <small class="text-muted">Masuk sebagai <b>Pending</b>; perubahan ke <b>Deal</b> tetap manual di Visiyosindo Afiliasi.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="po-submit-bar">
                    <a href="<?= $back_url ?>" class="btn btn-light border font-weight-semibold px-4" style="border-radius: 10px;">
                        <i class="fas fa-arrow-left mr-1"></i> Batal &amp; Kembali
                    </a>
                    <button type="submit" class="btn po-btn-submit" id="btnSubmit">
                        <i class="fas fa-paper-plane mr-2"></i> <?= !empty($is_hold_pending_edit) ? 'Simpan Dokumen & Lanjutkan ke CRO (Timer Berjalan Kembali)' : ($is_edit ? 'Simpan Perubahan & Ajukan Ulang PO' : 'Ajukan PO Masuk ke CRO') ?>
                    </button>
                </div>
            </div>

        </form>
        </div>
    </div>
</div>

<!-- MODAL HITUNG INCLUDE PPN (NETT) -->
<div class="modal fade po-form-modal" id="modalIncludePpn" tabindex="-1" role="dialog" aria-labelledby="modalIncludePpnLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold text-white" id="modalIncludePpnLabel" style="font-size: 1rem;">
                    <i class="fas fa-calculator mr-2"></i>Kalkulator Harga Include PPN (11%)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-info py-2 px-3 small mb-3" style="border-radius: 8px;">
                    <i class="fas fa-lightbulb mr-1"></i> Gunakan alat ini jika customer / RS memesan dengan total nilai bersih sudah termasuk PPN (misal pas <b>Rp 5.000.000</b>). Sistem akan menghitung harga dasar (DPP) dan PPN secara presisi tanpa selisih Rp 1.
                </div>
                <div class="form-group mb-3">
                    <label class="form-label-custom font-weight-bold text-dark">Target Total Nilai Include PPN (Rp) <span class="text-danger">*</span></label>
                    <input type="text" id="calcTargetTotal" class="form-control form-control-custom font-weight-bold text-primary" style="font-size: 1.15rem;" placeholder="Contoh: 5.000.000">
                </div>
                <div class="form-group mb-3">
                    <label class="form-label-custom font-weight-bold text-dark">Jumlah Qty Barang</label>
                    <input type="number" id="calcTargetQty" class="form-control form-control-custom text-center" value="1" min="1" step="any">
                </div>
                
                <div class="p-3 rounded bg-light border mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small font-weight-bold">Harga Satuan DPP (Dasar):</span>
                        <span class="font-weight-bold text-dark" id="calcPreviewHargaSatuan">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Subtotal DPP:</span>
                        <span class="text-muted" id="calcPreviewSubtotal">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small font-weight-bold">PPN (11%):</span>
                        <span class="font-weight-bold text-dark" id="calcPreviewPpn">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2 mt-2">
                        <span class="font-weight-bold text-primary" style="font-size: 1.05rem;">Total Akhir Pas:</span>
                        <span class="font-weight-bold text-primary" style="font-size: 1.05rem;" id="calcPreviewTotal">Rp 0</span>
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label class="form-label-custom font-weight-bold text-dark">Terapkan ke Baris Barang:</label>
                    <select id="calcSelectRow" class="form-control form-control-custom">
                        <option value="0">Baris 1</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light p-3 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary px-3" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success font-weight-bold px-4 shadow-sm" id="btnApplyIncludePpn">
                    <i class="fas fa-check mr-1"></i> Terapkan ke Form PO
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Auto-fill Data Customer saat dipilih (Support Vanilla & Select2)
    function onCustomerChange() {
        var $select = $('#selectCustomer');
        var opt = $select.find('option:selected');
        if (opt.length && opt.val()) {
            var nama = opt.attr('data-nama') || opt.text().trim();
            var idPelanggan = opt.attr('data-id-pelanggan') || '';
            var alamat = opt.attr('data-alamat') || '';
            var contact = opt.attr('data-contact') || '';
            var npwp = opt.attr('data-npwp') || '';
            var alamatDok = opt.attr('data-alamat-dokumen') || '';

            $('#idPelangganInput').val(idPelanggan);
            $('#namaCustomerInput').val(nama);
            $('#alamatCustomer').val(alamat);
            if (npwp) {
                $('#npwpCustomer').val(npwp);
                var $npwpKtp = $('#noNpwpKtp');
                if ($npwpKtp.length && !$npwpKtp.val()) {
                    $npwpKtp.val(npwp);
                }
            }
            if (alamatDok) {
                var $alDok = $('#alamatPengirimanDokumen');
                if ($alDok.length && !$alDok.val()) {
                    $alDok.val(alamatDok);
                }
            }

            // Auto pre-fill PIC Penerima Nama & No HP jika tersedia di master customer
            var namaPic = '';
            var hpPic = '';
            if (contact) {
                var phoneMatch = contact.match(/(?:(?:\+62|62|0)[0-9\s\-]{8,16})/);
                if (phoneMatch) {
                    hpPic = phoneMatch[0].trim();
                    namaPic = contact.replace(phoneMatch[0], '').replace(/(?:Up\.?|Hp\.?|Telp\.?|PIC\s*:?|[\(\)\:\-\n\r])/gi, ' ').trim();
                } else {
                    namaPic = contact.replace(/(?:Up\.?|PIC\s*:?|[\:\-\n\r])/gi, ' ').trim();
                }
                namaPic = namaPic.replace(/\s+/g, ' ');
            }
            var $picNama = $('input[name="pic_penerima_nama"]');
            if ($picNama.length && (!$picNama.val() || $picNama.data('autofilled'))) {
                if (namaPic) {
                    $picNama.val(namaPic).data('autofilled', true);
                } else {
                    $picNama.val('').data('autofilled', false);
                }
            }
            var $picHp = $('input[name="pic_penerima_nohp"]');
            if ($picHp.length && (!$picHp.val() || $picHp.data('autofilled'))) {
                if (hpPic) {
                    $picHp.val(hpPic).data('autofilled', true);
                } else if (contact && !namaPic) {
                    $picHp.val(contact).data('autofilled', true);
                } else {
                    $picHp.val('').data('autofilled', false);
                }
            }
        } else {
            $('#idPelangganInput').val('');
            $('#namaCustomerInput').val('');
            $('#alamatCustomer').val('');
        }
    }

    // Inisialisasi Select2 dengan pencarian cepat dan styling rapi
    if (window.jQuery && $.fn.select2) {
        $('.select2').each(function () {
            var $this = $(this);
            if (!$this.hasClass('select2-hidden-accessible')) {
                var ph = $this.data('placeholder') || '-- Pilih Data --';
                $this.select2({
                    theme: 'bootstrap',
                    width: '100%',
                    placeholder: ph,
                    allowClear: true
                });
            }
        });

        $('#selectCustomer').on('change select2:select select2:clear', onCustomerChange);
    } else if (window.jQuery) {
        $('#selectCustomer').on('change', onCustomerChange);
    } else {
        var selectCust = document.getElementById('selectCustomer');
        if (selectCust) {
            selectCust.addEventListener('change', onCustomerChange);
        }
    }

    // 2. Tombol Salin Alamat Customer ke Alamat Pengiriman
    var btnSalin = document.getElementById('btnSalinAlamat');
    if (btnSalin) {
        btnSalin.addEventListener('click', function () {
            var alCust = document.getElementById('alamatCustomer').value;
            if (alCust) {
                document.getElementById('alamatPengiriman').value = alCust;
            }
        });
    }

    // 3. Conditional Cicilan
    var radioPayments = document.querySelectorAll('input[name="sistem_pembayaran"]');
    var boxCicilan = document.getElementById('boxCicilan');
    radioPayments.forEach(function (r) {
        r.addEventListener('change', function () {
            if (this.value === 'Cicilan') {
                boxCicilan.style.display = 'flex';
            } else {
                boxCicilan.style.display = 'none';
            }
        });
    });

    // 4. Update nama sales saat dropdown sales berubah
    function syncNamaSales() {
        var selectSales = document.getElementById('id_sales');
        if (selectSales && selectSales.selectedIndex >= 0) {
            var opt = selectSales.options[selectSales.selectedIndex];
            if (opt) {
                document.getElementById('nama_sales_input').value = opt.getAttribute('data-nama') || '';
            }
        }
    }
    var selectSales = document.getElementById('id_sales');
    if (selectSales) {
        selectSales.addEventListener('change', syncNamaSales);
        if (window.jQuery) {
            $('#id_sales').on('change select2:select', syncNamaSales);
        }
        syncNamaSales();
    }

    // 5. Format & Kalkulasi Barang & Total Realtime
    function formatCurrencyInput(valStr) {
        if (!valStr && valStr !== 0) return '';
        var s = valStr.toString().trim();
        
        // Toleransi jika user ketik / paste titik sebagai desimal (termasuk numpad dot ".")
        // Jika tidak ada koma, titik terakhir dengan 0-2 digit di belakangnya otomatis dijadikan koma desimal
        if (s.indexOf(',') === -1 && s.indexOf('.') !== -1) {
            var lastDot = s.lastIndexOf('.');
            var afterDot = s.substring(lastDot + 1);
            if (afterDot.length <= 2) {
                s = s.substring(0, lastDot) + ',' + afterDot;
            }
        }

        var hasComma = s.indexOf(',') !== -1;
        var parts = s.split(',');
        
        var intClean = parts[0].replace(/[^0-9]/g, '');
        if (!intClean && !hasComma) return '';
        
        var intFormatted = intClean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        if (!intFormatted && hasComma) intFormatted = '0';
        
        if (hasComma) {
            var decClean = parts.length > 1 ? parts[1].replace(/[^0-9]/g, '').slice(0, 2) : '';
            return intFormatted + ',' + decClean;
        }
        
        return intFormatted;
    }

    function parseRupiah(str) {
        if (!str && str !== 0) return 0;
        var s = str.toString().trim();
        if (s.indexOf(',') === -1 && s.indexOf('.') !== -1) {
            var lastDot = s.lastIndexOf('.');
            var afterDot = s.substring(lastDot + 1);
            if (afterDot.length <= 2) {
                s = s.substring(0, lastDot) + ',' + afterDot;
            }
        }
        if (s.indexOf(',') !== -1) {
            var parts = s.split(',');
            var intPart = parts[0].replace(/[^0-9]/g, '') || '0';
            var decPart = parts[1].replace(/[^0-9]/g, '') || '0';
            return parseFloat(intPart + '.' + decPart) || 0;
        }
        var clean = s.replace(/[^0-9]/g, '');
        return parseFloat(clean) || 0;
    }

    function formatRupiah(num) {
        if (num === null || num === undefined || isNaN(num)) return 'Rp 0';
        var isNeg = num < 0;
        var n = Math.abs(num);
        var isDecimal = (Math.abs(n - Math.round(n)) > 0.0001);
        if (isDecimal) {
            var parts = n.toFixed(2).split('.');
            var intFormatted = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            var decFormatted = parts[1].replace(/0+$/, '');
            if (!decFormatted) decFormatted = '0';
            return (isNeg ? '-Rp ' : 'Rp ') + intFormatted + ',' + decFormatted;
        } else {
            return (isNeg ? '-Rp ' : 'Rp ') + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
    }

    function recalculate() {
        var subtotal = 0;
        var rows = document.querySelectorAll('#itemsBody tr.item-row');
        rows.forEach(function (row) {
            var qty = parseFloat(row.querySelector('.item-qty').value) || 0;
            var harga = parseRupiah(row.querySelector('.item-harga').value);
            var total = Math.round(qty * harga * 100) / 100;
            row.querySelector('.item-total').value = formatRupiah(total);
            row.querySelector('.item-total-raw').value = total;
            subtotal += total;
        });

        subtotal = Math.round(subtotal * 100) / 100;

        // Cek PPN / Endorsement (PPh 11%)
        var sistemPajak = 'PPN';
        var radioPajak = document.querySelector('input[name="sistem_perpajakan"]:checked');
        if (radioPajak) {
            sistemPajak = radioPajak.value;
        }

        var ppn = 0;
        var rowPpn = document.getElementById('rowPpn');
        var labelPpn = document.getElementById('labelPpn');

        if (sistemPajak === 'PPN') {
            ppn = Math.round(subtotal * 0.11 * 100) / 100;
            if (labelPpn) labelPpn.innerText = 'PPN (11%):';
            rowPpn.style.display = 'flex';
        } else if (sistemPajak === 'ENDORSEMENT') {
            ppn = Math.round(subtotal * 0.11 * 100) / 100;
            if (labelPpn) labelPpn.innerText = 'Pajak (11%):';
            rowPpn.style.display = 'flex';
        } else {
            rowPpn.style.display = 'none';
        }

        var ongkir = parseRupiah(document.getElementById('inputOngkir').value);
        var totalAkhir = Math.round((subtotal + ppn + ongkir) * 100) / 100;

        document.getElementById('displaySubtotal').innerText = formatRupiah(subtotal);
        document.getElementById('inputSubtotal').value = subtotal;

        document.getElementById('displayPpn').innerText = formatRupiah(ppn);
        document.getElementById('inputPpn').value = ppn;

        document.getElementById('displayTotalAkhir').innerText = formatRupiah(totalAkhir);
        document.getElementById('inputTotalAkhir').value = totalAkhir;
        document.getElementById('inputNominalPo').value = totalAkhir;

        updateDpPreview(totalAkhir);
        if (typeof updateAfiliasiPreview === 'function') {
            updateAfiliasiPreview(subtotal);
        }
    }

    // Sinkronisasi Pilihan DP (Persen vs Nominal)
    var selectDpTipe = document.getElementById('cicilan_dp_tipe');
    var wrapDpPersen = document.getElementById('wrapDpPersen');
    var wrapDpNominal = document.getElementById('wrapDpNominal');
    var inputDpPersen = document.getElementById('cicilan_dp_persen');
    var inputDpNominal = document.getElementById('cicilan_dp_nominal');
    var labelDpInput = document.getElementById('labelDpInput');
    var dpPreviewHint = document.getElementById('dpPreviewHint');

    function updateDpPreview(totalAkhirOverride) {
        if (!selectDpTipe) return;
        var tipe = selectDpTipe.value;
        var totalAkhir = (typeof totalAkhirOverride === 'number') ? totalAkhirOverride : (parseFloat(document.getElementById('inputTotalAkhir').value) || 0);

        if (tipe === 'nominal') {
            if (wrapDpPersen) wrapDpPersen.style.display = 'none';
            if (wrapDpNominal) wrapDpNominal.style.display = 'flex';
            if (labelDpInput) labelDpInput.innerText = 'Nominal Uang Muka / DP (Rp)';

            var nom = inputDpNominal ? parseRupiah(inputDpNominal.value) : 0;
            if (totalAkhir > 0 && nom > 0) {
                var pct = Math.round((nom / totalAkhir) * 10000) / 100;
                if (inputDpPersen) inputDpPersen.value = pct;
                if (dpPreviewHint) dpPreviewHint.innerText = 'Setara ' + pct + '% dari Total Akhir';
            } else {
                if (dpPreviewHint) dpPreviewHint.innerText = '';
            }
        } else {
            if (wrapDpPersen) wrapDpPersen.style.display = 'flex';
            if (wrapDpNominal) wrapDpNominal.style.display = 'none';
            if (labelDpInput) labelDpInput.innerText = 'Persentase Uang Muka / DP (%)';

            var pctVal = inputDpPersen ? (parseFloat(inputDpPersen.value) || 0) : 0;
            if (totalAkhir > 0 && pctVal > 0) {
                var nomEst = Math.round((pctVal / 100) * totalAkhir);
                if (inputDpNominal) inputDpNominal.value = formatCurrencyInput(nomEst.toString());
                if (dpPreviewHint) dpPreviewHint.innerText = 'Estimasi DP: ' + formatRupiah(nomEst);
            } else {
                if (dpPreviewHint) dpPreviewHint.innerText = '';
            }
        }
    }

    if (selectDpTipe) {
        selectDpTipe.addEventListener('change', function () {
            updateDpPreview();
        });
    }
    if (inputDpPersen) {
        inputDpPersen.addEventListener('input', function () {
            updateDpPreview();
        });
    }
    if (inputDpNominal) {
        inputDpNominal.addEventListener('input', function () {
            this.value = formatCurrencyInput(this.value);
            updateDpPreview();
        });
    }

    // Event listener untuk perpajakan
    var radioPajaks = document.querySelectorAll('input[name="sistem_perpajakan"]');
    radioPajaks.forEach(function (r) {
        r.addEventListener('change', recalculate);
    });

    // Event listener ongkir & penanggung ongkir
    var inputOngkir = document.getElementById('inputOngkir');
    var radioOngkirs = document.querySelectorAll('input[name="ongkir_ditanggung"]');
    function syncOngkirStatus() {
        var checkedOngkir = document.querySelector('input[name="ongkir_ditanggung"]:checked');
        var penanggung = checkedOngkir ? checkedOngkir.value : 'PERUSAHAAN';
        if (inputOngkir) {
            if (penanggung === 'PERUSAHAAN') {
                inputOngkir.value = '0';
                inputOngkir.setAttribute('readonly', 'readonly');
            } else {
                inputOngkir.removeAttribute('readonly');
            }
        }
        recalculate();
    }
    radioOngkirs.forEach(function (r) {
        r.addEventListener('change', syncOngkirStatus);
    });
    if (inputOngkir) {
        var initCheckedOngkir = document.querySelector('input[name="ongkir_ditanggung"]:checked');
        if (!initCheckedOngkir || initCheckedOngkir.value === 'PERUSAHAAN') {
            inputOngkir.value = '0';
            inputOngkir.setAttribute('readonly', 'readonly');
        }
        inputOngkir.addEventListener('input', function () {
            var val = formatCurrencyInput(this.value);
            this.value = val;
            recalculate();
        });
    }

    // Map master barang dari datalist untuk auto-fill id_barang & tipe_barang
    var barangMap = {};
    document.querySelectorAll('#listBarang option').forEach(function (opt) {
        var val = (opt.getAttribute('value') || '').trim().toLowerCase();
        if (val) {
            barangMap[val] = {
                id: opt.getAttribute('data-id') || '',
                tipe: opt.getAttribute('data-tipe') || ''
            };
        }
    });

    var filePoInput = document.getElementById('filePoInput');
    var linkPoCustomer = document.getElementById('linkPoCustomer');
    if (filePoInput && linkPoCustomer) {
        filePoInput.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                linkPoCustomer.removeAttribute('required');
            } else if (!linkPoCustomer.value) {
                linkPoCustomer.setAttribute('required', 'required');
            }
        });
    }

    // Format input harga satuan & sinkronisasi master barang
    function bindRowEvents(row) {
        var inputNama = row.querySelector('.item-nama');
        var inputIdBarang = row.querySelector('.item-id-barang');
        var inputTipeBarang = row.querySelector('.item-tipe-barang');
        var inputHarga = row.querySelector('.item-harga');
        var inputQty = row.querySelector('.item-qty');
        var btnHapus = row.querySelector('.btn-hapus-row');

        if (inputNama) {
            function syncBarangMeta() {
                var key = inputNama.value.trim().toLowerCase();
                if (barangMap[key]) {
                    if (inputIdBarang) inputIdBarang.value = barangMap[key].id;
                    if (inputTipeBarang) inputTipeBarang.value = barangMap[key].tipe;
                } else {
                    if (inputIdBarang) inputIdBarang.value = '';
                }
            }
            inputNama.addEventListener('input', syncBarangMeta);
            inputNama.addEventListener('change', syncBarangMeta);
        }

        inputHarga.addEventListener('input', function () {
            var val = formatCurrencyInput(this.value);
            this.value = val;
            recalculate();
        });

        inputQty.addEventListener('input', recalculate);

        btnHapus.addEventListener('click', function () {
            var allRows = document.querySelectorAll('#itemsBody tr.item-row');
            if (allRows.length > 1) {
                row.remove();
                renumberRows();
                recalculate();
            } else {
                alert('Minimal harus ada 1 baris barang!');
            }
        });
    }

    // 6. Kalkulator Include PPN Modal Logic
    var btnBukaModal = document.getElementById('btnBukaCalcInclude');
    if (btnBukaModal) {
        btnBukaModal.addEventListener('click', function () {
            var selectRow = document.getElementById('calcSelectRow');
            if (selectRow) {
                selectRow.innerHTML = '';
                var rows = document.querySelectorAll('#itemsBody tr.item-row');
                rows.forEach(function (r, idx) {
                    var nama = r.querySelector('.item-nama').value.trim() || ('Baris ' + (idx + 1));
                    var opt = document.createElement('option');
                    opt.value = idx;
                    opt.innerText = 'Baris ' + (idx + 1) + ': ' + nama;
                    selectRow.appendChild(opt);
                });
            }
            updateCalcPreview();
        });
    }

    function updateCalcPreview() {
        var targetTotal = parseRupiah(document.getElementById('calcTargetTotal').value);
        var qty = parseFloat(document.getElementById('calcTargetQty').value) || 1;
        if (targetTotal <= 0) {
            document.getElementById('calcPreviewHargaSatuan').innerText = 'Rp 0';
            document.getElementById('calcPreviewSubtotal').innerText = 'Rp 0';
            document.getElementById('calcPreviewPpn').innerText = 'Rp 0';
            document.getElementById('calcPreviewTotal').innerText = 'Rp 0';
            return;
        }

        // DPP = Total / 1.11
        var totalDpp = Math.round((targetTotal / 1.11) * 100) / 100;
        var hargaSatuan = Math.round((totalDpp / qty) * 100) / 100;
        var subtotalAktual = Math.round(hargaSatuan * qty * 100) / 100;
        var ppnAktual = Math.round(subtotalAktual * 0.11 * 100) / 100;
        var totalGenap = Math.round((subtotalAktual + ppnAktual) * 100) / 100;

        document.getElementById('calcPreviewHargaSatuan').innerText = formatRupiah(hargaSatuan);
        document.getElementById('calcPreviewSubtotal').innerText = formatRupiah(subtotalAktual);
        document.getElementById('calcPreviewPpn').innerText = formatRupiah(ppnAktual);
        document.getElementById('calcPreviewTotal').innerText = formatRupiah(totalGenap);
    }

    var inputCalcTargetTotal = document.getElementById('calcTargetTotal');
    if (inputCalcTargetTotal) {
        inputCalcTargetTotal.addEventListener('input', function () {
            this.value = formatCurrencyInput(this.value);
            updateCalcPreview();
        });
    }

    var inputCalcTargetQty = document.getElementById('calcTargetQty');
    if (inputCalcTargetQty) {
        inputCalcTargetQty.addEventListener('input', updateCalcPreview);
    }

    var btnApplyInclude = document.getElementById('btnApplyIncludePpn');
    if (btnApplyInclude) {
        btnApplyInclude.addEventListener('click', function () {
            var targetTotal = parseRupiah(document.getElementById('calcTargetTotal').value);
            var qty = parseFloat(document.getElementById('calcTargetQty').value) || 1;
            if (targetTotal <= 0) {
                alert('Silakan masukkan target total nilai PO!');
                return;
            }

            var totalDpp = Math.round((targetTotal / 1.11) * 100) / 100;
            var hargaSatuan = Math.round((totalDpp / qty) * 100) / 100;
            var rowIdx = parseInt(document.getElementById('calcSelectRow').value) || 0;

            var targetRow = document.querySelector('#itemsBody tr.item-row[data-row="' + rowIdx + '"]');
            if (targetRow) {
                targetRow.querySelector('.item-qty').value = qty;
                targetRow.querySelector('.item-harga').value = formatCurrencyInput(hargaSatuan.toFixed(2).replace('.', ','));
                recalculate();
                if (window.jQuery && $('#modalIncludePpn').modal) {
                    $('#modalIncludePpn').modal('hide');
                } else {
                    document.getElementById('modalIncludePpn').classList.remove('show');
                }
            }
        });
    }

    function renumberRows() {
        var rows = document.querySelectorAll('#itemsBody tr.item-row');
        rows.forEach(function (row, idx) {
            row.setAttribute('data-row', idx);
            row.querySelector('.row-num').innerText = (idx + 1);
            row.querySelector('.item-nama').name = 'items[' + idx + '][nama_barang]';
            row.querySelector('.item-id-barang').name = 'items[' + idx + '][id_barang]';
            row.querySelector('.item-tipe-barang').name = 'items[' + idx + '][tipe_barang]';
            row.querySelector('input[name*="[catatan]"]').name = 'items[' + idx + '][catatan]';
            row.querySelector('.item-harga').name = 'items[' + idx + '][harga]';
            row.querySelector('.item-qty').name = 'items[' + idx + '][qty]';
            row.querySelector('input[name*="[satuan]"]').name = 'items[' + idx + '][satuan]';
            row.querySelector('.item-total-raw').name = 'items[' + idx + '][total]';
        });
    }

    // Bind initial row
    document.querySelectorAll('#itemsBody tr.item-row').forEach(bindRowEvents);

    // 6. Integrasi Visiyosindo Afiliasi (Dropdown Afiliator, Prospek Pending & Preview Komisi DPP)
    var pendingAfiliasiDeals = <?= json_encode($pending_afiliasi_deals ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var initSelectedDealId = <?= (int)($selected_deal_afiliasi_id ?? 0) ?>;
    var elSelectAfiliator = document.getElementById('selectAfiliator');
    var elWrapProspek = document.getElementById('wrapProspekAfiliasi');
    var elWrapKomisi = document.getElementById('wrapKomisiAfiliasi');
    var elBoxPreviewAfiliasi = document.getElementById('boxPreviewAfiliasi');
    var elSelectDealAfiliasi = document.getElementById('selectDealAfiliasi');
    var elInputPersenAfiliasi = document.getElementById('inputPersenAfiliasi');

    function populateDealAfiliasiOptions(memberId, preferredDealId) {
        if (!elSelectDealAfiliasi) return;
        while (elSelectDealAfiliasi.firstChild) {
            elSelectDealAfiliasi.removeChild(elSelectDealAfiliasi.firstChild);
        }

        var defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = '+ Buat Entri Deal Baru dari PO ini';
        elSelectDealAfiliasi.appendChild(defaultOpt);

        var targetMemberId = parseInt(memberId, 10) || 0;
        var targetDealId = parseInt(preferredDealId, 10) || 0;

        if (targetMemberId > 0 && Array.isArray(pendingAfiliasiDeals)) {
            pendingAfiliasiDeals.forEach(function (d) {
                if (parseInt(d.id_member, 10) === targetMemberId) {
                    var opt = document.createElement('option');
                    opt.value = d.id_deal;
                    var estNilai = parseFloat(d.estimasi_nilai) || 0;
                    opt.textContent = '#' + d.id_deal + ' - ' + (d.nama_produk || 'Produk') + ' (Est. ' + formatRupiah(estNilai) + ' | ' + (d.status_deal || 'Pending') + ')';
                    if (parseInt(d.id_deal, 10) === targetDealId) {
                        opt.selected = true;
                    }
                    elSelectDealAfiliasi.appendChild(opt);
                }
            });
        }
    }

    function updateAfiliasiPreview(subtotalOverride) {
        if (!elSelectAfiliator) return;
        var subtotal = (typeof subtotalOverride === 'number')
            ? subtotalOverride
            : (parseFloat((document.getElementById('inputSubtotal') || {}).value) || 0);
        var rawPersen = elInputPersenAfiliasi ? String(elInputPersenAfiliasi.value || '0').replace(',', '.') : '0';
        var persen = parseFloat(rawPersen) || 0;
        if (persen < 0) persen = 0;
        if (persen > 100) persen = 100;
        var komisi = Math.round((subtotal * persen) / 100 * 100) / 100;

        var elDpp = document.getElementById('previewDppAfiliasi');
        var elPct = document.getElementById('previewPersenAfiliasi');
        var elNom = document.getElementById('previewNominalAfiliasi');
        if (elDpp) elDpp.innerText = formatRupiah(subtotal);
        if (elPct) elPct.innerText = persen + '%';
        if (elNom) elNom.innerText = formatRupiah(komisi);
    }

    function updateAfiliasiUI(preserveCurrentDeal) {
        if (!elSelectAfiliator) return;
        var memberId = parseInt(elSelectAfiliator.value, 10) || 0;
        var hasMember = memberId > 0;

        if (elWrapProspek) elWrapProspek.style.display = hasMember ? 'block' : 'none';
        if (elWrapKomisi) elWrapKomisi.style.display = hasMember ? 'block' : 'none';
        if (elBoxPreviewAfiliasi) elBoxPreviewAfiliasi.style.display = hasMember ? 'block' : 'none';

        var preferred = preserveCurrentDeal
            ? (parseInt((elSelectDealAfiliasi || {}).value, 10) || initSelectedDealId)
            : initSelectedDealId;
        populateDealAfiliasiOptions(memberId, hasMember ? preferred : 0);
        updateAfiliasiPreview();
    }

    if (elSelectAfiliator) {
        if (window.jQuery) {
            $('#selectAfiliator').on('change select2:select select2:clear', function () {
                updateAfiliasiUI(false);
            });
        } else {
            elSelectAfiliator.addEventListener('change', function () {
                updateAfiliasiUI(false);
            });
        }
    }
    if (elInputPersenAfiliasi) {
        elInputPersenAfiliasi.addEventListener('input', function () {
            updateAfiliasiPreview();
        });
        elInputPersenAfiliasi.addEventListener('change', function () {
            updateAfiliasiPreview();
        });
    }

    // Tambah Baris Barang
    var btnTambah = document.getElementById('btnTambahBarang');
    if (btnTambah) {
        btnTambah.addEventListener('click', function () {
            var tbody = document.getElementById('itemsBody');
            var rowCount = tbody.querySelectorAll('tr.item-row').length;
            var newTr = document.createElement('tr');
            newTr.className = 'item-row';
            newTr.setAttribute('data-row', rowCount);
            newTr.innerHTML = `
                <td class="text-center font-weight-bold row-num">${rowCount + 1}</td>
                <td>
                    <input type="text" name="items[${rowCount}][nama_barang]" list="listBarang" class="form-control form-control-custom item-nama" placeholder="Pilih / ketik nama barang..." required>
                    <input type="hidden" name="items[${rowCount}][id_barang]" class="item-id-barang">
                    <input type="hidden" name="items[${rowCount}][tipe_barang]" class="item-tipe-barang">
                    <input type="text" name="items[${rowCount}][catatan]" class="form-control form-control-custom mt-1" style="font-size: 0.78rem;" placeholder="Catatan spesifikasi / nomor seri (opsional)">
                </td>
                <td>
                    <input type="text" name="items[${rowCount}][harga]" class="form-control form-control-custom text-right item-harga mask-rupiah" placeholder="0" required>
                </td>
                <td>
                    <input type="number" step="any" min="1" name="items[${rowCount}][qty]" class="form-control form-control-custom text-center item-qty" value="1" required>
                </td>
                <td>
                    <input type="text" name="items[${rowCount}][satuan]" class="form-control form-control-custom" value="Unit">
                </td>
                <td>
                    <input type="text" class="form-control form-control-custom text-right item-total font-weight-bold" readonly value="Rp 0">
                    <input type="hidden" name="items[${rowCount}][total]" class="item-total-raw" value="0">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-row" title="Hapus"><i class="fas fa-trash"></i></button>
                </td>
            `;
            tbody.appendChild(newTr);
            bindRowEvents(newTr);
        });
    }

    // Auto-deteksi produk/pengaju Visilab (Kalibrasi, UKES, UPAR, TLD, Pengujian, dll.)
    var chkVisilab = document.getElementById('chkIsVisilab');
    var visilabTouched = false;
    if (chkVisilab) {
        chkVisilab.addEventListener('change', function () { visilabTouched = true; });
        var visilabItemRe = /\b(visilab|kalibrasi|ukes|uji\s*kesesuaian|upar|uji\s*paparan|uji\s*kebocoran|uji\s*fungsi|pengujian|tld|dosimetri|dosimeter|osld|paparan\s*radiasi|kalibrator|film\s*badge|soca|surveymeter|survey\s*meter|bapeten|perizinan\s*radiasi|ppr)\b/i;
        var itemsBodyEl = document.getElementById('itemsBody');
        if (itemsBodyEl) {
            itemsBodyEl.addEventListener('input', function (e) {
                if (!visilabTouched && e.target && e.target.classList.contains('item-nama')) {
                    if (visilabItemRe.test(e.target.value || '')) {
                        chkVisilab.checked = true;
                    }
                }
            });
        }
        var selSalesEl = document.getElementById('id_sales');
        if (selSalesEl) {
            var checkSalesVisilab = function () {
                if (visilabTouched) return;
                var opt = selSalesEl.options[selSalesEl.selectedIndex];
                if (selSalesEl.value === '754' || (opt && /visilab/i.test(opt.text || ''))) {
                    chkVisilab.checked = true;
                }
            };
            selSalesEl.addEventListener('change', checkSalesVisilab);
            if (window.jQuery) { window.jQuery(selSalesEl).on('select2:select', checkSalesVisilab); }
        }
    }

    // Initial UI afiliasi, radio card active state & calculation
    function syncRadioCardActive() {
        document.querySelectorAll('.custom-radio-card').forEach(function (card) {
            var r = card.querySelector('input[type="radio"]');
            card.classList.toggle('active', !!(r && r.checked));
        });
    }
    document.querySelectorAll('.custom-radio-card input[type="radio"]').forEach(function (r) {
        r.addEventListener('change', syncRadioCardActive);
    });
    syncRadioCardActive();
    updateAfiliasiUI(true);
    recalculate();
});
</script>
