<?php
$isEdit       = ($mode === 'edit' && !empty($spp));
$isRejected   = ($isEdit && $spp->status === Md_spp_sgm::STATUS_DITOLAK);
$formAction   = $isEdit ? base_url('spp_sgm/update/' . (int) $spp->id) : base_url('spp_sgm/store');
$tglBayarVal  = $isEdit ? $spp->tanggal_pembayaran : date('Y-m-d');
$tglAjuVal    = $isEdit ? $spp->tanggal_pengajuan : date('Y-m-d');
$lokasiVal    = $isEdit ? $spp->lokasi_pengajuan : 'Yogyakarta';
$bankVal      = $isEdit ? $spp->nama_bank : '';
$norekVal     = $isEdit ? $spp->no_rekening : '';
$atasNamaVal  = $isEdit ? $spp->atas_nama : '';
$terbilangVal = $isEdit ? $spp->terbilang : '';
$linkVal      = $isEdit ? (string) ($spp->lampiran_link ?? '') : '';

$rowsItems = [];
if ($isEdit && !empty($items)) {
    foreach ($items as $it) {
        $rowsItems[] = [
            'keterangan' => $it->keterangan,
            'nominal'    => (float) $it->nominal,
        ];
    }
} elseif ($isEdit) {
    $rowsItems[] = [
        'keterangan' => $spp->keterangan,
        'nominal'    => (float) $spp->total_nominal,
    ];
} else {
    $rowsItems[] = ['keterangan' => '', 'nominal' => ''];
}
?>
<header class="page-header">
    <h2><i class="fas fa-file-signature"></i> <?= html_escape($page_title) ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><a href="<?= base_url('spp_sgm') ?>"><span>SPP Khusus SGM</span></a></li>
            <li><span><?= html_escape($page_title) ?></span></li>
        </ol>
    </div>
</header>

<style>
    .sgm-form-shell { max-width: 1060px; margin: 0 auto; font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; color: #0f172a; }
    .sgm-form-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05); overflow: hidden; }
    .sgm-form-top {
        background: linear-gradient(135deg, #064e3b 0%, #15803d 65%, #16a34a 100%);
        color: #ffffff;
        padding: 18px 24px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }
    .sgm-form-top h5 { margin: 0; font-size: 16px; font-weight: 800; color: #ffffff; letter-spacing: 0.2px; }
    .sgm-form-top .sub { font-size: 12px; color: rgba(255,255,255,0.88); margin-top: 3px; }
    .sgm-form-top .sub code { background: rgba(15,23,42,0.28); color: #dcfce7; padding: 1px 6px; border-radius: 4px; }
    .sgm-btn-topback {
        background: rgba(255,255,255,0.16) !important; color: #ffffff !important;
        border: 1px solid rgba(255,255,255,0.28) !important; border-radius: 8px;
        padding: 7px 13px; font-size: 12.5px; font-weight: 700; text-decoration: none !important;
        display: inline-flex; align-items: center; gap: 6px;
    }
    .sgm-btn-topback:hover { background: rgba(255,255,255,0.26) !important; color: #ffffff !important; }

    .sgm-sec { padding: 22px 24px; border-bottom: 1px solid #f1f5f9; }
    .sgm-sec:last-of-type { border-bottom: 0; }
    .sgm-sec-head { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
    .sgm-sec-num {
        width: 28px; height: 28px; border-radius: 8px;
        background: #dcfce7; color: #15803d; font-weight: 800; font-size: 13px;
        display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .sgm-sec-title { font-size: 14.5px; font-weight: 800; color: #0f172a; margin: 0; }
    .sgm-sec-desc { font-size: 12px; color: #64748b; margin: 0; }

    .sgm-lbl { font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 5px; display: block; }
    .sgm-ctrl {
        border-radius: 8px !important; border: 1px solid #cbd5e1 !important;
        font-size: 13.5px !important; color: #0f172a !important; background: #ffffff !important;
    }
    .sgm-ctrl:focus { border-color: #16a34a !important; box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.14) !important; }

    .sgm-items-tbl { width: 100%; border-collapse: separate; border-spacing: 0; border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; }
    .sgm-items-tbl thead th {
        background: #15803d; color: #ffffff; font-size: 12px; font-weight: 700;
        padding: 10px 12px; border-bottom: 1px solid #166534;
    }
    .sgm-items-tbl tbody td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; background: #ffffff; }
    .sgm-items-tbl tfoot th {
        background: #f0fdf4; color: #14532d; padding: 11px 12px; font-size: 13px; font-weight: 800;
        border-top: 2px solid #bbf7d0;
    }
    .sgm-total-val { font-size: 17px; font-weight: 800; color: #15803d; font-variant-numeric: tabular-nums; }
    .sgm-btn-addrow {
        background: #16a34a !important; color: #ffffff !important; border: 0 !important;
        border-radius: 7px; padding: 5px 11px; font-size: 12px; font-weight: 700;
        display: inline-flex; align-items: center; gap: 5px;
    }
    .sgm-btn-addrow:hover { background: #15803d !important; }
    .sgm-btn-delrow {
        width: 30px; height: 30px; border-radius: 7px;
        background: #fef2f2; color: #dc2626; border: 1px solid #fecaca;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .sgm-btn-delrow:hover { background: #dc2626; color: #ffffff; border-color: #dc2626; }

    .sgm-terbilang-box {
        background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; margin-top: 12px;
    }
    .sgm-upload-zone {
        border: 2px dashed #cbd5e1; border-radius: 10px; background: #f8fafc;
        padding: 14px 16px; transition: border-color .15s ease, background .15s ease;
        cursor: pointer; position: relative;
    }
    .sgm-upload-zone:hover { border-color: #16a34a; background: #f0fdf4; }
    .sgm-upload-zone input[type="file"] {
        position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
    }
    .sgm-flow-box {
        background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 18px;
    }
    .sgm-flow-step {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; height: 100%;
    }
    .sgm-form-foot {
        background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 16px 24px;
        display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
    }
    .sgm-btn-cancel {
        background: #ffffff !important; color: #334155 !important; border: 1px solid #cbd5e1 !important;
        border-radius: 9px; padding: 9px 18px; font-size: 13px; font-weight: 700; text-decoration: none !important;
    }
    .sgm-btn-cancel:hover { background: #f1f5f9 !important; color: #0f172a !important; }
    .sgm-btn-submit {
        background: #15803d !important; color: #ffffff !important; border: 1px solid #15803d !important;
        border-radius: 9px; padding: 10px 22px; font-size: 13.5px; font-weight: 800;
        box-shadow: 0 4px 12px rgba(21, 128, 61, 0.25);
        display: inline-flex; align-items: center; gap: 8px;
    }
    .sgm-btn-submit:hover { background: #166534 !important; color: #ffffff !important; }
    .sgm-btn-submit:disabled { opacity: 0.7; cursor: not-allowed; }
    .sgm-reject-box {
        background: #fef2f2; border: 1px solid #fecaca; border-left: 5px solid #dc2626;
        border-radius: 10px; padding: 14px 18px; color: #7f1d1d; margin-bottom: 16px;
    }
</style>

<div class="container-fluid px-0 sgm-form-shell">
    <?php if ($isRejected && !empty($spp->alasan_penolakan)): ?>
        <div class="sgm-reject-box">
            <div class="font-weight-bold mb-1" style="font-size:14.5px; color:#991b1b;">
                <i class="fas fa-exclamation-triangle mr-2"></i>Pengajuan Ditolak / Dikembalikan untuk Revisi
            </div>
            <div class="small mb-2" style="color:#b91c1c;">
                Ditolak oleh <strong><?= html_escape($spp->rejected_by_name ?: '-') ?></strong>
                (<?= $spp->rejected_stage === 'direktur' ? 'Director' : 'Accounting & Finance' ?>)
                <?php if (!empty($spp->rejected_at)): ?> &bull; <?= date('d/m/Y H:i', strtotime($spp->rejected_at)) ?> WIB<?php endif; ?>
            </div>
            <div style="font-size:13.5px;"><strong>Alasan Penolakan:</strong> <?= nl2br(html_escape($spp->alasan_penolakan)) ?></div>
            <div class="small mt-2" style="color:#64748b;">Perbaiki data di bawah ini lalu klik <strong>Simpan Revisi &amp; Ajukan Ulang</strong>.</div>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $formAction ?>" enctype="multipart/form-data" id="form-spp-sgm">
        <input type="hidden" name="csrf_token" value="<?= $this->security->get_csrf_hash() ?>">

        <div class="sgm-form-card">
            <div class="sgm-form-top">
                <div>
                    <h5><i class="fas fa-building mr-2"></i>SURAT PERMINTAAN PEMBAYARAN — PT. SUMPAH GAJAH MADA</h5>
                    <div class="sub">
                        <?= $isEdit ? 'No. SPP: <strong>' . html_escape($spp->no_spp) . '</strong>' : 'Nomor SPP (format <code>NNN/SPP/SGM/BULAN/TAHUN</code>) akan dibuat otomatis saat dikirim.' ?>
                    </div>
                </div>
                <?php if ($isEdit): ?>
                    <a href="<?= base_url('spp_sgm/detail/' . (int) $spp->id) ?>" class="sgm-btn-topback">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                <?php elseif (!empty($can_access_persetujuan)): ?>
                    <a href="<?= base_url('spp_sgm') ?>" class="sgm-btn-topback">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                <?php endif; ?>
            </div>

            <!-- Section 1: Rincian Pembayaran -->
            <div class="sgm-sec">
                <div class="sgm-sec-head">
                    <span class="sgm-sec-num">1</span>
                    <div>
                        <h6 class="sgm-sec-title">Rincian Pembayaran</h6>
                        <p class="sgm-sec-desc">Isi tanggal efektif pembayaran, keterangan tagihan, dan nominal yang dibayarkan.</p>
                    </div>
                </div>

                <div class="form-row mb-2">
                    <div class="form-group col-md-4">
                        <label class="sgm-lbl" for="tanggal_pembayaran">Tanggal Efektif Pembayaran <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_pembayaran" id="tanggal_pembayaran" class="form-control sgm-ctrl" value="<?= html_escape($tglBayarVal) ?>" required>
                        <small class="form-text" style="color:#64748b;">Tercetak sebagai <em>*Tgl. Efektif Pembayaran</em> pada dokumen SPP.</small>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="sgm-items-tbl" id="tbl-items-spp">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:46px;">No</th>
                                <th>Keterangan Pembayaran <span style="color:#fde047;">*</span></th>
                                <th class="text-right" style="width:230px;">Nominal (Rp) <span style="color:#fde047;">*</span></th>
                                <th class="text-center" style="width:60px;">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="spp-items-body">
                            <?php foreach ($rowsItems as $idx => $it): ?>
                                <tr class="spp-item-row">
                                    <td class="text-center item-no" style="font-weight:700; color:#64748b;"><?= $idx + 1 ?></td>
                                    <td>
                                        <textarea name="item_keterangan[]" class="form-control sgm-ctrl" rows="2" placeholder="Contoh: Pembayaran Tagihan MYREPUBLIC PT. SGM Bulan November 2026&#10;Pemasangan Paket Internet Baru" required><?= html_escape($it['keterangan']) ?></textarea>
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text font-weight-bold" style="background:#f1f5f9; border-color:#cbd5e1; color:#334155;">Rp</span>
                                            </div>
                                            <?php
                                            $nomVal = '';
                                            if ($it['nominal'] !== '' && $it['nominal'] !== null) {
                                                $nf = (float) $it['nominal'];
                                                $nomVal = (abs($nf - round($nf)) > 0.001) ? number_format($nf, 2, ',', '.') : number_format($nf, 0, ',', '.');
                                            }
                                            ?>
                                            <input type="text" name="item_nominal[]" class="form-control sgm-ctrl text-right font-weight-bold input-nominal" style="font-variant-numeric:tabular-nums;" value="<?= $nomVal ?>" placeholder="0" inputmode="numeric" required>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="sgm-btn-delrow btn-remove-row" title="Hapus baris"><i class="fas fa-trash-alt"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="align-middle">
                                    <button type="button" class="sgm-btn-addrow" id="btn-add-row"><i class="fas fa-plus"></i> Tambah Baris Rincian</button>
                                    <span class="float-right" style="line-height:28px;">TOTAL NOMINAL</span>
                                </th>
                                <th class="text-right align-middle"><span class="sgm-total-val" id="display-total-nominal">Rp0</span></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="sgm-terbilang-box">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="sgm-lbl mb-0" for="terbilang">Terbilang Nominal <span class="text-danger">*</span></label>
                        <button type="button" id="btn-reset-terbilang" class="btn btn-link btn-sm p-0 d-none" style="font-size:11.5px; color:#15803d; font-weight:700;">
                            <i class="fas fa-sync-alt mr-1"></i>Hitung Otomatis
                        </button>
                    </div>
                    <input type="text" name="terbilang" id="terbilang" class="form-control sgm-ctrl" value="<?= html_escape($terbilangVal) ?>" placeholder="Otomatis terisi saat nominal diketik (contoh: Dua ratus lima ribu tiga ratus lima puluh rupiah)" required>
                </div>
            </div>

            <!-- Section 2: Rekening Tujuan -->
            <div class="sgm-sec">
                <div class="sgm-sec-head">
                    <span class="sgm-sec-num">2</span>
                    <div>
                        <h6 class="sgm-sec-title">Rekening / Virtual Account Pembayaran</h6>
                        <p class="sgm-sec-desc">Pastikan data bank dan nomor rekening tujuan sudah sesuai invoice/tagihan.</p>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4 mb-md-0">
                        <label class="sgm-lbl" for="nama_bank">Nama Bank Tujuan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_bank" id="nama_bank" list="bank-list-sgm" class="form-control sgm-ctrl" value="<?= html_escape($bankVal) ?>" placeholder="Contoh: Mandiri / BCA / BRI" required>
                        <datalist id="bank-list-sgm">
                            <option value="Mandiri">
                            <option value="BCA">
                            <option value="BRI">
                            <option value="BNI">
                            <option value="BSI">
                            <option value="CIMB Niaga">
                            <option value="Permata">
                            <option value="Danamon">
                        </datalist>
                    </div>
                    <div class="form-group col-md-4 mb-md-0">
                        <label class="sgm-lbl" for="no_rekening">Nomor Rekening / Virtual Account <span class="text-danger">*</span></label>
                        <input type="text" name="no_rekening" id="no_rekening" class="form-control sgm-ctrl" style="font-variant-numeric:tabular-nums;" value="<?= html_escape($norekVal) ?>" placeholder="Contoh: 6675129" required>
                    </div>
                    <div class="form-group col-md-4 mb-0">
                        <label class="sgm-lbl" for="atas_nama">Nama Pemilik Rekening (Atas Nama) <span class="text-danger">*</span></label>
                        <input type="text" name="atas_nama" id="atas_nama" class="form-control sgm-ctrl" value="<?= html_escape($atasNamaVal) ?>" placeholder="Contoh: Myrepublic Retail" required>
                    </div>
                </div>
            </div>

            <!-- Section 3: Lokasi, Tanggal Pengajuan & Lampiran -->
            <div class="sgm-sec">
                <div class="sgm-sec-head">
                    <span class="sgm-sec-num">3</span>
                    <div>
                        <h6 class="sgm-sec-title">Lokasi, Tanggal Pengajuan &amp; Lampiran</h6>
                        <p class="sgm-sec-desc">Lampirkan tagihan/invoice dalam bentuk file atau link Google Drive.</p>
                    </div>
                </div>

                <div class="form-row mb-3">
                    <div class="form-group col-md-4 mb-md-0">
                        <label class="sgm-lbl" for="lokasi_pengajuan">Lokasi Pengajuan <span class="text-danger">*</span></label>
                        <input type="text" name="lokasi_pengajuan" id="lokasi_pengajuan" class="form-control sgm-ctrl" value="<?= html_escape($lokasiVal) ?>" placeholder="Contoh: Yogyakarta" required>
                    </div>
                    <div class="form-group col-md-4 mb-0">
                        <label class="sgm-lbl" for="tanggal_pengajuan">Tanggal Pengajuan <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_pengajuan" id="tanggal_pengajuan" class="form-control sgm-ctrl" value="<?= html_escape($tglAjuVal) ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6 mb-md-0">
                        <label class="sgm-lbl">Upload File Lampiran (Tagihan / Invoice / Bukti)</label>
                        <div class="sgm-upload-zone">
                            <input type="file" name="lampiran_file" id="lampiran_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                            <div class="d-flex align-items-center" style="gap:12px;">
                                <div style="width:38px; height:38px; border-radius:9px; background:#dcfce7; color:#15803d; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                    <i class="fas fa-cloud-upload-alt fa-lg"></i>
                                </div>
                                <div>
                                    <div class="font-weight-bold" id="upload-file-label" style="font-size:13px; color:#0f172a;">Klik untuk pilih file lampiran</div>
                                    <div class="small" id="upload-file-meta" style="color:#64748b;">PDF, JPG, PNG, DOC/DOCX, XLS/XLSX &bull; Maks. 5 MB</div>
                                </div>
                            </div>
                        </div>
                        <?php if ($isEdit && !empty($spp->lampiran_file)): ?>
                            <div class="mt-2 small" style="color:#334155;">
                                <i class="fas fa-paperclip text-success mr-1"></i>
                                Lampiran tersimpan:
                                <a href="<?= base_url('spp_sgm/download_lampiran/' . (int) $spp->id) ?>" target="_blank" class="font-weight-bold"><?= html_escape($spp->lampiran_nama ?: $spp->lampiran_file) ?></a>
                                <span style="color:#64748b;">(pilih file baru jika ingin mengganti)</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group col-md-6 mb-0">
                        <label class="sgm-lbl" for="lampiran_link">Link Lampiran (Google Drive / URL Opsional)</label>
                        <input type="url" name="lampiran_link" id="lampiran_link" class="form-control sgm-ctrl" value="<?= html_escape($linkVal) ?>" placeholder="https://drive.google.com/file/d/...">
                        <small class="form-text" style="color:#64748b;">Dapat diisi sebagai alternatif atau pelengkap file lampiran yang diupload.</small>
                    </div>
                </div>
            </div>

            <!-- Section 4: Ringkasan Alur Persetujuan -->
            <div class="sgm-sec">
                <div class="sgm-flow-box">
                    <div class="small font-weight-bold mb-2" style="color:#475569; letter-spacing:0.4px;">ALUR PERSETUJUAN BERJENJANG SPP SGM</div>
                    <div class="row">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <div class="sgm-flow-step">
                                <div class="small font-weight-bold" style="color:#15803d;">Tahap 1 &middot; Diajukan Oleh</div>
                                <div class="font-weight-bold mt-1" style="color:#0f172a;"><?= html_escape($currentUser && !empty($currentUser->nama) ? $currentUser->nama : (sessNama() ?: 'Karyawan SGM')) ?></div>
                                <div class="small font-italic" style="color:#64748b;"><?= html_escape($currentUser && !empty($currentUser->jabatan) ? $currentUser->jabatan : 'Karyawan SGM') ?></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2 mb-md-0">
                            <div class="sgm-flow-step">
                                <div class="small font-weight-bold" style="color:#d97706;">Tahap 2 &middot; Diverifikasi Oleh</div>
                                <div class="font-weight-bold mt-1" style="color:#0f172a;">Meilina Safitri</div>
                                <div class="small font-italic" style="color:#64748b;">Accounting &amp; Finance</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="sgm-flow-step">
                                <div class="small font-weight-bold" style="color:#0284c7;">Tahap 3 &middot; Disetujui Oleh</div>
                                <div class="font-weight-bold mt-1" style="color:#0f172a;">Bob Ariyos</div>
                                <div class="small font-italic" style="color:#64748b;">Director &rarr; Notif WA Pengaju</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="sgm-form-foot">
                <?php if ($isEdit): ?>
                    <a href="<?= base_url('spp_sgm/detail/' . (int) $spp->id) ?>" class="sgm-btn-cancel">Batal</a>
                <?php elseif (!empty($can_access_persetujuan)): ?>
                    <a href="<?= base_url('spp_sgm') ?>" class="sgm-btn-cancel">Batal</a>
                <?php else: ?>
                    <span></span>
                <?php endif; ?>
                <button type="submit" class="btn sgm-btn-submit" id="btn-submit-spp">
                    <i class="fas fa-paper-plane"></i>
                    <span><?= $isRejected ? 'Simpan Revisi & Ajukan Ulang' : ($isEdit ? 'Simpan Perubahan' : 'Ajukan SPP SGM') ?></span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var terbilangManual = false;
    var $terbilang = $('#terbilang');
    var $btnResetTerbilang = $('#btn-reset-terbilang');

    function parseNominalJs(raw) {
        var s = String(raw || '').replace(/[^0-9,]/g, '');
        if (!s) return 0;
        var parts = s.split(',');
        var whole = parseInt(parts[0] || '0', 10) || 0;
        var dec = parts.length > 1 ? parseFloat('0.' + parts[1].slice(0, 2)) : 0;
        return whole + dec;
    }

    function formatIdr(val) {
        var num = Math.round(val * 100) / 100;
        var hasDec = Math.abs(num - Math.round(num)) > 0.001;
        return 'Rp' + num.toLocaleString('id-ID', {
            minimumFractionDigits: hasDec ? 2 : 0,
            maximumFractionDigits: hasDec ? 2 : 0
        });
    }

    function penyebutJs(n) {
        n = Math.floor(n);
        var kata = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if (n < 12) return kata[n];
        if (n < 20) return kata[n - 10] + ' belas';
        if (n < 100) return (penyebutJs(Math.floor(n / 10)) + ' puluh ' + penyebutJs(n % 10)).trim();
        if (n < 200) return ('seratus ' + penyebutJs(n - 100)).trim();
        if (n < 1000) return (penyebutJs(Math.floor(n / 100)) + ' ratus ' + penyebutJs(n % 100)).trim();
        if (n < 2000) return ('seribu ' + penyebutJs(n - 1000)).trim();
        if (n < 1000000) return (penyebutJs(Math.floor(n / 1000)) + ' ribu ' + penyebutJs(n % 1000)).trim();
        if (n < 1000000000) return (penyebutJs(Math.floor(n / 1000000)) + ' juta ' + penyebutJs(n % 1000000)).trim();
        if (n < 1000000000000) return (penyebutJs(Math.floor(n / 1000000000)) + ' miliar ' + penyebutJs(n % 1000000000)).trim();
        return (penyebutJs(Math.floor(n / 1000000000000)) + ' triliun ' + penyebutJs(n % 1000000000000)).trim();
    }

    function terbilangJs(val) {
        var whole = Math.floor(Math.abs(val));
        var cents = Math.round((Math.abs(val) - whole) * 100);
        if (cents === 100) { whole += 1; cents = 0; }
        var w = whole === 0 ? 'nol' : penyebutJs(whole).replace(/\s+/g, ' ').trim();
        var out = w.charAt(0).toUpperCase() + w.slice(1) + ' rupiah';
        if (cents > 0) {
            out += ' ' + penyebutJs(cents).replace(/\s+/g, ' ').trim() + ' sen';
        }
        return out;
    }

    function renumberRows() {
        $('#spp-items-body .spp-item-row').each(function(i) {
            $(this).find('.item-no').text(i + 1);
        });
    }

    function recalcTotal(forceTerbilang) {
        var total = 0;
        $('#spp-items-body .input-nominal').each(function() {
            total += parseNominalJs($(this).val());
        });
        $('#display-total-nominal').text(formatIdr(total));
        if ((forceTerbilang || !terbilangManual) && total > 0) {
            $terbilang.val(terbilangJs(total));
        } else if (total === 0 && !terbilangManual) {
            $terbilang.val('');
        }
        return total;
    }

    $terbilang.on('input', function() {
        terbilangManual = $.trim($(this).val()) !== '';
        $btnResetTerbilang.toggleClass('d-none', !terbilangManual);
    });

    $btnResetTerbilang.on('click', function() {
        terbilangManual = false;
        $btnResetTerbilang.addClass('d-none');
        recalcTotal(true);
    });

    $(document).on('input', '.input-nominal', function() {
        var raw = $(this).val().replace(/[^0-9,]/g, '');
        var parts = raw.split(',');
        var whole = parts[0].replace(/^0+(?=\d)/, '');
        var formatted = whole ? whole.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
        if (parts.length > 1) {
            formatted += ',' + parts[1].slice(0, 2);
        }
        $(this).val(formatted);
        recalcTotal(false);
    });

    $('#btn-add-row').on('click', function() {
        var rowHtml = '<tr class="spp-item-row">'
            + '<td class="text-center item-no" style="font-weight:700; color:#64748b;"></td>'
            + '<td><textarea name="item_keterangan[]" class="form-control sgm-ctrl" rows="2" placeholder="Keterangan rincian pembayaran..." required></textarea></td>'
            + '<td><div class="input-group input-group-sm">'
            + '<div class="input-group-prepend"><span class="input-group-text font-weight-bold" style="background:#f1f5f9; border-color:#cbd5e1; color:#334155;">Rp</span></div>'
            + '<input type="text" name="item_nominal[]" class="form-control sgm-ctrl text-right font-weight-bold input-nominal" style="font-variant-numeric:tabular-nums;" placeholder="0" inputmode="numeric" required></div></td>'
            + '<td class="text-center"><button type="button" class="sgm-btn-delrow btn-remove-row" title="Hapus baris"><i class="fas fa-trash-alt"></i></button></td>'
            + '</tr>';
        $('#spp-items-body').append(rowHtml);
        renumberRows();
    });

    $(document).on('click', '.btn-remove-row', function() {
        if ($('#spp-items-body .spp-item-row').length <= 1) {
            Swal.fire({ icon: 'info', title: 'Minimal 1 Baris', text: 'SPP harus memiliki minimal 1 rincian pembayaran.' });
            return;
        }
        $(this).closest('tr').remove();
        renumberRows();
        recalcTotal(false);
    });

    $('#lampiran_file').on('change', function() {
        var file = this.files && this.files[0];
        if (!file) {
            $('#upload-file-label').text('Klik untuk pilih file lampiran');
            $('#upload-file-meta').text('PDF, JPG, PNG, DOC/DOCX, XLS/XLSX • Maks. 5 MB');
            return;
        }
        var sizeMb = file.size / (1024 * 1024);
        if (sizeMb > 5) {
            Swal.fire({ icon: 'warning', title: 'Ukuran File Terlalu Besar', text: 'Maksimal ukuran file lampiran adalah 5 MB.' });
            $(this).val('');
            $('#upload-file-label').text('Klik untuk pilih file lampiran');
            $('#upload-file-meta').text('PDF, JPG, PNG, DOC/DOCX, XLS/XLSX • Maks. 5 MB');
            return;
        }
        $('#upload-file-label').text(file.name);
        $('#upload-file-meta').text((sizeMb < 0.1 ? (file.size / 1024).toFixed(0) + ' KB' : sizeMb.toFixed(2) + ' MB') + ' • Siap diupload');
    });

    $('#form-spp-sgm').on('submit', function(e) {
        var total = recalcTotal(false);
        var hasInvalidRow = false;
        $('#spp-items-body .spp-item-row').each(function() {
            var ket = $.trim($(this).find('textarea').val());
            var nom = parseNominalJs($(this).find('.input-nominal').val());
            if ((ket !== '' && nom <= 0) || (ket === '' && nom > 0)) {
                hasInvalidRow = true;
            }
        });
        if (total <= 0 || hasInvalidRow) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Nominal Belum Valid',
                text: 'Pastikan setiap baris rincian memiliki keterangan dan nominal lebih dari Rp0.'
            });
            return false;
        }
        var $btn = $('#btn-submit-spp');
        if ($btn.prop('disabled')) {
            e.preventDefault();
            return false;
        }
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> <span>Menyimpan...</span>');
    });

    var initialTotal = 0;
    $('#spp-items-body .input-nominal').each(function() {
        initialTotal += parseNominalJs($(this).val());
    });
    var existingTerbilang = $.trim($terbilang.val());
    if (existingTerbilang !== '' && initialTotal > 0 && existingTerbilang !== terbilangJs(initialTotal)) {
        terbilangManual = true;
        $btnResetTerbilang.removeClass('d-none');
    }
    recalcTotal(existingTerbilang === '');
});
</script>
