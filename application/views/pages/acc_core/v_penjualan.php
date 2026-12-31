<?php include __DIR__ . '/_acc_header_assets.php'; ?>
<?php $isProformaMenu = !empty($is_proforma_menu); ?>

<header class="page-header">
    <h2><i class="fas <?= $isProformaMenu ? 'fa-file-alt' : 'fa-file-invoice' ?>"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas <?= $isProformaMenu ? 'fa-file-alt' : 'fa-file-invoice' ?>"></i></div>
            <div>
                <?php if ($isProformaMenu): ?>
                    <h3 class="acc-topbar-title">Proforma Invoice (Penagihan Awal &mdash; Non-Omset)</h3>
                    <div class="acc-topbar-sub">Penjualan &raquo; Proforma Invoice &bull; Tarik dari Pesanan Penjualan (Cash) &bull; Tidak masuk Omset/GL sampai Faktur Penjualan diterbitkan</div>
                <?php else: ?>
                    <h3 class="acc-topbar-title">Faktur Penjualan (Invoice) — Sinkron Office VYM</h3>
                    <div class="acc-topbar-sub">Penjualan &raquo; Faktur Penjualan &bull; 1 Database dengan Menu Invoice Inventory, PO Masuk & Pengeluaran Barang</div>
                <?php endif; ?>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <?php if ($isProformaMenu): ?>
                <a href="<?= base_url('acc_penjualan_siklus?tab=pesanan') ?>" class="btn-acc-outline"><i class="fas fa-clipboard-list"></i> Pesanan Penjualan (SO)</a>
                <a href="<?= base_url('acc_penjualan') ?>" class="btn-acc-outline"><i class="fas fa-file-invoice"></i> Faktur Penjualan</a>
                <button type="button" class="btn-acc-primary" id="btnToggleInvMode"><i class="fas fa-plus"></i> Buat Proforma Baru</button>
            <?php else: ?>
                <a href="<?= base_url('acc_penjualan/proforma') ?>" class="btn-acc-outline"><i class="fas fa-file-alt"></i> Proforma Invoice</a>
                <a href="<?= base_url('acc_piutang') ?>" class="btn-acc-outline"><i class="fas fa-hand-holding-usd"></i> Penerimaan Piutang (AR)</a>
                <a href="<?= base_url('invoice') ?>" class="btn-acc-outline" title="Buka Tampilan Invoice Gudang"><i class="fas fa-external-link-alt"></i> Mode Gudang</a>
                <button type="button" class="btn-acc-primary" id="btnToggleInvMode"><i class="fas fa-plus"></i> Buat Faktur Baru</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- LIST PANEL -->
    <div id="panelInvList">
        <?php if ($isProformaMenu): ?>
            <div class="acc-kpi-strip">
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Proforma</div><div class="acc-kpi-mini-val" id="pfKpiCnt">0</div></div><div class="acc-kpi-mini-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-file-alt"></i></div></div>
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Menunggu Bayar (<span id="pfKpiOpenCnt">0</span>)</div><div class="acc-kpi-mini-val text-primary" style="font-size:16px;" id="pfKpiOpenTot">Rp 0</div></div><div class="acc-kpi-mini-icon" style="background:#fffbeb;color:#d97706;"><i class="fas fa-hourglass-half"></i></div></div>
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Faktur Penjualan Terbit</div><div class="acc-kpi-mini-val text-success" id="pfKpiConvCnt">0</div></div><div class="acc-kpi-mini-icon" style="background:#ecfdf5;color:#059669;"><i class="fas fa-check-circle"></i></div></div>
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Batal</div><div class="acc-kpi-mini-val text-danger" id="pfKpiVoidCnt">0</div></div><div class="acc-kpi-mini-icon" style="background:#fef2f2;color:#c62828;"><i class="fas fa-ban"></i></div></div>
            </div>
        <?php else: ?>
            <div class="acc-kpi-strip">
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Faktur</div><div class="acc-kpi-mini-val" id="invKpiCnt">0</div></div><div class="acc-kpi-mini-icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-file-invoice"></i></div></div>
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Omset Total Posted (DPP)</div><div class="acc-kpi-mini-val" style="font-size:15px;" id="invKpiTot">Rp 0</div><div style="font-size:11px;color:#475569;margin-top:2px;">PPN: <strong class="text-primary" id="invKpiPpn">Rp 0</strong> &bull; Non-PPN: <strong class="text-dark" id="invKpiNonPpn">Rp 0</strong></div></div><div class="acc-kpi-mini-icon" style="background:#ecfdf5;color:#059669;"><i class="fas fa-chart-line"></i></div></div>
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Sudah Terbayar</div><div class="acc-kpi-mini-val text-success" style="font-size:16px;" id="invKpiPaid">Rp 0</div></div><div class="acc-kpi-mini-icon" style="background:#ecfdf5;color:#059669;"><i class="fas fa-check-circle"></i></div></div>
                <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Sisa Piutang (<span id="invKpiUnpaidCnt">0</span> Inv)</div><div class="acc-kpi-mini-val text-danger" style="font-size:16px;" id="invKpiSisa">Rp 0</div></div><div class="acc-kpi-mini-icon" style="background:#fef2f2;color:#c62828;"><i class="fas fa-clock"></i></div></div>
            </div>
        <?php endif; ?>

        <div class="acc-card">
            <div class="acc-filter-bar">
                <div style="width:130px;"><input type="date" id="fltInvDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
                <div style="width:130px;"><input type="date" id="fltInvSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
                <?php if ($isProformaMenu): ?>
                    <input type="hidden" id="fltInvJenis" value="PROFORMA">
                    <div style="width:190px;">
                        <select id="fltProformaStatus" class="form-control">
                            <option value="">Semua Status Proforma</option>
                            <option value="OPEN">Menunggu Pembayaran</option>
                            <option value="CONVERTED">Faktur Penjualan Terbit</option>
                            <option value="VOID">Batal</option>
                        </select>
                    </div>
                <?php else: ?>
                    <div style="width:140px;">
                        <select id="fltInvJenis" class="form-control">
                            <option value="">Semua Faktur</option>
                            <option value="REGULER">Faktur Reguler</option>
                            <option value="FAKTUR_DIMUKA">Faktur di Muka</option>
                            <option value="PROFORMA">Proforma Invoice</option>
                        </select>
                    </div>
                <?php endif; ?>
                <div style="width:155px;">
                    <select id="fltInvPajak" class="form-control">
                        <option value="">Semua Pajak</option>
                        <option value="PPN">Semua PPN</option>
                        <option value="PPN_EXCLUDE">PPN Exclude</option>
                        <option value="PPN_INCLUDE">PPN Include</option>
                        <option value="NON_PPN">Non-PPN</option>
                    </select>
                </div>
                <?php if (!$isProformaMenu): ?>
                    <div style="width:148px;">
                        <select id="fltInvPosting" class="form-control">
                            <option value="">Semua Posting</option>
                            <option value="POSTED">POSTED</option>
                            <option value="DRAFT">DRAFT</option>
                            <option value="VOID">VOID</option>
                        </select>
                    </div>
                    <div style="width:138px;">
                        <select id="fltInvBayar" class="form-control">
                            <option value="">Semua Bayar</option>
                            <option value="UNPAID">Belum Lunas</option>
                            <option value="PARTIAL">Sebagian</option>
                            <option value="PAID">Lunas</option>
                        </select>
                    </div>
                <?php endif; ?>
                <div style="flex:1 1 180px;"><input type="text" id="fltInvKw" class="form-control" placeholder="<?= $isProformaMenu ? 'Cari No. Proforma, No. PO, Customer...' : 'Cari No. Invoice, No. PO, Customer...' ?>"></div>
                <button type="button" class="btn-acc-navy" id="btnFilterInv"><i class="fas fa-search"></i> Tampilkan</button>
            </div>
            <div class="acc-table-wrap">
                <table class="acc-table">
                    <thead>
                        <?php if ($isProformaMenu): ?>
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Proforma</th>
                                <th>Customer</th>
                                <th>No. PO</th>
                                <th class="text-center">Pajak</th>
                                <th class="text-right">Grand Total</th>
                                <th>Faktur Penjualan</th>
                                <th class="text-center">Status Proforma</th>
                                <th class="text-center" style="width:230px;">Aksi</th>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Invoice</th>
                                <th>Customer</th>
                                <th>No. PO</th>
                                <th class="text-center">Pajak</th>
                                <th class="text-right">Grand Total</th>
                                <th class="text-right">Sisa Piutang</th>
                                <th class="text-center">Posting</th>
                                <th class="text-center">Bayar</th>
                                <th class="text-center" style="width:190px;">Aksi</th>
                            </tr>
                        <?php endif; ?>
                    </thead>
                    <tbody id="tbodyInv">
                        <tr><td colspan="<?= $isProformaMenu ? 9 : 10 ?>" class="text-center py-4 text-muted">Memuat data...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- FORM PANEL (Accurate Online Style) -->
    <div id="panelInvForm" style="display:none;">
        <form id="formInv">
            <input type="hidden" name="id_invoice" id="inv_id" value="0">
            <input type="hidden" name="id_po_masuk" id="inv_id_po_masuk" value="0">
            <input type="hidden" name="id_pengeluaran_barang" id="inv_id_pb" value="0">
            <input type="hidden" name="id_faktur_induk" id="inv_id_induk" value="0">
            <input type="hidden" name="has_cicilan_input" id="inv_has_cicilan_input" value="1">
            <input type="hidden" name="post_now" id="inv_post_now" value="1">

            <div class="acc-card" style="overflow:visible;">
                <!-- Accurate Online Top Document Bar (Green List Button + Doc Tab) -->
                <div class="aol-doc-bar">
                    <div class="aol-doc-bar-left">
                        <button type="button" class="aol-green-list-btn" id="btnInvOpenList" title="Daftar Faktur Penjualan"><i class="fas fa-bars"></i></button>
                        <div class="aol-doc-tab" id="invFormTitle"><i class="fas fa-file-invoice text-danger"></i> Data Baru</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center pb-1" style="gap:6px;">
                        <button type="button" class="btn btn-xs btn-outline-primary" id="btnPullPoModal"><i class="fas fa-file-signature mr-1"></i>Ambil PO</button>
                        <?php if (!$isProformaMenu): ?>
                            <button type="button" class="btn btn-xs btn-outline-info" id="btnPullProformaModal"><i class="fas fa-file-alt mr-1"></i>Ambil Proforma</button>
                            <button type="button" class="btn btn-xs btn-outline-success" id="btnPullSjModal"><i class="fas fa-truck mr-1"></i>Ambil SJ</button>
                        <?php endif; ?>
                        <a href="javascript:void(0);" class="btn btn-xs btn-success" id="btnProsesTerimaAr" style="display:none;"><i class="fas fa-hand-holding-usd mr-1"></i>Proses &rarr; Pembayaran</a>
                        <button type="button" class="btn btn-xs btn-outline-secondary" id="btnSaveInvDraft"><i class="fas fa-save mr-1"></i><?= $isProformaMenu ? 'Simpan Proforma' : 'Simpan Draft' ?></button>
                    </div>
                </div>

                <div class="aol-form-shell">
                <div class="aol-form-main">
                    <div id="invReviseBanner" class="alert py-2 px-3 mb-2" style="display:none; font-size:12px;"></div>
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="acc-form-label">Pelanggan (Customer) <span class="text-danger">*</span> <a href="javascript:void(0)" id="btnEditCustTax" class="float-right" style="font-size:11px;">[Edit NPWP/Pajak]</a></label>
                            <select class="form-control" name="id_customer" id="inv_customer" required>
                                <option value="">-- Pilih Customer --</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= htmlspecialchars((string) $c->id_customer) ?>"
                                        data-pelanggan-id="<?= (int) ($c->id_pelanggan ?? 0) ?>"
                                        data-kodepajak="<?= htmlspecialchars(($c->kode_trx_pajak_default ?? '') ?: '04') ?>"
                                        data-termin="<?= (int) (($c->termin_hari ?? 0) ?: 30) ?>"
                                        data-npwp="<?= htmlspecialchars($c->npwp_16 ?? '') ?>"
                                        data-nik="<?= htmlspecialchars($c->nik ?? '') ?>"
                                        data-nitku="<?= htmlspecialchars($c->nitku_22 ?? '') ?>"
                                        data-alamatpajak="<?= htmlspecialchars(($c->alamat_pajak ?? '') ?: ($c->alamat_customer ?? '')) ?>">
                                        <?= htmlspecialchars($c->nama_customer) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="acc-form-label">Tgl Invoice <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="tgl_invoice" id="inv_tgl" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="acc-form-label">Jatuh Tempo</label>
                            <input type="date" class="form-control" name="tgl_jatuh_tempo" id="inv_jth" value="<?= date('Y-m-d') ?>">
                            <small class="text-muted d-block" id="inv_jth_hint" style="font-size:10.5px;"></small>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="acc-form-label">No. Invoice</label>
                            <input type="text" class="form-control" name="no_invoice" id="inv_no" placeholder="(Otomatis)">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="acc-form-label">No. PO Customer</label>
                            <input type="text" class="form-control" name="no_po" id="inv_nopo" placeholder="No. PO">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="acc-form-label">Jenis Faktur</label>
                            <select class="form-control" name="jenis_faktur" id="inv_jenis_faktur">
                                <?php if ($isProformaMenu): ?>
                                    <option value="PROFORMA" selected>Proforma Invoice (Non-Jurnal / Non-Omset)</option>
                                <?php else: ?>
                                    <option value="REGULER">Faktur Penjualan Reguler (Final)</option>
                                    <option value="FAKTUR_DIMUKA">Faktur di Muka / DP (Jurnal ke Uang Muka)</option>
                                    <option value="PROFORMA">Proforma Invoice (Non-Jurnal)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="acc-form-label">Mode Pajak (PPN / Non-PPN)</label>
                            <select class="form-control" name="mode_pajak" id="inv_mode_pajak">
                                <option value="PPN_EXCLUDE">PPN (Harga Belum Termasuk PPN)</option>
                                <option value="PPN_INCLUDE">PPN Include (Harga Sudah Termasuk PPN)</option>
                                <option value="NON_PPN">Non-PPN (0% — Tidak Masuk Coretax)</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="acc-form-label">Desain Cetak Default</label>
                            <select class="form-control" name="default_print_template" id="inv_default_tpl">
                                <option value="ppn_ttd_cap">PPN — TTD + Cap</option>
                                <option value="ppn_ttd">PPN — TTD Saja</option>
                                <option value="ppn_polos">PPN — Polos (TTD Basah)</option>
                                <option value="non_ppn_ttd_cap">Non-PPN — TTD + Cap</option>
                                <option value="non_ppn_ttd">Non-PPN — TTD Saja</option>
                                <option value="non_ppn_polos">Non-PPN — Polos</option>
                                <option value="english_ttd_cap">English Invoice — TTD + Cap</option>
                                <option value="english_ttd">English Invoice — TTD Saja</option>
                                <option value="english_polos">English Invoice — Polos</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="acc-form-label">Potongan DP / Faktur di Muka</label>
                            <input type="number" step="0.01" class="form-control text-right" name="dp_potong_dec" id="inv_dp_potong" value="0">
                        </div>
                    </div>

                    <div class="acc-tabs mt-2" id="invFormTabs">
                        <button type="button" class="acc-tab-btn active" data-tab="ftab-items"><i class="fas fa-list"></i> Rincian Barang</button>
                        <button type="button" class="acc-tab-btn" data-tab="ftab-info"><i class="fas fa-info-circle"></i> Info Pajak Coretax & Lainnya</button>
                        <button type="button" class="acc-tab-btn" data-tab="ftab-cicilan"><i class="fas fa-calendar-alt"></i> Jadwal Cicilan (JT) <span class="badge badge-pill badge-info ml-1" id="badgeInvCicilCnt" style="display:none;">0</span></button>
                        <button type="button" class="acc-tab-btn" data-tab="ftab-history" id="tabBtnInvHistory"><i class="fas fa-history"></i> Info &amp; Riwayat Faktur <span class="badge badge-pill badge-primary ml-1" id="badgeInvHistCnt" style="display:none;">0</span></button>
                    </div>

                    <div class="pt-3">
                        <div class="acc-tab-pane active" id="ftab-items">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted" style="font-size:12px;">Input rincian item penjualan (otomatis terhubung ke master barang & Gudang Office)</span>
                                <button type="button" class="btn-acc-outline btn-sm" id="btnAddInvRow"><i class="fas fa-plus"></i> Tambah Barang</button>
                            </div>
                            <div class="table-responsive border rounded">
                                <table class="acc-table">
                                    <thead>
                                        <tr>
                                            <th style="min-width:260px;">Barang</th>
                                            <th style="width:95px;" class="text-right">Qty</th>
                                            <th style="width:150px;" class="text-right">Harga Satuan</th>
                                            <th style="width:130px;" class="text-right">Diskon (Rp)</th>
                                            <th style="width:155px;" class="text-right">Jumlah Net</th>
                                            <th style="width:45px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyInvLines"></tbody>
                                </table>
                            </div>
                        </div>

                        <div class="acc-tab-pane" id="ftab-info">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label class="acc-form-label">Kode Faktur Pajak Coretax</label>
                                    <select class="form-control" name="kode_trx_pajak" id="inv_kode_pajak">
                                        <option value="04">04 - DPP Nilai Lain (11/12 x 12%)</option>
                                        <option value="01">01 - Penyerahan Umum / Barang Mewah</option>
                                        <option value="02">02 - Bendaharawan Pemerintah (PPN Dipungut)</option>
                                        <option value="03">03 - Pemungut Selain Bendaharawan</option>
                                        <option value="07">07 - PPN Tidak Dipungut (Fasilitas)</option>
                                        <option value="08">08 - Dibebaskan dari Pengenaan PPN</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="acc-form-label">Tarif Pajak (Office)</label>
                                    <select class="form-control" name="id_tarif_pajak" id="inv_tarif_pajak">
                                        <?php foreach ($pajak_list as $tp): ?>
                                            <option value="<?= (int) $tp->id_tarif_pajak ?>" data-persen="<?= (float) $tp->persentase ?>"><?= htmlspecialchars($tp->nama_pajak . ' (' . $tp->persentase . '%)') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="acc-form-label">Marketing / Salesperson</label>
                                    <select class="form-control" name="id_marketing" id="inv_marketing">
                                        <?php foreach ($marketing_list as $mk): ?>
                                            <option value="<?= (int) $mk->pengguna_id ?>"><?= htmlspecialchars($mk->nama) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="acc-form-label">Syarat Pembayaran</label>
                                    <select class="form-control" name="id_syarat_pembayaran" id="inv_syarat">
                                        <?php foreach ($syarat_list as $sp):
                                            $spMeta = Md_acc_sales::parseSyaratPembayaran($sp->nama_syarat_pembayaran ?? '');
                                        ?>
                                            <option value="<?= (int) $sp->id_syarat_pembayaran ?>"
                                                data-manual="<?= $spMeta['is_manual'] ? '1' : '0' ?>"
                                                data-days="<?= $spMeta['days'] !== null ? (int) $spMeta['days'] : '' ?>">
                                                <?= htmlspecialchars($sp->nama_syarat_pembayaran) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="acc-form-label">Mata Uang</label>
                                    <select class="form-control" name="currency_code" id="inv_curr">
                                        <?php foreach ($currencies as $cu): ?>
                                            <option value="<?= htmlspecialchars($cu->kode) ?>" data-kurs="<?= (float) $cu->kurs_terakhir ?>"><?= htmlspecialchars($cu->kode) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="acc-form-label">Kurs (IDR)</label>
                                    <input type="number" step="0.01" class="form-control text-right" name="kurs" id="inv_kurs" value="1">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="acc-form-label">Cabang / Divisi (Profit Center)</label>
                                    <select class="form-control" name="id_divisi" id="inv_divisi">
                                        <option value="">-- Kantor Pusat / Umum --</option>
                                        <?php foreach (($divisi_list ?? []) as $dv): ?>
                                            <option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->kode_divisi . ' - ' . $dv->nama_divisi) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-5 mb-3">
                                    <label class="acc-form-label">Catatan / Keterangan Invoice</label>
                                    <input type="text" class="form-control" name="catatan" id="inv_catatan" placeholder="Catatan tambahan faktur...">
                                </div>
                            </div>
                        </div>

                        <div class="acc-tab-pane" id="ftab-history">
                            <div id="invHistEmptyState" class="text-center text-muted py-4 border rounded bg-light" style="font-size:13px;">
                                <i class="fas fa-history fa-lg mb-2 d-block"></i>
                                Simpan faktur terlebih dahulu untuk melihat <strong>Informasi Faktur</strong>, <strong>Riwayat Pembayaran</strong>, dan <strong>Riwayat Pengiriman</strong>.
                            </div>
                            <div id="invHistContent" class="row" style="display:none;">
                                <div class="col-md-6 mb-3">
                                    <div class="border rounded p-3 bg-white position-relative h-100" style="font-size:13px;">
                                        <h6 class="font-weight-bold text-primary border-bottom pb-2 mb-2"><i class="fas fa-file-invoice-dollar mr-1"></i> Informasi Faktur</h6>
                                        <table class="table table-sm table-borderless mb-0" style="font-size:12.5px;">
                                            <tbody id="tbodyInvInfoSummary"></tbody>
                                        </table>
                                        <div id="invStatusStamp" style="position:absolute;right:18px;bottom:14px;pointer-events:none;opacity:.22;transform:rotate(-14deg);border:3px double #64748b;border-radius:50%;width:86px;height:86px;display:none;align-items:center;justify-content:center;text-align:center;font-weight:800;font-size:11px;line-height:1.15;letter-spacing:.5px;"></div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="border rounded p-3 bg-white mb-3" style="font-size:13px;">
                                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                                            <h6 class="font-weight-bold text-primary mb-0"><i class="fas fa-money-check-alt mr-1"></i> Riwayat Pembayaran</h6>
                                            <a href="#" id="btnHistReceiveAr" class="btn btn-xs btn-outline-success" style="display:none;"><i class="fas fa-plus mr-1"></i>Terima Pembayaran</a>
                                        </div>
                                        <div id="invPayHistoryList"></div>
                                    </div>
                                    <div class="border rounded p-3 bg-white mb-3" style="font-size:13px;">
                                        <h6 class="font-weight-bold text-primary border-bottom pb-2 mb-2"><i class="fas fa-truck mr-1"></i> Riwayat Pengiriman</h6>
                                        <div id="invDeliveryHistoryList"></div>
                                    </div>
                                    <div class="border rounded p-3 bg-white mb-3" id="invKwitansiHistoryCard" style="font-size:13px;display:none;">
                                        <h6 class="font-weight-bold text-success border-bottom pb-2 mb-2"><i class="fas fa-receipt mr-1"></i> Riwayat Kwitansi (DP / Cicilan / Manual)</h6>
                                        <div id="invKwitansiHistoryList"></div>
                                    </div>
                                    <div class="border rounded p-3 bg-white mb-3" id="invFakturPajakDocsCard" style="font-size:13px;display:none;">
                                        <h6 class="font-weight-bold text-info border-bottom pb-2 mb-2"><i class="fas fa-file-pdf mr-1"></i> Dokumen Faktur Pajak (Sync Marketing / Tax)</h6>
                                        <div id="invFakturPajakDocsList"></div>
                                    </div>
                                    <div class="border rounded p-3 bg-white" id="invReturnHistoryCard" style="font-size:13px;display:none;">
                                        <h6 class="font-weight-bold text-danger border-bottom pb-2 mb-2"><i class="fas fa-undo-alt mr-1"></i> Riwayat Retur Penjualan</h6>
                                        <div id="invReturnHistoryList"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="acc-tab-pane" id="ftab-cicilan">
                            <div class="p-2 mb-2 border rounded bg-light d-flex flex-wrap align-items-end" style="gap:10px;">
                                <div>
                                    <label class="acc-form-label mb-1">Jumlah Cicilan (Tenor)</label>
                                    <input type="number" min="1" max="60" class="form-control form-control-sm" id="cicil_tenor" value="12" style="width:110px;">
                                </div>
                                <div>
                                    <label class="acc-form-label mb-1">JT Pertama</label>
                                    <input type="date" class="form-control form-control-sm" id="cicil_start_tgl" value="<?= date('Y-m-d', strtotime('+1 month')) ?>" style="width:155px;">
                                </div>
                                <button type="button" class="btn btn-sm btn-primary" id="btnGenCicilan"><i class="fas fa-magic mr-1"></i>Auto-Generate Jadwal</button>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddCicilRow"><i class="fas fa-plus mr-1"></i>Tambah Termin</button>
                                <button type="button" class="btn btn-sm btn-outline-danger ml-auto" id="btnClearCicilan"><i class="fas fa-trash mr-1"></i>Hapus Jadwal</button>
                            </div>
                            <div class="acc-table-wrap border rounded">
                                <table class="acc-table mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-center" style="width:70px;">Termin</th>
                                            <th style="width:170px;">Tgl Jatuh Tempo</th>
                                            <th class="text-right" style="width:185px;">Nominal Cicilan</th>
                                            <th>Keterangan</th>
                                            <th class="text-center" style="width:130px;">Status Bayar</th>
                                            <th style="width:45px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyInvCicilan">
                                        <tr class="cicil-empty-row"><td colspan="6" class="text-center text-muted py-3">Belum ada jadwal cicilan (1x jatuh tempo normal). Isi tenor misal <strong>12</strong> lalu klik <strong>Auto-Generate Jadwal</strong> untuk JT bertahap.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 small px-1">
                                <span class="text-muted">Saat disimpan, JT bertahap ikut tercetak pada Invoice &amp; status lunas per termin otomatis mengikuti Penerimaan Piutang (FIFO).</span>
                                <div>Total Jadwal: <strong class="acc-num" id="sumCicilTotal">0</strong> <span id="sumCicilDiffBadge" class="ml-1"></span></div>
                            </div>
                        </div>
                    </div>

                    <!-- Sticky Summary Box -->
                    <div class="row mt-3 align-items-end">
                        <div class="col-md-7">
                            <div id="invProformaAlert" class="alert alert-info py-2" style="display:none; font-size:12.5px;">
                                <i class="fas fa-info-circle mr-1"></i> <strong id="invProformaAlertText"></strong>
                            </div>
                            <div id="invPemungutAlert" class="alert alert-warning py-2" style="display:none; font-size:12.5px;">
                                <i class="fas fa-landmark mr-1"></i> <strong>Kode Pajak 02/03 (Pemungut / RS Pemerintah):</strong> PPN tetap tercantum di Faktur Pajak, namun <strong>Piutang Tagih</strong> ke customer otomatis sebesar DPP + Ongkir saja (PPN dipungut langsung oleh bendaharawan).
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="p-3 border rounded bg-light" style="font-size:12.5px;">
                                <div class="d-flex justify-content-between mb-1"><span>Sub Total:</span><strong class="acc-num" id="sumSub">0,00</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span>Diskon:</span><strong class="acc-num text-danger" id="sumDisc">0,00</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span>DPP Harga Jual:</span><strong class="acc-num" id="sumDpp">0,00</strong></div>
                                <div class="d-flex justify-content-between mb-1 text-muted"><span>DPP Nilai Lain (11/12):</span><span class="acc-num" id="sumDppLain">0,00</span></div>
                                <div class="d-flex justify-content-between mb-1"><span>PPN (<span id="sumPpnLbl">12%</span>):</span><strong class="acc-num" id="sumPpn">0,00</strong></div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span>Ongkos Kirim:</span>
                                    <input type="number" step="0.01" class="form-control form-control-sm text-right" style="width:140px;" name="ongkir" id="inv_ongkir" value="0">
                                </div>
                                <div class="d-flex justify-content-between border-top pt-2" style="font-size:14.5px;">
                                    <strong>Grand Total:</strong>
                                    <strong class="acc-num text-danger" id="sumGrand">0,00</strong>
                                </div>
                                <div class="d-flex justify-content-between text-success mt-1" id="rowDpPotong" style="display:none !important;">
                                    <span>Potongan DP / Faktur di Muka:</span>
                                    <strong class="acc-num" id="sumDpPotong">- 0,00</strong>
                                </div>
                                <div class="d-flex justify-content-between text-primary mt-1" id="rowPiutangTagih" style="display:none !important;">
                                    <strong>Piutang Ditagihkan (Net):</strong>
                                    <strong class="acc-num" id="sumPiutangTagih">0,00</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Accurate Online Right Vertical Action Rail -->
                <div class="aol-action-rail">
                    <button type="button" class="aol-rail-btn aol-rail-save" id="btnSaveInvPost" title="Simpan &amp; Posting Faktur"><i class="fas fa-save"></i></button>
                    <div class="aol-rail-cap" id="lblRailSave">Simpan</div>

                    <div class="btn-group dropleft" id="invFormPrintGroup" style="width:100%;">
                        <button type="button" class="aol-rail-btn aol-rail-print dropdown-toggle" data-toggle="dropdown" id="btnInvFormPrint" title="Cetak Faktur"><i class="fas fa-file-alt"></i></button>
                        <div class="dropdown-menu" style="font-size:12px;min-width:255px;">
                            <h6 class="dropdown-header py-1">Desain Cetakan (Accurate Style)</h6>
                            <a class="dropdown-item inv-form-print-item" href="javascript:void(0);" data-tpl="ppn_ttd_cap"><i class="fas fa-print text-primary mr-1"></i> Faktur Penjualan (PPN) (TTD + Cap)</a>
                            <a class="dropdown-item inv-form-print-item" href="javascript:void(0);" data-tpl="ppn_ttd"><i class="fas fa-print text-info mr-1"></i> Faktur Penjualan (PPN) (TTD)</a>
                            <a class="dropdown-item inv-form-print-item" href="javascript:void(0);" data-tpl="english_ttd_cap"><i class="fas fa-print text-primary mr-1"></i> Faktur Penjualan (english) (TTD + Cap)</a>
                            <div class="dropdown-divider"></div>
                            <h6 class="dropdown-header py-1">Desain Cetak Lainnya</h6>
                            <a class="dropdown-item inv-form-print-item" href="javascript:void(0);" data-tpl="non_ppn_ttd_cap"><i class="fas fa-file-invoice text-success mr-1"></i> Faktur Penjualan Non PPN (TTD + Cap)</a>
                            <a class="dropdown-item inv-form-print-item" href="javascript:void(0);" data-tpl="non_ppn_ttd"><i class="fas fa-file-invoice text-secondary mr-1"></i> Faktur Penjualan Non PPN (TTD)</a>
                            <a class="dropdown-item inv-form-print-item" href="javascript:void(0);" data-tpl="webinar_pajak"><i class="fas fa-landmark text-warning mr-1"></i> Faktur Penjualan Webinar Setara Faktur Pajak</a>
                            <a class="dropdown-item inv-form-print-item" href="javascript:void(0);" data-tpl="ppn_polos"><i class="far fa-file-alt text-muted mr-1"></i> Faktur Penjualan (PPN) (Polos)</a>
                            <a class="dropdown-item inv-form-print-item" href="javascript:void(0);" data-tpl="english_ttd"><i class="fas fa-globe text-info mr-1"></i> Faktur Penjualan (english) (TTD)</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item inv-form-print-item" href="javascript:void(0);" data-tpl="__batch__"><i class="fas fa-barcode text-dark mr-1"></i> Faktur + Batch &amp; Exp Date</a>
                            <a class="dropdown-item inv-form-print-item" href="javascript:void(0);" data-tpl="__kwitansi__"><i class="fas fa-receipt text-success mr-1"></i> Cetak Kwitansi (Receipt)</a>
                        </div>
                    </div>
                    <div class="aol-rail-cap">Cetak</div>

                    <button type="button" class="aol-rail-btn aol-rail-new" id="btnNewInvInline" title="Buat Faktur Baru"><i class="fas fa-plus"></i></button>
                    <div class="aol-rail-cap">Baru</div>
                </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tarik PO Masuk -->
<div class="modal fade" id="modalPullPo" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header"><h5 class="modal-title">Tarik Dari PO Masuk (Office)</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body acc-table-wrap">
                <table class="acc-table">
                    <thead><tr><th>Tanggal</th><th>No. PO</th><th>Customer</th><th class="text-right">Nominal PO</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($po_list as $po): ?>
                            <tr>
                                <td><?= $po->tanggal_po ? date('d/m/Y', strtotime($po->tanggal_po)) : '-' ?></td>
                                <td class="acc-code"><?= htmlspecialchars($po->no_po) ?></td>
                                <td><?= htmlspecialchars($po->nama_customer) ?></td>
                                <td class="acc-num">Rp <?= number_format((float) ($po->nominal_total_akhir ?: $po->nominal_po), 0, ',', '.') ?></td>
                                <td><button type="button" class="btn btn-sm btn-primary btn-choose-po" data-id="<?= (int) $po->id_po ?>">Pilih</button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tarik Proforma Invoice -->
<div class="modal fade" id="modalPullProforma" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header"><h5 class="modal-title">Tarik Dari Proforma Invoice (Menunggu Pembayaran)</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body acc-table-wrap">
                <table class="acc-table">
                    <thead><tr><th>Tanggal</th><th>No. Proforma</th><th>No. PO</th><th>Customer</th><th class="text-right">Grand Total</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php if (empty($proforma_list)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada Proforma Invoice aktif yang menunggu diterbitkan ke Faktur Penjualan.</td></tr>
                        <?php else: foreach ($proforma_list as $pf): ?>
                            <tr>
                                <td><?= $pf->tgl_invoice ? date('d/m/Y', strtotime($pf->tgl_invoice)) : '-' ?></td>
                                <td class="acc-code font-weight-bold"><?= htmlspecialchars($pf->no_invoice) ?></td>
                                <td><?= htmlspecialchars($pf->no_po ?: '-') ?></td>
                                <td><?= htmlspecialchars($pf->nama_customer ?: '-') ?></td>
                                <td class="acc-num"><?= htmlspecialchars($pf->currency_code ?: 'IDR') ?> <?= number_format(round((float) $pf->grand_total_dec), 0, ',', '.') ?></td>
                                <td><button type="button" class="btn btn-sm btn-info btn-choose-proforma" data-id="<?= (int) $pf->id_invoice ?>">Pilih</button></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tarik Surat Jalan -->
<div class="modal fade" id="modalPullSj" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header"><h5 class="modal-title">Tarik Dari Pengeluaran Barang / Surat Jalan</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body acc-table-wrap">
                <table class="acc-table">
                    <thead><tr><th>Tanggal</th><th>No. Pengiriman (SJ)</th><th>No. PO</th><th>Customer</th><th>Gudang</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($sj_list as $sj): ?>
                            <tr>
                                <td><?= $sj->tgl_keluar ? date('d/m/Y', strtotime($sj->tgl_keluar)) : '-' ?></td>
                                <td class="acc-code"><?= htmlspecialchars($sj->no_pengiriman) ?></td>
                                <td><?= htmlspecialchars($sj->no_po ?: '-') ?></td>
                                <td><?= htmlspecialchars($sj->nama_customer) ?></td>
                                <td><?= htmlspecialchars($sj->nama_gudang) ?></td>
                                <td><button type="button" class="btn btn-sm btn-success btn-choose-sj" data-id="<?= (int) $sj->id_pengeluaran_barang ?>">Pilih</button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Update Data Pajak Customer -->
<div class="modal fade" id="modalCustTax" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header acc-modal-header"><h5 class="modal-title">Data Pajak Coretax & Termin Customer</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <form id="formCustTax">
                <input type="hidden" name="id_customer" id="ct_id">
                <div class="modal-body">
                    <div class="form-group"><label class="acc-form-label">NPWP 16 Digit</label><input type="text" class="form-control" name="npwp_16" id="ct_npwp"></div>
                    <div class="form-group"><label class="acc-form-label">NIK (jika non-NPWP)</label><input type="text" class="form-control" name="nik" id="ct_nik"></div>
                    <div class="form-group"><label class="acc-form-label">NITKU 22 Digit</label><input type="text" class="form-control" name="nitku_22" id="ct_nitku"></div>
                    <div class="row">
                        <div class="col-md-6 form-group"><label class="acc-form-label">Kode Pajak Default</label>
                            <select class="form-control" name="kode_trx_pajak_default" id="ct_kode">
                                <option value="04">04 - DPP Nilai Lain</option><option value="01">01 - Umum</option><option value="02">02 - Bendaharawan</option><option value="03">03 - Pemungut Lain</option><option value="07">07 - Tidak Dipungut</option><option value="08">08 - Dibebaskan</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group"><label class="acc-form-label">Termin (Hari)</label><input type="number" class="form-control" name="termin_hari" id="ct_termin" value="30"></div>
                    </div>
                    <div class="form-group mb-0"><label class="acc-form-label">Alamat Faktur Pajak</label><textarea class="form-control" name="alamat_pajak" id="ct_alamat" rows="2"></textarea></div>
                </div>
                <div class="modal-footer bg-light"><button type="button" class="btn-acc-outline" data-dismiss="modal">Batal</button><button type="submit" class="btn-acc-primary">Simpan Data Pajak</button></div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var isProformaMenu = <?= $isProformaMenu ? 'true' : 'false' ?>;
    var tarifPpnPref = <?= (float) ($pengaturan->tarif_ppn ?? 12.0) ?>;
    var useDppLainPref = <?= (int) ($pengaturan->gunakan_dpp_nilai_lain ?? 1) === 1 ? 'true' : 'false' ?>;
    var barangList = <?= json_encode(array_map(function($b) {
        return ['id' => (int) $b->id_barang, 'text' => $b->kode_barang . ' - ' . $b->nama_barang];
    }, $barang_list)) ?>;

    if ($.fn.select2) {
        $('#inv_customer').select2({ width: '100%' });
    }

    function esc(s) {
        if (s === null || s === undefined) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function fmtNum(v) {
        return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }
    function roundCur(v, isIdr) {
        var n = Number((Number(v || 0)).toFixed(6));
        return isIdr ? Math.round(n) : (Math.round(n * 100) / 100);
    }

    function buildBarangOpts(selId) {
        var h = '<option value="">-- Pilih Barang --</option>';
        barangList.forEach(function(b) {
            h += '<option value="' + b.id + '" ' + (parseInt(selId || 0, 10) === b.id ? 'selected' : '') + '>' + esc(b.text) + '</option>';
        });
        return h;
    }

    function addInvRow(d) {
        d = d || {};
        var tr = $('<tr>' +
            '<td><select class="form-control form-control-sm inv-brg" name="line_id_barang[]">' + buildBarangOpts(d.id_barang) + '</select>' +
            '<input type="hidden" name="line_id_pb[]" value="' + (d.id_pb || 0) + '"><input type="hidden" name="line_id_dbk[]" value="' + (d.id_dbk || 0) + '"></td>' +
            '<td><input type="number" step="1" min="0" class="form-control form-control-sm text-right inv-qty" name="line_qty[]" value="' + (d.qty || 1) + '"></td>' +
            '<td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-right inv-harga" name="line_harga[]" value="' + (d.harga || 0) + '"></td>' +
            '<td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-right inv-disc" name="line_discount[]" value="' + (d.discount || 0) + '"></td>' +
            '<td class="acc-num font-weight-bold inv-line-net">0,00</td>' +
            '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-del-invrow"><i class="fas fa-times"></i></button></td>' +
            '</tr>');
        $('#tbodyInvLines').append(tr);
        if ($.fn.select2) tr.find('.inv-brg').select2({ width: '100%' });
        recalcInv();
    }

    function recalcInv() {
        var isIdr = (($('#inv_curr').val() || 'IDR').toUpperCase() === 'IDR');
        var sub = 0, disc = 0;
        $('#tbodyInvLines tr').each(function() {
            var q = Math.max(0, parseFloat($(this).find('.inv-qty').val() || 0));
            var p = Math.max(0, parseFloat($(this).find('.inv-harga').val() || 0));
            var d = roundCur(Math.max(0, parseFloat($(this).find('.inv-disc').val() || 0)), isIdr);
            var gross = roundCur(q * p, isIdr);
            var net = roundCur(Math.max(0, gross - d), isIdr);
            sub = roundCur(sub + gross, isIdr);
            disc = roundCur(disc + d, isIdr);
            $(this).find('.inv-line-net').text(fmtNum(net));
        });
        var netBase = roundCur(Math.max(0, sub - disc), isIdr);
        var modePajak = $('#inv_mode_pajak').val() || 'PPN_EXCLUDE';
        var jenisFaktur = $('#inv_jenis_faktur').val() || 'REGULER';
        var kode = $('#inv_kode_pajak').val() || '04';
        var optPersen = parseFloat($('#inv_tarif_pajak option:selected').data('persen'));
        var rate = (modePajak === 'NON_PPN' || optPersen === 0) ? 0 : tarifPpnPref;
        var ongkir = roundCur(Math.max(0, parseFloat($('#inv_ongkir').val() || 0)), isIdr);
        var dpPotong = roundCur(Math.max(0, parseFloat($('#inv_dp_potong').val() || 0)), isIdr);
        var pemungut = (modePajak !== 'NON_PPN') && (kode === '02' || kode === '03');

        // Disable Coretax code selector when Non-PPN
        $('#inv_kode_pajak').prop('disabled', modePajak === 'NON_PPN');

        // Proforma / Faktur di Muka helper banner
        if (jenisFaktur === 'PROFORMA') {
            $('#invProformaAlertText').text('Proforma Invoice: Bersifat penagihan awal (Non-Jurnal, tidak masuk GL maupun Coretax). Gunakan "Konversi ke Faktur Final" setelah disetujui/dikirim.');
            $('#invProformaAlert').show();
            $('#btnSaveInvPost, #lblRailSave').hide();
        } else if (jenisFaktur === 'FAKTUR_DIMUKA') {
            $('#invProformaAlertText').text('Faktur di Muka / DP: Saat diposting, jurnal otomatis dicatat ke Uang Muka Penjualan (Pendapatan Diterima di Muka) tanpa mengurangi HPP/stok.');
            $('#invProformaAlert').show();
            $('#btnSaveInvPost, #lblRailSave').toggle(currentInvCanEdit);
        } else {
            $('#invProformaAlert').hide();
            $('#btnSaveInvPost, #lblRailSave').toggle(currentInvCanEdit);
        }

        var dpp = netBase, dppLain = 0, ppn = 0, grand = 0, tagih = 0;
        if (modePajak === 'NON_PPN' || kode === '07' || kode === '08' || rate === 0) {
            dpp = netBase; dppLain = 0; ppn = 0;
            grand = roundCur(dpp + ongkir, isIdr);
            tagih = roundCur(Math.max(0, grand - dpPotong), isIdr);
        } else if (modePajak === 'PPN_INCLUDE') {
            var useLain = (kode === '04' || (useDppLainPref && pemungut));
            var effRate = useLain ? ((rate / 100) * (11 / 12)) : (rate / 100);
            var grossDpp = roundCur(netBase / (1 + effRate), isIdr);
            dpp = roundCur(Math.max(0, grossDpp - dpPotong), isIdr);
            var dppLainExactInc = useLain ? (dpp * (11 / 12)) : dpp;
            dppLain = roundCur(dppLainExactInc, isIdr);
            ppn = dpPotong > 0 ? roundCur(dppLainExactInc * (rate / 100), isIdr) : roundCur(netBase - grossDpp, isIdr);
            grand = dpPotong > 0 ? roundCur(dpp + ppn + ongkir, isIdr) : roundCur(netBase + ongkir, isIdr);
            tagih = pemungut ? roundCur(dpp + ongkir, isIdr) : roundCur(dpp + ppn + ongkir, isIdr);
        } else if (kode === '04' || (useDppLainPref && pemungut)) {
            dpp = roundCur(Math.max(0, netBase - dpPotong), isIdr);
            var dppLainExact = dpp * (11 / 12);
            dppLain = roundCur(dppLainExact, isIdr);
            ppn = roundCur(dppLainExact * (rate / 100), isIdr);
            grand = roundCur(dpp + ppn + ongkir, isIdr);
            tagih = pemungut ? roundCur(dpp + ongkir, isIdr) : grand;
        } else {
            dpp = roundCur(Math.max(0, netBase - dpPotong), isIdr);
            dppLain = dpp;
            ppn = roundCur(dpp * (rate / 100), isIdr);
            grand = roundCur(dpp + ppn + ongkir, isIdr);
            tagih = pemungut ? roundCur(dpp + ongkir, isIdr) : grand;
        }

        $('#sumSub').text(fmtNum(sub));
        $('#sumDisc').text(fmtNum(disc));
        $('#sumDpp').text(fmtNum(dpp));
        $('#sumDppLain').text(fmtNum(dppLain));
        $('#sumPpnLbl').text(modePajak === 'NON_PPN' ? 'Non-PPN 0%' : (modePajak === 'PPN_INCLUDE' ? rate + '% Incl.' : rate + '%'));
        $('#sumPpn').text(fmtNum(ppn));
        $('#sumGrand').text(fmtNum(grand));

        if (dpPotong > 0) {
            $('#rowDpPotong').attr('style', 'display:flex !important;');
            $('#sumDpPotong').text('- ' + fmtNum(dpPotong));
        } else {
            $('#rowDpPotong').attr('style', 'display:none !important;');
        }

        if (pemungut || dpPotong > 0) {
            if (pemungut) $('#invPemungutAlert').show(); else $('#invPemungutAlert').hide();
            $('#rowPiutangTagih').attr('style', 'display:flex !important;');
            $('#sumPiutangTagih').text(fmtNum(tagih));
        } else {
            $('#invPemungutAlert').hide();
            $('#rowPiutangTagih').attr('style', 'display:none !important;');
        }
        window.__currentInvTagih = tagih;
        recalcCicilanSummary();
    }

    function addMonthsSafeJs(ymd, addM) {
        var p = String(ymd || '<?= date('Y-m-d') ?>').split('-');
        var y = parseInt(p[0], 10) || <?= (int) date('Y') ?>;
        var m = (parseInt(p[1], 10) || 1) - 1;
        var d = parseInt(p[2], 10) || 1;
        var totM = y * 12 + m + parseInt(addM || 0, 10);
        var ny = Math.floor(totM / 12);
        var nm = ((totM % 12) + 12) % 12;
        var maxD = new Date(ny, nm + 1, 0).getDate();
        var nd = Math.min(d, maxD);
        return ny + '-' + String(nm + 1).padStart(2, '0') + '-' + String(nd).padStart(2, '0');
    }

    function renderCicilanEmptyIfNeeded() {
        if ($('#tbodyInvCicilan tr.cicil-row').length === 0) {
            $('#tbodyInvCicilan').html('<tr class="cicil-empty-row"><td colspan="6" class="text-center text-muted py-3">Belum ada jadwal cicilan (1x jatuh tempo normal). Isi tenor misal <strong>12</strong> lalu klik <strong>Auto-Generate Jadwal</strong> untuk JT bertahap.</td></tr>');
        }
    }

    function renumberCicilanRows() {
        $('#tbodyInvCicilan tr.cicil-row').each(function(idx) {
            $(this).find('.cicil-no').text('Ke-' + (idx + 1));
        });
    }

    function recalcCicilanSummary() {
        var cnt = 0, sum = 0;
        $('#tbodyInvCicilan tr.cicil-row').each(function() {
            cnt++;
            sum += parseFloat($(this).find('.cicil-nom').val() || 0);
        });
        if (cnt > 0) {
            $('#badgeInvCicilCnt').text(cnt + 'x').show();
        } else {
            $('#badgeInvCicilCnt').hide().text('0');
        }
        $('#sumCicilTotal').text(fmtNum(sum));
        var targetTagih = Number(window.__currentInvTagih || 0);
        if (cnt === 0) {
            $('#sumCicilDiffBadge').html('');
        } else if (Math.abs(sum - targetTagih) <= 1) {
            $('#sumCicilDiffBadge').html('<span class="badge badge-success">Sesuai Tagihan</span>');
        } else {
            var diff = sum - targetTagih;
            $('#sumCicilDiffBadge').html('<span class="badge badge-warning">Selisih ' + (diff > 0 ? '+' : '') + fmtNum(diff) + '</span>');
        }
    }

    function addCicilRow(r) {
        r = r || {};
        $('#tbodyInvCicilan .cicil-empty-row').remove();
        var st = String(r.status_termin || '').toUpperCase();
        var stHtml = '<span class="badge badge-light border text-muted">-</span>';
        if (st === 'LUNAS') stHtml = '<span class="badge badge-success">LUNAS</span>';
        else if (st === 'SEBAGIAN') stHtml = '<span class="badge badge-warning">SEBAGIAN (' + fmtNum(r.terbayar_orig || 0) + ')</span>';
        else if (st === 'JATUH TEMPO') stHtml = '<span class="badge badge-danger">JATUH TEMPO</span>';
        else if (st === 'BELUM JT') stHtml = '<span class="badge badge-info">BELUM JT</span>';
        var isIdr = ($('#inv_curr').val() || 'IDR') === 'IDR';
        var nomVal = r.nominal_orig !== undefined ? (isIdr ? Math.round(Number(r.nominal_orig || 0)) : Number(r.nominal_orig || 0)) : 0;
        var tr = $('<tr class="cicil-row">' +
            '<td class="text-center font-weight-bold cicil-no"></td>' +
            '<td><input type="date" class="form-control form-control-sm cicil-tgl" name="cicilan_tgl[]" value="' + esc(r.tgl_jatuh_tempo || '') + '"></td>' +
            '<td><input type="number" step="' + (isIdr ? '1' : '0.01') + '" min="0" class="form-control form-control-sm text-right cicil-nom" name="cicilan_nominal[]" value="' + nomVal + '"></td>' +
            '<td><input type="text" class="form-control form-control-sm cicil-ket" name="cicilan_ket[]" value="' + esc(r.keterangan || '') + '" placeholder="Misal: Cicilan 1/12"></td>' +
            '<td class="text-center">' + stHtml + '</td>' +
            '<td><button type="button" class="btn btn-sm btn-outline-danger btn-del-cicil">&times;</button></td>' +
            '</tr>');
        $('#tbodyInvCicilan').append(tr);
        renumberCicilanRows();
        recalcCicilanSummary();
    }

    function renderInvoiceHistory(inv) {
        if (!inv || !inv.id_invoice) {
            $('#invHistEmptyState').show();
            $('#invHistContent').hide();
            $('#badgeInvHistCnt').hide().text('0');
            return;
        }
        $('#invHistEmptyState').hide();
        $('#invHistContent').show();

        var curr = esc(inv.currency_code || 'IDR');
        var fmtDmy = function(ymd) {
            if (!ymd || ymd === '0000-00-00') return '-';
            var p = String(ymd).substring(0, 10).split('-');
            return p.length === 3 ? (p[2] + '/' + p[1] + '/' + p[0]) : ymd;
        };

        var pays = inv.payment_history || [];
        var dps  = inv.dp_allocations || [];
        var rets = inv.return_history || [];
        var dels = inv.delivery_history || [];

        var sumDpAlloc = 0;
        dps.forEach(function(d) { sumDpAlloc += parseFloat(d.nominal_pakai_orig || 0); });
        var sumArPay = 0;
        pays.forEach(function(p) { sumArPay += parseFloat(p.jumlah_bayar_orig || 0); });

        var totalFaktur = parseFloat(inv.grand_total_dec || 0);
        var uangMuka    = parseFloat(inv.dp_potong_dec || 0) + sumDpAlloc;
        var pembayaran  = sumArPay > 0 ? sumArPay : Math.max(0, parseFloat(inv.total_terbayar_dec || 0) - sumDpAlloc);
        var returAmt    = parseFloat(inv.total_retur_dec || 0);
        var sisaPiutang = parseFloat(inv.sisa_piutang_dec || 0);

        var stLabel = 'Draft', stClass = 'badge-secondary', stampTxt = '', stampClr = '#64748b';
        if (inv.status_posting === 'VOID') {
            stLabel = 'VOID'; stClass = 'badge-danger'; stampTxt = 'VOID'; stampClr = '#c62828';
        } else if (inv.status_posting === 'POSTED') {
            if (inv.status_bayar === 'PAID' || sisaPiutang <= 0.01) {
                stLabel = 'Lunas'; stClass = 'badge-success'; stampTxt = 'LUNAS'; stampClr = '#2e7d32';
            } else if (inv.status_bayar === 'PARTIAL' || pembayaran > 0.009 || uangMuka > 0.009) {
                stLabel = 'Belum Lunas (Sebagian)'; stClass = 'badge-warning'; stampTxt = 'BELUM<br>LUNAS'; stampClr = '#d97706';
            } else {
                stLabel = 'Belum Lunas'; stClass = 'badge-warning'; stampTxt = 'BELUM<br>LUNAS'; stampClr = '#64748b';
            }
        }

        var sumHtml = '' +
            '<tr class="border-bottom"><td class="text-muted">Total</td><td class="text-right font-weight-bold acc-num">' + curr + ' ' + fmtNum(totalFaktur) + '</td></tr>' +
            '<tr class="border-bottom"><td class="text-muted">Uang Muka</td><td class="text-right acc-num">' + curr + ' ' + fmtNum(uangMuka) + '</td></tr>' +
            '<tr class="border-bottom"><td class="text-muted">Pembayaran</td><td class="text-right font-weight-bold text-success acc-num">' + curr + ' ' + fmtNum(pembayaran) + '</td></tr>' +
            '<tr class="border-bottom"><td class="text-muted">Retur</td><td class="text-right text-danger acc-num">' + curr + ' ' + fmtNum(returAmt) + '</td></tr>' +
            '<tr class="border-bottom"><td class="text-muted">Piutang (Sisa)</td><td class="text-right font-weight-bold text-danger acc-num">' + curr + ' ' + fmtNum(sisaPiutang) + '</td></tr>' +
            '<tr class="border-bottom"><td class="text-muted">Status</td><td class="text-right"><span class="badge ' + stClass + ' px-2 py-1">' + stLabel + '</span></td></tr>';
        if (inv.id_jurnal && inv.no_jurnal) {
            sumHtml += '<tr class="border-bottom"><td class="text-muted">Jurnal GL</td><td class="text-right"><a href="' + baseUrl + 'acc_jurnal?view_id=' + inv.id_jurnal + '" class="font-weight-bold">' + esc(inv.no_jurnal) + '</a></td></tr>';
        }
        if (inv.posted_by_name) {
            sumHtml += '<tr class="border-bottom"><td class="text-muted">Diposting oleh</td><td class="text-right">' + esc(inv.posted_by_name) + '</td></tr>';
        }
        if (inv.posted_at) {
            sumHtml += '<tr><td class="text-muted">Waktu Posting</td><td class="text-right">' + esc(inv.posted_at) + '</td></tr>';
        }
        $('#tbodyInvInfoSummary').html(sumHtml);

        if (stampTxt) {
            $('#invStatusStamp').html(stampTxt).css({ display: 'flex', color: stampClr, borderColor: stampClr });
        } else {
            $('#invStatusStamp').hide();
        }

        if (inv.status_posting === 'POSTED' && inv.status_bayar !== 'PAID' && sisaPiutang > 0.01) {
            $('#btnHistReceiveAr').attr('href', baseUrl + 'acc_piutang?id_customer=' + inv.id_customer + '&id_invoice=' + inv.id_invoice).show();
        } else {
            $('#btnHistReceiveAr').hide();
        }

        var payHtml = '';
        pays.forEach(function(p) {
            var link = p.id_jurnal ? (baseUrl + 'acc_jurnal?view_id=' + p.id_jurnal) : (baseUrl + 'acc_piutang');
            var sub  = fmtDmy(p.tgl_pembayaran) + (p.nama_kas_bank ? (' &bull; ' + esc(p.nama_kas_bank)) : '') + (p.metode_bayar ? (' (' + esc(p.metode_bayar) + ')') : '');
            payHtml += '<div class="d-flex justify-content-between align-items-start py-2 border-bottom">' +
                '<div><a href="' + link + '" class="font-weight-bold text-primary acc-code">' + esc(p.no_pembayaran) + '</a><div class="small text-muted">' + sub + '</div></div>' +
                '<div class="font-weight-bold acc-num text-right">' + esc(p.currency_code || curr) + ' ' + fmtNum(p.jumlah_bayar_orig) + '</div>' +
                '</div>';
        });
        dps.forEach(function(d) {
            var link = d.id_jurnal ? (baseUrl + 'acc_jurnal?view_id=' + d.id_jurnal) : (baseUrl + 'acc_uang_muka');
            payHtml += '<div class="d-flex justify-content-between align-items-start py-2 border-bottom">' +
                '<div><a href="' + link + '" class="font-weight-bold text-info acc-code">' + esc(d.no_dokumen) + '</a> <span class="badge badge-info">Uang Muka</span><div class="small text-muted">' + fmtDmy(d.tgl_alokasi) + '</div></div>' +
                '<div class="font-weight-bold acc-num text-right">' + esc(d.currency_code || curr) + ' ' + fmtNum(d.nominal_pakai_orig) + '</div>' +
                '</div>';
        });
        $('#invPayHistoryList').html(payHtml || '<div class="text-muted small py-2">Belum ada penerimaan pembayaran untuk faktur ini.</div>');

        var delHtml = '';
        dels.forEach(function(dl) {
            delHtml += '<div class="d-flex justify-content-between align-items-start py-2 border-bottom">' +
                '<div><span class="font-weight-bold text-primary acc-code">' + esc(dl.no_pengiriman || ('SJ #' + dl.id_pengeluaran_barang)) + '</span><div class="small text-muted">' + fmtDmy(dl.tgl_keluar) + (dl.nama_gudang ? (' &bull; ' + esc(dl.nama_gudang)) : '') + '</div></div>' +
                '<span class="badge badge-light border">Terkirim</span>' +
                '</div>';
        });
        $('#invDeliveryHistoryList').html(delHtml || '<div class="text-muted small py-2">Belum ada riwayat pengiriman (Surat Jalan) yang terhubung.</div>');

        var kwts = inv.kwitansi_history || [];
        if (kwts.length) {
            var kwtHtml = '';
            kwts.forEach(function(kw) {
                kwtHtml += '<div class="d-flex justify-content-between align-items-start py-2 border-bottom">' +
                    '<div><a href="' + baseUrl + 'acc_kwitansi/print_kwitansi/' + kw.id + '" target="_blank" class="font-weight-bold text-success acc-code">' + esc(kw.no_kwitansi) + '</a> <span class="badge badge-light border">' + esc(kw.kategori || 'KWITANSI') + '</span><div class="small text-muted">' + fmtDmy(kw.tgl_kwitansi) + ' &bull; ' + esc(kw.untuk_pembayaran || '') + '</div></div>' +
                    '<div class="font-weight-bold acc-num text-right text-nowrap">' + esc(kw.currency_code || curr) + ' ' + fmtNum(kw.nominal) + '</div>' +
                    '</div>';
            });
            $('#invKwitansiHistoryList').html(kwtHtml);
            $('#invKwitansiHistoryCard').show();
        } else {
            $('#invKwitansiHistoryCard').hide();
        }

        var fpDocs = inv.faktur_pajak_docs || [];
        if (fpDocs.length) {
            var fpHtml = '';
            fpDocs.forEach(function(fd, idx) {
                var lbl = fd.ket ? fd.ket : ('Faktur Pajak #' + (idx + 1));
                fpHtml += '<div class="d-flex justify-content-between align-items-center py-1 border-bottom">' +
                    '<span><i class="fas fa-file-pdf text-danger mr-1"></i><strong>' + esc(lbl) + '</strong></span>' +
                    '<a href="' + esc(fd.url) + '" target="_blank" rel="noopener" class="btn btn-xs btn-outline-info"><i class="fas fa-external-link-alt mr-1"></i>Buka File</a>' +
                    '</div>';
            });
            $('#invFakturPajakDocsList').html(fpHtml);
            $('#invFakturPajakDocsCard').show();
        } else {
            $('#invFakturPajakDocsCard').hide();
        }

        if (rets.length) {
            var retHtml = '';
            rets.forEach(function(rt) {
                var rLink = rt.id_jurnal ? (baseUrl + 'acc_jurnal?view_id=' + rt.id_jurnal) : (baseUrl + 'acc_retur_jual');
                retHtml += '<div class="d-flex justify-content-between align-items-start py-2 border-bottom">' +
                    '<div><a href="' + rLink + '" class="font-weight-bold text-danger acc-code">' + esc(rt.no_retur) + '</a><div class="small text-muted">' + fmtDmy(rt.tgl_retur) + (rt.alasan ? (' &bull; ' + esc(rt.alasan)) : '') + '</div></div>' +
                    '<div class="font-weight-bold text-danger acc-num text-right">' + curr + ' ' + fmtNum(rt.total_retur_idr) + '</div>' +
                    '</div>';
            });
            $('#invReturnHistoryList').html(retHtml);
            $('#invReturnHistoryCard').show();
        } else {
            $('#invReturnHistoryCard').hide();
        }

        var histCount = pays.length + dps.length;
        if (histCount > 0) {
            $('#badgeInvHistCnt').text(histCount).show();
        } else {
            $('#badgeInvHistCnt').hide().text('0');
        }
    }

    var currentInvCanEdit = true;
    function showForm(inv, initialTab) {
        $('#panelInvList').hide();
        $('#panelInvForm').show();
        $('#btnToggleInvMode').html('<i class="fas fa-list"></i> Kembali ke Daftar');
        $('#tbodyInvLines').empty();
        var targetTab = initialTab || 'ftab-items';
        $('#invFormTabs .acc-tab-btn').removeClass('active').filter('[data-tab="' + targetTab + '"]').addClass('active');
        $('#panelInvForm .acc-tab-pane').removeClass('active');
        $('#' + targetTab).addClass('active');

        if (inv) {
            var isVoidInv   = (inv.status_posting === 'VOID');
            var isPostedInv = (inv.status_posting === 'POSTED');
            var isPfDoc     = String(inv.jenis_faktur || '').toUpperCase() === 'PROFORMA';
            var hasPayOrRet = (parseFloat(inv.total_terbayar_dec || 0) > 0.009 || parseFloat(inv.total_retur_dec || 0) > 0.009);
            var canEditInv  = !isVoidInv && (!isPostedInv || !hasPayOrRet);
            currentInvCanEdit = canEditInv;
            var docLabel = isPfDoc ? 'Proforma: ' : 'Faktur: ';
            var stDisp   = isPfDoc ? (isVoidInv ? 'BATAL' : 'PROFORMA') : inv.status_posting;
            $('#invFormTitle').html('<i class="fas ' + (isPfDoc ? 'fa-file-alt text-info' : 'fa-file-invoice text-danger') + '"></i> ' + docLabel + esc(inv.no_invoice) + ' <span class="badge ' + (isPostedInv ? 'badge-success' : (isVoidInv ? 'badge-danger' : (isPfDoc ? 'badge-info' : 'badge-warning'))) + ' ml-1">' + esc(stDisp) + '</span>');
            $('#btnSaveInvDraft, #btnSaveInvPost, #lblRailSave').toggle(canEditInv);
            if (isPostedInv && canEditInv) {
                $('#btnSaveInvPost').attr('title', 'Simpan Revisi & Posting Ulang Faktur');
                $('#lblRailSave').text('Revisi');
                $('#btnSaveInvDraft').html('<i class="fas fa-undo mr-1"></i>Jadikan Draft');
                $('#invReviseBanner').removeClass('alert-warning alert-danger').addClass('alert-info')
                    .html('<i class="fas fa-edit mr-1"></i> <strong>Mode Revisi Faktur POSTED:</strong> Anda bisa langsung mengubah data lalu klik <strong>Revisi</strong> (jurnal GL lama otomatis dibalik &amp; diposting ulang dengan nomor faktur yang sama).').show();
            } else if (isPostedInv && hasPayOrRet) {
                $('#invReviseBanner').removeClass('alert-info alert-danger').addClass('alert-warning')
                    .html('<i class="fas fa-lock mr-1"></i> <strong>Terkunci:</strong> Faktur sudah memiliki pembayaran atau retur aktif. Void pembayaran/retur terlebih dahulu jika ingin melakukan revisi.').show();
            } else if (isVoidInv) {
                $('#invReviseBanner').removeClass('alert-info alert-warning').addClass('alert-danger')
                    .html('<i class="fas fa-ban mr-1"></i> <strong>' + (isPfDoc ? 'Proforma BATAL' : 'Faktur VOID') + ':</strong> Tidak dapat diedit.').show();
            } else {
                $('#btnSaveInvPost').attr('title', 'Simpan & Posting Faktur');
                $('#lblRailSave').text('Simpan');
                $('#btnSaveInvDraft').html('<i class="fas fa-save mr-1"></i>' + (isPfDoc ? 'Simpan Proforma' : 'Simpan Draft'));
                $('#invReviseBanner').hide();
            }
            if (isPostedInv && inv.status_bayar !== 'PAID' && parseFloat(inv.sisa_piutang_dec || 0) > 0.01) {
                $('#btnProsesTerimaAr').attr('href', baseUrl + 'acc_piutang?id_customer=' + inv.id_customer + '&id_invoice=' + inv.id_invoice).show();
            } else {
                $('#btnProsesTerimaAr').hide();
            }
            $('#inv_id').val(inv.id_invoice);
            $('#inv_divisi').val(inv.id_divisi || '');
            $('#inv_id_po_masuk').val(inv.id_po_masuk || 0);
            $('#inv_id_induk').val(inv.id_faktur_induk || 0);
            $('#inv_jenis_faktur').val(inv.jenis_faktur || 'REGULER');
            $('#inv_mode_pajak').val(inv.mode_pajak || 'PPN_EXCLUDE');
            $('#inv_dp_potong').val(inv.dp_potong_dec || 0);
            $('#inv_default_tpl').val(inv.default_print_template || 'ppn_ttd_cap');
            if (inv.id_customer && !$('#inv_customer option[value="' + inv.id_customer + '"]').length) {
                $('#inv_customer').append($('<option>', { value: inv.id_customer, text: inv.nama_customer || ('Customer #' + inv.id_customer) }));
            }
            $('#inv_customer').val(inv.id_customer).trigger('change.select2');
            $('#inv_tgl').val(inv.tgl_invoice);
            $('#inv_no').val(inv.no_invoice);
            $('#inv_nopo').val(inv.no_po || '');
            $('#inv_kode_pajak').val((inv.kode_trx_pajak && inv.kode_trx_pajak !== '00') ? inv.kode_trx_pajak : '04');
            $('#inv_tarif_pajak').val(inv.id_tarif_pajak);
            $('#inv_marketing').val(inv.id_marketing);
            $('#inv_syarat').val(inv.id_syarat_pembayaran);
            var hasDue = inv.tgl_jatuh_tempo && inv.tgl_jatuh_tempo !== '0000-00-00';
            $('#inv_jth').val(hasDue ? inv.tgl_jatuh_tempo : '');
            updateDueDateHint();
            $('#inv_curr').val(inv.currency_code || 'IDR');
            $('#inv_kurs').val(inv.kurs || 1);
            $('#inv_ongkir').val(inv.ongkir_dec || 0);
            $('#inv_catatan').val(inv.catatan || '');
            (inv.items || []).forEach(function(it) {
                addInvRow({ id_barang: it.id_barang, qty: it.qty, harga: it.harga, discount: it.discount, id_pb: it.id_pengeluaran_barang });
            });
            $('#tbodyInvCicilan').empty();
            if (inv.installments && inv.installments.length) {
                $('#cicil_tenor').val(inv.installments.length);
                $('#cicil_start_tgl').val(inv.installments[0].tgl_jatuh_tempo || $('#inv_tgl').val());
                inv.installments.forEach(function(ic) { addCicilRow(ic); });
            } else {
                renderCicilanEmptyIfNeeded();
            }
        } else {
            currentInvCanEdit = true;
            $('#invFormTitle').html(isProformaMenu
                ? '<i class="fas fa-plus-circle text-info"></i> Proforma Invoice Baru'
                : '<i class="fas fa-plus-circle text-danger"></i> Faktur Penjualan Baru');
            $('#btnSaveInvDraft, #btnSaveInvPost, #lblRailSave').show();
            $('#btnSaveInvPost').attr('title', 'Simpan & Posting Faktur');
            $('#lblRailSave').text('Simpan');
            $('#btnSaveInvDraft').html('<i class="fas fa-save mr-1"></i>' + (isProformaMenu ? 'Simpan Proforma' : 'Simpan Draft'));
            $('#invReviseBanner').hide();
            $('#btnProsesTerimaAr').hide();
            $('#formInv')[0].reset();
            $('#inv_divisi').val('');
            $('#inv_id').val('0');
            $('#inv_id_po_masuk').val('0');
            $('#inv_id_pb').val('0');
            $('#inv_id_induk').val('0');
            $('#inv_jenis_faktur').val(isProformaMenu ? 'PROFORMA' : 'REGULER');
            $('#inv_mode_pajak').val('PPN_EXCLUDE');
            $('#inv_dp_potong').val('0');
            $('#inv_default_tpl').val('ppn_ttd_cap');
            $('#inv_tgl').val('<?= date('Y-m-d') ?>');
            if (isProformaMenu) {
                var $cashOpt = $('#inv_syarat option').filter(function() {
                    var t = ($(this).text() || '').toLowerCase();
                    return t.indexOf('cash') !== -1 || t.indexOf('cod') !== -1 || t.indexOf('tunai') !== -1;
                }).first();
                if ($cashOpt.length) $('#inv_syarat').val($cashOpt.val());
            }
            syncDueDateFromTerm(true);
            $('#inv_customer').val('').trigger('change.select2');
            $('#tbodyInvCicilan').empty();
            $('#cicil_tenor').val('12');
            $('#cicil_start_tgl').val(addMonthsSafeJs($('#inv_tgl').val() || '<?= date('Y-m-d') ?>', 1));
            renderCicilanEmptyIfNeeded();
            addInvRow();
        }
        renderInvoiceHistory(inv);
        recalcInv();
    }

    function showList() {
        $('#panelInvForm').hide();
        $('#panelInvList').show();
        $('#btnToggleInvMode').html('<i class="fas fa-plus"></i> ' + (isProformaMenu ? 'Buat Proforma Baru' : 'Buat Faktur Baru'));
        loadList();
    }

    function loadList() {
        var colSpan = isProformaMenu ? 9 : 10;
        $('#tbodyInv').html('<tr><td colspan="' + colSpan + '" class="text-center py-4 text-muted">Memuat data...</td></tr>');
        var reqJenis = isProformaMenu ? 'PROFORMA' : ($('#fltInvJenis').val() || '');
        $.getJSON(baseUrl + 'acc_penjualan/ajax_list', {
            tgl_dari: $('#fltInvDari').val(),
            tgl_sampai: $('#fltInvSampai').val(),
            jenis_faktur: reqJenis,
            exclude_proforma: (!isProformaMenu && !reqJenis) ? '1' : '0',
            proforma_status: isProformaMenu ? ($('#fltProformaStatus').val() || '') : '',
            mode_pajak: $('#fltInvPajak').val(),
            status_posting: isProformaMenu ? '' : ($('#fltInvPosting').val() || ''),
            status_bayar: isProformaMenu ? '' : ($('#fltInvBayar').val() || ''),
            keyword: $('#fltInvKw').val()
        }, function(res) {
            if (res.status !== 'success') return;
            var d = res.data;
            var st = d.stats || {};
            if (isProformaMenu) {
                $('#pfKpiCnt').text(st.total_cnt || 0);
                $('#pfKpiOpenCnt').text(st.proforma_open_cnt || 0);
                $('#pfKpiOpenTot').text('Rp ' + fmtNum(st.proforma_sum_total || 0));
                $('#pfKpiConvCnt').text(st.proforma_converted_cnt || 0);
                $('#pfKpiVoidCnt').text(st.proforma_void_cnt || 0);
            } else {
                $('#invKpiCnt').text(st.total_cnt || 0);
                $('#invKpiTot').text('Rp ' + fmtNum(st.sum_omset_dpp !== undefined ? st.sum_omset_dpp : (st.sum_total || 0)));
                $('#invKpiPpn').text('Rp ' + fmtNum(st.sum_omset_ppn || 0));
                $('#invKpiNonPpn').text('Rp ' + fmtNum(st.sum_omset_non_ppn || 0));
                $('#invKpiPaid').text('Rp ' + fmtNum(st.sum_terbayar || 0));
                $('#invKpiSisa').text('Rp ' + fmtNum(st.sum_sisa || 0));
                $('#invKpiUnpaidCnt').text(st.unpaid_cnt || 0);
            }

            var rows = d.rows || [];
            if (!rows.length) {
                $('#tbodyInv').html('<tr><td colspan="' + colSpan + '" class="text-center py-4 text-muted">' + (isProformaMenu ? 'Belum ada Proforma Invoice.' : 'Tidak ada data invoice.') + '</td></tr>');
                return;
            }
            var html = '';
            rows.forEach(function(r) {
                var pBadge = r.status_posting === 'POSTED' ? 'acc-badge-open' : (r.status_posting === 'DRAFT' ? 'acc-badge-closed' : 'acc-badge-locked');
                var bBadge = r.status_bayar === 'PAID' ? 'acc-badge-open' : (r.status_bayar === 'PARTIAL' ? 'acc-badge-closed' : 'acc-badge-inactive');
                var tgl = r.tgl_invoice ? r.tgl_invoice.split('-').reverse().join('/') : '-';
                var jf = (r.jenis_faktur || 'REGULER').toUpperCase();
                var mp = (r.mode_pajak || 'PPN_EXCLUDE').toUpperCase();
                var jfTag = (!isProformaMenu && jf === 'PROFORMA') ? ' <span class="badge badge-info">Proforma</span>' : (jf === 'FAKTUR_DIMUKA' ? ' <span class="badge badge-warning">Faktur di Muka</span>' : '');
                if (parseInt(r.cicilan_cnt || 0, 10) > 1) {
                    jfTag += ' <span class="badge badge-primary" title="Jadwal jatuh tempo bertahap">' + parseInt(r.cicilan_cnt, 10) + 'x JT</span>';
                }
                var pajakBadge = mp === 'NON_PPN' ? '<span class="acc-badge acc-badge-inactive">Non-PPN</span>' :
                    (mp === 'PPN_INCLUDE' ? '<span class="acc-badge acc-badge-system">' + esc(r.kode_trx_pajak || '04') + ' Incl</span>' :
                    '<span class="acc-badge acc-badge-system">' + esc(r.kode_trx_pajak || '04') + '</span>');

                var pBase = baseUrl + 'acc_penjualan/print_invoice/' + r.id_invoice;
                var printMenu = '<div class="btn-group btn-group-sm inv-print-dd">' +
                    '<button type="button" class="btn btn-outline-secondary dropdown-toggle" data-toggle="dropdown" data-display="static" title="Pilih Desain Cetak"><i class="fas fa-print"></i></button>' +
                    '<div class="dropdown-menu dropdown-menu-right inv-print-menu" style="font-size:12px;min-width:265px;">' +
                        '<h6 class="dropdown-header py-1">Desain Cetakan (Accurate Style)</h6>' +
                        '<a class="dropdown-item" target="_blank" href="' + pBase + '?tpl=ppn_ttd_cap"><i class="fas fa-print text-primary mr-1"></i> ' + (jf === 'PROFORMA' ? 'Proforma (PPN) (TTD + Cap)' : 'Faktur Penjualan (PPN) (TTD + Cap)') + '</a>' +
                        '<a class="dropdown-item" target="_blank" href="' + pBase + '?tpl=ppn_ttd"><i class="fas fa-print text-info mr-1"></i> ' + (jf === 'PROFORMA' ? 'Proforma (PPN) (TTD)' : 'Faktur Penjualan (PPN) (TTD)') + '</a>' +
                        '<a class="dropdown-item" target="_blank" href="' + pBase + '?tpl=english_ttd_cap"><i class="fas fa-print text-primary mr-1"></i> English (TTD + Cap)</a>' +
                        '<div class="dropdown-divider"></div>' +
                        '<h6 class="dropdown-header py-1">Desain Cetak Lainnya</h6>' +
                        '<a class="dropdown-item" target="_blank" href="' + pBase + '?tpl=non_ppn_ttd_cap"><i class="fas fa-file-invoice text-success mr-1"></i> Non PPN (TTD + Cap)</a>' +
                        '<a class="dropdown-item" target="_blank" href="' + pBase + '?tpl=non_ppn_ttd"><i class="fas fa-file-invoice text-secondary mr-1"></i> Non PPN (TTD)</a>' +
                        '<a class="dropdown-item" target="_blank" href="' + pBase + '?tpl=webinar_pajak"><i class="fas fa-landmark text-warning mr-1"></i> Faktur Webinar Setara Faktur Pajak</a>' +
                        '<a class="dropdown-item" target="_blank" href="' + pBase + '?tpl=ppn_polos"><i class="far fa-file-alt text-muted mr-1"></i> PPN (Polos)</a>' +
                        '<a class="dropdown-item" target="_blank" href="' + pBase + '?tpl=english_ttd"><i class="fas fa-globe text-info mr-1"></i> English (TTD)</a>' +
                        '<div class="dropdown-divider"></div>' +
                        '<a class="dropdown-item" target="_blank" href="' + pBase + '?tpl=' + encodeURIComponent(r.default_print_template || 'ppn_ttd_cap') + '&batch=1"><i class="fas fa-barcode text-dark mr-1"></i> + Batch &amp; Exp Date</a>' +
                        '<a class="dropdown-item" target="_blank" href="' + baseUrl + 'acc_penjualan/print_kwitansi/' + r.id_invoice + '"><i class="fas fa-receipt text-success mr-1"></i> Cetak Kwitansi (Receipt)</a>' +
                    '</div></div>';

                if (isProformaMenu) {
                    var hasFinal = parseInt(r.final_invoice_id || 0, 10) > 0;
                    var isPfVoid = (r.status_posting === 'VOID');
                    var pfStatusHtml = isPfVoid
                        ? '<span class="acc-badge acc-badge-locked">Batal</span>'
                        : (hasFinal
                            ? '<span class="acc-badge acc-badge-open">Faktur Penjualan Terbit</span>'
                            : '<span class="acc-badge acc-badge-closed">Menunggu Pembayaran</span>');
                    var finalColHtml = hasFinal
                        ? '<a href="' + baseUrl + 'acc_penjualan?open_id=' + r.final_invoice_id + '" class="acc-code font-weight-bold text-success">' + esc(r.final_no_invoice || ('INV #' + r.final_invoice_id)) + '</a>'
                        : '<span class="text-muted">-</span>';
                    var pfBtns = '<div class="btn-group btn-group-sm">' + printMenu;
                    if (!isPfVoid && !hasFinal) {
                        pfBtns += '<button type="button" class="btn btn-outline-primary btn-edit-inv" data-id="' + r.id_invoice + '" title="Edit Proforma"><i class="fas fa-edit"></i></button>';
                        pfBtns += '<button type="button" class="btn btn-success btn-convert-final" data-id="' + r.id_invoice + '" data-no="' + esc(r.no_invoice) + '" title="Terbitkan Faktur Penjualan Final"><i class="fas fa-file-invoice mr-1"></i>Buat Faktur</button>';
                        pfBtns += '<button type="button" class="btn btn-outline-danger btn-void-inv" data-id="' + r.id_invoice + '" data-no="' + esc(r.no_invoice) + '" title="Batalkan Proforma"><i class="fas fa-ban"></i></button>';
                    } else if (hasFinal) {
                        pfBtns += '<a href="' + baseUrl + 'acc_penjualan?open_id=' + r.final_invoice_id + '" class="btn btn-outline-success" title="Buka Faktur Penjualan"><i class="fas fa-external-link-alt mr-1"></i>Buka Faktur</a>';
                    }
                    pfBtns += '</div>';

                    html += '<tr class="' + (isPfVoid ? 'acc-row-inactive' : '') + '">' +
                        '<td>' + tgl + '</td>' +
                        '<td class="acc-code"><a href="javascript:void(0);" class="btn-edit-inv font-weight-bold text-primary" data-id="' + r.id_invoice + '" title="Buka Proforma">' + esc(r.no_invoice) + '</a></td>' +
                        '<td class="font-weight-semibold">' + esc(r.nama_customer) + '</td>' +
                        '<td>' + esc(r.no_po || '-') + '</td>' +
                        '<td class="text-center">' + pajakBadge + '</td>' +
                        '<td class="acc-num font-weight-bold">' + esc(r.currency_code || 'IDR') + ' ' + fmtNum(r.eff_grand_total) + '</td>' +
                        '<td>' + finalColHtml + '</td>' +
                        '<td class="text-center">' + pfStatusHtml + '</td>' +
                        '<td class="text-center">' + pfBtns + '</td>' +
                        '</tr>';
                    return;
                }

                var btns = '<div class="btn-group btn-group-sm">' + printMenu;
                if (r.id_jurnal) {
                    btns += '<a href="' + baseUrl + 'acc_jurnal?view_id=' + r.id_jurnal + '" class="btn btn-outline-info" title="Rincian Jurnal"><i class="fas fa-book"></i></a>';
                }
                if ((jf === 'PROFORMA' || jf === 'FAKTUR_DIMUKA') && r.status_posting !== 'VOID' && !(parseInt(r.final_invoice_id || 0, 10) > 0)) {
                    btns += '<button type="button" class="btn btn-outline-warning btn-convert-final" data-id="' + r.id_invoice + '" data-no="' + esc(r.no_invoice) + '" title="Konversi ke Faktur Final"><i class="fas fa-exchange-alt"></i></button>';
                }
                if (r.status_posting === 'DRAFT') {
                    btns += '<button type="button" class="btn btn-outline-primary btn-edit-inv" data-id="' + r.id_invoice + '" title="Edit Draft"><i class="fas fa-edit"></i></button>';
                    if (jf !== 'PROFORMA') {
                        btns += '<button type="button" class="btn btn-outline-success btn-post-inv" data-id="' + r.id_invoice + '" title="Posting ke GL"><i class="fas fa-check"></i></button>';
                    } else if (!(parseInt(r.final_invoice_id || 0, 10) > 0)) {
                        btns += '<button type="button" class="btn btn-outline-danger btn-void-inv" data-id="' + r.id_invoice + '" data-no="' + esc(r.no_invoice) + '" title="Batalkan Proforma"><i class="fas fa-ban"></i></button>';
                    }
                } else if (r.status_posting === 'POSTED') {
                    var canReviseRow = (parseFloat(r.total_terbayar_dec || 0) <= 0.009 && parseFloat(r.total_retur_dec || 0) <= 0.009);
                    if (canReviseRow) {
                        btns += '<button type="button" class="btn btn-outline-primary btn-edit-inv" data-id="' + r.id_invoice + '" title="Edit / Revisi Faktur"><i class="fas fa-edit"></i></button>';
                    }
                    btns += '<button type="button" class="btn btn-outline-secondary btn-inv-history" data-id="' + r.id_invoice + '" title="Info &amp; Riwayat Pembayaran"><i class="fas fa-history"></i></button>';
                    if (r.status_bayar !== 'PAID' && parseFloat(r.eff_sisa_piutang || 0) > 0.01) {
                        btns += '<a href="' + baseUrl + 'acc_piutang?id_customer=' + r.id_customer + '&id_invoice=' + r.id_invoice + '" class="btn btn-outline-success" title="Proses -> Penerimaan Pembayaran"><i class="fas fa-hand-holding-usd"></i></a>';
                    }
                    btns += '<button type="button" class="btn btn-outline-danger btn-void-inv" data-id="' + r.id_invoice + '" data-no="' + esc(r.no_invoice) + '" title="Void"><i class="fas fa-ban"></i></button>';
                }
                btns += '</div>';

                var postLabel = jf === 'PROFORMA'
                    ? (r.status_posting === 'VOID' ? 'BATAL' : (parseInt(r.final_invoice_id || 0, 10) > 0 ? 'FAKTUR TERBIT' : 'PROFORMA'))
                    : r.status_posting;

                html += '<tr class="' + (r.status_posting === 'VOID' ? 'acc-row-inactive' : '') + '">' +
                    '<td>' + tgl + '</td>' +
                    '<td class="acc-code"><a href="javascript:void(0);" class="btn-edit-inv font-weight-bold text-primary" data-id="' + r.id_invoice + '" title="Buka Faktur">' + esc(r.no_invoice) + '</a>' + jfTag + '</td>' +
                    '<td class="font-weight-semibold">' + esc(r.nama_customer) + '</td>' +
                    '<td>' + esc(r.no_po || '-') + '</td>' +
                    '<td class="text-center">' + pajakBadge + '</td>' +
                    '<td class="acc-num font-weight-bold">' + esc(r.currency_code || 'IDR') + ' ' + fmtNum(r.eff_grand_total) + '</td>' +
                    '<td class="acc-num text-danger font-weight-semibold">' + esc(r.currency_code || 'IDR') + ' ' + fmtNum(r.eff_sisa_piutang) + '</td>' +
                    '<td class="text-center"><span class="acc-badge ' + pBadge + '">' + esc(postLabel) + '</span></td>' +
                    '<td class="text-center"><span class="acc-badge ' + bBadge + '">' + esc(r.status_bayar) + '</span></td>' +
                    '<td class="text-center">' + btns + '</td>' +
                    '</tr>';
            });
            $('#tbodyInv').html(html);
        });
    }

    // Portal print dropdown menu to body so .acc-table-wrap overflow never clips the options
    $(document).on('shown.bs.dropdown', '#tbodyInv .inv-print-dd', function() {
        var $dd = $(this);
        var $btn = $dd.find('.dropdown-toggle').first();
        var $menu = $dd.children('.inv-print-menu').first();
        if (!$menu.length || !$btn.length) return;
        $dd.data('detached-menu', $menu);
        $menu.data('owner-dd', $dd);
        $('body').append($menu);

        var rect = $btn[0].getBoundingClientRect();
        var menuW = $menu.outerWidth() || 270;
        var menuH = $menu.outerHeight() || 280;
        var winW = window.innerWidth || document.documentElement.clientWidth;
        var winH = window.innerHeight || document.documentElement.clientHeight;

        var left = Math.max(8, Math.min(rect.right - menuW, winW - menuW - 8));
        var spaceBelow = winH - rect.bottom - 10;
        var top = (spaceBelow >= menuH || spaceBelow >= rect.top)
            ? (rect.bottom + 4)
            : Math.max(8, rect.top - menuH - 4);
        var maxH = Math.max(180, winH - top - 10);

        $menu.css({
            position: 'fixed',
            top: top + 'px',
            left: left + 'px',
            right: 'auto',
            bottom: 'auto',
            transform: 'none',
            zIndex: 1060,
            maxHeight: maxH + 'px',
            overflowY: 'auto',
            boxShadow: '0 10px 25px rgba(15, 23, 42, .16)'
        });
    });
    $(document).on('hide.bs.dropdown', '#tbodyInv .inv-print-dd', function() {
        var $dd = $(this);
        var $menu = $dd.data('detached-menu');
        if ($menu && $menu.length) {
            $menu.css({ position: '', top: '', left: '', right: '', bottom: '', transform: '', zIndex: '', maxHeight: '', overflowY: '', boxShadow: '' });
            $dd.append($menu);
            $dd.removeData('detached-menu');
        }
    });
    $(window).on('scroll.invPrintDd resize.invPrintDd', function() {
        $('#tbodyInv .inv-print-dd.show .dropdown-toggle').dropdown('hide');
    });

    $('#btnToggleInvMode').on('click', function() {
        if ($('#panelInvForm').is(':visible')) showList(); else showForm(null);
    });
    $('#invFormTabs .acc-tab-btn').on('click', function() {
        $('#invFormTabs .acc-tab-btn').removeClass('active');
        $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active');
        $('#' + $(this).data('tab')).addClass('active');
    });

    function addDaysYmd(ymd, days) {
        if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '';
        var p = ymd.split('-');
        var d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10) + parseInt(days || 0, 10));
        var mm = String(d.getMonth() + 1).padStart(2, '0');
        var dd = String(d.getDate()).padStart(2, '0');
        return d.getFullYear() + '-' + mm + '-' + dd;
    }

    function updateDueDateHint() {
        var $opt = $('#inv_syarat option:selected');
        if (!$opt.length) { $('#inv_jth_hint').text(''); return; }
        var isManual = String($opt.attr('data-manual') || '0') === '1';
        var daysAttr = $opt.attr('data-days');
        var lbl = ($opt.text() || '').trim();
        if (isManual) {
            $('#inv_jth_hint').text('Set Manual: isi tgl atau kosongkan');
        } else if (daysAttr === '0') {
            $('#inv_jth_hint').text('Auto: sesuai Tgl Invoice (' + lbl + ')');
        } else if (daysAttr !== undefined && daysAttr !== '') {
            $('#inv_jth_hint').text('Auto: ' + lbl + ' (+' + daysAttr + ' hr)');
        } else {
            $('#inv_jth_hint').text('');
        }
    }

    function syncDueDateFromTerm(clearOnManual) {
        var $opt = $('#inv_syarat option:selected');
        if (!$opt.length) return;
        var isManual = String($opt.attr('data-manual') || '0') === '1';
        var daysAttr = $opt.attr('data-days');
        if (isManual) {
            if (clearOnManual) $('#inv_jth').val('');
        } else if (daysAttr !== undefined && daysAttr !== '') {
            var baseTgl = $('#inv_tgl').val() || '<?= date('Y-m-d') ?>';
            $('#inv_jth').val(addDaysYmd(baseTgl, parseInt(daysAttr, 10)));
        }
        updateDueDateHint();
    }

    $('#inv_syarat').on('change', function() { syncDueDateFromTerm(true); });
    $('#inv_tgl').on('change', function() { syncDueDateFromTerm(false); });

    $('#inv_customer').on('change', function() {
        var opt = $(this).find('option:selected');
        if (opt.val()) {
            $('#inv_kode_pajak').val(opt.data('kodepajak') || '04');
            recalcInv();
        }
    });

    $('#btnAddInvRow').on('click', function() { addInvRow(); });
    $('#btnGenCicilan').on('click', function() {
        var tenor = Math.max(1, Math.min(60, parseInt($('#cicil_tenor').val() || '12', 10)));
        var startTgl = $('#cicil_start_tgl').val() || addMonthsSafeJs($('#inv_tgl').val() || '<?= date('Y-m-d') ?>', 1);
        var isIdr = ($('#inv_curr').val() || 'IDR') === 'IDR';
        var total = Number(window.__currentInvTagih || 0);
        if (total <= 0) {
            Swal.fire('Info', 'Isi rincian barang & harga terlebih dahulu agar nominal cicilan dapat dihitung otomatis.', 'info');
            return;
        }
        var base = isIdr ? Math.floor(total / tenor) : (Math.floor((total / tenor) * 100) / 100);
        var acc = 0;
        $('#tbodyInvCicilan').empty();
        for (var i = 1; i <= tenor; i++) {
            var amt = (i === tenor) ? (isIdr ? Math.round(total - acc) : Math.round((total - acc) * 100) / 100) : base;
            acc += amt;
            addCicilRow({
                tgl_jatuh_tempo: addMonthsSafeJs(startTgl, i - 1),
                nominal_orig: amt,
                keterangan: 'Cicilan ' + i + '/' + tenor
            });
        }
        $('#inv_jth').val(addMonthsSafeJs(startTgl, tenor - 1));
    });
    $('#btnAddCicilRow').on('click', function() {
        var $last = $('#tbodyInvCicilan tr.cicil-row').last();
        var nextTgl = $last.length && $last.find('.cicil-tgl').val()
            ? addMonthsSafeJs($last.find('.cicil-tgl').val(), 1)
            : ($('#cicil_start_tgl').val() || addMonthsSafeJs($('#inv_tgl').val() || '<?= date('Y-m-d') ?>', 1));
        var nextNo = $('#tbodyInvCicilan tr.cicil-row').length + 1;
        addCicilRow({ tgl_jatuh_tempo: nextTgl, nominal_orig: 0, keterangan: 'Cicilan ' + nextNo });
    });
    $('#btnClearCicilan').on('click', function() {
        $('#tbodyInvCicilan').empty();
        renderCicilanEmptyIfNeeded();
        recalcCicilanSummary();
    });
    $(document).on('click', '.btn-del-cicil', function() {
        $(this).closest('tr').remove();
        renumberCicilanRows();
        renderCicilanEmptyIfNeeded();
        recalcCicilanSummary();
    });
    $(document).on('input change', '.cicil-nom', recalcCicilanSummary);
    $(document).on('input change', '.inv-qty, .inv-harga, .inv-disc, #inv_kode_pajak, #inv_tarif_pajak, #inv_ongkir, #inv_mode_pajak, #inv_jenis_faktur, #inv_dp_potong', recalcInv);
    $('#inv_mode_pajak').on('change', function() {
        var m = $(this).val();
        var curTpl = $('#inv_default_tpl').val() || 'ppn_ttd_cap';
        if (m === 'NON_PPN' && curTpl.indexOf('ppn_') === 0) {
            $('#inv_default_tpl').val('non_ppn_ttd_cap');
        } else if (m !== 'NON_PPN' && curTpl.indexOf('non_ppn_') === 0) {
            $('#inv_default_tpl').val('ppn_ttd_cap');
        }
    });
    $(document).on('click', '.btn-del-invrow', function() {
        if ($('#tbodyInvLines tr').length <= 1) return;
        $(this).closest('tr').remove();
        recalcInv();
    });

    $('#inv_curr').on('change', function() {
        var c = $(this).val();
        if (c === 'IDR') { $('#inv_kurs').val('1'); recalcInv(); return; }
        $.getJSON(baseUrl + 'acc_jurnal/ajax_get_kurs', { currency_code: c, tgl: $('#inv_tgl').val() }, function(res) {
            if (res.status === 'success') $('#inv_kurs').val(res.data.kurs);
            recalcInv();
        });
    });

    var isSubmittingInv = false;
    $('#formInv').on('submit', function(e) { e.preventDefault(); });
    $('#btnSaveInvDraft').on('click', function() { $('#inv_post_now').val('0'); submitInv(); });
    $('#btnSaveInvPost').on('click', function() { $('#inv_post_now').val('1'); submitInv(); });
    function submitInv() {
        if (isSubmittingInv) return;
        var custVal = ($('#inv_customer').val() || '').trim();
        if (!custVal) {
            Swal.fire('Validasi', 'Pelanggan (Customer) wajib dipilih terlebih dahulu.', 'warning');
            return;
        }
        var validLines = 0;
        var totalCheck = 0;
        $('#tbodyInvLines tr').each(function() {
            var bid = parseInt($(this).find('.inv-brg').val() || '0', 10);
            var qty = parseFloat($(this).find('.inv-qty').val() || '0');
            var prc = parseFloat($(this).find('.inv-harga').val() || '0');
            if (bid > 0 && qty > 0) {
                validLines++;
                totalCheck += (qty * prc);
            }
        });
        if (validLines === 0) {
            Swal.fire('Validasi', 'Minimal 1 baris barang dengan Qty > 0 wajib dipilih.', 'warning');
            return;
        }
        if ($('#inv_post_now').val() === '1' && totalCheck <= 0) {
            Swal.fire('Validasi', 'Harga barang harus lebih besar dari 0 untuk Simpan & Posting.', 'warning');
            return;
        }

        isSubmittingInv = true;
        var $btns = $('#btnSaveInvDraft, #btnSaveInvPost');
        var origDraft = $('#btnSaveInvDraft').html();
        var origPost  = $('#btnSaveInvPost').html();
        $btns.prop('disabled', true);
        if ($('#inv_post_now').val() === '1') {
            $('#btnSaveInvPost').html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
        } else {
            $('#btnSaveInvDraft').html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
        }

        $.ajax({
            url: baseUrl + 'acc_penjualan/ajax_save',
            type: 'POST',
            data: $('#formInv').serialize(),
            dataType: 'json'
        }).done(function(res) {
            if (res && res.status === 'success') {
                var savedId = (res.data && res.data.id_invoice) ? parseInt(res.data.id_invoice, 10) : parseInt($('#inv_id').val() || '0', 10);
                var savedNo = (res.data && res.data.no_invoice) ? res.data.no_invoice : ($('#inv_no').val() || '');
                var savedCustId = (res.data && res.data.id_customer) ? parseInt(res.data.id_customer, 10) : 0;
                if (savedCustId > 0) {
                    var $selCust = $('#inv_customer option:selected');
                    if ($selCust.length && String($selCust.val()).indexOf('PLG-') === 0) {
                        $selCust.val(String(savedCustId));
                        $('#inv_customer').val(String(savedCustId)).trigger('change.select2');
                    }
                }
                var wasPosted = $('#inv_post_now').val() === '1' && $('#inv_jenis_faktur').val() !== 'PROFORMA';
                if (savedId > 0) {
                    $('#inv_id').val(savedId);
                    if (savedNo) $('#inv_no').val(savedNo);
                    $('#invFormTitle').html('<i class="fas fa-file-invoice text-success"></i> Faktur: ' + esc(savedNo) + ' <span class="badge ' + (wasPosted ? 'badge-success' : 'badge-warning') + ' ml-1">' + (wasPosted ? 'POSTED' : 'DRAFT') + '</span>');
                    if (wasPosted) {
                        $('#btnSaveInvPost').attr('title', 'Simpan Revisi & Posting Ulang Faktur');
                        $('#lblRailSave').text('Revisi');
                        origDraft = '<i class="fas fa-undo mr-1"></i>Jadikan Draft';
                        $('#invReviseBanner').removeClass('alert-warning alert-danger').addClass('alert-info')
                            .html('<i class="fas fa-edit mr-1"></i> <strong>Mode Revisi Faktur POSTED:</strong> Jika ada kesalahan, Anda bisa langsung ubah lalu klik <strong>Revisi</strong> (jurnal GL lama otomatis dibalik &amp; diposting ulang).').show();
                    } else {
                        $('#btnSaveInvPost').attr('title', 'Simpan & Posting Faktur');
                        $('#lblRailSave').text('Simpan');
                        origDraft = '<i class="fas fa-save mr-1"></i>Simpan Draft';
                        $('#invReviseBanner').hide();
                    }
                    $.getJSON(baseUrl + 'acc_penjualan/ajax_get/' + savedId, function(r2) {
                        if (r2 && r2.status === 'success') renderInvoiceHistory(r2.data);
                    });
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
                        var tpl = $('#inv_default_tpl').val() || 'ppn_ttd_cap';
                        window.open(baseUrl + 'acc_penjualan/print_invoice/' + savedId + '?tpl=' + encodeURIComponent(tpl), '_blank');
                    }
                });
            } else {
                Swal.fire('Gagal', (res && res.msg) ? res.msg : 'Gagal menyimpan invoice.', 'error');
            }
        }).fail(function(xhr) {
            var errMsg = 'Gagal menyimpan invoice (HTTP ' + (xhr.status || 'ERR') + ').';
            try {
                var parsed = JSON.parse(xhr.responseText || '{}');
                if (parsed.msg || parsed.message) errMsg = parsed.msg || parsed.message;
            } catch (e) {}
            Swal.fire('Error Server', errMsg, 'error');
        }).always(function() {
            isSubmittingInv = false;
            $btns.prop('disabled', false);
            $('#btnSaveInvDraft').html(origDraft);
            $('#btnSaveInvPost').html(origPost);
        });
    }

    $('#btnPullPoModal').on('click', function() { $('#modalPullPo').modal('show'); });
    $('#btnPullProformaModal').on('click', function() { $('#modalPullProforma').modal('show'); });
    $('#btnPullSjModal').on('click', function() { $('#modalPullSj').modal('show'); });

    function pullPoById(idPo) {
        if (!idPo) return;
        $.getJSON(baseUrl + 'acc_penjualan/ajax_pull_po/' + idPo, function(res) {
            if (res.status !== 'success') return;
            var d = res.data, po = d.po;
            $('#modalPullPo').modal('hide');
            $('#inv_id_po_masuk').val(po.id_po);
            var poCustVal = po.id_customer ? String(po.id_customer) : '';
            if (!poCustVal && po.id_pelanggan) {
                var $plgOpt = $('#inv_customer option[value="PLG-' + po.id_pelanggan + '"], #inv_customer option[data-pelanggan-id="' + po.id_pelanggan + '"]').first();
                if ($plgOpt.length) poCustVal = String($plgOpt.val());
            }
            if (poCustVal) $('#inv_customer').val(poCustVal).trigger('change');
            if (po.id_sales && $('#inv_marketing option[value="' + po.id_sales + '"]').length) {
                $('#inv_marketing').val(String(po.id_sales));
            }
            $('#inv_nopo').val(po.no_po || '');
            $('#tbodyInvLines').empty();
            (d.items || []).forEach(function(it) {
                addInvRow({ id_barang: it.id_barang, qty: it.qty || 1, harga: it.harga_satuan || 0, discount: 0 });
            });
            if (!(d.items || []).length) addInvRow();
            recalcInv();
        });
    }

    $(document).on('click', '.btn-choose-po', function() {
        pullPoById($(this).data('id'));
    });

    $(document).on('click', '.btn-choose-proforma', function() {
        var pfId = $(this).data('id');
        $.getJSON(baseUrl + 'acc_penjualan/ajax_get/' + pfId, function(res) {
            if (res.status !== 'success' || !res.data) return;
            var pf = res.data;
            $('#modalPullProforma').modal('hide');
            showForm(null);
            $('#inv_jenis_faktur').val('REGULER');
            $('#inv_id_induk').val(pf.id_invoice || 0);
            $('#inv_id_po_masuk').val(pf.id_po_masuk || 0);
            $('#inv_mode_pajak').val(pf.mode_pajak || 'PPN_EXCLUDE');
            $('#inv_default_tpl').val(pf.default_print_template || 'ppn_ttd_cap');
            if (pf.id_customer && !$('#inv_customer option[value="' + pf.id_customer + '"]').length) {
                $('#inv_customer').append($('<option>', { value: pf.id_customer, text: pf.nama_customer || ('Customer #' + pf.id_customer) }));
            }
            if (pf.id_customer) $('#inv_customer').val(String(pf.id_customer)).trigger('change');
            if (pf.id_marketing) $('#inv_marketing').val(String(pf.id_marketing));
            if (pf.id_syarat_pembayaran) $('#inv_syarat').val(String(pf.id_syarat_pembayaran));
            syncDueDateFromTerm(true);
            $('#inv_nopo').val(pf.no_po || '');
            $('#inv_curr').val(pf.currency_code || 'IDR');
            $('#inv_kurs').val(pf.kurs || 1);
            $('#inv_ongkir').val(pf.ongkir_dec || 0);
            $('#inv_kode_pajak').val((pf.kode_trx_pajak && pf.kode_trx_pajak !== '00') ? pf.kode_trx_pajak : '04');
            $('#inv_catatan').val('Faktur Final dari Proforma ' + (pf.no_invoice || '') + (pf.catatan ? (' — ' + pf.catatan) : ''));
            $('#tbodyInvLines').empty();
            (pf.items || []).forEach(function(it) {
                addInvRow({ id_barang: it.id_barang, qty: it.qty || 1, harga: it.harga || 0, discount: it.discount || 0 });
            });
            if (!(pf.items || []).length) addInvRow();
            recalcInv();
        });
    });

    $(document).on('click', '.btn-choose-sj', function() {
        $.getJSON(baseUrl + 'acc_penjualan/ajax_pull_sj/' + $(this).data('id'), function(res) {
            if (res.status !== 'success') return;
            var d = res.data, pb = d.pb;
            $('#modalPullSj').modal('hide');
            $('#inv_id_pb').val(pb.id_pengeluaran_barang);
            if (pb.id_customer) $('#inv_customer').val(pb.id_customer).trigger('change');
            $('#inv_nopo').val(pb.no_po || '');
            $('#tbodyInvLines').empty();
            (d.items || []).forEach(function(it) {
                addInvRow({ id_barang: it.id_barang, qty: it.qty || 1, harga: 0, discount: 0, id_pb: pb.id_pengeluaran_barang, id_dbk: it.id_detail_barang_keluar });
            });
        });
    });

    $('#btnEditCustTax').on('click', function() {
        var opt = $('#inv_customer option:selected');
        if (!opt.val()) { Swal.fire('Info', 'Pilih customer terlebih dahulu.', 'info'); return; }
        $('#ct_id').val(opt.val());
        $('#ct_npwp').val(opt.data('npwp') || '');
        $('#ct_nik').val(opt.data('nik') || '');
        $('#ct_nitku').val(opt.data('nitku') || '');
        $('#ct_kode').val(opt.data('kodepajak') || '04');
        $('#ct_termin').val(opt.data('termin') || 30);
        $('#ct_alamat').val(opt.data('alamatpajak') || '');
        $('#modalCustTax').modal('show');
    });
    $('#formCustTax').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_penjualan/ajax_update_customer_tax', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                var $opt = $('#inv_customer option:selected');
                var newCustId = (res.data && res.data.id_customer) ? parseInt(res.data.id_customer, 10) : 0;
                if ($opt.length) {
                    if (newCustId > 0 && String($opt.val()).indexOf('PLG-') === 0) {
                        $opt.val(String(newCustId));
                        $('#ct_id').val(String(newCustId));
                        $('#inv_customer').val(String(newCustId)).trigger('change.select2');
                    }
                    $opt.attr('data-npwp', $('#ct_npwp').val()).data('npwp', $('#ct_npwp').val());
                    $opt.attr('data-nik', $('#ct_nik').val()).data('nik', $('#ct_nik').val());
                    $opt.attr('data-nitku', $('#ct_nitku').val()).data('nitku', $('#ct_nitku').val());
                    $opt.attr('data-kodepajak', $('#ct_kode').val()).data('kodepajak', $('#ct_kode').val());
                    $opt.attr('data-termin', $('#ct_termin').val()).data('termin', $('#ct_termin').val());
                    $opt.attr('data-alamatpajak', $('#ct_alamat').val()).data('alamatpajak', $('#ct_alamat').val());
                }
                $('#modalCustTax').modal('hide');
                $('#inv_kode_pajak').val($('#ct_kode').val());
                recalcInv();
                Swal.fire({ icon: 'success', title: 'Disimpan', text: res.msg, timer: 1200, showConfirmButton: false });
            } else {
                Swal.fire('Gagal', (res && res.msg) ? res.msg : 'Gagal memperbarui data pajak customer.', 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-edit-inv', function() {
        $.getJSON(baseUrl + 'acc_penjualan/ajax_get/' + $(this).data('id'), function(res) {
            if (res.status === 'success') showForm(res.data);
        });
    });
    $(document).on('click', '.btn-inv-history', function() {
        $.getJSON(baseUrl + 'acc_penjualan/ajax_get/' + $(this).data('id'), function(res) {
            if (res.status === 'success') showForm(res.data, 'ftab-history');
        });
    });
    $(document).on('click', '.btn-post-inv', function() {
        var id = $(this).data('id');
        $.post(baseUrl + 'acc_penjualan/ajax_post/' + id, {}, function(res) {
            if (res.status === 'success') { Swal.fire('Posted', res.msg, 'success'); loadList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $(document).on('click', '.btn-void-inv', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        var ttl = isProformaMenu ? ('Batalkan Proforma ' + no + '?') : ('Void Invoice ' + no + '?');
        var btnTxt = isProformaMenu ? 'Ya, Batalkan' : 'Ya, Void';
        Swal.fire({ title: ttl, input: 'text', inputPlaceholder: isProformaMenu ? 'Alasan pembatalan' : 'Alasan void', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: btnTxt }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_penjualan/ajax_void/' + id, { reason: r.value || (isProformaMenu ? 'Proforma dibatalkan' : 'Void invoice') }, function(res) {
                    if (res.status === 'success') { Swal.fire(isProformaMenu ? 'Dibatalkan' : 'Void', res.msg, 'success'); loadList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-convert-final', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({
            title: 'Terbitkan Faktur Penjualan Final?',
            text: 'Membuat Draft Faktur Penjualan dari ' + no + ' (status Proforma otomatis menjadi "Faktur Penjualan Terbit").',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Buat Faktur'
        }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_penjualan/ajax_convert_final/' + id, {}, function(res) {
                    if (res.status === 'success') {
                        var newId = (res.data && res.data.id_invoice) ? parseInt(res.data.id_invoice, 10) : 0;
                        Swal.fire({
                            icon: 'success',
                            title: 'Faktur Penjualan Dibuat',
                            text: res.msg,
                            showCancelButton: newId > 0,
                            confirmButtonText: newId > 0 ? 'Buka & Posting Faktur' : 'OK',
                            cancelButtonText: 'Tetap di Daftar'
                        }).then(function(r2) {
                            if (newId > 0 && r2.isConfirmed) {
                                window.location.href = baseUrl + 'acc_penjualan?open_id=' + newId;
                            } else {
                                loadList();
                            }
                        });
                    } else {
                        Swal.fire('Gagal', res.msg, 'error');
                    }
                }, 'json');
            }
        });
    });

    $('#btnInvOpenList').on('click', showList);
    $('#btnNewInvInline').on('click', function() { showForm(null); });
    $(document).on('click', '.inv-form-print-item', function() {
        var id = parseInt($('#inv_id').val() || '0', 10);
        if (id <= 0) {
            Swal.fire('Belum Disimpan', 'Klik Simpan Draft atau Simpan & Posting terlebih dahulu agar faktur memiliki nomor dan bisa dicetak.', 'info');
            return;
        }
        var tpl = $(this).data('tpl');
        if (tpl === '__kwitansi__') {
            window.open(baseUrl + 'acc_penjualan/print_kwitansi/' + id, '_blank');
        } else if (tpl === '__batch__') {
            var defTpl = $('#inv_default_tpl').val() || 'ppn_ttd_cap';
            window.open(baseUrl + 'acc_penjualan/print_invoice/' + id + '?tpl=' + encodeURIComponent(defTpl) + '&batch=1', '_blank');
        } else {
            window.open(baseUrl + 'acc_penjualan/print_invoice/' + id + '?tpl=' + encodeURIComponent(tpl), '_blank');
        }
    });

    $('#btnFilterInv').on('click', loadList);
    $('#fltInvJenis, #fltProformaStatus, #fltInvPajak, #fltInvPosting, #fltInvBayar').on('change', loadList);
    var lastInvRefresh = Date.now();
    window.addEventListener('message', function(ev) {
        if (ev.origin === window.location.origin && ev.data && ev.data.type === 'acc:tab-activated') {
            var now = Date.now();
            if ($('#panelInvList').is(':visible') && now - lastInvRefresh >= 800) {
                lastInvRefresh = now;
                loadList();
            }
        }
    });
    var qsParams = new URLSearchParams(window.location.search || '');
    var initFromPo = parseInt(qsParams.get('from_po') || '0', 10);
    var initOpenId = parseInt(qsParams.get('open_id') || '0', 10);
    if (initOpenId > 0) {
        $.getJSON(baseUrl + 'acc_penjualan/ajax_get/' + initOpenId, function(res) {
            if (res && res.status === 'success' && res.data) {
                showForm(res.data);
            } else if (isProformaMenu) {
                showList();
            } else {
                showForm(null);
            }
        });
    } else if (initFromPo > 0) {
        showForm(null);
        pullPoById(initFromPo);
    } else if (isProformaMenu) {
        showList();
    } else {
        // Accurate Online Flow: langsung buka form faktur baru, tombol Daftar untuk melihat list
        showForm(null);
    }
});
</script>
