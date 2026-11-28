<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-sliders-h"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<?php
$renderCoaSelect = function ($fieldName, $selectedVal) use ($coa_options) {
    $html = '<select name="' . htmlspecialchars($fieldName) . '" class="form-control form-control-sm acc-select2">';
    $html .= '<option value="">-- Pilih Akun Perkiraan --</option>';
    foreach ($coa_options as $c) {
        $sel   = ((int) $selectedVal === (int) $c->id) ? 'selected' : '';
        $html .= '<option value="' . (int) $c->id . '" ' . $sel . '>' . htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) . '</option>';
    }
    $html .= '</select>';
    return $html;
};
?>

<div class="acc-page-wrap">
    <form id="formPreferensi">
        <!-- Accurate-Style Top Action Bar -->
        <div class="acc-topbar">
            <div class="acc-topbar-title-group">
                <div class="acc-topbar-icon"><i class="fas fa-sliders-h"></i></div>
                <div>
                    <h3 class="acc-topbar-title">Preferensi Perusahaan & Pengaturan Sistem</h3>
                    <div class="acc-topbar-sub">Perusahaan &raquo; Preferensi &bull; Identitas Coretax, Metode HPP (Average/FIFO), Akun Default & Penomoran</div>
                </div>
            </div>
            <div class="acc-topbar-actions">
                <a href="<?= base_url('acc_coa') ?>" class="btn-acc-outline">
                    <i class="fas fa-sitemap"></i> Kelola COA
                </a>
                <button type="submit" class="btn-acc-primary" id="btnSavePreferensi">
                    <i class="fas fa-save"></i> Simpan Semua Preferensi
                </button>
            </div>
        </div>

        <div class="acc-card">
            <!-- Accurate Folder Tabs -->
            <div class="acc-tabs" id="prefTabs">
                <button type="button" class="acc-tab-btn active" data-tab="tab-perusahaan">
                    <i class="fas fa-building"></i> Perusahaan & Pajak Coretax
                </button>
                <button type="button" class="acc-tab-btn" data-tab="tab-hpp">
                    <i class="fas fa-boxes"></i> Persediaan & Metode HPP
                </button>
                <button type="button" class="acc-tab-btn" data-tab="tab-akun-default">
                    <i class="fas fa-book"></i> Akun Perkiraan Default
                </button>
                <button type="button" class="acc-tab-btn" data-tab="tab-penomoran">
                    <i class="fas fa-hashtag"></i> Penomoran Otomatis
                </button>
            </div>

            <div class="acc-card-body">
                <!-- TAB 1: Perusahaan & Pajak Coretax -->
                <div class="acc-tab-pane active" id="tab-perusahaan">
                    <h6 class="acc-section-title"><i class="fas fa-id-card"></i> Identitas Wajib Pajak & Coretax DJP</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="acc-form-label">Nama Perusahaan Resmi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_perusahaan" value="<?= htmlspecialchars($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medika') ?>" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">NPWP 16 Digit (TIN Coretax)</label>
                            <input type="text" class="form-control" name="npwp_16" value="<?= htmlspecialchars($pengaturan->npwp_16 ?? '') ?>" placeholder="0000000000000000">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">NITKU 22 Digit (IDTKU)</label>
                            <input type="text" class="form-control" name="nitku_22" value="<?= htmlspecialchars($pengaturan->nitku_22 ?? '') ?>" placeholder="NPWP16 + 000000">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="acc-form-label">Alamat Faktur Pajak</label>
                            <textarea class="form-control" name="alamat_pajak" rows="2" placeholder="Alamat sesuai PKP / NPWP"><?= htmlspecialchars($pengaturan->alamat_pajak ?? '') ?></textarea>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Email Pengiriman Faktur / Pajak</label>
                            <input type="email" class="form-control" name="email_pajak" value="<?= htmlspecialchars($pengaturan->email_pajak ?? '') ?>" placeholder="tax@visiyosindo.id">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Tanggal Cut-Off Mulai Sistem</label>
                            <input type="date" class="form-control" name="tgl_mulai_cut_off" value="<?= htmlspecialchars($pengaturan->tgl_mulai_cut_off ?? '2027-01-01') ?>">
                        </div>
                    </div>

                    <h6 class="acc-section-title mt-3"><i class="fas fa-percent"></i> Pengaturan PPN & DPP Nilai Lain (PMK 131/2024)</h6>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Tarif PPN Standar (%)</label>
                            <input type="number" step="0.01" class="form-control" name="tarif_ppn" value="<?= htmlspecialchars($pengaturan->tarif_ppn ?? '12.00') ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Mata Uang Dasar Pembukuan</label>
                            <select class="form-control" name="base_currency">
                                <?php foreach ($currencies as $cu): ?>
                                    <option value="<?= htmlspecialchars($cu->kode) ?>" <?= ($pengaturan->base_currency ?? 'IDR') === $cu->kode ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cu->kode . ' - ' . $cu->nama) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">DPP Nilai Lain (Barang Non-Mewah)</label>
                            <select class="form-control" name="gunakan_dpp_nilai_lain">
                                <option value="1" <?= (int) ($pengaturan->gunakan_dpp_nilai_lain ?? 1) === 1 ? 'selected' : '' ?>>Aktif (11/12 x Harga Jual, PPN 12%)</option>
                                <option value="0" <?= (int) ($pengaturan->gunakan_dpp_nilai_lain ?? 1) === 0 ? 'selected' : '' ?>>Nonaktif (Langsung Tarif x Harga Jual)</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="acc-form-label">Rasio DPP Nilai Lain (Pembilang / Penyebut)</label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="pembilang_dpp_nilai_lain" value="<?= (int) ($pengaturan->pembilang_dpp_nilai_lain ?? 11) ?>">
                                <div class="input-group-prepend input-group-append"><span class="input-group-text">/</span></div>
                                <input type="number" class="form-control" name="penyebut_dpp_nilai_lain" value="<?= (int) ($pengaturan->penyebut_dpp_nilai_lain ?? 12) ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: Persediaan & Metode HPP -->
                <div class="acc-tab-pane" id="tab-hpp">
                    <h6 class="acc-section-title"><i class="fas fa-cubes"></i> Pilih Metode Valuasi Persediaan & HPP (Mengikuti Setting Accurate)</h6>
                    <p class="text-muted mb-3" style="font-size:12.5px;">
                        Engine Persediaan OFFICE SYSTEM VYM mendukung penuh metode <strong>Average</strong> maupun <strong>FIFO</strong> (termasuk alokasi Landed Cost / Bea Masuk Impor). Pilih metode yang sama dengan database Accurate PT VYM sebelum input Saldo Awal 31 Des 2026:
                    </p>
                    <?php $curMethod = strtoupper($pengaturan->metode_hpp ?? 'AVERAGE'); ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="acc-method-card d-block <?= $curMethod === 'AVERAGE' ? 'selected' : '' ?>" data-method="AVERAGE">
                                <div class="d-flex align-items-start gap-2">
                                    <input type="radio" name="metode_hpp" value="AVERAGE" <?= $curMethod === 'AVERAGE' ? 'checked' : '' ?> class="mt-1 mr-2">
                                    <div>
                                        <div class="font-weight-bold text-dark" style="font-size:14px;">
                                            Rata-Rata Bergerak (Moving Average)
                                            <span class="acc-badge acc-badge-crimson ml-1">Default Accurate</span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size:12.5px;line-height:1.5;">
                                            Setiap penerimaan barang baru (+ biaya impor) menghitung ulang harga pokok rata-rata per unit secara otomatis. Stabil untuk fluktuasi kurs impor dan umum dipakai di Accurate.
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="acc-method-card d-block <?= $curMethod === 'FIFO' ? 'selected' : '' ?>" data-method="FIFO">
                                <div class="d-flex align-items-start gap-2">
                                    <input type="radio" name="metode_hpp" value="FIFO" <?= $curMethod === 'FIFO' ? 'checked' : '' ?> class="mt-1 mr-2">
                                    <div>
                                        <div class="font-weight-bold text-dark" style="font-size:14px;">
                                            FIFO (First-In First-Out per Layer/Batch)
                                        </div>
                                        <div class="text-muted mt-1" style="font-size:12.5px;line-height:1.5;">
                                            Barang yang masuk lebih dulu (layer penerimaan / batch tertua) menjadi harga pokok pertama saat keluar gudang. Cocok bila ingin melacak HPP persis per batch impor.
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: Akun Perkiraan Default -->
                <div class="acc-tab-pane" id="tab-akun-default">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="acc-section-title"><i class="fas fa-shopping-cart"></i> Penjualan, Piutang & Persediaan</h6>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Piutang Usaha</label>
                                <?= $renderCoaSelect('coa_piutang_usaha', $pengaturan->coa_piutang_usaha ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Penjualan / Pendapatan Utama</label>
                                <?= $renderCoaSelect('coa_penjualan', $pengaturan->coa_penjualan ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Pendapatan Ongkos Kirim</label>
                                <?= $renderCoaSelect('coa_pendapatan_ongkir', $pengaturan->coa_pendapatan_ongkir ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Diskon Penjualan</label>
                                <?= $renderCoaSelect('coa_diskon_penjualan', $pengaturan->coa_diskon_penjualan ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Retur Penjualan</label>
                                <?= $renderCoaSelect('coa_retur_penjualan', $pengaturan->coa_retur_penjualan ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Persediaan Barang Dagang</label>
                                <?= $renderCoaSelect('coa_persediaan', $pengaturan->coa_persediaan ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Barang Terkirim Belum Ditagih</label>
                                <?= $renderCoaSelect('coa_barang_terkirim', $pengaturan->coa_barang_terkirim ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Harga Pokok Penjualan (HPP)</label>
                                <?= $renderCoaSelect('coa_hpp', $pengaturan->coa_hpp ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Selisih Penyesuaian Stok / Opname</label>
                                <?= $renderCoaSelect('coa_selisih_stok', $pengaturan->coa_selisih_stok ?? null) ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h6 class="acc-section-title"><i class="fas fa-file-invoice-dollar"></i> Pembelian, Pajak, Kurs & Ekuitas</h6>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Hutang Usaha</label>
                                <?= $renderCoaSelect('coa_hutang_usaha', $pengaturan->coa_hutang_usaha ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Hutang Barang Belum Ditagih (GRN)</label>
                                <?= $renderCoaSelect('coa_hutang_belum_ditagih', $pengaturan->coa_hutang_belum_ditagih ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun PPN Keluaran</label>
                                <?= $renderCoaSelect('coa_ppn_keluaran', $pengaturan->coa_ppn_keluaran ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun PPN Dipungut Pemungut (02/03)</label>
                                <?= $renderCoaSelect('coa_ppn_dipungut_pemungut', $pengaturan->coa_ppn_dipungut_pemungut ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun PPN Masukan Lokal</label>
                                <?= $renderCoaSelect('coa_ppn_masukan', $pengaturan->coa_ppn_masukan ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun PPN Masukan Impor (PIB)</label>
                                <?= $renderCoaSelect('coa_ppn_masukan_impor', $pengaturan->coa_ppn_masukan_impor ?? null) ?>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Uang Muka PPh 22 & PPh 23</label>
                                <div class="row">
                                    <div class="col-6"><?= $renderCoaSelect('coa_um_pph22', $pengaturan->coa_um_pph22 ?? null) ?></div>
                                    <div class="col-6"><?= $renderCoaSelect('coa_um_pph23', $pengaturan->coa_um_pph23 ?? null) ?></div>
                                </div>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Akun Hutang PPh 21 / PPh 23 / PPh 4(2)</label>
                                <div class="row">
                                    <div class="col-4"><?= $renderCoaSelect('coa_hutang_pph21', $pengaturan->coa_hutang_pph21 ?? null) ?></div>
                                    <div class="col-4"><?= $renderCoaSelect('coa_hutang_pph23', $pengaturan->coa_hutang_pph23 ?? null) ?></div>
                                    <div class="col-4"><?= $renderCoaSelect('coa_hutang_pph42', $pengaturan->coa_hutang_pph42 ?? null) ?></div>
                                </div>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Laba / Rugi Selisih Kurs Terealisasi</label>
                                <div class="row">
                                    <div class="col-6"><?= $renderCoaSelect('coa_laba_kurs_real', $pengaturan->coa_laba_kurs_real ?? null) ?></div>
                                    <div class="col-6"><?= $renderCoaSelect('coa_rugi_kurs_real', $pengaturan->coa_rugi_kurs_real ?? null) ?></div>
                                </div>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Laba / Rugi Selisih Kurs Belum Terealisasi</label>
                                <div class="row">
                                    <div class="col-6"><?= $renderCoaSelect('coa_laba_kurs_unreal', $pengaturan->coa_laba_kurs_unreal ?? null) ?></div>
                                    <div class="col-6"><?= $renderCoaSelect('coa_rugi_kurs_unreal', $pengaturan->coa_rugi_kurs_unreal ?? null) ?></div>
                                </div>
                            </div>
                            <div class="form-group mb-2">
                                <label class="acc-form-label">Biaya Admin Bank & Saldo Awal / Laba Ditahan</label>
                                <div class="row">
                                    <div class="col-4"><?= $renderCoaSelect('coa_biaya_bank', $pengaturan->coa_biaya_bank ?? null) ?></div>
                                    <div class="col-4"><?= $renderCoaSelect('coa_saldo_awal_ekuitas', $pengaturan->coa_saldo_awal_ekuitas ?? null) ?></div>
                                    <div class="col-4"><?= $renderCoaSelect('coa_laba_ditahan', $pengaturan->coa_laba_ditahan ?? null) ?></div>
                                </div>
                                <input type="hidden" name="coa_ikhtisar_lr" value="<?= (int) ($pengaturan->coa_ikhtisar_lr ?? 0) ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 4: Penomoran Otomatis -->
                <div class="acc-tab-pane" id="tab-penomoran">
                    <h6 class="acc-section-title"><i class="fas fa-hashtag"></i> Format Penomoran Dokumen Otomatis (PREFIX/YYYY/MM/0001)</h6>
                    <div class="row">
                        <?php
                        $prefixes = [
                            ['prefix_jurnal', 'Jurnal Umum (JV)', $pengaturan->prefix_jurnal ?? 'JV'],
                            ['prefix_invoice', 'Faktur Penjualan (Invoice)', $pengaturan->prefix_invoice ?? 'INV/VYM'],
                            ['prefix_pembelian', 'Faktur Pembelian (AP Bill)', $pengaturan->prefix_pembelian ?? 'PB/VYM'],
                            ['prefix_kas_masuk', 'Penerimaan Kas/Bank', $pengaturan->prefix_kas_masuk ?? 'KM'],
                            ['prefix_kas_keluar', 'Pengeluaran Kas/Bank', $pengaturan->prefix_kas_keluar ?? 'KK'],
                            ['prefix_transfer', 'Transfer Antar Bank', $pengaturan->prefix_transfer ?? 'TB'],
                            ['prefix_retur_jual', 'Retur Penjualan', $pengaturan->prefix_retur_jual ?? 'RJ'],
                            ['prefix_retur_beli', 'Retur Pembelian', $pengaturan->prefix_retur_beli ?? 'RB'],
                            ['prefix_penyesuaian_stok', 'Penyesuaian Persediaan', $pengaturan->prefix_penyesuaian_stok ?? 'ADJ'],
                        ];
                        foreach ($prefixes as $pf): ?>
                            <div class="col-md-4 mb-3">
                                <label class="acc-form-label"><?= htmlspecialchars($pf[1]) ?></label>
                                <input type="text" class="form-control pref-prefix-input" name="<?= $pf[0] ?>" value="<?= htmlspecialchars($pf[2]) ?>">
                                <small class="text-muted">Contoh: <code class="prefix-preview"><?= htmlspecialchars($pf[2]) ?>/<?= date('Y/m') ?>/0001</code></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';

    if ($.fn.select2) {
        $('.acc-select2').select2({ width: '100%' });
    }

    // Folder tab switching
    $('#prefTabs .acc-tab-btn').on('click', function() {
        var target = $(this).data('tab');
        $('#prefTabs .acc-tab-btn').removeClass('active');
        $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active');
        $('#' + target).addClass('active');
    });

    // Radio method card styling
    $('.acc-method-card').on('click', function() {
        $('.acc-method-card').removeClass('selected');
        $(this).addClass('selected');
        $(this).find('input[type=radio]').prop('checked', true);
    });

    // Live prefix preview
    $('.pref-prefix-input').on('input', function() {
        var val = $(this).val().trim() || 'DOC';
        $(this).closest('.col-md-4').find('.prefix-preview').text(val + '/<?= date('Y/m') ?>/0001');
    });

    // Save preferences
    $('#formPreferensi').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSavePreferensi');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
        $.post(baseUrl + 'acc_preferensi/ajax_save', $(this).serialize(), function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Semua Preferensi');
            if (res.status === 'success') {
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.msg, timer: 1600, showConfirmButton: false });
            } else {
                Swal.fire('Gagal', res.msg, 'error');
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Semua Preferensi');
            Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
        });
    });
});
</script>
