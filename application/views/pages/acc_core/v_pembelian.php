<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-file-invoice-dollar"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-shopping-cart"></i></div>
            <div>
                <h3 class="acc-topbar-title">Faktur Pembelian (AP Bill) &bull; Terintegrasi Office</h3>
                <div class="acc-topbar-sub">Pembelian &raquo; Faktur Pembelian &bull; Tarik dari Penerimaan Barang &amp; Tagihan Ekspedisi + PPN Masukan &amp; PPh 23/4(2)</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-outline" id="btnToggleBillMode"><i class="fas fa-plus"></i> Buat Faktur Pembelian Baru</button>
            <a href="<?= base_url('acc_landed_cost') ?>" class="btn-acc-navy"><i class="fas fa-ship"></i> Landed Cost Impor</a>
            <a href="<?= base_url('acc_hutang') ?>" class="btn-acc-success"><i class="fas fa-money-check-alt"></i> Bayar Hutang (AP)</a>
        </div>
    </div>

    <div class="acc-kpi-strip">
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Dokumen</div><div class="acc-kpi-mini-val" id="kpiPbCnt">0</div></div><i class="fas fa-file-alt text-muted"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Posted ke GL</div><div class="acc-kpi-mini-val text-success" id="kpiPbPosted">0</div></div><i class="fas fa-check-circle text-success"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Tagihan (IDR)</div><div class="acc-kpi-mini-val" style="font-size:14px;" id="kpiPbTot">Rp 0</div></div><i class="fas fa-coins text-primary"></i></div>
        <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Sisa Hutang (IDR)</div><div class="acc-kpi-mini-val text-danger" style="font-size:14px;" id="kpiPbSisa">Rp 0</div></div><i class="fas fa-exclamation-circle text-danger"></i></div>
    </div>

    <!-- LIST MODE -->
    <div class="acc-card" id="pbListWrap">
        <div class="acc-filter-bar">
            <div style="width:140px;"><input type="date" id="fltPbDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
            <div style="width:140px;"><input type="date" id="fltPbSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
            <div style="width:130px;">
                <select id="fltPbPost" class="form-control"><option value="">Semua Status</option><option value="DRAFT">DRAFT</option><option value="POSTED">POSTED</option><option value="VOID">VOID</option></select>
            </div>
            <div style="width:130px;">
                <select id="fltPbBayar" class="form-control"><option value="">Semua Bayar</option><option value="UNPAID">UNPAID</option><option value="PARTIAL">PARTIAL</option><option value="PAID">PAID</option></select>
            </div>
            <div style="flex:1;min-width:160px;"><input type="text" id="fltPbKw" class="form-control" placeholder="Cari No. Bill / Faktur / Pemasok..."></div>
            <button type="button" class="btn-acc-navy" id="btnPbFilter"><i class="fas fa-search"></i> Tampilkan</button>
        </div>
        <div class="acc-card-body p-0">
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead>
                        <tr><th>Tanggal</th><th>No. Bill</th><th>No. Faktur Supplier</th><th>Pemasok / Ekspedisi</th><th>Kurs</th><th class="text-right">Hutang Bersih</th><th class="text-right">Sisa Hutang</th><th class="text-center">Status</th><th class="text-center">Bayar</th><th class="text-center">Aksi</th></tr>
                    </thead>
                    <tbody id="tbodyPbList"><tr><td colspan="10" class="text-center py-4 text-muted">Memuat data faktur pembelian...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- FORM MODE (Accurate Online Style) -->
    <div class="acc-card d-none" id="pbFormWrap" style="overflow:visible;">
        <div class="aol-doc-bar">
            <div class="aol-doc-bar-left">
                <button type="button" class="aol-green-list-btn" id="btnBackToList" title="Daftar Faktur Pembelian"><i class="fas fa-bars"></i></button>
                <div class="aol-doc-tab" id="pbFormTitle"><i class="fas fa-file-invoice-dollar text-danger"></i> Data Baru</div>
            </div>
            <div class="d-flex flex-wrap align-items-center pb-1" style="gap:6px;">
                <button type="button" class="btn btn-xs btn-outline-success" data-toggle="modal" data-target="#modalPullPoSup"><i class="fas fa-file-signature mr-1"></i>Ambil PO</button>
                <button type="button" class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#modalPullGrn"><i class="fas fa-dolly-flatbed mr-1"></i>Ambil GRN</button>
                <button type="button" class="btn btn-xs btn-outline-info" data-toggle="modal" data-target="#modalPullEksp"><i class="fas fa-shipping-fast mr-1"></i>Ekspedisi</button>
                <a href="javascript:void(0);" class="btn btn-xs btn-success" id="btnProsesBayarAp" style="display:none;"><i class="fas fa-money-check-alt mr-1"></i>Proses &rarr; Pembayaran</a>
            </div>
        </div>
        <div class="aol-form-shell">
        <div class="aol-form-main">
            <form id="formPb">
                <input type="hidden" name="id" id="pb_id" value="0">
                <input type="hidden" name="id_penerimaan_barang" id="pb_id_grn" value="">
                <input type="hidden" name="id_tagihan_ekspedisi" id="pb_id_eksp" value="">
                <input type="hidden" name="id_po_supplier" id="pb_id_po_sup" value="">
                <input type="hidden" name="sumber_pemasok" id="pb_sumber_sup" value="PEMASOK_UTAMA">
                <input type="hidden" name="id_pemasok" id="pb_id_sup" value="0">
                <input type="hidden" name="nama_pemasok" id="pb_nama_sup" value="">

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="acc-form-label">Pemasok / Principal / Ekspedisi <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <select class="form-control" name="supplier_key" id="pb_supplier" required>
                                <option value="">-- Pilih Pemasok --</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= htmlspecialchars($s->key) ?>"
                                        data-sumber="<?= htmlspecialchars($s->sumber_pemasok) ?>"
                                        data-id="<?= (int) $s->id_pemasok ?>"
                                        data-nama="<?= htmlspecialchars($s->nama_pemasok) ?>"
                                        data-npwp="<?= htmlspecialchars((string) $s->npwp_16) ?>"
                                        data-nitku="<?= htmlspecialchars((string) $s->nitku_22) ?>"
                                        data-impor="<?= (int) $s->is_impor ?>"
                                        data-curr="<?= htmlspecialchars($s->default_currency) ?>"
                                        data-termin="<?= (int) $s->termin_hari ?>">
                                        <?= htmlspecialchars($s->label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary" id="btnEditSupTax" title="Edit NPWP/NITKU & Termin"><i class="fas fa-id-card"></i></button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 mb-3"><label class="acc-form-label">No. Bill (Auto)</label><input type="text" class="form-control" name="no_bill" id="pb_no" placeholder="Otomatis"></div>
                    <div class="col-md-3 mb-3"><label class="acc-form-label">No. Faktur Supplier</label><input type="text" class="form-control" name="no_faktur_supplier" id="pb_faktur_sup" placeholder="No. Invoice Pemasok"></div>
                    <div class="col-md-3 mb-3"><label class="acc-form-label">No. Faktur Pajak Masukan</label><input type="text" class="form-control" name="no_faktur_pajak" id="pb_fp" placeholder="010.xxx / Nomor e-Faktur"></div>

                    <div class="col-md-2 mb-3"><label class="acc-form-label">Tgl Bill <span class="text-danger">*</span></label><input type="date" class="form-control" name="tgl_bill" id="pb_tgl" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-md-2 mb-3"><label class="acc-form-label">Jatuh Tempo</label><input type="date" class="form-control" name="tgl_jatuh_tempo" id="pb_jth" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"></div>
                    <div class="col-md-2 mb-3">
                        <label class="acc-form-label">Gudang Penerima</label>
                        <select class="form-control" name="id_gudang" id="pb_gudang">
                            <option value="">-- Gudang --</option>
                            <?php foreach ($gudang_list as $g): ?><option value="<?= (int) $g->id_gudang ?>"><?= htmlspecialchars($g->nama_gudang) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="acc-form-label">Mata Uang &amp; Kurs</label>
                        <div class="input-group">
                            <select class="form-control" name="currency_code" id="pb_curr" style="max-width:75px;">
                                <?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?>
                            </select>
                            <input type="number" step="0.01" class="form-control text-right" name="kurs" id="pb_kurs" value="1">
                        </div>
                    </div>
                    <div class="col-md-2 mb-3"><label class="acc-form-label">NPWP Supplier</label><input type="text" class="form-control" name="npwp_pemasok" id="pb_npwp" placeholder="16 digit NPWP"></div>
                    <div class="col-md-2 mb-3">
                        <label class="acc-form-label">Jenis Transaksi</label>
                        <select class="form-control" name="is_impor" id="pb_impor">
                            <option value="0">Pembelian Lokal</option>
                            <option value="1">Impor (Commercial Inv)</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="acc-form-label">Jenis Faktur Pembelian</label>
                        <select class="form-control pb-calc" name="jenis_faktur" id="pb_jenis_faktur">
                            <option value="REGULER">Faktur Pembelian Reguler (AP Final)</option>
                            <option value="FAKTUR_DIMUKA">Faktur Pembelian di Muka / DP Pemasok</option>
                            <option value="PROFORMA">Proforma Supplier (Non-Jurnal)</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="acc-form-label">Mode Pajak Pembelian</label>
                        <select class="form-control pb-calc" name="mode_pajak" id="pb_mode_pajak">
                            <option value="PPN_EXCLUDE">PPN Masukan (Exclude PPN)</option>
                            <option value="PPN_INCLUDE">PPN Include (Harga Sudah Termasuk PPN)</option>
                            <option value="NON_PPN">Non-PPN (0%)</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="acc-form-label">Potongan Uang Muka / DP Pemasok</label>
                        <input type="number" step="0.01" class="form-control text-right pb-calc" name="dp_potong_orig" id="pb_dp_potong" value="0">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="acc-form-label">Cabang / Divisi (Profit Center)</label>
                        <select class="form-control" name="id_divisi" id="pb_divisi">
                            <option value="">-- Kantor Pusat / Umum --</option>
                            <?php foreach (($divisi_list ?? []) as $dv): ?>
                                <option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->kode_divisi . ' - ' . $dv->nama_divisi) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- PPN & PPh Bar -->
                <div class="row bg-light border rounded p-2 mb-3 align-items-center">
                    <div class="col-md-2">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input pb-calc" id="pb_kena_ppn" name="is_kena_ppn" value="1" checked>
                            <label class="custom-control-label font-weight-bold" for="pb_kena_ppn">Kena PPN Masukan</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input pb-calc" id="pb_dpp_lain" name="gunakan_dpp_nilai_lain" value="1" <?= !empty($pengaturan->gunakan_dpp_nilai_lain) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="pb_dpp_lain">DPP Nilai Lain (11/12 &times; 12%)</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend"><span class="input-group-text">PPN %</span></div>
                            <input type="number" step="0.01" class="form-control text-right pb-calc" name="tarif_ppn" id="pb_tarif_ppn" value="<?= htmlspecialchars((string) ($pengaturan->tarif_ppn ?? 12)) ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend"><span class="input-group-text">Potong PPh</span></div>
                            <select class="form-control pb-calc" name="pph_jenis" id="pb_pph_jenis">
                                <option value="NONE">Tanpa PPh</option>
                                <option value="PPH23">PPh Pasal 23</option>
                                <option value="PPH42">PPh Pasal 4(2)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend"><span class="input-group-text">Tarif %</span></div>
                            <input type="number" step="0.1" class="form-control text-right pb-calc" name="pph_tarif" id="pb_pph_tarif" value="0">
                        </div>
                    </div>
                </div>

                <!-- Lines Table -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="acc-section-title mb-0"><i class="fas fa-list-ol"></i> Rincian Barang / Biaya Pembelian</h6>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="btnAddBarangRow"><i class="fas fa-plus"></i> Tambah Baris Barang</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary ml-1" id="btnAddBebanRow"><i class="fas fa-plus"></i> Tambah Baris Beban/Jasa</button>
                    </div>
                </div>
                <div class="table-responsive border rounded mb-3">
                    <table class="acc-table" id="tblPbLines">
                        <thead>
                            <tr>
                                <th style="width:90px;">Tipe</th>
                                <th style="min-width:200px;">Barang / Uraian</th>
                                <th style="min-width:170px;">Akun COA</th>
                                <th style="width:85px;" class="text-right">Qty</th>
                                <th style="width:130px;" class="text-right">Harga Satuan</th>
                                <th style="width:105px;" class="text-right">Diskon</th>
                                <th style="width:135px;" class="text-right">Subtotal</th>
                                <th style="width:65px;" class="text-center">Stok?</th>
                                <th style="width:45px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbodyPbLines"></tbody>
                    </table>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="acc-form-label">Catatan Faktur Pembelian</label>
                        <textarea class="form-control" name="catatan" id="pb_catatan" rows="3" placeholder="Nomor PO / referensi penerimaan / keterangan transaksi..."></textarea>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light border rounded">
                            <div class="row mb-1">
                                <div class="col-6">Subtotal Baris</div><div class="col-6 text-right font-weight-bold" id="lblPbSub">0,00</div>
                            </div>
                            <div class="row mb-1 align-items-center">
                                <div class="col-6">Diskon Global</div>
                                <div class="col-6"><input type="number" step="0.01" class="form-control form-control-sm text-right pb-calc" name="diskon_orig" id="pb_disc_hdr" value="0"></div>
                            </div>
                            <div class="row mb-1">
                                <div class="col-6">DPP (Dasar Pengenaan Pajak)</div><div class="col-6 text-right" id="lblPbDpp">0,00</div>
                            </div>
                            <div class="row mb-1">
                                <div class="col-6">PPN Masukan</div><div class="col-6 text-right text-primary" id="lblPbPpn">0,00</div>
                            </div>
                            <div class="row mb-1 align-items-center">
                                <div class="col-6">Biaya Lain-lain / Materai</div>
                                <div class="col-6"><input type="number" step="0.01" class="form-control form-control-sm text-right pb-calc" name="biaya_lain_orig" id="pb_biaya_lain" value="0"></div>
                            </div>
                            <div class="row mb-1 text-warning">
                                <div class="col-6">Potongan PPh 23 / 4(2) (Hutang Pajak)</div><div class="col-6 text-right" id="lblPbPph">(0,00)</div>
                            </div>
                            <hr class="my-2">
                            <div class="row" style="font-size:15px;">
                                <div class="col-6 font-weight-bold text-danger">Hutang Harus Dibayar</div>
                                <div class="col-6 text-right font-weight-bold text-danger" id="lblPbNet">0,00</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn-acc-outline mr-2" data-post="0" id="btnPbDraft"><i class="fas fa-save"></i> Simpan DRAFT</button>
                    <button type="submit" class="btn-acc-primary" data-post="1" id="btnPbPost"><i class="fas fa-check-double"></i> Simpan &amp; Posting Jurnal</button>
                </div>
            </form>
        </div>
        <div class="aol-action-rail">
            <button type="button" class="aol-rail-btn aol-rail-save" onclick="document.getElementById('btnPbPost').click();" title="Simpan &amp; Posting Faktur Pembelian"><i class="fas fa-save"></i></button>
            <div class="aol-rail-cap">Simpan</div>

            <button type="button" class="aol-rail-btn aol-rail-print" id="btnPbFormPrint" title="Cetak Faktur Pembelian"><i class="fas fa-file-alt"></i></button>
            <div class="aol-rail-cap">Cetak</div>

            <button type="button" class="aol-rail-btn aol-rail-new" id="btnPbNewInline" title="Buat Faktur Baru"><i class="fas fa-plus"></i></button>
            <div class="aol-rail-cap">Baru</div>
        </div>
        </div>
    </div>
</div>

<!-- Modal Pull Penerimaan Barang -->
<div class="modal fade" id="modalPullGrn" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white"><h5 class="modal-title"><i class="fas fa-dolly-flatbed mr-2"></i>Tarik Penerimaan Barang (GRN Office VYM)</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body p-0">
                <table class="acc-table">
                    <thead><tr><th>No. Terima</th><th>Tgl Masuk</th><th>No. PO</th><th>Pemasok</th><th>Gudang</th><th class="text-center">Aksi</th></tr></thead>
                    <tbody>
                        <?php if (empty($penerimaan_list)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Semua Penerimaan Barang sudah ditagihkan ke AP Bill.</td></tr>
                        <?php else: foreach ($penerimaan_list as $grn): ?>
                            <tr>
                                <td class="acc-code"><?= htmlspecialchars($grn->no_terima) ?></td>
                                <td><?= htmlspecialchars($grn->tgl_masuk) ?></td>
                                <td><?= htmlspecialchars($grn->no_po ?: '-') ?></td>
                                <td><?= htmlspecialchars($grn->nama_pemasok ?: '-') ?></td>
                                <td><?= htmlspecialchars($grn->nama_gudang ?: '-') ?></td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-danger btn-pick-grn" data-id="<?= (int) $grn->id_penerimaan_barang ?>">Pilih</button></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pull Tagihan Ekspedisi -->
<div class="modal fade" id="modalPullEksp" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white"><h5 class="modal-title"><i class="fas fa-shipping-fast mr-2"></i>Tarik Tagihan Ekspedisi (Logistik Office VYM)</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body p-0">
                <table class="acc-table">
                    <thead><tr><th>No. Inv Ekspedisi</th><th>Tgl Inv</th><th>Ekspedisi</th><th>No. SJ</th><th class="text-right">Total Tagihan</th><th class="text-center">Aksi</th></tr></thead>
                    <tbody>
                        <?php if (empty($ekspedisi_list)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada Tagihan Ekspedisi baru untuk ditarik ke Hutang.</td></tr>
                        <?php else: foreach ($ekspedisi_list as $ek): ?>
                            <tr>
                                <td class="acc-code"><?= htmlspecialchars($ek->no_invoice) ?></td>
                                <td><?= htmlspecialchars($ek->tanggal_invoice) ?></td>
                                <td><?= htmlspecialchars($ek->nama_ekspedisi ?: '-') ?></td>
                                <td><?= htmlspecialchars($ek->no_sj ?: '-') ?></td>
                                <td class="acc-num">Rp <?= number_format((float) $ek->total_tagihan, 0, ',', '.') ?></td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-info btn-pick-eksp" data-id="<?= (int) $ek->id_tagihan ?>">Pilih</button></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pull PO Supplier -->
<div class="modal fade" id="modalPullPoSup" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white"><h5 class="modal-title"><i class="fas fa-file-signature mr-2"></i>Tarik PO Supplier (Purchase Order Office)</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body p-0">
                <table class="acc-table">
                    <thead><tr><th>Kode PO</th><th>No. PO</th><th>Tanggal</th><th>Supplier</th><th class="text-center">Aksi</th></tr></thead>
                    <tbody>
                        <?php if (empty($po_supplier_list)): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada PO Supplier tersedia.</td></tr>
                        <?php else: foreach ($po_supplier_list as $pos): ?>
                            <tr>
                                <td class="acc-code"><?= htmlspecialchars((string) ($pos->kode_po ?: ('#' . $pos->id))) ?></td>
                                <td><?= htmlspecialchars((string) ($pos->no_po ?: '-')) ?></td>
                                <td><?= htmlspecialchars((string) ($pos->tanggal ?: '-')) ?></td>
                                <td><?= htmlspecialchars((string) ($pos->supplier_nama ?: '-')) ?></td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-success btn-pick-po-sup" data-id="<?= (int) $pos->id ?>">Pilih</button></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Supplier Tax -->
<div class="modal fade" id="modalSupTax" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white"><h5 class="modal-title">Identitas Pajak &amp; Termin Pemasok</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <form id="formSupTax">
                <div class="modal-body">
                    <input type="hidden" name="sumber_pemasok" id="st_sumber"><input type="hidden" name="id_pemasok" id="st_id">
                    <div class="form-group"><label class="acc-form-label">NPWP (16 Digit)</label><input type="text" class="form-control" name="npwp_16" id="st_npwp"></div>
                    <div class="form-group"><label class="acc-form-label">NITKU (22 Digit)</label><input type="text" class="form-control" name="nitku_22" id="st_nitku"></div>
                    <div class="row">
                        <div class="col-md-4"><label class="acc-form-label">Tipe</label><select class="form-control" name="is_impor" id="st_impor"><option value="0">Lokal</option><option value="1">Impor</option></select></div>
                        <div class="col-md-4"><label class="acc-form-label">Mata Uang</label><select class="form-control" name="default_currency" id="st_curr"><?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="acc-form-label">Termin (Hari)</label><input type="number" class="form-control" name="termin_hari" id="st_termin" value="30"></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn-acc-primary">Simpan Pajak Pemasok</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Rincian Jurnal -->
<div class="modal fade" id="modalJurnalPb" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white"><h5 class="modal-title"><i class="fas fa-book mr-2"></i>Rincian Jurnal Otomatis</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body" id="bodyJurnalPb">Memuat...</div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var barangData = <?= json_encode(array_map(function($b) {
        return ['id' => (int) $b->id_barang, 'kode' => $b->kode_barang, 'nama' => $b->nama_barang, 'harga' => (float) ($b->harga_beli_terakhir ?: 0), 'coa' => (int) ($b->id_coa_persediaan ?? 0)];
    }, $barang_list)) ?>;
    var coaData = <?= json_encode(array_map(function($c) {
        return ['id' => (int) $c->id, 'label' => $c->kode_akun . ' - ' . $c->nama_akun];
    }, $coa_options)) ?>;
    var defInvCoa = <?= (int) ($pengaturan->coa_persediaan ?? 0) ?>;

    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function buildBarangOptions(selId) {
        var o = '<option value="">-- Pilih Barang --</option>';
        barangData.forEach(function(b) {
            o += '<option value="' + b.id + '" data-harga="' + b.harga + '" data-nama="' + esc(b.nama) + '" data-coa="' + (b.coa || defInvCoa) + '"' + (Number(selId) === b.id ? ' selected' : '') + '>' + esc(b.kode + ' - ' + b.nama) + '</option>';
        });
        return o;
    }
    function buildCoaOptions(selId) {
        var o = '<option value="">-- Akun COA --</option>';
        coaData.forEach(function(c) {
            o += '<option value="' + c.id + '"' + (Number(selId) === c.id ? ' selected' : '') + '>' + esc(c.label) + '</option>';
        });
        return o;
    }

    function addLineRow(item) {
        item = item || {};
        var tipe = item.tipe_baris || 'BARANG';
        var rowHtml = '<tr>' +
            '<td><select class="form-control form-control-sm ln-tipe" name="line_tipe[]"><option value="BARANG"' + (tipe === 'BARANG' ? ' selected' : '') + '>Barang</option><option value="BEBAN"' + (tipe === 'BEBAN' ? ' selected' : '') + '>Beban/Jasa</option></select>' +
            '<input type="hidden" name="line_id_detail_barang[]" value="' + (item.id_detail_barang || '') + '"><input type="hidden" name="line_no_batch[]" value="' + esc(item.no_batch || '') + '"><input type="hidden" name="line_exp_date[]" value="' + esc(item.exp_date || '') + '"><input type="hidden" name="line_satuan[]" value="' + esc(item.satuan || '') + '"></td>' +
            '<td>' + (tipe === 'BARANG'
                ? '<select class="form-control form-control-sm ln-brg mb-1" name="line_id_barang[]">' + buildBarangOptions(item.id_barang) + '</select><input type="text" class="form-control form-control-sm ln-nama" name="line_nama_item[]" value="' + esc(item.nama_item || '') + '" placeholder="Nama Item">'
                : '<input type="hidden" name="line_id_barang[]" value="0"><input type="text" class="form-control form-control-sm ln-nama" name="line_nama_item[]" value="' + esc(item.nama_item || '') + '" placeholder="Uraian Biaya / Jasa" required>') +
            '</td>' +
            '<td><select class="form-control form-control-sm ln-coa" name="line_id_coa[]">' + buildCoaOptions(item.id_coa || (tipe === 'BARANG' ? defInvCoa : 0)) + '</select></td>' +
            '<td><input type="number" step="0.01" class="form-control form-control-sm text-right pb-calc ln-qty" name="line_qty[]" value="' + (item.qty || 1) + '"></td>' +
            '<td><input type="number" step="0.01" class="form-control form-control-sm text-right pb-calc ln-hrg" name="line_harga[]" value="' + (item.harga_satuan_orig || 0) + '"></td>' +
            '<td><input type="number" step="0.01" class="form-control form-control-sm text-right pb-calc ln-disc" name="line_diskon[]" value="' + (item.diskon_orig || 0) + '"></td>' +
            '<td class="acc-num font-weight-bold ln-sub">0,00</td>' +
            '<td class="text-center"><input type="hidden" class="ln-upd-val" name="line_update_stok[]" value="' + ((item.update_stok !== undefined ? Number(item.update_stok) === 1 : tipe === 'BARANG') ? '1' : '0') + '"><input type="checkbox" class="ln-upd"' + ((item.update_stok !== undefined ? Number(item.update_stok) === 1 : tipe === 'BARANG') ? ' checked' : '') + ' onchange="this.previousElementSibling.value=this.checked?\'1\':\'0\'"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-del-row">&times;</button></td>' +
            '</tr>';
        $('#tbodyPbLines').append(rowHtml);
        recalcPb();
    }

    function recalcPb() {
        var sub = 0;
        $('#tbodyPbLines tr').each(function() {
            var q = parseFloat($(this).find('.ln-qty').val() || 0);
            var h = parseFloat($(this).find('.ln-hrg').val() || 0);
            var d = parseFloat($(this).find('.ln-disc').val() || 0);
            var l = Math.max(0, (q * h) - d);
            sub += l;
            $(this).find('.ln-sub').text(fmtNum(l));
        });
        var discHdr = parseFloat($('#pb_disc_hdr').val() || 0);
        var netBase = Math.max(0, sub - discHdr);
        var isImp = $('#pb_impor').val() === '1';
        var modePajak = $('#pb_mode_pajak').val() || 'PPN_EXCLUDE';
        var kenaPpn = (modePajak !== 'NON_PPN') && $('#pb_kena_ppn').is(':checked');
        var useLain = $('#pb_dpp_lain').is(':checked');
        var rate = parseFloat($('#pb_tarif_ppn').val() || 0);
        var dpp = netBase, ppn = 0;
        if (kenaPpn && !isImp && rate > 0 && netBase > 0) {
            var ratio = useLain ? (11 / 12) : 1;
            if (modePajak === 'PPN_INCLUDE') {
                var effRate = (rate / 100) * ratio;
                dpp = Math.round((netBase / (1 + effRate)) * 100) / 100;
                ppn = Math.round((netBase - dpp) * 100) / 100;
            } else {
                ppn = Math.round((dpp * ratio) * (rate / 100) * 100) / 100;
            }
        }
        var biaya = parseFloat($('#pb_biaya_lain').val() || 0);
        var dpPotong = Math.max(0, parseFloat($('#pb_dp_potong').val() || 0));
        var pphJ = $('#pb_pph_jenis').val();
        var pphT = parseFloat($('#pb_pph_tarif').val() || 0);
        var pph = (pphJ !== 'NONE' && pphT > 0) ? Math.round(dpp * (pphT / 100) * 100) / 100 : 0;
        var net = Math.max(0, dpp + ppn + biaya - pph - dpPotong);

        $('#lblPbSub').text(fmtNum(sub));
        $('#lblPbDpp').text(fmtNum(dpp));
        $('#lblPbPpn').text(fmtNum(ppn));
        $('#lblPbPph').text('(' + fmtNum(pph) + ')');
        $('#lblPbNet').text($('#pb_curr').val() + ' ' + fmtNum(net));
    }

    function loadList() {
        $.getJSON(baseUrl + 'acc_pembelian/ajax_list', {
            tgl_dari: $('#fltPbDari').val(), tgl_sampai: $('#fltPbSampai').val(),
            status_posting: $('#fltPbPost').val(), status_bayar: $('#fltPbBayar').val(), keyword: $('#fltPbKw').val()
        }, function(res) {
            if (res.status !== 'success') return;
            var s = res.data.stats;
            $('#kpiPbCnt').text(s.total_cnt); $('#kpiPbPosted').text(s.posted_cnt);
            $('#kpiPbTot').text('Rp ' + fmtNum(s.sum_total_idr)); $('#kpiPbSisa').text('Rp ' + fmtNum(s.sum_sisa_idr));
            var rows = res.data.rows || [];
            if (!rows.length) { $('#tbodyPbList').html('<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada faktur pembelian.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var bPost = r.status_posting === 'POSTED' ? 'acc-badge-open' : (r.status_posting === 'VOID' ? 'acc-badge-locked' : 'acc-badge-closed');
                var bPay = r.status_bayar === 'PAID' ? 'acc-badge-open' : (r.status_bayar === 'PARTIAL' ? 'acc-badge-closed' : 'acc-badge-locked');
                var acts = '<a href="' + baseUrl + 'acc_pembelian/print_bill/' + r.id + '" target="_blank" class="btn btn-sm btn-outline-secondary mr-1" title="Cetak Voucher AP Bill"><i class="fas fa-print"></i></a>';
                if (r.status_posting === 'DRAFT') {
                    acts += '<button type="button" class="btn btn-sm btn-outline-primary btn-edit-pb mr-1" data-id="' + r.id + '" title="Edit Draft"><i class="fas fa-edit"></i></button>';
                    if ((r.jenis_faktur || 'REGULER') !== 'PROFORMA') {
                        acts += '<button type="button" class="btn btn-sm btn-outline-success btn-post-pb mr-1" data-id="' + r.id + '" data-no="' + esc(r.no_bill) + '" title="Posting"><i class="fas fa-check"></i></button>';
                    }
                } else if (r.status_posting === 'POSTED' && Number(r.total_terbayar_orig || 0) <= 0.01 && Number(r.total_retur_orig || 0) <= 0.01) {
                    acts += '<button type="button" class="btn btn-sm btn-outline-primary btn-edit-pb mr-1" data-id="' + r.id + '" title="Edit / Revisi Faktur"><i class="fas fa-edit"></i></button>';
                }
                if (r.id_jurnal) acts += '<button type="button" class="btn btn-sm btn-outline-dark btn-view-jrn mr-1" data-jid="' + r.id_jurnal + '" title="Rincian Jurnal"><i class="fas fa-book"></i></button>';
                if (r.status_posting === 'POSTED' && r.status_bayar !== 'PAID' && Number(r.sisa_hutang_orig) > 0.01) {
                    var sKey = encodeURIComponent((r.sumber_pemasok || 'PEMASOK_UTAMA') + ':' + (r.id_pemasok || 0));
                    acts += '<a href="' + baseUrl + 'acc_hutang?supplier_key=' + sKey + '&id_bill=' + r.id + '" class="btn btn-sm btn-outline-success mr-1" title="Proses -> Pembayaran Pembelian"><i class="fas fa-money-check-alt"></i></a>';
                }
                if (r.status_posting === 'POSTED' && Number(r.total_terbayar_orig) <= 0.01) {
                    acts += '<button type="button" class="btn btn-sm btn-outline-danger btn-void-pb" data-id="' + r.id + '" data-no="' + esc(r.no_bill) + '" title="Void"><i class="fas fa-ban"></i></button>';
                }
                html += '<tr><td>' + esc(r.tgl_bill.split('-').reverse().join('/')) + '</td><td class="acc-code"><a href="javascript:void(0);" class="btn-edit-pb font-weight-bold text-primary" data-id="' + r.id + '" title="Buka Faktur">' + esc(r.no_bill) + '</a></td><td>' + esc(r.no_faktur_supplier || '-') + '</td><td class="font-weight-semibold">' + esc(r.nama_pemasok) + '</td><td>' + esc(r.currency_code) + '</td><td class="acc-num font-weight-bold">' + esc(r.currency_code) + ' ' + fmtNum(r.hutang_bayar_orig) + '</td><td class="acc-num text-danger font-weight-bold">' + esc(r.currency_code) + ' ' + fmtNum(r.sisa_hutang_orig) + '</td><td class="text-center"><span class="acc-badge ' + bPost + '">' + esc(r.status_posting) + '</span></td><td class="text-center"><span class="acc-badge ' + bPay + '">' + esc(r.status_bayar) + '</span></td><td class="text-center">' + acts + '</td></tr>';
            });
            $('#tbodyPbList').html(html);
        });
    }

    function showForm(reset) {
        if (reset) {
            $('#formPb')[0].reset();
            $('#pb_id').val('0'); $('#pb_id_grn').val(''); $('#pb_id_eksp').val(''); $('#pb_id_po_sup').val('');
            $('#pbFormTitle').html('<i class="fas fa-edit text-danger mr-1"></i>Faktur Pembelian Baru');
            $('#btnPbDraft, #btnPbPost').show();
            $('#btnProsesBayarAp').hide();
            $('#pb_divisi').val('');
            $('#tbodyPbLines').empty();
            addLineRow({ tipe_baris: 'BARANG' });
        }
        $('#pbListWrap').addClass('d-none'); $('#pbFormWrap').removeClass('d-none');
    }

    $('#btnToggleBillMode, #btnPbNewInline').on('click', function() { showForm(true); });
    $('#btnPbFormPrint').on('click', function() {
        var id = parseInt($('#pb_id').val() || '0', 10);
        if (id <= 0) {
            Swal.fire('Belum Disimpan', 'Simpan faktur pembelian terlebih dahulu agar bisa dicetak.', 'info');
            return;
        }
        window.open(baseUrl + 'acc_pembelian/print_bill/' + id, '_blank');
    });
    $('#btnBackToList').on('click', function() { $('#pbFormWrap').addClass('d-none'); $('#pbListWrap').removeClass('d-none'); loadList(); });
    $('#btnAddBarangRow').on('click', function() { addLineRow({ tipe_baris: 'BARANG' }); });
    $('#btnAddBebanRow').on('click', function() { addLineRow({ tipe_baris: 'BEBAN', update_stok: 0 }); });

    $(document).on('change', '.ln-brg', function() {
        var opt = $(this).find('option:selected'), tr = $(this).closest('tr');
        if (opt.val()) {
            tr.find('.ln-nama').val(opt.data('nama'));
            if (parseFloat(tr.find('.ln-hrg').val() || 0) <= 0) tr.find('.ln-hrg').val(opt.data('harga') || 0);
            if (opt.data('coa')) tr.find('.ln-coa').val(opt.data('coa'));
            recalcPb();
        }
    });
    $(document).on('click', '.btn-del-row', function() {
        if ($('#tbodyPbLines tr').length > 1) { $(this).closest('tr').remove(); recalcPb(); }
    });
    $(document).on('input change', '.pb-calc', recalcPb);

    $('#pb_supplier').on('change', function() {
        var opt = $(this).find('option:selected');
        if (!opt.val()) return;
        $('#pb_sumber_sup').val(opt.data('sumber'));
        $('#pb_id_sup').val(opt.data('id'));
        $('#pb_nama_sup').val(opt.data('nama'));
        $('#pb_npwp').val(opt.data('npwp') || '');
        $('#pb_impor').val(opt.data('impor') == 1 ? '1' : '0');
        $('#pb_curr').val(opt.data('curr') || 'IDR').trigger('change');
        var term = parseInt(opt.data('termin') || 30, 10);
        var d = new Date($('#pb_tgl').val() || new Date()); d.setDate(d.getDate() + term);
        $('#pb_jth').val(d.toISOString().slice(0, 10));
        recalcPb();
    });

    $('#pb_curr').on('change', function() {
        var c = $(this).val();
        if (c === 'IDR') { $('#pb_kurs').val('1'); return; }
        $.getJSON(baseUrl + 'acc_jurnal/ajax_get_kurs', { currency_code: c, tgl: $('#pb_tgl').val() }, function(res) {
            if (res.status === 'success') $('#pb_kurs').val(res.data.kurs);
        });
    });

    $('#btnEditSupTax').on('click', function() {
        var opt = $('#pb_supplier option:selected');
        if (!opt.val()) { Swal.fire('Info', 'Pilih pemasok terlebih dahulu.', 'info'); return; }
        $('#st_sumber').val(opt.data('sumber')); $('#st_id').val(opt.data('id'));
        $('#st_npwp').val(opt.data('npwp') || ''); $('#st_nitku').val(opt.data('nitku') || '');
        $('#st_impor').val(opt.data('impor') == 1 ? '1' : '0'); $('#st_curr').val(opt.data('curr') || 'IDR');
        $('#st_termin').val(opt.data('termin') || 30);
        $('#modalSupTax').modal('show');
    });

    $('#formSupTax').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_pembelian/ajax_save_supplier_tax', $(this).serialize(), function(res) {
            if (res.status === 'success') { $('#modalSupTax').modal('hide'); $('#pb_npwp').val($('#st_npwp').val()); Swal.fire('Berhasil', res.msg, 'success'); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $('.btn-pick-po-sup').on('click', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_pembelian/ajax_get_po_supplier_detail/' + id, function(res) {
            if (res.status !== 'success') return;
            var po = res.data.po;
            $('#modalPullPoSup').modal('hide');
            $('#pb_id_po_sup').val(po.id);
            $('#pb_faktur_sup').val(po.no_po || po.kode_po || '');
            if (res.data.supplier_nama) {
                $('#pb_nama_sup').val(res.data.supplier_nama);
            }
            $('#tbodyPbLines').empty();
            (res.data.lines || []).forEach(function(ln) { addLineRow(ln); });
            if (!(res.data.lines || []).length) addLineRow({ tipe_baris: 'BARANG' });
            recalcPb();
        });
    });

    $('.btn-pick-grn').on('click', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_pembelian/ajax_get_penerimaan_detail/' + id, function(res) {
            if (res.status !== 'success') return;
            var pb = res.data.pb;
            $('#modalPullGrn').modal('hide');
            $('#pb_id_grn').val(pb.id_penerimaan_barang); $('#pb_id_eksp').val('');
            $('#pb_gudang').val(pb.id_gudang || '');
            $('#pb_catatan').val('Dari Penerimaan Barang ' + pb.no_terima + (pb.no_po ? ' (PO: ' + pb.no_po + ')' : ''));
            if (pb.id_pemasok) $('#pb_supplier').val('PEMASOK_UTAMA:' + pb.id_pemasok).trigger('change');
            $('#tbodyPbLines').empty();
            (res.data.items || []).forEach(function(it) {
                addLineRow({
                    tipe_baris: 'BARANG', id_barang: it.id_barang, id_detail_barang: it.id_detail_barang,
                    nama_item: it.nama_barang, no_batch: it.no_batch, satuan: it.nama_satuan,
                    id_coa: it.id_coa_persediaan || defInvCoa, qty: it.qty,
                    harga_satuan_orig: it.harga_beli_orig > 0 ? it.harga_beli_orig : (it.unit_cost_idr > 0 ? it.unit_cost_idr : (it.harga_beli_terakhir || 0)),
                    update_stok: 1
                });
            });
        });
    });

    $('.btn-pick-eksp').on('click', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_pembelian/ajax_get_tagihan_ekspedisi_detail/' + id, function(res) {
            if (res.status !== 'success') return;
            var tg = res.data;
            $('#modalPullEksp').modal('hide');
            $('#pb_id_eksp').val(tg.id_tagihan); $('#pb_id_grn').val('');
            $('#pb_faktur_sup').val(tg.no_invoice || '');
            if (tg.id_ekspedisi) $('#pb_supplier').val('EKSPEDISI:' + tg.id_ekspedisi).trigger('change');
            else { $('#pb_sumber_sup').val('EKSPEDISI'); $('#pb_nama_sup').val(tg.nama_ekspedisi || 'Ekspedisi'); }
            $('#pb_kena_ppn').prop('checked', false);
            if (tg.has_pph23) { $('#pb_pph_jenis').val('PPH23'); $('#pb_pph_tarif').val('2'); }
            $('#tbodyPbLines').empty();
            addLineRow({
                tipe_baris: 'BEBAN', nama_item: 'Ongkos Ekspedisi ' + (tg.nama_ekspedisi || '') + ' (SJ: ' + (tg.no_sj || '-') + ')',
                id_coa: tg.coa_ekspedisi_id || 0, qty: 1, harga_satuan_orig: tg.total_tagihan || tg.nilai_tagihan, update_stok: 0
            });
        });
    });

    var submitPostFlag = '0';
    var isSubmittingPb = false;
    $('#btnPbDraft, #btnPbPost').on('click', function() { submitPostFlag = $(this).data('post'); });

    $('#formPb').on('submit', function(e) {
        e.preventDefault();
        if (isSubmittingPb) return;
        isSubmittingPb = true;
        var $btns = $('#btnPbDraft, #btnPbPost');
        $btns.prop('disabled', true);
        var data = $(this).serialize() + '&post_now=' + submitPostFlag;
        $.ajax({
            url: baseUrl + 'acc_pembelian/ajax_save',
            type: 'POST',
            data: data,
            dataType: 'json'
        }).done(function(res) {
            if (res && res.status === 'success') {
                var savedId = (res.data && res.data.id) ? parseInt(res.data.id, 10) : parseInt($('#pb_id').val() || '0', 10);
                var savedNo = (res.data && res.data.no_bill) ? res.data.no_bill : ($('#pb_no').val() || '');
                if (savedId > 0) {
                    $('#pb_id').val(savedId);
                    if (savedNo) $('#pb_no').val(savedNo);
                    $('#pbFormTitle').html('<i class="fas fa-file-invoice-dollar text-success mr-1"></i>Faktur: ' + esc(savedNo) + ' <span class="badge ' + (submitPostFlag === '1' ? 'badge-success' : 'badge-warning') + ' ml-1">' + (submitPostFlag === '1' ? 'POSTED' : 'DRAFT') + '</span>');
                    $('#btnPbDraft, #btnPbPost').show();
                }
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Disimpan',
                    text: res.msg,
                    showCancelButton: true,
                    confirmButtonText: 'Cetak Faktur Sekarang',
                    cancelButtonText: 'Tetap di Form (Siap Cetak)',
                    confirmButtonColor: '#1e3a5f'
                }).then(function(r) {
                    if ((r.isConfirmed || r.value) && savedId > 0) {
                        window.open(baseUrl + 'acc_pembelian/print_bill/' + savedId, '_blank');
                    }
                });
            } else {
                Swal.fire('Gagal', (res && res.msg) ? res.msg : 'Gagal menyimpan faktur pembelian.', 'error');
            }
        }).fail(function(xhr) {
            Swal.fire('Error Server', 'Gagal menyimpan faktur pembelian (HTTP ' + (xhr.status || 'ERR') + ').', 'error');
        }).always(function() {
            isSubmittingPb = false;
            $btns.prop('disabled', false);
        });
    });

    $(document).on('click', '.btn-edit-pb', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_pembelian/ajax_detail/' + id, function(res) {
            if (res.status !== 'success') return;
            var b = res.data; showForm(false);
            var canRevise = (b.status_posting === 'DRAFT') || (b.status_posting === 'POSTED' && Number(b.total_terbayar_orig || 0) <= 0.01 && Number(b.total_retur_orig || 0) <= 0.01);
            var revNote = (b.status_posting === 'POSTED' && canRevise) ? ' <span class="badge badge-info ml-1">Bisa Revisi</span>' : '';
            $('#pbFormTitle').html('<i class="fas fa-file-invoice-dollar text-danger mr-1"></i>Faktur: ' + esc(b.no_bill) + ' <span class="badge ' + (b.status_posting === 'POSTED' ? 'badge-success' : (b.status_posting === 'VOID' ? 'badge-danger' : 'badge-warning')) + ' ml-1">' + esc(b.status_posting) + '</span>' + revNote);
            $('#btnPbDraft, #btnPbPost').toggle(canRevise);
            if (b.status_posting === 'POSTED' && b.status_bayar !== 'PAID' && Number(b.sisa_hutang_orig || 0) > 0.01) {
                var sk = encodeURIComponent((b.sumber_pemasok || 'PEMASOK_UTAMA') + ':' + (b.id_pemasok || 0));
                $('#btnProsesBayarAp').attr('href', baseUrl + 'acc_hutang?supplier_key=' + sk + '&id_bill=' + b.id).show();
            } else {
                $('#btnProsesBayarAp').hide();
            }
            $('#pb_divisi').val(b.id_divisi || '');
            $('#pb_id').val(b.id); $('#pb_no').val(b.no_bill); $('#pb_faktur_sup').val(b.no_faktur_supplier || '');
            $('#pb_fp').val(b.no_faktur_pajak || ''); $('#pb_tgl').val(b.tgl_bill); $('#pb_jth').val(b.tgl_jatuh_tempo || '');
            $('#pb_id_grn').val(b.id_penerimaan_barang || ''); $('#pb_id_eksp').val(b.id_tagihan_ekspedisi || ''); $('#pb_id_po_sup').val(b.id_po_supplier || '');
            $('#pb_gudang').val(b.id_gudang || ''); $('#pb_curr').val(b.currency_code); $('#pb_kurs').val(b.kurs);
            $('#pb_impor').val(b.is_impor); $('#pb_npwp').val(b.npwp_pemasok || '');
            $('#pb_supplier').val(b.sumber_pemasok + ':' + b.id_pemasok);
            $('#pb_sumber_sup').val(b.sumber_pemasok); $('#pb_id_sup').val(b.id_pemasok); $('#pb_nama_sup').val(b.nama_pemasok);
            $('#pb_jenis_faktur').val(b.jenis_faktur || 'REGULER'); $('#pb_mode_pajak').val(b.mode_pajak || (b.is_kena_ppn == 1 ? 'PPN_EXCLUDE' : 'NON_PPN'));
            $('#pb_dp_potong').val(b.dp_potong_orig || 0);
            $('#pb_kena_ppn').prop('checked', b.is_kena_ppn == 1); $('#pb_dpp_lain').prop('checked', b.gunakan_dpp_nilai_lain == 1);
            $('#pb_tarif_ppn').val(b.tarif_ppn); $('#pb_pph_jenis').val(b.pph_jenis); $('#pb_pph_tarif').val(b.pph_tarif);
            $('#pb_disc_hdr').val(b.diskon_orig); $('#pb_biaya_lain').val(b.biaya_lain_orig); $('#pb_catatan').val(b.catatan || '');
            $('#tbodyPbLines').empty();
            (b.lines || []).forEach(addLineRow);
        });
    });

    $(document).on('click', '.btn-post-pb', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Posting ' + no + '?', icon: 'question', showCancelButton: true, confirmButtonColor: '#16a34a', confirmButtonText: 'Ya, Posting' }).then(function(r) {
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'acc_pembelian/ajax_post/' + id, {}, function(res) {
                    if (res.status === 'success') { Swal.fire('Posted', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-void-pb', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_pembelian/ajax_void/' + id, { reason: r.value || 'Void faktur pembelian' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-view-jrn', function() {
        var jid = $(this).data('jid');
        $('#modalJurnalPb').modal('show');
        $.getJSON(baseUrl + 'acc_pembelian/ajax_jurnal/' + jid, function(res) {
            if (res.status !== 'success') { $('#bodyJurnalPb').html('<div class="text-danger">' + esc(res.msg) + '</div>'); return; }
            var j = res.data, h = '<div class="mb-2"><strong>' + esc(j.no_jurnal) + '</strong> &bull; ' + esc(j.tgl_jurnal) + '<br><small class="text-muted">' + esc(j.deskripsi) + '</small></div>';
            h += '<table class="acc-table"><thead><tr><th>Kode</th><th>Nama Akun</th><th>Keterangan</th><th class="text-right">Debit (IDR)</th><th class="text-right">Kredit (IDR)</th></tr></thead><tbody>';
            (j.details || []).forEach(function(d) {
                h += '<tr><td class="acc-code">' + esc(d.kode_akun) + '</td><td>' + esc(d.nama_akun) + '</td><td>' + esc(d.keterangan || '') + '</td><td class="acc-num">' + fmtNum(d.debit_idr) + '</td><td class="acc-num">' + fmtNum(d.kredit_idr) + '</td></tr>';
            });
            h += '</tbody></table>';
            $('#bodyJurnalPb').html(h);
        });
    });

    $('#btnPbFilter').on('click', loadList);
    // Accurate Online Flow: langsung buka form faktur pembelian baru, tombol Daftar untuk melihat list
    showForm(true);
});
</script>
