<?php $this->load->view('pages/acc_core/_acc_header_assets'); ?>
<?php
$defaultUmPenjualan = 0;
$defaultUmPembelian = 0;
$defaultKasbonCoa   = 0;
foreach ($coa_options as $c) {
    if ($c->kode_akun === '2-1203') {
        $defaultUmPenjualan = (int) $c->id;
    } elseif ($c->kode_akun === '1-1505') {
        $defaultUmPembelian = (int) $c->id;
    } elseif ($c->kode_akun === '1-1301') {
        $defaultKasbonCoa = (int) $c->id;
    }
}
?>
<div class="acc-shell">
    <div class="acc-topbar">
        <div>
            <h4><i class="fas fa-hand-holding-usd mr-2 text-danger"></i><?= htmlspecialchars($page_title) ?></h4>
            <div class="acc-subtitle"><?= htmlspecialchars($page_desc) ?></div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('acc_piutang') ?>" class="btn-acc-ghost"><i class="fas fa-arrow-left"></i> Piutang (AR)</a>
            <a href="<?= base_url('acc_hutang') ?>" class="btn-acc-ghost"><i class="fas fa-file-invoice-dollar"></i> Hutang (AP)</a>
        </div>
    </div>

    <div class="acc-tabs" id="umTabs">
        <button type="button" class="acc-tab-btn <?= $active_tipe === 'PENJUALAN' ? 'active' : '' ?>" data-tipe="PENJUALAN">
            <i class="fas fa-arrow-circle-down mr-1 text-success"></i> Uang Muka Penjualan (DP Customer)
        </button>
        <button type="button" class="acc-tab-btn <?= $active_tipe === 'PEMBELIAN' ? 'active' : '' ?>" data-tipe="PEMBELIAN">
            <i class="fas fa-arrow-circle-up mr-1 text-danger"></i> Uang Muka Pembelian (DP Pemasok)
        </button>
        <button type="button" class="acc-tab-btn <?= $active_tipe === 'KASBON' ? 'active' : '' ?>" data-tipe="KASBON">
            <i class="fas fa-user-clock mr-1 text-warning"></i> Kasbon / Uang Muka Karyawan
        </button>
    </div>

    <div class="acc-card mb-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="font-weight-bold mb-0" id="lblUmFormTitle">
                <?= $active_tipe === 'PEMBELIAN' ? 'Catat Pembayaran Uang Muka ke Pemasok' : 'Catat Penerimaan Uang Muka dari Customer' ?>
            </h6>
            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnCancelUmEdit" style="display:none;"><i class="fas fa-times mr-1"></i>Batal Edit</button>
        </div>
        <form id="formUmPost">
            <input type="hidden" name="id" id="um_id" value="0">
            <input type="hidden" name="tipe" id="um_tipe" value="<?= htmlspecialchars($active_tipe) ?>">
            <input type="hidden" name="nama_kontak" id="um_nama_kontak" value="">
            <div class="row">
                <div class="col-md-2 form-group">
                    <label class="font-weight-semibold">Tanggal DP</label>
                    <input type="date" name="tgl_transaksi" id="um_tgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-4 form-group">
                    <label class="font-weight-semibold" id="lblUmKontak"><?= $active_tipe === 'PEMBELIAN' ? 'Pemasok / Forwarder' : 'Customer / Pelanggan' ?></label>
                    <select name="kontak_key" id="um_kontak" class="form-control" required></select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="font-weight-semibold">Akun Kas / Bank</label>
                    <select name="id_coa_kas_bank" id="um_bank" class="form-control" required>
                        <option value="">-- Pilih Kas / Bank --</option>
                        <?php foreach ($kas_bank_coas as $cb): ?>
                            <option value="<?= (int) $cb->id ?>"><?= htmlspecialchars($cb->kode_akun . ' - ' . $cb->nama_akun) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="font-weight-semibold">Akun COA Uang Muka</label>
                    <select name="id_coa_uang_muka" id="um_coa" class="form-control" required>
                        <?php foreach ($coa_options as $c): ?>
                            <option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="font-weight-semibold">Mata Uang</label>
                    <select name="currency_code" id="um_curr" class="form-control">
                        <?php foreach ($currencies as $cu): ?>
                            <option value="<?= htmlspecialchars($cu->kode) ?>" data-kurs="<?= (float) $cu->kurs_terakhir ?>" <?= $cu->kode === 'IDR' ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cu->kode) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="font-weight-semibold">Kurs Tengah BI</label>
                    <input type="number" step="0.000001" name="kurs" id="um_kurs" class="form-control text-right" value="1" required>
                </div>
                <div class="col-md-3 form-group">
                    <label class="font-weight-semibold">Nominal Uang Muka (Orig)</label>
                    <input type="number" step="0.01" min="0.01" name="nominal_orig" id="um_nom" class="form-control text-right font-weight-bold" placeholder="0.00" required>
                </div>
                <div class="col-md-2 form-group">
                    <label class="font-weight-semibold">No. Referensi / Giro</label>
                    <input type="text" name="no_referensi" class="form-control" placeholder="Opsional">
                </div>
                <div class="col-md-3 form-group">
                    <label class="font-weight-semibold">Catatan</label>
                    <input type="text" name="catatan" class="form-control" placeholder="Keterangan DP PO/Kontrak">
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                <div class="text-muted small">Ekuivalen IDR: <strong id="lblUmIdr" class="text-dark">Rp 0,00</strong></div>
                <button type="submit" class="btn-acc-primary" id="btnSubmitUm"><i class="fas fa-check-circle mr-1"></i> Posting Uang Muka</button>
            </div>
        </form>
    </div>

    <div class="acc-card">
        <div class="acc-filter-bar mb-3">
            <div style="width:150px;"><input type="date" id="fltUmDari" class="form-control" value="<?= htmlspecialchars($default_dari) ?>"></div>
            <div style="width:150px;"><input type="date" id="fltUmSampai" class="form-control" value="<?= htmlspecialchars($default_sampai) ?>"></div>
            <button type="button" class="btn-acc-ghost" id="btnFilterUm"><i class="fas fa-sync-alt"></i> Muat Ulang</button>
        </div>
        <div class="acc-table-wrap">
            <table class="acc-table" id="tblUmList">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Dokumen DP</th>
                        <th>Kontak</th>
                        <th>Kas / Bank</th>
                        <th class="text-right">Nominal DP</th>
                        <th class="text-right">Terpakai</th>
                        <th class="text-right">Sisa DP</th>
                        <th>Jurnal</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyUmList">
                    <tr><td colspan="10" class="text-center py-4 text-muted">Memuat data uang muka...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Alokasi DP ke Faktur -->
<div class="modal fade" id="modalApplyUm" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-link mr-2"></i>Alokasi Uang Muka ke Faktur Terbuka</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form id="formApplyUm">
                <div class="modal-body">
                    <input type="hidden" name="id_uang_muka" id="app_id_um">
                    <div class="alert alert-light border mb-3" id="appSummary"></div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">Tanggal Alokasi</label>
                            <input type="date" name="tgl_alokasi" id="app_tgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-8 form-group">
                            <label class="font-weight-semibold">Pilih Faktur Terbuka (Mata Uang Sama)</label>
                            <select name="id_dokumen" id="app_dok" class="form-control" required></select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-semibold">Nominal DP yang Dialokasikan</label>
                        <input type="number" step="0.01" min="0.01" name="nominal_pakai_orig" id="app_nom" class="form-control text-right font-weight-bold" required>
                        <small class="text-muted">Selisih kurs antara kurs saat terima/bayar DP dengan kurs faktur akan dijurnal otomatis ke Laba/Rugi Selisih Kurs.</small>
                    </div>
                    <h6 class="font-weight-bold mt-3">Riwayat Alokasi DP Ini</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-light">
                                <tr><th>Tanggal</th><th>No. Faktur</th><th class="text-right">Nominal Pakai</th><th class="text-right">Selisih Kurs (IDR)</th><th>Jurnal</th><th>Aksi</th></tr>
                            </thead>
                            <tbody id="tbodyAppHist"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitApply"><i class="fas fa-check mr-1"></i> Alokasikan DP</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal LPJ / Pertanggungjawaban Kasbon -->
<div class="modal fade" id="modalSettleKasbon" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="fas fa-receipt mr-2"></i>Pertanggungjawaban (LPJ) Kasbon Karyawan</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="formSettleKasbon">
                <div class="modal-body">
                    <input type="hidden" name="id_uang_muka" id="kb_id_um">
                    <div class="alert alert-light border mb-3" id="kbSummary"></div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">Tanggal LPJ</label>
                            <input type="date" name="tgl_settle" id="kb_tgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-8 form-group">
                            <label class="font-weight-semibold">Kas / Bank untuk Pengembalian Sisa / Reimburse</label>
                            <select name="id_coa_kas_selisih" id="kb_kas" class="form-control" required>
                                <?php foreach ($kas_bank_coas as $cb): ?>
                                    <option value="<?= (int) $cb->id ?>"><?= htmlspecialchars($cb->kode_akun . ' - ' . $cb->nama_akun) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">Akun Beban Realisasi</label>
                            <select id="kb_coa_beban" class="form-control" required>
                                <?php foreach ($coa_options as $c): ?>
                                    <option value="<?= (int) $c->id ?>"><?= htmlspecialchars($c->kode_akun . ' - ' . $c->nama_akun) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="font-weight-semibold">Realisasi Beban (IDR)</label>
                            <input type="number" step="0.01" min="0" id="kb_nom_beban" class="form-control text-right" value="0" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="font-weight-semibold">Keterangan LPJ</label>
                            <input type="text" id="kb_ket" class="form-control" placeholder="Biaya dinas / dll">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-warning font-weight-bold" id="btnSubmitKasbon"><i class="fas fa-check mr-1"></i> Posting LPJ Kasbon</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Rincian Jurnal -->
<div class="modal fade" id="modalJurnalUm" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Rincian Jurnal Uang Muka</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="bodyJurnalUm">Memuat...</div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var customers = <?= json_encode(array_map(function ($c) {
        return ['key' => (string) $c->id_customer, 'name' => $c->nama_customer];
    }, $customers)) ?>;
    var suppliers = <?= json_encode(array_map(function ($s) {
        return ['key' => ($s->sumber_pemasok . '|' . $s->id_pemasok), 'name' => $s->nama_pemasok . ' (' . $s->sumber_pemasok . ')'];
    }, $suppliers)) ?>;
    var employees = <?= json_encode(array_map(function ($e) {
        return ['key' => (string) $e->id, 'name' => $e->nama];
    }, $employees ?? [])) ?>;
    var defaultUmPenj = <?= (int) $defaultUmPenjualan ?>;
    var defaultUmPemb = <?= (int) $defaultUmPembelian ?>;
    var defaultKasbon = <?= (int) $defaultKasbonCoa ?>;
    var currentTipe = '<?= htmlspecialchars($active_tipe) ?>';
    var activeDpObj = null;

    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtNum(v) { return Math.round(Number(v || 0)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }); }

    function populateKontak() {
        var list = currentTipe === 'PEMBELIAN' ? suppliers : (currentTipe === 'KASBON' ? employees : customers);
        var opt = '<option value="">-- Pilih Kontak --</option>';
        list.forEach(function(item) {
            opt += '<option value="' + esc(item.key) + '" data-name="' + esc(item.name) + '">' + esc(item.name) + '</option>';
        });
        $('#um_kontak').html(opt);
        $('#um_nama_kontak').val('');
        $('#um_tipe').val(currentTipe);
        $('#lblUmFormTitle').text(currentTipe === 'PEMBELIAN' ? 'Catat Pembayaran Uang Muka ke Pemasok' : (currentTipe === 'KASBON' ? 'Catat Pencairan Kasbon / Uang Muka Karyawan' : 'Catat Penerimaan Uang Muka dari Customer'));
        $('#lblUmKontak').text(currentTipe === 'PEMBELIAN' ? 'Pemasok / Forwarder' : (currentTipe === 'KASBON' ? 'Karyawan' : 'Customer / Pelanggan'));
        var defCoa = currentTipe === 'PEMBELIAN' ? defaultUmPemb : (currentTipe === 'KASBON' ? defaultKasbon : defaultUmPenj);
        if (defCoa > 0) $('#um_coa').val(defCoa);
    }

    function recalcUmIdr() {
        var k = parseFloat($('#um_kurs').val() || 1);
        var n = parseFloat($('#um_nom').val() || 0);
        $('#lblUmIdr').text('Rp ' + fmtNum(k * n));
    }

    function loadList() {
        $.getJSON(baseUrl + 'acc_uang_muka/ajax_list', {
            tipe: currentTipe,
            tgl_dari: $('#fltUmDari').val(),
            tgl_sampai: $('#fltUmSampai').val()
        }, function(res) {
            if (res.status !== 'success') return;
            var rows = res.data || [];
            if (!rows.length) {
                $('#tbodyUmList').html('<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada transaksi Uang Muka.</td></tr>');
                return;
            }
            var html = '';
            rows.forEach(function(r) {
                var badge = r.status === 'POSTED' ? 'acc-badge-open' : 'acc-badge-locked';
                var jrn = r.id_jurnal ? '<button type="button" class="btn btn-sm btn-link acc-code p-0 btn-jrn-um" data-jid="' + r.id_jurnal + '">' + esc(r.no_jurnal || 'Jurnal') + '</button>' : '-';
                var act = '';
                if (r.tipe === 'PENJUALAN') {
                    act += '<a href="' + baseUrl + 'acc_uang_muka/print_kwitansi/' + r.id + '" target="_blank" class="btn btn-sm btn-outline-success mr-1" title="Cetak Kwitansi DP"><i class="fas fa-receipt"></i></a>';
                }
                if (r.status === 'POSTED') {
                    if (parseFloat(r.sisa_orig || 0) > 0.01) {
                        if (r.tipe === 'KASBON') {
                            act += '<button type="button" class="btn btn-sm btn-outline-warning btn-settle-kb mr-1" data-id="' + r.id + '" data-no="' + esc(r.no_dokumen) + '" data-nama="' + esc(r.nama_kontak) + '" data-sisa="' + parseFloat(r.sisa_orig || 0) + '" data-kurs="' + parseFloat(r.kurs || 1) + '" data-bank="' + (r.id_coa_kas_bank || '') + '" title="Pertanggungjawaban Kasbon"><i class="fas fa-receipt"></i> LPJ</button>';
                        } else {
                            act += '<button type="button" class="btn btn-sm btn-outline-primary btn-apply-um mr-1" data-id="' + r.id + '" title="Alokasi ke Faktur"><i class="fas fa-link"></i> Alokasi</button>';
                        }
                    }
                    if (parseFloat(r.terpakai_orig || 0) <= 0.01) {
                        act += '<button type="button" class="btn btn-sm btn-outline-info mr-1 btn-edit-um" data-id="' + r.id + '" title="Edit / Revisi"><i class="fas fa-edit"></i></button>';
                        act += '<button type="button" class="btn btn-sm btn-outline-danger btn-void-um" data-id="' + r.id + '" data-no="' + esc(r.no_dokumen) + '" title="Void"><i class="fas fa-ban"></i></button>';
                    }
                }
                html += '<tr><td>' + esc(r.tgl_transaksi) + '</td><td class="acc-code font-weight-bold">' + esc(r.no_dokumen) + '</td><td>' + esc(r.nama_kontak) + '</td><td>' + esc((r.kode_bank || '') + ' ' + (r.nama_bank || '')) + '</td><td class="acc-num font-weight-bold">' + esc(r.currency_code) + ' ' + fmtNum(r.nominal_orig) + '<small class="d-block text-muted">Rp ' + fmtNum(r.nominal_idr) + '</small></td><td class="acc-num text-muted">' + esc(r.currency_code) + ' ' + fmtNum(r.terpakai_orig) + '</td><td class="acc-num font-weight-bold text-primary">' + esc(r.currency_code) + ' ' + fmtNum(r.sisa_orig) + '</td><td>' + jrn + '</td><td class="text-center"><span class="acc-badge ' + badge + '">' + esc(r.status) + '</span></td><td class="text-center text-nowrap">' + (act || '-') + '</td></tr>';
            });
            $('#tbodyUmList').html(html);
        });
    }

    function resetUmForm() {
        $('#um_id').val('0');
        $('#formUmPost')[0].reset();
        $('#um_tgl').val('<?= date('Y-m-d') ?>');
        $('#um_kurs').val('1');
        $('#btnCancelUmEdit').hide();
        $('#btnSubmitUm').html('<i class="fas fa-check-circle mr-1"></i> Posting Uang Muka');
        populateKontak();
        recalcUmIdr();
    }
    $('#btnCancelUmEdit').on('click', resetUmForm);

    $('#umTabs .acc-tab-btn').on('click', function() {
        currentTipe = $(this).data('tipe');
        $('#umTabs .acc-tab-btn').removeClass('active');
        $(this).addClass('active');
        resetUmForm();
        loadList();
    });

    $(document).on('click', '.btn-edit-um', function() {
        var id = $(this).data('id');
        $.getJSON(baseUrl + 'acc_uang_muka/ajax_detail/' + id, function(res) {
            if (!res || res.status !== 'success' || !res.data) { Swal.fire('Gagal', (res && res.msg) || 'Gagal memuat detail.', 'error'); return; }
            var r = res.data;
            $('#um_id').val(r.id);
            $('#um_tgl').val(r.tgl_transaksi);
            var key = r.tipe === 'PEMBELIAN' ? ((r.sumber_kontak || 'PEMASOK_UTAMA') + '|' + r.id_kontak) : String(r.id_kontak || '');
            $('#um_kontak').val(key);
            $('#um_nama_kontak').val(r.nama_kontak || '');
            $('#um_bank').val(r.id_coa_kas_bank);
            $('#um_coa').val(r.id_coa_uang_muka);
            $('#um_curr').val(r.currency_code || 'IDR');
            $('#um_kurs').val(r.kurs || 1);
            $('#um_nom').val(r.nominal_orig || 0);
            $('#formUmPost input[name="no_referensi"]').val(r.no_referensi || '');
            $('#formUmPost input[name="catatan"]').val(r.catatan || '');
            recalcUmIdr();
            $('#lblUmFormTitle').text('Mode Revisi: ' + r.no_dokumen);
            $('#btnCancelUmEdit').show();
            $('#btnSubmitUm').html('<i class="fas fa-save mr-1"></i> Simpan Revisi Uang Muka');
            $('html, body').animate({ scrollTop: $('#formUmPost').offset().top - 80 }, 200);
        });
    });

    $('#um_kontak').on('change', function() {
        var name = $(this).find('option:selected').data('name') || '';
        $('#um_nama_kontak').val(name);
    });

    $('#um_curr').on('change', function() {
        var k = $(this).find('option:selected').data('kurs') || 1;
        $('#um_kurs').val(k);
        recalcUmIdr();
    });
    $('#um_kurs, #um_nom').on('input', recalcUmIdr);

    $('#formUmPost').on('submit', function(e) {
        e.preventDefault();
        $('#btnSubmitUm').prop('disabled', true);
        $.post(baseUrl + 'acc_uang_muka/ajax_post', $(this).serialize(), function(res) {
            $('#btnSubmitUm').prop('disabled', false);
            if (res.status === 'success') {
                Swal.fire('Berhasil', res.msg, 'success');
                resetUmForm();
                loadList();
            } else {
                Swal.fire('Gagal', res.msg || 'Terjadi kesalahan.', 'error');
            }
        }, 'json').fail(function() { $('#btnSubmitUm').prop('disabled', false); });
    });

    $('#btnFilterUm').on('click', loadList);

    $(document).on('click', '.btn-apply-um', function() {
        var id = $(this).data('id');
        $('#app_id_um').val(id);
        $('#app_dok').html('<option value="">Memuat faktur terbuka...</option>');
        $('#tbodyAppHist').html('<tr><td colspan="5" class="text-center text-muted">Memuat...</td></tr>');
        $('#modalApplyUm').modal('show');
        $.getJSON(baseUrl + 'acc_uang_muka/ajax_detail/' + id, function(res) {
            if (res.status !== 'success') return;
            var dp = res.data;
            activeDpObj = dp;
            $('#appSummary').html('<strong>' + esc(dp.no_dokumen) + '</strong> — ' + esc(dp.nama_kontak) + ' | Kurs DP: <strong>' + fmtNum(dp.kurs) + '</strong> | Sisa Tersedia: <strong class="text-primary">' + esc(dp.currency_code) + ' ' + fmtNum(dp.sisa_orig) + '</strong>');
            var hh = '';
            (dp.alokasi || []).forEach(function(a) {
                var vBtn = a.status === 'POSTED' ? '<button type="button" class="btn btn-xs btn-outline-danger btn-void-alloc" data-id="' + a.id + '" title="Batalkan Alokasi"><i class="fas fa-undo"></i></button>' : '<span class="badge badge-secondary">VOID</span>';
                hh += '<tr><td>' + esc(a.tgl_alokasi) + '</td><td class="acc-code">' + esc(a.no_dokumen_target) + '</td><td class="acc-num">' + esc(dp.currency_code) + ' ' + fmtNum(a.nominal_pakai_orig) + '</td><td class="acc-num">Rp ' + fmtNum(a.selisih_kurs_idr) + '</td><td class="acc-code">' + esc(a.no_jurnal || '-') + '</td><td class="text-center">' + vBtn + '</td></tr>';
            });
            $('#tbodyAppHist').html(hh || '<tr><td colspan="6" class="text-center text-muted">Belum pernah dialokasikan.</td></tr>');
        });
        $.getJSON(baseUrl + 'acc_uang_muka/ajax_open_docs/' + id, function(res) {
            var docs = res.data || [];
            var opt = '<option value="">-- Pilih Faktur --</option>';
            docs.forEach(function(d) {
                opt += '<option value="' + d.id_dok + '" data-sisa="' + d.sisa_orig + '">' + esc(d.no_dok + ' (' + d.tgl_dok + ') — Sisa: ' + d.currency_code + ' ' + fmtNum(d.sisa_orig)) + '</option>';
            });
            if (!docs.length) opt = '<option value="">Tidak ada faktur terbuka dengan mata uang sama</option>';
            $('#app_dok').html(opt);
        });
    });

    $('#app_dok').on('change', function() {
        var sisaDok = parseFloat($(this).find('option:selected').data('sisa') || 0);
        var sisaDp = activeDpObj ? parseFloat(activeDpObj.sisa_orig || 0) : 0;
        var defAmt = Math.min(sisaDok, sisaDp);
        if (defAmt > 0) $('#app_nom').val(defAmt.toFixed(2));
    });

    $('#formApplyUm').on('submit', function(e) {
        e.preventDefault();
        $('#btnSubmitApply').prop('disabled', true);
        $.post(baseUrl + 'acc_uang_muka/ajax_apply', $(this).serialize(), function(res) {
            $('#btnSubmitApply').prop('disabled', false);
            if (res.status === 'success') {
                $('#modalApplyUm').modal('hide');
                Swal.fire('Berhasil', res.msg, 'success');
                loadList();
            } else {
                Swal.fire('Gagal', res.msg || 'Gagal mengalokasikan DP.', 'error');
            }
        }, 'json').fail(function() { $('#btnSubmitApply').prop('disabled', false); });
    });

    $(document).on('click', '.btn-void-alloc', function() {
        var id = $(this).data('id');
        Swal.fire({ title: 'Batalkan alokasi DP ini?', input: 'text', inputPlaceholder: 'Alasan pembatalan', showCancelButton: true, confirmButtonText: 'Ya, Batalkan' }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(baseUrl + 'acc_uang_muka/ajax_void_allocation', { id: id, reason: r.value || 'Dibatalkan' }, function(res) {
                if (res.status === 'success') { $('#modalApplyUm').modal('hide'); Swal.fire('Berhasil', res.msg, 'success'); loadList(); }
                else { Swal.fire('Gagal', res.msg, 'error'); }
            }, 'json');
        });
    });

    $(document).on('click', '.btn-settle-kb', function() {
        var $b = $(this);
        var sisaIdr = parseFloat($b.data('sisa') || 0) * parseFloat($b.data('kurs') || 1);
        $('#kb_id_um').val($b.data('id'));
        $('#kbSummary').html('<strong>' + esc($b.data('no')) + '</strong> — ' + esc($b.data('nama')) + ' | Sisa Kasbon: <strong class="text-primary">Rp ' + fmtNum(sisaIdr) + '</strong>');
        if ($b.data('bank')) $('#kb_kas').val($b.data('bank'));
        $('#kb_nom_beban').val(sisaIdr.toFixed(2));
        $('#kb_ket').val('');
        $('#modalSettleKasbon').modal('show');
    });

    $('#formSettleKasbon').on('submit', function(e) {
        e.preventDefault();
        var lines = [];
        var nom = parseFloat($('#kb_nom_beban').val() || 0);
        if (nom > 0) {
            lines.push({ id_coa: parseInt($('#kb_coa_beban').val() || 0, 10), nominal_idr: nom, keterangan: $('#kb_ket').val() });
        }
        $('#btnSubmitKasbon').prop('disabled', true);
        $.post(baseUrl + 'acc_uang_muka/ajax_settle_kasbon', {
            id_uang_muka: $('#kb_id_um').val(),
            tgl_settle: $('#kb_tgl').val(),
            id_coa_kas_selisih: $('#kb_kas').val(),
            lines_json: JSON.stringify(lines)
        }, function(res) {
            $('#btnSubmitKasbon').prop('disabled', false);
            if (res.status === 'success') {
                $('#modalSettleKasbon').modal('hide');
                Swal.fire('Berhasil', res.msg, 'success');
                loadList();
            } else {
                Swal.fire('Gagal', res.msg || 'Gagal posting LPJ kasbon.', 'error');
            }
        }, 'json').fail(function() { $('#btnSubmitKasbon').prop('disabled', false); });
    });

    $(document).on('click', '.btn-void-um', function() {
        var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Void ' + no + '?', input: 'text', inputPlaceholder: 'Alasan pembatalan', showCancelButton: true, confirmButtonText: 'Ya, Void' }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(baseUrl + 'acc_uang_muka/ajax_void', { id: id, reason: r.value || 'Dibatalkan' }, function(res) {
                if (res.status === 'success') { Swal.fire('Berhasil', res.msg, 'success'); loadList(); }
                else { Swal.fire('Gagal', res.msg, 'error'); }
            }, 'json');
        });
    });

    $(document).on('click', '.btn-jrn-um', function() {
        var jid = $(this).data('jid');
        $('#bodyJurnalUm').html('Memuat...');
        $('#modalJurnalUm').modal('show');
        $.getJSON(baseUrl + 'acc_uang_muka/ajax_jurnal/' + jid, function(res) {
            if (res.status !== 'success') { $('#bodyJurnalUm').html('<div class="alert alert-danger">Gagal memuat.</div>'); return; }
            var j = res.data, h = '<div class="mb-2"><strong>' + esc(j.no_jurnal) + '</strong> (' + esc(j.tgl_jurnal) + ') — ' + esc(j.deskripsi) + '</div><table class="table table-sm table-bordered"><thead><tr><th>Kode</th><th>Nama Akun</th><th class="text-right">Debit (IDR)</th><th class="text-right">Kredit (IDR)</th></tr></thead><tbody>';
            (j.details || []).forEach(function(l) { h += '<tr><td class="acc-code">' + esc(l.kode_akun) + '</td><td>' + esc(l.nama_akun) + '</td><td class="acc-num">' + fmtNum(l.debit_idr) + '</td><td class="acc-num">' + fmtNum(l.kredit_idr) + '</td></tr>'; });
            h += '</tbody></table>';
            $('#bodyJurnalUm').html(h);
        });
    });

    populateKontak();
    loadList();
});
</script>
