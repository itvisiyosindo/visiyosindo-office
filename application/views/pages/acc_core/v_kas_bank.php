<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-university"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-university"></i></div>
            <div>
                <h3 class="acc-topbar-title">Kas &amp; Bank + Rekonsiliasi Rekening Koran</h3>
                <div class="acc-topbar-sub">Kas &amp; Bank &raquo; Saldo Real-Time COA, Kas Masuk/Keluar, Transfer Antar Rekening &amp; Auto-Match Rekonsiliasi</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <button type="button" class="btn-acc-primary" id="btnAddRekening"><i class="fas fa-plus"></i> Tambah Rekening Kas/Bank</button>
            <a href="<?= base_url('acc_kas_bank/download_template_mutasi') ?>" class="btn-acc-outline"><i class="fas fa-download"></i> Template Mutasi Bank</a>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-tabs" id="kbTabs">
            <button type="button" class="acc-tab-btn <?= $active_tab === 'transaksi' ? 'active' : '' ?>" data-tab="tab-kb-transaksi"><i class="fas fa-exchange-alt"></i> Penerimaan &amp; Pengeluaran (KM/KK)</button>
            <button type="button" class="acc-tab-btn <?= $active_tab === 'transfer' ? 'active' : '' ?>" data-tab="tab-kb-transfer"><i class="fas fa-random"></i> Transfer Antar Bank</button>
            <button type="button" class="acc-tab-btn <?= $active_tab === 'histori' ? 'active' : '' ?>" data-tab="tab-kb-histori"><i class="fas fa-history"></i> Histori Bank</button>
            <button type="button" class="acc-tab-btn <?= $active_tab === 'rekening' ? 'active' : '' ?>" data-tab="tab-kb-rekening"><i class="fas fa-wallet"></i> Rekening Kas &amp; Bank</button>
            <button type="button" class="acc-tab-btn <?= $active_tab === 'rekonsiliasi' ? 'active' : '' ?>" data-tab="tab-kb-rekon"><i class="fas fa-check-double"></i> Rekonsiliasi Bank</button>
        </div>

        <div class="acc-card-body">
            <!-- TAB 1: REKENING -->
            <div class="acc-tab-pane <?= $active_tab === 'rekening' ? 'active' : '' ?>" id="tab-kb-rekening">
                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead><tr><th>Kode COA</th><th>Nama Rekening</th><th>Bank / Jenis</th><th>No. Rekening</th><th>Mata Uang</th><th class="text-right">Saldo Buku (IDR)</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
                        <tbody id="tbodyRekening">
                            <?php foreach ($rekening_list as $r): ?>
                                <tr>
                                    <td class="acc-code"><?= htmlspecialchars($r->kode_akun) ?></td>
                                    <td class="font-weight-semibold"><?= htmlspecialchars($r->nama_rekening) ?></td>
                                    <td><?= htmlspecialchars(($r->nama_bank ?: '-') . ' (' . $r->jenis . ')') ?></td>
                                    <td class="acc-code"><?= htmlspecialchars($r->no_rekening ?: '-') ?></td>
                                    <td><?= htmlspecialchars($r->currency_code) ?></td>
                                    <td class="acc-num font-weight-bold text-primary">Rp <?= number_format(round((float) $r->saldo_idr), 0, ',', '.') ?></td>
                                    <td class="text-center"><span class="acc-badge <?= $r->is_active ? 'acc-badge-open' : 'acc-badge-locked' ?>"><?= $r->is_active ? 'AKTIF' : 'NONAKTIF' ?></span></td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-secondary btn-edit-rek" data-rek='<?= htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8') ?>'><i class="fas fa-edit"></i></button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: PENERIMAAN & PENGELUARAN KAS/BANK -->
            <div class="acc-tab-pane <?= $active_tab === 'transaksi' ? 'active' : '' ?>" id="tab-kb-transaksi">
                <form id="formKbTrx" class="p-3 bg-light border rounded mb-3">
                    <input type="hidden" name="id" id="trx_id" value="0">
                    <input type="hidden" name="id_pencatatan_beban" id="trx_id_beban" value="0">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <strong class="text-dark" style="font-size:13px;"><i class="fas fa-edit text-danger mr-1"></i><span id="lblFormKbTitle">Form Pembayaran / Penerimaan Kas &amp; Bank</span></strong>
                        <div class="d-flex align-items-center" style="gap:6px;">
                            <span id="badgeTrxEdit" class="badge badge-info" style="display:none;"></span>
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnCancelKbEdit" style="display:none;"><i class="fas fa-times mr-1"></i>Batal Edit</button>
                            <span id="badgeBebanPicked" class="badge badge-warning" style="display:none;"></span>
                            <button type="button" class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#modalPullBeban"><i class="fas fa-receipt mr-1"></i>Ambil Pencatatan Beban (<?= count($unpaid_beban ?? []) ?>)</button>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2 mb-2">
                            <label class="acc-form-label">Jenis <span class="text-danger">*</span></label>
                            <select class="form-control" name="jenis_transaksi" id="trx_jenis">
                                <option value="KELUAR">Pengeluaran (KK)</option>
                                <option value="MASUK">Penerimaan (KM)</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="acc-form-label">Rekening Kas / Bank <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_coa_asal" id="trx_coa_asal" required>
                                <?php foreach ($kas_bank_coas as $kb): ?><option value="<?= (int) $kb->id ?>"><?= htmlspecialchars($kb->kode_akun . ' - ' . $kb->nama_akun) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2"><label class="acc-form-label">Tanggal</label><input type="date" class="form-control" name="tgl_transaksi" id="trx_tgl" value="<?= date('Y-m-d') ?>" required></div>
                        <div class="col-md-2 mb-2">
                            <label class="acc-form-label">Mata Uang &amp; Kurs</label>
                            <div class="input-group">
                                <select class="form-control" name="currency_code" id="trx_curr" style="max-width:72px;"><?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?></select>
                                <input type="number" step="0.01" class="form-control text-right" name="kurs" id="trx_kurs" value="1">
                            </div>
                        </div>
                        <div class="col-md-3 mb-2"><label class="acc-form-label">Diterima Dari / Dibayar Ke</label><input type="text" class="form-control" name="pihak_terkait" id="trx_pihak" placeholder="Nama penerima / pembayar"></div>
                        <div class="col-md-3 mb-2"><label class="acc-form-label">No. Referensi / Giro</label><input type="text" class="form-control" name="no_referensi" id="trx_ref"></div>
                        <div class="col-md-3 mb-2">
                            <label class="acc-form-label">Cabang / Divisi</label>
                            <select class="form-control" name="id_divisi" id="trx_divisi">
                                <option value="">-- Kantor Pusat / Umum --</option>
                                <?php foreach (($divisi_list ?? []) as $dv): ?>
                                    <option value="<?= (int) $dv->id ?>"><?= htmlspecialchars($dv->kode_divisi . ' - ' . $dv->nama_divisi) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2"><label class="acc-form-label">Keterangan Transaksi</label><input type="text" class="form-control" name="deskripsi" id="trx_desk" placeholder="Contoh: Pembayaran listrik/internet kantor bulan ini"></div>
                    </div>

                    <div class="table-responsive bg-white border rounded my-2">
                        <table class="acc-table" id="tblKbLines">
                            <thead><tr><th style="width:42%;">Akun Lawan (Beban / Pendapatan / Lainnya)</th><th>Keterangan Baris</th><th class="text-right" style="width:180px;">Nominal</th><th style="width:45px;"></th></tr></thead>
                            <tbody id="tbodyKbLines"></tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-sm btn-outline-danger" id="btnAddKbLine"><i class="fas fa-plus"></i> Tambah Baris Akun</button>
                        <div>Total: <strong id="lblKbTot" class="mr-3">0,00</strong> <button type="submit" class="btn-acc-primary" id="btnSubmitKbTrx"><i class="fas fa-check"></i> Posting Transaksi Kas/Bank</button></div>
                    </div>
                </form>

                <div class="acc-filter-bar px-0 pt-0 border-0 mb-2">
                    <div style="width:140px;"><input type="date" id="fltKbDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
                    <div style="width:140px;"><input type="date" id="fltKbSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
                    <div style="width:140px;"><select id="fltKbJenis" class="form-control"><option value="">Semua Jenis</option><option value="MASUK">Kas Masuk</option><option value="KELUAR">Kas Keluar</option><option value="TRANSFER">Transfer</option></select></div>
                    <button type="button" class="btn-acc-navy" id="btnFilterKb"><i class="fas fa-search"></i> Filter</button>
                </div>
                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead><tr><th>Tanggal</th><th>No. Bukti</th><th>Jenis</th><th>Rekening</th><th>Pihak / Uraian</th><th class="text-right">Nominal (IDR)</th><th>Jurnal</th><th class="text-center">Status</th><th class="text-center">Aksi</th></tr></thead>
                        <tbody id="tbodyKbList"><tr><td colspan="9" class="text-center py-4 text-muted">Memuat riwayat Kas/Bank...</td></tr></tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: TRANSFER ANTAR BANK -->
            <div class="acc-tab-pane <?= $active_tab === 'transfer' ? 'active' : '' ?>" id="tab-kb-transfer">
                <form id="formTransfer" class="p-3 bg-light border rounded mb-3">
                    <input type="hidden" name="id" id="trf_id" value="0">
                    <div id="barTrfEdit" class="d-none justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="badge badge-info" id="badgeTrfEdit"></span>
                        <button type="button" class="btn btn-xs btn-outline-secondary" id="btnCancelTrfEdit"><i class="fas fa-times mr-1"></i>Batal Edit Transfer</button>
                    </div>
                    <div class="row">
                        <div class="col-md-2 mb-2"><label class="acc-form-label">Tgl Transfer</label><input type="date" class="form-control" name="tgl_transaksi" id="trf_tgl" value="<?= date('Y-m-d') ?>" required></div>
                        <div class="col-md-3 mb-2">
                            <label class="acc-form-label">Dari Rekening Asal <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_coa_asal" id="trf_coa_asal" required><?php foreach ($kas_bank_coas as $kb): ?><option value="<?= (int) $kb->id ?>"><?= htmlspecialchars($kb->kode_akun . ' - ' . $kb->nama_akun) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="col-md-2 mb-2"><label class="acc-form-label">Nominal Keluar</label><input type="number" step="0.01" class="form-control text-right trf-calc" name="nominal_orig" id="trf_nom_asal" value="0" required></div>
                        <div class="col-md-2 mb-2">
                            <label class="acc-form-label">Curr &amp; Kurs Asal</label>
                            <div class="input-group"><select class="form-control" name="currency_code" id="trf_curr_asal" style="max-width:70px;"><?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?></select><input type="number" step="0.01" class="form-control text-right trf-calc" name="kurs" id="trf_kurs_asal" value="1"></div>
                        </div>
                        <div class="col-md-3 mb-2"><label class="acc-form-label">No. Referensi</label><input type="text" class="form-control" name="no_referensi" id="trf_ref" placeholder="Ref / Bukti"></div>

                        <div class="col-md-2 mb-2"><label class="acc-form-label">Biaya Admin Bank (IDR)</label><input type="number" step="0.01" class="form-control text-right" name="biaya_admin_idr" id="trf_admin" value="0"></div>
                        <div class="col-md-3 mb-2">
                            <label class="acc-form-label">Ke Rekening Tujuan <span class="text-danger">*</span></label>
                            <select class="form-control" name="id_coa_tujuan" id="trf_coa_tuj" required><?php foreach ($kas_bank_coas as $kb): ?><option value="<?= (int) $kb->id ?>"><?= htmlspecialchars($kb->kode_akun . ' - ' . $kb->nama_akun) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="col-md-2 mb-2"><label class="acc-form-label">Nominal Masuk</label><input type="number" step="0.01" class="form-control text-right" name="nominal_tujuan_orig" id="trf_nom_tuj" value="0" required></div>
                        <div class="col-md-2 mb-2">
                            <label class="acc-form-label">Curr &amp; Kurs Tujuan</label>
                            <div class="input-group"><select class="form-control" name="currency_tujuan" id="trf_curr_tuj" style="max-width:70px;"><?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?></select><input type="number" step="0.01" class="form-control text-right" name="kurs_tujuan" id="trf_kurs_tuj" value="1"></div>
                        </div>
                        <div class="col-md-3 mb-2"><label class="acc-form-label">Keterangan</label><input type="text" class="form-control" name="deskripsi" id="trf_desk" value="Transfer Dana Antar Rekening"></div>
                    </div>
                    <div class="text-right mt-2"><button type="submit" class="btn-acc-primary" id="btnSubmitTrf"><i class="fas fa-random"></i> Posting Transfer Antar Bank</button></div>
                </form>
            </div>

            <!-- TAB 4: REKONSILIASI BANK -->
            <div class="acc-tab-pane <?= $active_tab === 'rekonsiliasi' ? 'active' : '' ?>" id="tab-kb-rekon">
                <div class="row align-items-end mb-3 p-2 bg-light border rounded">
                    <div class="col-md-4 mb-2">
                        <label class="acc-form-label">Rekening Bank</label>
                        <select class="form-control" id="rek_id">
                            <?php foreach ($rekening_list as $r): ?><option value="<?= (int) $r->id ?>"><?= htmlspecialchars($r->kode_akun . ' - ' . $r->nama_rekening) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="acc-form-label">Bulan</label>
                        <select class="form-control" id="rek_bulan">
                            <?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $m === (int) date('n') ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option><?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2"><label class="acc-form-label">Tahun</label><input type="number" class="form-control" id="rek_tahun" value="<?= date('Y') ?>"></div>
                    <div class="col-md-4 mb-2 text-right">
                        <button type="button" class="btn-acc-navy" id="btnLoadRekon"><i class="fas fa-sync"></i> Muat Data</button>
                        <button type="button" class="btn-acc-success ml-1" id="btnAutoMatch"><i class="fas fa-magic"></i> Auto-Match</button>
                    </div>
                </div>

                <!-- Upload Statement & Finalize -->
                <div class="row mb-3">
                    <div class="col-md-7">
                        <form id="formImportMutasi" enctype="multipart/form-data" class="d-flex align-items-center p-2 border rounded bg-white flex-wrap" style="gap:6px;">
                            <select name="bank_format" class="form-control form-control-sm" style="max-width:165px;" title="SmartLink e-Banking Parser">
                                <option value="AUTO">SmartLink: Auto-Detect</option>
                                <option value="BCA">KlikBCA / MyBCA</option>
                                <option value="MANDIRI">Mandiri MCM / Livin</option>
                                <option value="BNI">BNI Direct</option>
                                <option value="BRI">BRI IBBIZ / Qlola</option>
                                <option value="CIMB">CIMB BizChannel</option>
                                <option value="TEMPLATE">Template Standar VYM</option>
                            </select>
                            <input type="file" name="file_mutasi" class="form-control-file" style="max-width:210px;" accept=".csv,.xlsx,.xls" required>
                            <input type="number" step="0.01" name="saldo_akhir_rekening_koran" id="rek_saldo_akhir" class="form-control form-control-sm" style="max-width:155px;" placeholder="Saldo Akhir Bank">
                            <button type="submit" class="btn btn-sm btn-danger text-nowrap"><i class="fas fa-upload"></i> SmartLink Import</button>
                        </form>
                    </div>
                    <div class="col-md-5 d-flex align-items-center justify-content-end">
                        <div class="mr-3 text-right" style="font-size:12px;">
                            Saldo Buku: <strong id="lblRekBuku">Rp 0</strong> &bull;
                            Saldo Bank: <strong id="lblRekBank">Rp 0</strong><br>
                            Selisih: <strong id="lblRekSelisih" class="text-danger">Rp 0</strong> &bull;
                            Cocok: <strong id="lblRekMatch">0/0</strong>
                        </div>
                        <button type="button" class="btn-acc-primary" id="btnFinalizeRekon"><i class="fas fa-lock"></i> Finalisasi</button>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <h6 class="acc-section-title"><i class="fas fa-file-csv"></i> Mutasi Rekening Koran Bank</h6>
                        <div class="acc-table-wrap border rounded" style="max-height:420px;overflow:auto;">
                            <table class="acc-table">
                                <thead><tr><th>Tgl</th><th>Uraian</th><th class="text-right">Keluar (Dr)</th><th class="text-right">Masuk (Cr)</th><th class="text-center">Aksi / Status</th></tr></thead>
                                <tbody id="tbodyMutasiBank"><tr><td colspan="5" class="text-center py-4 text-muted">Klik Muat Data / Import Mutasi CSV/Excel.</td></tr></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="acc-section-title"><i class="fas fa-book"></i> Mutasi Buku Besar Bank (Office)</h6>
                        <div class="acc-table-wrap border rounded" style="max-height:420px;overflow:auto;">
                            <table class="acc-table">
                                <thead><tr><th>Tgl</th><th>No. Jurnal</th><th>Keterangan</th><th class="text-right">Masuk (Dr)</th><th class="text-right">Keluar (Cr)</th><th class="text-center">Match</th></tr></thead>
                                <tbody id="tbodyBookLines"><tr><td colspan="6" class="text-center py-4 text-muted">Klik Muat Data untuk menampilkan jurnal bank.</td></tr></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <!-- TAB 5: HISTORI BANK (ACCURATE STYLE) -->
            <div class="acc-tab-pane <?= $active_tab === 'histori' ? 'active' : '' ?>" id="tab-kb-histori">
                <div class="acc-filter-bar px-0 pt-0 border-0 mb-3">
                    <div style="flex:1 1 260px;">
                        <select id="hb_coa" class="form-control">
                            <?php foreach ($kas_bank_coas as $kb): ?>
                                <option value="<?= (int) $kb->id ?>"><?= htmlspecialchars($kb->kode_akun . ' - ' . $kb->nama_akun) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="width:145px;"><input type="date" id="hb_dari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
                    <div style="width:145px;"><input type="date" id="hb_sampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
                    <button type="button" class="btn-acc-navy" id="btnLoadHistoriBank"><i class="fas fa-sync-alt"></i> Tampilkan Histori</button>
                </div>
                <div class="acc-kpi-strip mb-3">
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Saldo Awal</div><div class="acc-kpi-mini-val" style="font-size:15px;" id="hbSaldoAwal">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Masuk (Dr)</div><div class="acc-kpi-mini-val text-success" style="font-size:15px;" id="hbTotMasuk">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Total Keluar (Cr)</div><div class="acc-kpi-mini-val text-danger" style="font-size:15px;" id="hbTotKeluar">Rp 0</div></div></div>
                    <div class="acc-kpi-mini"><div><div class="acc-kpi-mini-label">Saldo Akhir</div><div class="acc-kpi-mini-val text-primary" style="font-size:15px;" id="hbSaldoAkhir">Rp 0</div></div></div>
                </div>
                <div class="acc-table-wrap border rounded">
                    <table class="acc-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Sumber #</th>
                                <th>Tipe Transaksi</th>
                                <th>Keterangan</th>
                                <th class="text-right">Mutasi</th>
                                <th class="text-center">Tipe</th>
                                <th class="text-right">Saldo</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyHistoriBank"><tr><td colspan="7" class="text-center py-4 text-muted">Pilih rekening &amp; klik Tampilkan Histori.</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ambil Pencatatan Beban -->
<div class="modal fade" id="modalPullBeban" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header acc-modal-header"><h5 class="modal-title"><i class="fas fa-receipt mr-2"></i>Ambil Dari Pencatatan Beban Belum Lunas</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body acc-table-wrap">
            <table class="acc-table">
                <thead><tr><th>No. Beban</th><th>Tanggal</th><th>Hutang Beban</th><th>Keterangan</th><th class="text-right">Sisa Bayar</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php if (empty($unpaid_beban)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada pencatatan beban yang belum lunas.</td></tr>
                    <?php else: foreach ($unpaid_beban as $ub): ?>
                        <tr>
                            <td class="acc-code"><?= htmlspecialchars($ub->no_beban) ?></td>
                            <td><?= htmlspecialchars($ub->tgl_beban) ?></td>
                            <td><small><?= htmlspecialchars(($ub->kode_hutang ?: '') . ' ' . ($ub->nama_hutang ?: '')) ?></small></td>
                            <td><?= htmlspecialchars($ub->keterangan ?: '-') ?></td>
                            <td class="acc-num font-weight-bold text-danger">Rp <?= number_format(round((float) $ub->sisa_idr), 0, ',', '.') ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary btn-pick-beban"
                                    data-id="<?= (int) $ub->id ?>"
                                    data-no="<?= htmlspecialchars($ub->no_beban) ?>"
                                    data-coa="<?= (int) $ub->id_coa_hutang_beban ?>"
                                    data-divisi="<?= (int) ($ub->id_divisi ?: 0) ?>"
                                    data-sisa="<?= (float) $ub->sisa_idr ?>"
                                    data-ket="<?= htmlspecialchars($ub->keterangan ?: ('Pelunasan ' . $ub->no_beban)) ?>">Pilih</button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div></div>
</div>

<!-- Modal Tambah/Edit Rekening -->
<div class="modal fade" id="modalRekening" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header bg-dark text-white"><h5 class="modal-title">Master Rekening Kas / Bank</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
        <form id="formRekening">
            <div class="modal-body">
                <input type="hidden" name="id" id="rk_id" value="0">
                <div class="form-group"><label class="acc-form-label">Hubungkan Ke COA (kosong = buat akun COA baru otomatis)</label><select class="form-control" name="id_coa" id="rk_coa"><option value="0">-- Buat Akun COA 1-11xx Baru Otomatis --</option><?php foreach ($kas_bank_coas as $kb): ?><option value="<?= (int) $kb->id ?>"><?= htmlspecialchars($kb->kode_akun . ' - ' . $kb->nama_akun) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label class="acc-form-label">Nama Rekening <span class="text-danger">*</span></label><input type="text" class="form-control" name="nama_rekening" id="rk_nama" required></div>
                <div class="row">
                    <div class="col-6 form-group"><label class="acc-form-label">Bank Master</label><select class="form-control" name="id_bank_master" id="rk_bank"><option value="">-- Lainnya --</option><?php foreach ($bank_masters as $bm): ?><option value="<?= (int) $bm->id_bank ?>"><?= htmlspecialchars($bm->nama_bank) ?></option><?php endforeach; ?></select></div>
                    <div class="col-6 form-group"><label class="acc-form-label">No. Rekening</label><input type="text" class="form-control" name="no_rekening" id="rk_norek"></div>
                    <div class="col-4 form-group"><label class="acc-form-label">Jenis</label><select class="form-control" name="jenis" id="rk_jenis"><option value="BANK">BANK</option><option value="KAS">KAS</option></select></div>
                    <div class="col-4 form-group"><label class="acc-form-label">Mata Uang</label><select class="form-control" name="currency_code" id="rk_curr"><?php foreach ($currencies as $cu): ?><option value="<?= htmlspecialchars($cu->kode) ?>"><?= htmlspecialchars($cu->kode) ?></option><?php endforeach; ?></select></div>
                    <div class="col-4 form-group"><label class="acc-form-label">Status</label><select class="form-control" name="is_active" id="rk_active"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn-acc-primary">Simpan Rekening</button></div>
        </form>
    </div></div>
</div>

<!-- Modal Quick Bank Adjustment -->
<div class="modal fade" id="modalQuickAdj" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header bg-dark text-white"><h5 class="modal-title">Buat Jurnal Penyesuaian Cepat</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
        <form id="formQuickAdj">
            <div class="modal-body">
                <input type="hidden" name="id_mutasi" id="qa_mutasi">
                <div class="alert alert-light border" id="qa_info"></div>
                <div class="form-group">
                    <label class="acc-form-label">Pilih Akun Lawan (Contoh: 6-1006 Biaya Admin Bank / 7-1001 Jasa Giro)</label>
                    <select class="form-control" name="id_coa_lawan" required>
                        <?php foreach ($coa_options as $c): ?><option value="<?= (int) $c->id ?>" <?= in_array($c->kode_akun, ['6-1006', '7-1001'], true) ? 'selected' : '' ?>><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn-acc-primary">Posting &amp; Cocokkan Otomatis</button></div>
        </form>
    </div></div>
</div>

<div class="modal fade" id="modalJurnalKb" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header bg-dark text-white"><h5 class="modal-title">Rincian Jurnal Kas/Bank</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div><div class="modal-body" id="bodyJurnalKb">Memuat...</div></div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var coaOptions = <?= json_encode(array_map(function($c) { return ['id' => (int) $c->id, 'label' => $c->kode_akun . ' - ' . $c->nama_akun]; }, $coa_options)) ?>;
    var selectedMutasiId = null;

    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function addKbLine() {
        var opt = '<option value="">-- Pilih Akun Lawan --</option>';
        coaOptions.forEach(function(c) { opt += '<option value="' + c.id + '">' + esc(c.label) + '</option>'; });
        $('#tbodyKbLines').append('<tr><td><select class="form-control form-control-sm" name="line_id_coa[]" required>' + opt + '</select></td><td><input type="text" class="form-control form-control-sm" name="line_keterangan[]" placeholder="Uraian"></td><td><input type="number" step="0.01" class="form-control form-control-sm text-right kb-nom" name="line_nominal[]" value="0" required></td><td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-del-kb">&times;</button></td></tr>');
    }
    function recalcKb() {
        var tot = 0; $('.kb-nom').each(function() { tot += parseFloat($(this).val() || 0); });
        $('#lblKbTot').text($('#trx_curr').val() + ' ' + fmtNum(tot));
    }

    function loadTrxList() {
        $.getJSON(baseUrl + 'acc_kas_bank/ajax_list_transaksi', { tgl_dari: $('#fltKbDari').val(), tgl_sampai: $('#fltKbSampai').val(), jenis_transaksi: $('#fltKbJenis').val() }, function(res) {
            if (res.status !== 'success') return;
            var rows = res.data || [];
            if (!rows.length) { $('#tbodyKbList').html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada transaksi Kas/Bank.</td></tr>'); return; }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var rek = r.jenis_transaksi === 'TRANSFER' ? ((r.kode_asal || '') + ' -> ' + (r.kode_tujuan || '')) : ((r.kode_asal || '') + ' ' + (r.nama_asal || ''));
                var jrn = r.id_jurnal ? '<button type="button" class="btn btn-sm btn-link acc-code p-0 btn-jrn-kb" data-jid="' + r.id_jurnal + '">' + esc(r.no_jurnal || 'Jurnal') + '</button>' : '-';
                var act = '<a href="' + baseUrl + 'acc_kas_bank/print_voucher/' + r.id + '" target="_blank" class="btn btn-sm btn-outline-secondary mr-1" title="Cetak Voucher A4"><i class="fas fa-print"></i></a>';
                if (r.status === 'POSTED') {
                    act += '<button type="button" class="btn btn-sm btn-outline-primary mr-1 btn-edit-kb" data-id="' + r.id + '" title="Edit / Revisi"><i class="fas fa-edit"></i></button>';
                    act += '<button type="button" class="btn btn-sm btn-outline-danger btn-void-kb" data-id="' + r.id + '" data-no="' + esc(r.no_transaksi) + '"><i class="fas fa-ban"></i></button>';
                }
                html += '<tr><td>' + esc(r.tgl_transaksi) + '</td><td class="acc-code">' + esc(r.no_transaksi) + '</td><td>' + esc(r.jenis_transaksi) + '</td><td>' + esc(rek) + '</td><td>' + esc((r.pihak_terkait ? r.pihak_terkait + ' - ' : '') + (r.deskripsi || '')) + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(r.nominal_idr) + '</td><td>' + jrn + '</td><td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status) + '</span></td><td class="text-center">' + act + '</td></tr>';
            });
            $('#tbodyKbList').html(html);
        });
    }

    function loadRekon() {
        $.getJSON(baseUrl + 'acc_kas_bank/ajax_rekonsiliasi_data', { id_rekening: $('#rek_id').val(), bulan: $('#rek_bulan').val(), tahun: $('#rek_tahun').val() }, function(res) {
            if (res.status !== 'success') return;
            var d = res.data, s = d.summary;
            $('#lblRekBuku').text('Rp ' + fmtNum(s.saldo_buku));
            $('#lblRekBank').text('Rp ' + fmtNum(s.saldo_bank));
            $('#lblRekSelisih').text('Rp ' + fmtNum(s.selisih));
            $('#lblRekMatch').text(s.matched_mutasi + '/' + s.total_mutasi);
            if (d.rekonsiliasi) $('#rek_saldo_akhir').val(d.rekonsiliasi.saldo_akhir_rekening_koran);

            var mh = '';
            (d.mutasi || []).forEach(function(m) {
                var act = m.status_cocok === 'MATCHED'
                    ? '<span class="acc-badge acc-badge-open mr-1">MATCHED</span><button type="button" class="btn btn-xs btn-outline-secondary btn-unmatch" data-id="' + m.id + '">&times;</button>'
                    : '<button type="button" class="btn btn-xs btn-outline-primary btn-sel-mut mr-1" data-id="' + m.id + '">Pilih Buku</button><button type="button" class="btn btn-xs btn-outline-warning btn-qadj" data-id="' + m.id + '" data-info="' + esc(m.tgl_mutasi + ' | ' + m.uraian + ' (Dr ' + fmtNum(m.debit_bank) + ' / Cr ' + fmtNum(m.kredit_bank) + ')') + '">+ Jurnal</button>';
                mh += '<tr class="' + (m.status_cocok === 'MATCHED' ? 'table-success' : '') + '"><td>' + esc(m.tgl_mutasi) + '</td><td>' + esc(m.uraian) + '</td><td class="acc-num text-danger">' + fmtNum(m.debit_bank) + '</td><td class="acc-num text-success">' + fmtNum(m.kredit_bank) + '</td><td class="text-center text-nowrap">' + act + '</td></tr>';
            });
            $('#tbodyMutasiBank').html(mh || '<tr><td colspan="5" class="text-center py-4 text-muted">Belum ada mutasi diimpor.</td></tr>');

            var bh = '';
            (d.book_lines || []).forEach(function(b) {
                var matched = !!b.matched_mutasi_id;
                var mAct = matched ? '<span class="acc-badge acc-badge-open">MATCHED</span>' : '<button type="button" class="btn btn-xs btn-outline-success btn-pair-book" data-jd="' + b.id_jurnal_detail + '">Cocokkan</button>';
                bh += '<tr class="' + (matched ? 'table-success' : '') + '"><td>' + esc(b.tgl_jurnal) + '</td><td class="acc-code">' + esc(b.no_jurnal) + '</td><td>' + esc(b.keterangan || b.deskripsi || '') + '</td><td class="acc-num text-success">' + fmtNum(b.debit_idr) + '</td><td class="acc-num text-danger">' + fmtNum(b.kredit_idr) + '</td><td class="text-center">' + mAct + '</td></tr>';
            });
            $('#tbodyBookLines').html(bh || '<tr><td colspan="6" class="text-center py-4 text-muted">Belum ada jurnal bank pada periode ini.</td></tr>');
        });
    }

    function loadRekeningList() {
        $.getJSON(baseUrl + 'acc_kas_bank/ajax_list_rekening', function(res) {
            if (!res || res.status !== 'success') return;
            var rows = res.data || [];
            var h = '';
            rows.forEach(function(r) {
                var isAct = parseInt(r.is_active, 10) === 1;
                var curr = (r.currency_code || 'IDR').toUpperCase();
                var saldoHtml = 'Rp ' + fmtNum(r.saldo_idr);
                if (curr !== 'IDR') {
                    saldoHtml = esc(curr) + ' ' + fmtNum(r.saldo_orig) + '<div class="small text-muted">Rp ' + fmtNum(r.saldo_idr) + '</div>';
                }
                h += '<tr>' +
                    '<td class="acc-code">' + esc(r.kode_akun) + '</td>' +
                    '<td class="font-weight-semibold">' + esc(r.nama_rekening) + '</td>' +
                    '<td>' + esc((r.nama_bank || '-') + ' (' + r.jenis + ')') + '</td>' +
                    '<td class="acc-code">' + esc(r.no_rekening || '-') + '</td>' +
                    '<td>' + esc(curr) + '</td>' +
                    '<td class="acc-num font-weight-bold text-primary">' + saldoHtml + '</td>' +
                    '<td class="text-center"><span class="acc-badge ' + (isAct ? 'acc-badge-open' : 'acc-badge-locked') + '">' + (isAct ? 'AKTIF' : 'NONAKTIF') + '</span></td>' +
                    '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-secondary btn-edit-rek" data-rek=\'' + esc(JSON.stringify(r)) + '\'><i class="fas fa-edit"></i></button></td>' +
                    '</tr>';
            });
            $('#tbodyRekening').html(h || '<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada rekening Kas/Bank.</td></tr>');
        });
    }

    $('#kbTabs .acc-tab-btn').on('click', function() {
        var t = $(this).data('tab');
        $('#kbTabs .acc-tab-btn').removeClass('active'); $(this).addClass('active');
        $('.acc-tab-pane').removeClass('active'); $('#' + t).addClass('active');
        if (t === 'tab-kb-transaksi') loadTrxList();
        else if (t === 'tab-kb-rekening') loadRekeningList();
        else if (t === 'tab-kb-rekon') loadRekon();
    });

    addKbLine();
    $('#btnAddKbLine').on('click', addKbLine);
    $(document).on('click', '.btn-del-kb', function() { if ($('#tbodyKbLines tr').length > 1) { $(this).closest('tr').remove(); recalcKb(); } });
    $(document).on('input change', '.kb-nom, #trx_curr', recalcKb);
    $(document).on('input', '#trf_nom_asal', function() { if ($('#trf_curr_asal').val() === $('#trf_curr_tuj').val()) $('#trf_nom_tuj').val($(this).val()); });

    function resetKbForm() {
        $('#formKbTrx')[0].reset();
        $('#trx_id').val('0');
        $('#trx_id_beban').val('0');
        $('#trx_tgl').val('<?= date('Y-m-d') ?>');
        $('#trx_kurs').val('1');
        $('#badgeTrxEdit').text('').hide();
        $('#btnCancelKbEdit').hide();
        $('#badgeBebanPicked').text('').hide();
        $('#btnSubmitKbTrx').html('<i class="fas fa-check"></i> Posting Transaksi Kas/Bank');
        $('#tbodyKbLines').empty(); addKbLine(); recalcKb();
    }
    function resetTrfForm() {
        $('#formTransfer')[0].reset();
        $('#trf_id').val('0');
        $('#trf_tgl').val('<?= date('Y-m-d') ?>');
        $('#barTrfEdit').removeClass('d-flex').addClass('d-none');
        $('#badgeTrfEdit').text('');
        $('#btnSubmitTrf').html('<i class="fas fa-random"></i> Posting Transfer Antar Bank');
    }
    $('#btnCancelKbEdit').on('click', resetKbForm);
    $('#btnCancelTrfEdit').on('click', resetTrfForm);

    $(document).on('click', '.btn-edit-kb', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_kas_bank/ajax_detail_transaksi/' + id, function(res) {
            if (!res || res.status !== 'success' || !res.data) { Swal.fire('Gagal', (res && res.msg) || 'Gagal memuat detail transaksi.', 'error'); return; }
            var r = res.data;
            if (r.jenis_transaksi === 'TRANSFER') {
                $('#trf_id').val(r.id);
                $('#trf_tgl').val(r.tgl_transaksi);
                $('#trf_coa_asal').val(r.id_coa_asal);
                $('#trf_coa_tuj').val(r.id_coa_tujuan);
                $('#trf_curr_asal').val(r.currency_code || 'IDR');
                $('#trf_kurs_asal').val(r.kurs || 1);
                $('#trf_nom_asal').val(r.nominal_orig || 0);
                $('#trf_curr_tuj').val(r.currency_tujuan || r.currency_code || 'IDR');
                $('#trf_kurs_tuj').val(r.kurs_tujuan || r.kurs || 1);
                $('#trf_nom_tuj').val(r.nominal_tujuan_orig || r.nominal_orig || 0);
                $('#trf_admin').val(r.biaya_admin_idr || 0);
                $('#trf_ref').val(r.no_referensi || '');
                $('#trf_desk').val(r.deskripsi || '');
                $('#badgeTrfEdit').text('Mode Revisi: ' + r.no_transaksi);
                $('#barTrfEdit').removeClass('d-none').addClass('d-flex');
                $('#btnSubmitTrf').html('<i class="fas fa-save"></i> Simpan Revisi Transfer');
                $('#kbTabs .acc-tab-btn[data-tab="tab-kb-transfer"]').click();
                $('html, body').animate({ scrollTop: $('#formTransfer').offset().top - 80 }, 200);
                return;
            }
            $('#trx_id').val(r.id);
            $('#trx_jenis').val(r.jenis_transaksi);
            $('#trx_coa_asal').val(r.id_coa_asal);
            $('#trx_tgl').val(r.tgl_transaksi);
            $('#trx_curr').val(r.currency_code || 'IDR');
            $('#trx_kurs').val(r.kurs || 1);
            $('#trx_pihak').val(r.pihak_terkait || '');
            $('#trx_ref').val(r.no_referensi || '');
            $('#trx_divisi').val(r.id_divisi || '');
            $('#trx_desk').val(r.deskripsi || '');
            $('#trx_id_beban').val(r.id_pencatatan_beban || '0');
            if (parseInt(r.id_pencatatan_beban || 0, 10) > 0) $('#badgeBebanPicked').text('Terkait Beban #' + r.id_pencatatan_beban).show();
            else $('#badgeBebanPicked').text('').hide();
            $('#tbodyKbLines').empty();
            if (r.lines && r.lines.length) {
                r.lines.forEach(function(ln) {
                    addKbLine();
                    var $tr = $('#tbodyKbLines tr:last');
                    $tr.find('select[name="line_id_coa[]"]').val(ln.id_coa);
                    $tr.find('input[name="line_keterangan[]"]').val(ln.keterangan || '');
                    $tr.find('.kb-nom').val(ln.nominal_orig || 0);
                });
            } else {
                addKbLine();
            }
            recalcKb();
            $('#badgeTrxEdit').text('Mode Revisi: ' + r.no_transaksi).show();
            $('#btnCancelKbEdit').show();
            $('#btnSubmitKbTrx').html('<i class="fas fa-save"></i> Simpan Revisi Transaksi');
            $('html, body').animate({ scrollTop: $('#formKbTrx').offset().top - 80 }, 200);
        });
    });

    $('#formKbTrx').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_kas_bank/ajax_post_transaksi', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                resetKbForm();
                loadTrxList(); loadRekeningList();
            }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $('#formTransfer').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_kas_bank/ajax_post_transfer', $(this).serialize(), function(res) {
            if (res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                resetTrfForm();
                loadTrxList(); loadRekeningList();
            }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $('#btnAddRekening').on('click', function() { $('#formRekening')[0].reset(); $('#rk_id').val('0'); $('#modalRekening').modal('show'); });
    $(document).on('click', '.btn-edit-rek', function() {
        var r = $(this).data('rek');
        $('#rk_id').val(r.id); $('#rk_coa').val(r.id_coa); $('#rk_nama').val(r.nama_rekening);
        $('#rk_bank').val(r.id_bank_master || ''); $('#rk_norek').val(r.no_rekening || '');
        $('#rk_jenis').val(r.jenis); $('#rk_curr').val(r.currency_code); $('#rk_active').val(r.is_active);
        $('#modalRekening').modal('show');
    });
    $('#formRekening').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_kas_bank/ajax_save_rekening', $(this).serialize(), function(res) {
            if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); location.reload(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-void-kb', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', icon: 'warning', showCancelButton: true, confirmButtonColor: '#c62828', confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (r.isConfirmed || (r.value !== undefined && !r.dismiss)) {
                $.post(baseUrl + 'acc_kas_bank/ajax_void_transaksi/' + id, { reason: r.value || 'Void kas/bank' }, function(res) {
                    if (res.status === 'success') { Swal.fire('Void', res.msg, 'success'); loadTrxList(); loadRekeningList(); }
                    else Swal.fire('Gagal', res.msg, 'error');
                }, 'json');
            }
        });
    });

    $('#formImportMutasi').on('submit', function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.append('id_rekening', $('#rek_id').val()); fd.append('bulan', $('#rek_bulan').val()); fd.append('tahun', $('#rek_tahun').val());
        $.ajax({ url: baseUrl + 'acc_kas_bank/ajax_import_mutasi', type: 'POST', data: fd, contentType: false, processData: false, dataType: 'json', success: function(res) {
            if (res.status === 'success') { Swal.fire('Diimpor', res.msg, 'success'); loadRekon(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }});
    });

    $('#btnLoadRekon').on('click', loadRekon);
    $('#btnAutoMatch').on('click', function() {
        $.post(baseUrl + 'acc_kas_bank/ajax_auto_match', { id_rekening: $('#rek_id').val(), bulan: $('#rek_bulan').val(), tahun: $('#rek_tahun').val() }, function(res) {
            if (res.status === 'success') { Swal.fire('Auto-Match', res.msg, 'success'); loadRekon(); }
            else Swal.fire('Info', res.msg, 'info');
        }, 'json');
    });

    $(document).on('click', '.btn-sel-mut', function() {
        selectedMutasiId = $(this).data('id');
        $('.btn-sel-mut').removeClass('btn-primary').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-primary').addClass('btn-primary');
    });
    $(document).on('click', '.btn-pair-book', function() {
        if (!selectedMutasiId) { Swal.fire('Info', 'Klik tombol "Pilih Buku" pada baris Mutasi Bank di sebelah kiri terlebih dahulu.', 'info'); return; }
        $.post(baseUrl + 'acc_kas_bank/ajax_manual_match', { id_mutasi: selectedMutasiId, id_jurnal_detail: $(this).data('jd') }, function(res) {
            if (res.status === 'success') { selectedMutasiId = null; loadRekon(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $(document).on('click', '.btn-unmatch', function() {
        $.post(baseUrl + 'acc_kas_bank/ajax_manual_match', { id_mutasi: $(this).data('id'), id_jurnal_detail: 0 }, function() { loadRekon(); }, 'json');
    });
    $(document).on('click', '.btn-qadj', function() {
        $('#qa_mutasi').val($(this).data('id')); $('#qa_info').text($(this).data('info')); $('#modalQuickAdj').modal('show');
    });
    $('#formQuickAdj').on('submit', function(e) {
        e.preventDefault();
        $.post(baseUrl + 'acc_kas_bank/ajax_quick_adjust', $(this).serialize(), function(res) {
            if (res.status === 'success') { $('#modalQuickAdj').modal('hide'); Swal.fire('Berhasil', res.msg, 'success'); loadRekon(); loadRekeningList(); }
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });
    $('#btnFinalizeRekon').on('click', function() {
        $.post(baseUrl + 'acc_kas_bank/ajax_finalize_rekonsiliasi', { id_rekening: $('#rek_id').val(), bulan: $('#rek_bulan').val(), tahun: $('#rek_tahun').val(), saldo_akhir_rekening_koran: $('#rek_saldo_akhir').val() || 0 }, function(res) {
            if (res.status === 'success') Swal.fire('Reconciled', res.msg, 'success');
            else Swal.fire('Gagal', res.msg, 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-jrn-kb', function() {
        var jid = $(this).data('jid'); $('#modalJurnalKb').modal('show');
        $.getJSON(baseUrl + 'acc_kas_bank/ajax_jurnal/' + jid, function(res) {
            if (res.status !== 'success') return;
            var j = res.data, h = '<div class="mb-2"><strong>' + esc(j.no_jurnal) + '</strong> &bull; ' + esc(j.tgl_jurnal) + '</div><table class="acc-table"><thead><tr><th>Kode</th><th>Nama Akun</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th></tr></thead><tbody>';
            (j.details || []).forEach(function(d) { h += '<tr><td class="acc-code">' + esc(d.kode_akun) + '</td><td>' + esc(d.nama_akun) + '</td><td>' + esc(d.keterangan || '') + '</td><td class="acc-num">' + fmtNum(d.debit_idr) + '</td><td class="acc-num">' + fmtNum(d.kredit_idr) + '</td></tr>'; });
            $('#bodyJurnalKb').html(h + '</tbody></table>');
        });
    });

    function loadHistoriBank() {
        $('#tbodyHistoriBank').html('<tr><td colspan="7" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat histori bank...</td></tr>');
        $.getJSON(baseUrl + 'acc_kas_bank/ajax_histori_bank', {
            id_coa: $('#hb_coa').val(),
            tgl_dari: $('#hb_dari').val(),
            tgl_sampai: $('#hb_sampai').val()
        }, function(res) {
            if (!res || res.status !== 'success') return;
            var d = res.data || {};
            $('#hbSaldoAwal').text('Rp ' + fmtNum(d.saldo_awal || 0));
            $('#hbTotMasuk').text('Rp ' + fmtNum(d.total_masuk || 0));
            $('#hbTotKeluar').text('Rp ' + fmtNum(d.total_keluar || 0));
            $('#hbSaldoAkhir').text('Rp ' + fmtNum(d.saldo_akhir || 0));
            var rows = d.rows || [];
            if (!rows.length) {
                $('#tbodyHistoriBank').html('<tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada mutasi pada periode ini.</td></tr>');
                return;
            }
            var html = '<tr class="table-light"><td colspan="6" class="font-weight-bold">Saldo Awal per ' + esc($('#hb_dari').val()) + '</td><td class="acc-num font-weight-bold">Rp ' + fmtNum(d.saldo_awal || 0) + '</td></tr>';
            rows.forEach(function(r) {
                var badge = r.arah === 'MASUK' ? '<span class="acc-badge acc-badge-open">Masuk</span>' : '<span class="acc-badge acc-badge-locked">Keluar</span>';
                html += '<tr>' +
                    '<td>' + esc(r.tgl_jurnal) + '</td>' +
                    '<td class="acc-code"><a href="javascript:void(0)" class="btn-jrn-kb" data-jid="' + r.id_jurnal + '">' + esc(r.no_sumber) + '</a></td>' +
                    '<td><span class="acc-badge acc-badge-system">' + esc(r.tipe) + '</span></td>' +
                    '<td>' + esc(r.keterangan) + '</td>' +
                    '<td class="acc-num font-weight-bold ' + (r.arah === 'MASUK' ? 'text-success' : 'text-danger') + '">Rp ' + fmtNum(r.mutasi_idr) + '</td>' +
                    '<td class="text-center">' + badge + '</td>' +
                    '<td class="acc-num font-weight-bold">Rp ' + fmtNum(r.saldo_idr) + '</td>' +
                    '</tr>';
            });
            $('#tbodyHistoriBank').html(html);
        });
    }

    function applyPickedBeban(id, no, coaId, divisiId, sisa, ket) {
        $('#trx_jenis').val('KELUAR');
        $('#trx_id_beban').val(id);
        $('#trx_ref').val(no);
        $('#trx_divisi').val(divisiId || '');
        $('#trx_desk').val('Pelunasan Pencatatan Beban ' + no + (ket ? ' - ' + ket : ''));
        $('#badgeBebanPicked').text('Tarik Beban: ' + no).show();
        $('#tbodyKbLines').empty();
        addKbLine();
        var $tr = $('#tbodyKbLines tr:first');
        $tr.find('select[name="line_id_coa[]"]').val(coaId);
        $tr.find('input[name="line_keterangan[]"]').val('Pelunasan ' + no);
        $tr.find('.kb-nom').val(sisa);
        recalcKb();
    }

    $(document).on('click', '.btn-pick-beban', function() {
        var b = $(this);
        $('#modalPullBeban').modal('hide');
        applyPickedBeban(b.data('id'), b.data('no'), b.data('coa'), b.data('divisi'), b.data('sisa'), b.data('ket'));
    });

    $('#btnLoadHistoriBank').on('click', loadHistoriBank);
    $('#kbTabs .acc-tab-btn[data-tab="tab-kb-histori"]').on('click', loadHistoriBank);
    $('#btnFilterKb').on('click', loadTrxList);
    if ('<?= $active_tab ?>' === 'transaksi') loadTrxList();
    if ('<?= $active_tab ?>' === 'histori') loadHistoriBank();
    if ('<?= $active_tab ?>' === 'rekonsiliasi') loadRekon();

    // Auto-refresh live bank balances & history when returning from another Workspace tab (e.g. AP/AR Payment)
    var lastKbRefresh = Date.now();
    function maybeAutoRefreshKb(force) {
        var now = Date.now();
        if (force ? (now - lastKbRefresh >= 800) : (now - lastKbRefresh >= 5000)) {
            lastKbRefresh = now;
            loadRekeningList();
            if ($('#tab-kb-histori').hasClass('active')) loadHistoriBank();
            else if ($('#tab-kb-transaksi').hasClass('active')) loadTrxList();
        }
    }
    document.addEventListener('visibilitychange', function() { if (!document.hidden) maybeAutoRefreshKb(false); });
    window.addEventListener('focus', function() { maybeAutoRefreshKb(false); });
    window.addEventListener('message', function(ev) {
        if (ev.origin === window.location.origin && ev.data && ev.data.type === 'acc:tab-activated') {
            maybeAutoRefreshKb(true);
        }
    });

    var kbParams = new URLSearchParams(window.location.search);
    if (kbParams.get('beban_id')) {
        $.getJSON(baseUrl + 'acc_beban/ajax_detail/' + parseInt(kbParams.get('beban_id'), 10), function(res) {
            if (res && res.status === 'success' && res.data) {
                var b = res.data;
                applyPickedBeban(b.id, b.no_beban, b.id_coa_hutang_beban, b.id_divisi || '', b.sisa_idr, b.keterangan || '');
            }
        });
    }
});
</script>
