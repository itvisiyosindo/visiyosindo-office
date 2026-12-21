<?php
$isEdit      = ($mode === 'edit' && !empty($spp));
$formAction  = $isEdit ? base_url('spp_sgm/update/' . (int) $spp->id) : base_url('spp_sgm/store');
$tglBayarVal = $isEdit ? $spp->tanggal_pembayaran : date('Y-m-d');
$tglAjuVal   = $isEdit ? $spp->tanggal_pengajuan : date('Y-m-d');
$lokasiVal   = $isEdit ? $spp->lokasi_pengajuan : 'Yogyakarta';
$bankVal     = $isEdit ? $spp->nama_bank : '';
$norekVal    = $isEdit ? $spp->no_rekening : '';
$atasNamaVal = $isEdit ? $spp->atas_nama : '';
$terbilangVal = $isEdit ? $spp->terbilang : '';
$linkVal     = $isEdit ? (string) ($spp->lampiran_link ?? '') : '';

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
    <h2><i class="fas fa-file-signature mr-2"></i><?= html_escape($page_title) ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><a href="<?= base_url('spp_sgm') ?>"><span>SPP Khusus SGM</span></a></li>
            <li><span><?= html_escape($page_title) ?></span></li>
        </ol>
    </div>
</header>

<div class="container-fluid px-0">
    <?php if ($isEdit && $spp->status === Md_spp_sgm::STATUS_DITOLAK && !empty($spp->alasan_penolakan)): ?>
        <div class="alert alert-danger shadow-sm mb-3" style="border-left:5px solid #dc2626; border-radius:8px;">
            <h5 class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-2"></i>Pengajuan Ditolak / Dikembalikan</h5>
            <div class="small mb-2">
                Ditolak oleh <strong><?= html_escape($spp->rejected_by_name ?: '-') ?></strong>
                (<?= $spp->rejected_stage === 'direktur' ? 'Director' : 'Accounting & Finance' ?>)
                <?php if (!empty($spp->rejected_at)): ?>
                    &bull; <?= date('d/m/Y H:i', strtotime($spp->rejected_at)) ?> WIB
                <?php endif; ?>
            </div>
            <div><strong>Alasan Penolakan:</strong> <?= nl2br(html_escape($spp->alasan_penolakan)) ?></div>
            <div class="small text-muted mt-2">Silakan perbaiki data sesuai catatan di atas, lalu klik <strong>Simpan &amp; Ajukan Ulang</strong>.</div>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $formAction ?>" enctype="multipart/form-data" id="form-spp-sgm">
        <input type="hidden" name="csrf_token" value="<?= $this->security->get_csrf_hash() ?>">

        <div class="card shadow-sm mb-3" style="border-radius:10px; border:1px solid #e2e8f0;">
            <div class="card-header bg-white d-flex justify-content-between align-items-center" style="border-bottom:2px solid #16a34a;">
                <div>
                    <h5 class="mb-0 font-weight-bold text-dark">
                        <i class="fas fa-building text-success mr-2"></i>SURAT PERMINTAAN PEMBAYARAN — PT. SUMPAH GAJAH MADA
                    </h5>
                    <small class="text-muted">
                        <?= $isEdit ? 'No. SPP: <strong>' . html_escape($spp->no_spp) . '</strong>' : 'Nomor SPP (format <code>NNN/SPP/SGM/BULAN/TAHUN</code>) akan dibuat otomatis saat disimpan.' ?>
                    </small>
                </div>
                <a href="<?= base_url('spp_sgm') ?>" class="btn btn-sm btn-light border"><i class="fas fa-arrow-left mr-1"></i> Kembali</a>
            </div>

            <div class="card-body">
                <!-- 1. Rincian Pembayaran -->
                <h6 class="font-weight-bold text-success mb-3"><i class="fas fa-list-ul mr-1"></i> 1. Rincian Pembayaran</h6>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Tanggal Efektif Pembayaran <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_pembayaran" id="tanggal_pembayaran" class="form-control" value="<?= html_escape($tglBayarVal) ?>" required>
                        <small class="form-text text-muted">Ditampilkan sebagai <em>*Tgl. Efektif Pembayaran</em> pada dokumen SPP.</small>
                    </div>
                </div>

                <div class="table-responsive mb-2">
                    <table class="table table-bordered table-sm" id="tbl-items-spp">
                        <thead>
                            <tr style="background:#2e9e44; color:#fff;">
                                <th class="text-center" style="width:45px;">No</th>
                                <th>Keterangan Pembayaran <span class="text-warning">*</span></th>
                                <th class="text-right" style="width:220px;">Nominal (Rp) <span class="text-warning">*</span></th>
                                <th class="text-center" style="width:55px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="spp-items-body">
                            <?php foreach ($rowsItems as $idx => $it): ?>
                                <tr class="spp-item-row">
                                    <td class="text-center align-middle item-no"><?= $idx + 1 ?></td>
                                    <td>
                                        <textarea name="item_keterangan[]" class="form-control form-control-sm" rows="2" placeholder="Contoh: Pembayaran Tagihan MYREPUBLIC PT. SGM Bulan November 2026" required><?= html_escape($it['keterangan']) ?></textarea>
                                    </td>
                                    <td class="align-middle">
                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <?php
                                            $nomVal = '';
                                            if ($it['nominal'] !== '' && $it['nominal'] !== null) {
                                                $nf = (float) $it['nominal'];
                                                $nomVal = (abs($nf - round($nf)) > 0.001) ? number_format($nf, 2, ',', '.') : number_format($nf, 0, ',', '.');
                                            }
                                            ?>
                                            <input type="text" name="item_nominal[]" class="form-control text-right font-weight-bold input-nominal" value="<?= $nomVal ?>" placeholder="0" inputmode="numeric" required>
                                        </div>
                                    </td>
                                    <td class="text-center align-middle">
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-remove-row" title="Hapus baris"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background:#dcfce7;">
                                <th colspan="2" class="text-right align-middle">TOTAL NOMINAL YANG DIBAYARKAN</th>
                                <th class="text-right align-middle" style="font-size:15px; color:#15803d;" id="display-total-nominal">Rp0</th>
                                <th class="text-center">
                                    <button type="button" class="btn btn-xs btn-success" id="btn-add-row" title="Tambah baris rincian"><i class="fas fa-plus"></i></button>
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">Terbilang Nominal <span class="text-danger">*</span></label>
                    <input type="text" name="terbilang" id="terbilang" class="form-control" value="<?= html_escape($terbilangVal) ?>" placeholder="Otomatis terisi dari total nominal (dapat disesuaikan)" required>
                    <small class="form-text text-muted">Otomatis terhitung saat nominal diisi. Contoh: <em>Dua ratus lima ribu tiga ratus lima puluh rupiah</em>.</small>
                </div>

                <hr>

                <!-- 2. Rekening / Virtual Account Pembayaran -->
                <h6 class="font-weight-bold text-success mb-3"><i class="fas fa-university mr-1"></i> 2. Rekening / Virtual Account Pembayaran</h6>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Nama Bank Tujuan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_bank" list="bank-list-sgm" class="form-control" value="<?= html_escape($bankVal) ?>" placeholder="Contoh: Mandiri / BCA / BRI" required>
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
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Nomor Rekening / Virtual Account <span class="text-danger">*</span></label>
                        <input type="text" name="no_rekening" class="form-control" value="<?= html_escape($norekVal) ?>" placeholder="Contoh: 6675129" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Nama Pemilik Rekening (Atas Nama) <span class="text-danger">*</span></label>
                        <input type="text" name="atas_nama" class="form-control" value="<?= html_escape($atasNamaVal) ?>" placeholder="Contoh: Myrepublic Retail" required>
                    </div>
                </div>

                <hr>

                <!-- 3. Lokasi, Tanggal Pengajuan & Lampiran -->
                <h6 class="font-weight-bold text-success mb-3"><i class="fas fa-map-marker-alt mr-1"></i> 3. Lokasi, Tanggal Pengajuan &amp; Lampiran</h6>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Lokasi Pengajuan <span class="text-danger">*</span></label>
                        <input type="text" name="lokasi_pengajuan" class="form-control" value="<?= html_escape($lokasiVal) ?>" placeholder="Contoh: Yogyakarta" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="font-weight-bold">Tanggal Pengajuan <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_pengajuan" class="form-control" value="<?= html_escape($tglAjuVal) ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">Upload File Lampiran (Tagihan / Invoice / Bukti Pendukung)</label>
                        <input type="file" name="lampiran_file" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                        <small class="form-text text-muted">Format: PDF, JPG, PNG, DOC/DOCX, XLS/XLSX (maks. 5 MB).</small>
                        <?php if ($isEdit && !empty($spp->lampiran_file)): ?>
                            <div class="mt-1 small">
                                <span class="badge badge-info">Lampiran saat ini:</span>
                                <a href="<?= base_url('spp_sgm/download_lampiran/' . (int) $spp->id) ?>" target="_blank"><?= html_escape($spp->lampiran_nama ?: $spp->lampiran_file) ?></a>
                                <span class="text-muted">(Upload file baru jika ingin mengganti)</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold">Link Lampiran (Google Drive / URL Opsional)</label>
                        <input type="url" name="lampiran_link" class="form-control" value="<?= html_escape($linkVal) ?>" placeholder="https://drive.google.com/file/d/...">
                        <small class="form-text text-muted">Bisa diisi link folder/dokumen Google Drive sebagai pengganti atau pelengkap upload file.</small>
                    </div>
                </div>

                <!-- Ringkasan Alur TTD -->
                <div class="bg-light rounded p-3 mt-2 border">
                    <div class="small font-weight-bold text-muted mb-2">ALUR PERSETUJUAN SPP KHUSUS SGM</div>
                    <div class="row text-center">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <div class="small text-muted">1. Diajukan Oleh</div>
                            <div class="font-weight-bold text-dark"><?= html_escape($currentUser && !empty($currentUser->nama) ? $currentUser->nama : (sessNama() ?: 'Karyawan SGM')) ?></div>
                            <div class="small text-muted font-italic"><?= html_escape($currentUser && !empty($currentUser->jabatan) ? $currentUser->jabatan : 'Karyawan SGM') ?></div>
                        </div>
                        <div class="col-md-4 mb-2 mb-md-0">
                            <div class="small text-muted">2. Diverifikasi Oleh</div>
                            <div class="font-weight-bold text-dark">Meilina Safitri</div>
                            <div class="small text-muted font-italic">Accounting &amp; Finance</div>
                        </div>
                        <div class="col-md-4">
                            <div class="small text-muted">3. Disetujui Oleh</div>
                            <div class="font-weight-bold text-dark">Bob Ariyos</div>
                            <div class="small text-muted font-italic">Director</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-white d-flex justify-content-between">
                <a href="<?= $isEdit ? base_url('spp_sgm/detail/' . (int) $spp->id) : base_url('spp_sgm') ?>" class="btn btn-secondary btn-sm">Batal</a>
                <button type="submit" class="btn btn-success font-weight-bold" style="background:#16a34a; border-color:#16a34a;">
                    <i class="fas fa-paper-plane mr-1"></i>
                    <?= $isEdit && $spp->status === Md_spp_sgm::STATUS_DITOLAK ? 'Simpan Revisi &amp; Ajukan Ulang' : ($isEdit ? 'Simpan Perubahan' : 'Ajukan SPP SGM') ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var terbilangManual = false;
    var $terbilang = $('#terbilang');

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
    }

    $terbilang.on('input', function() {
        terbilangManual = $.trim($(this).val()) !== '';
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
            + '<td class="text-center align-middle item-no"></td>'
            + '<td><textarea name="item_keterangan[]" class="form-control form-control-sm" rows="2" placeholder="Keterangan rincian pembayaran..." required></textarea></td>'
            + '<td class="align-middle"><div class="input-group input-group-sm"><div class="input-group-prepend"><span class="input-group-text">Rp</span></div>'
            + '<input type="text" name="item_nominal[]" class="form-control text-right font-weight-bold input-nominal" placeholder="0" inputmode="numeric" required></div></td>'
            + '<td class="text-center align-middle"><button type="button" class="btn btn-xs btn-outline-danger btn-remove-row" title="Hapus baris"><i class="fas fa-trash"></i></button></td>'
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

    recalcTotal(!$terbilang.val());
});
</script>
