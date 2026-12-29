<?php
$dashUserName = $this->session->userdata('nama') ?: 'Pengguna';
?>
<style>
.aold-topbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; background: #fff; border: 1px solid #dfe3e8; border-radius: 6px; padding: 8px 14px; margin-bottom: 14px; }
.aold-btn-add { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: #eff6ff; color: #1d4ed8; border: 1px solid #93c5fd; border-radius: 4px; font-size: 13px; font-weight: 600; cursor: pointer; }
.aold-btn-add:hover { background: #dbeafe; }
.aold-switcher { min-width: 240px; height: 34px; font-size: 13px; font-weight: 600; border: 1px solid #cbd5e1; border-radius: 4px; padding: 0 10px; color: #1e293b; background: #fff; }
.aold-grid { display: grid; grid-template-columns: repeat(12, 1fr); gap: 14px; }
.aold-col-4 { grid-column: span 4; }
.aold-col-6 { grid-column: span 6; }
.aold-col-12 { grid-column: span 12; }
@media (max-width: 1100px) { .aold-col-4 { grid-column: span 6; } }
@media (max-width: 768px) { .aold-col-4, .aold-col-6 { grid-column: span 12; } }

.aold-card { background: #fff; border: 1px solid #dfe3e8; border-radius: 6px; display: flex; flex-direction: column; min-height: 220px; box-shadow: 0 1px 3px rgba(15, 23, 42, .04); }
.aold-card-head { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; border-bottom: 1px solid #eef2f6; }
.aold-card-title { font-size: 13px; font-weight: 700; color: #1f2937; margin: 0; }
.aold-card-tools { display: flex; align-items: center; gap: 8px; color: #64748b; }
.aold-card-tools button { border: none; background: transparent; color: #64748b; cursor: pointer; padding: 2px 4px; font-size: 12px; }
.aold-card-tools button:hover { color: #0f172a; }
.aold-card-body { padding: 12px 14px; flex: 1; font-size: 12.5px; color: #334155; }

.aold-timeline { max-height: 185px; overflow-y: auto; }
.aold-tl-item { display: flex; gap: 12px; padding: 6px 0; border-bottom: 1px dashed #eef2f6; }
.aold-tl-item:last-child { border-bottom: none; }
.aold-tl-date { width: 42px; text-align: center; flex-shrink: 0; line-height: 1.1; }
.aold-tl-day { font-size: 10px; color: #64748b; }
.aold-tl-num { font-size: 16px; font-weight: 700; color: #1e293b; }
.aold-tl-mon { font-size: 10px; color: #64748b; }
.aold-tl-text { flex: 1; min-width: 0; }
.aold-tl-time { font-size: 10.5px; color: #94a3b8; }
.aold-tl-desc { font-size: 12px; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.aold-donut-row { display: flex; align-items: center; gap: 14px; }
.aold-donut { width: 82px; height: 82px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; position: relative; }
.aold-donut-in { width: 58px; height: 58px; border-radius: 50%; background: #fff; display: flex; align-items: center; justify-content: center; flex-direction: column; font-size: 12px; font-weight: 700; color: #1e293b; }
.aold-kv { display: flex; justify-content: space-between; align-items: center; padding: 3px 0; font-size: 12px; }
.aold-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 6px; }
.aold-bar-track { height: 18px; border-radius: 3px; overflow: hidden; display: flex; background: #f1f5f9; margin-top: 6px; }
.aold-bar-seg { height: 100%; transition: width .25s; }
.aold-split-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 576px) { .aold-split-2 { grid-template-columns: 1fr; } }

/* Modal +Widget Accurate Style */
.aold-wlist { max-height: 400px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 4px; }
.aold-witem { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 14px; border-bottom: 1px solid #f1f5f9; cursor: pointer; transition: background .12s; }
.aold-witem:hover { background: #f8fafc; }
.aold-witem-left { display: flex; align-items: center; gap: 12px; }
.aold-wic { width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
.aold-wic-blue { background: #e0f2fe; color: #0284c7; }
.aold-wic-orange { background: #ffedd5; color: #ea580c; }
.aold-wic-green { background: #dcfce7; color: #16a34a; }
</style>

<div class="aold-topbar">
    <div class="d-flex align-items-center" style="gap:10px;">
        <button type="button" class="aold-btn-add" id="btnOpenWidgetModal"><i class="fas fa-plus"></i> Widget</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnRefreshAllWidgets" title="Muat ulang seluruh widget"><i class="fas fa-sync-alt mr-1"></i> Refresh</button>
        <a href="<?= base_url('acc_laporan') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-chart-pie mr-1"></i> Daftar Laporan</a>
    </div>
    <div class="d-flex align-items-center" style="gap:8px;">
        <select id="aoldModeSwitch" class="aold-switcher">
            <option value="accurate" selected>Dashboard Utama (Accurate Style)</option>
            <option value="classic">Ringkasan Pajak, Pemasok &amp; Cashflow</option>
        </select>
    </div>
</div>

<div id="viewAccurateDash">
    <div class="aold-grid" id="aoldWidgetGrid">
        <!-- 1. Aktifitas Terakhir Anda -->
        <div class="aold-col-4" data-wid="aktifitas">
            <div class="aold-card">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Aktifitas Terakhir Anda (<?= htmlspecialchars((string) $dashUserName) ?>)</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="aktifitas" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyAktifitas"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 2. Kegiatan Mendatang -->
        <div class="aold-col-4" data-wid="kegiatan">
            <div class="aold-card">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Kegiatan Mendatang</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="kegiatan" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyKegiatan"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 3. Laba/Rugi Tahun Ini -->
        <div class="aold-col-4" data-wid="laba_rugi_ytd">
            <div class="aold-card">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Laba/Rugi Tahun Ini (Semua Cabang)</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="laba_rugi_ytd" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyLabaRugi"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 4. Penjualan per Hari -->
        <div class="aold-col-4" data-wid="penjualan_hari_ini">
            <div class="aold-card">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Penjualan per Hari (Semua Cabang)</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="penjualan_hari_ini" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodySalesDay"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 5. Tren Penjualan -->
        <div class="aold-col-4" data-wid="tren_penjualan">
            <div class="aold-card">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Tren Penjualan (Semua Cabang)</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="tren_penjualan" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyTren"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 6. Pertumbuhan Pelanggan -->
        <div class="aold-col-4" data-wid="pertumbuhan_pelanggan">
            <div class="aold-card">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Pertumbuhan Pelanggan</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="pertumbuhan_pelanggan" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyCustGrowth"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 7. Piutang Usaha -->
        <div class="aold-col-6" data-wid="piutang_usaha">
            <div class="aold-card" style="min-height:175px;">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Piutang Usaha (Semua Cabang)</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="piutang_usaha" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyPiutang"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 8. Hutang Usaha -->
        <div class="aold-col-6" data-wid="hutang_usaha">
            <div class="aold-card" style="min-height:175px;">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Hutang Usaha (Semua Cabang)</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="hutang_usaha" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyHutang"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 9. Pesanan Pembelian -->
        <div class="aold-col-4" data-wid="pesanan_pembelian">
            <div class="aold-card" style="min-height:185px;">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Pesanan Pembelian (Semua Cabang)</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="pesanan_pembelian" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyPoBeli"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 10. Pesanan Penjualan -->
        <div class="aold-col-4" data-wid="pesanan_penjualan">
            <div class="aold-card" style="min-height:185px;">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Pesanan Penjualan (Semua Cabang)</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="pesanan_penjualan" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyPoJual"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 11. Beban Perusahaan -->
        <div class="aold-col-4" data-wid="beban_perusahaan">
            <div class="aold-card" style="min-height:185px;">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Beban Perusahaan (Semua Cabang)</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="beban_perusahaan" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyBeban"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>

        <!-- 12. Aset saat ini -->
        <div class="aold-col-4" data-wid="aset_saat_ini">
            <div class="aold-card" style="min-height:165px;">
                <div class="aold-card-head">
                    <h5 class="aold-card-title">Aset saat ini</h5>
                    <div class="aold-card-tools">
                        <button type="button" class="btn-w-refresh" title="Refresh"><i class="fas fa-redo-alt"></i></button>
                        <button type="button" class="btn-w-hide" data-hide-wid="aset_saat_ini" title="Sembunyikan widget"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="aold-card-body" id="wBodyAset"><div class="text-muted text-center py-4">Memuat...</div></div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL + WIDGET (ACCURATE STYLE) -->
<div class="modal fade" id="modalAccurateWidget" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header" style="background:#1e3a5f;color:#fff;padding:11px 18px;">
                <h5 class="modal-title" style="font-size:15px;font-weight:600;">Widget</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" style="padding:14px 18px;">
                <input type="text" id="aoldWidgetSearch" class="form-control form-control-sm mb-3" placeholder="Ketik kata kunci...">
                <div class="aold-wlist" id="aoldWidgetCatalog"></div>
            </div>
            <div class="modal-footer bg-light" style="padding:8px 18px;">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnResetWidgets">Tampilkan Semua Default</button>
                <button type="button" class="btn btn-sm btn-primary" data-dismiss="modal" style="background:#1e3a5f;border-color:#1e3a5f;">Selesai</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var STORAGE_KEY = 'vym_acc_dash_hidden_widgets';
    function esc(s) { return s === null || s === undefined ? '' : String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function fmtRp(v) { return 'Rp ' + Math.round(Number(v || 0)).toLocaleString('id-ID'); }

    var WIDGET_DEFS = [
        { id: 'aktifitas', title: 'Aktifitas Terakhir Anda', desc: 'Menampilkan aktifitas transaksi & jurnal terakhir dari pengguna', ic: 'fas fa-list-ul', cls: 'aold-wic-blue' },
        { id: 'kegiatan', title: 'Kegiatan Mendatang', desc: 'Menampilkan jadwal jatuh tempo faktur & tagihan beberapa hari kedepan', ic: 'fas fa-calendar-check', cls: 'aold-wic-blue' },
        { id: 'laba_rugi_ytd', title: 'Laba/Rugi Tahun ini', desc: 'Menampilkan nilai pendapatan, HPP, pengeluaran, dan laba tahun ini', ic: 'fas fa-chart-pie', cls: 'aold-wic-green' },
        { id: 'penjualan_hari_ini', title: 'Penjualan per Hari', desc: 'Menampilkan jumlah transaksi, omset, dan rata-rata penjualan hari ini', ic: 'fas fa-cash-register', cls: 'aold-wic-orange' },
        { id: 'tren_penjualan', title: 'Tren Penjualan', desc: 'Menampilkan grafik tren penjualan 6 bulan terakhir', ic: 'fas fa-chart-line', cls: 'aold-wic-green' },
        { id: 'pertumbuhan_pelanggan', title: 'Pertumbuhan Pelanggan', desc: 'Menampilkan perkembangan jumlah pelanggan per bulan', ic: 'fas fa-users', cls: 'aold-wic-green' },
        { id: 'piutang_usaha', title: 'Piutang Usaha', desc: 'Monitoring faktur penjualan lunas, belum lunas, dan lewat jatuh tempo', ic: 'fas fa-hand-holding-usd', cls: 'aold-wic-orange' },
        { id: 'hutang_usaha', title: 'Hutang Usaha', desc: 'Monitoring faktur pembelian lunas, belum lunas, dan lewat jatuh tempo', ic: 'fas fa-file-invoice-dollar', cls: 'aold-wic-orange' },
        { id: 'pesanan_pembelian', title: 'Pesanan Pembelian', desc: 'Menampilkan jumlah pesanan pembelian yang belum diterima / diproses', ic: 'fas fa-shopping-bag', cls: 'aold-wic-orange' },
        { id: 'pesanan_penjualan', title: 'Pesanan Penjualan', desc: 'Menampilkan jumlah pesanan penjualan yang belum dikirim / diproses', ic: 'fas fa-shopping-cart', cls: 'aold-wic-orange' },
        { id: 'beban_perusahaan', title: 'Beban Perusahaan', desc: 'Menampilkan beban-beban tertinggi dalam perusahaan bulan ini', ic: 'fas fa-chart-bar', cls: 'aold-wic-orange' },
        { id: 'aset_saat_ini', title: 'Aset saat ini', desc: 'Menampilkan pertumbuhan nilai aset dibandingkan bulan & tahun lalu', ic: 'fas fa-landmark', cls: 'aold-wic-green' }
    ];

    function getHidden() {
        try { return JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]') || []; } catch (e) { return []; }
    }
    function setHidden(arr) {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(arr)); } catch (e) {}
    }
    function applyVisibility() {
        var hidden = getHidden();
        WIDGET_DEFS.forEach(function(w) {
            $('[data-wid="' + w.id + '"]').toggle(hidden.indexOf(w.id) === -1);
        });
    }
    function renderWidgetModalList() {
        var kw = ($('#aoldWidgetSearch').val() || '').trim().toLowerCase();
        var hidden = getHidden();
        var h = '';
        WIDGET_DEFS.forEach(function(w) {
            if (kw && w.title.toLowerCase().indexOf(kw) === -1 && w.desc.toLowerCase().indexOf(kw) === -1) return;
            var active = hidden.indexOf(w.id) === -1;
            h += '<div class="aold-witem" data-toggle-wid="' + w.id + '">' +
                '<div class="aold-witem-left"><div class="aold-wic ' + w.cls + '"><i class="' + w.ic + '"></i></div>' +
                '<div><div class="font-weight-bold text-dark" style="font-size:13px;">' + esc(w.title) + '</div><div class="small text-muted">' + esc(w.desc) + '</div></div></div>' +
                '<span class="badge ' + (active ? 'badge-success' : 'badge-light border text-muted') + '">' + (active ? 'Aktif' : '+ Tambah') + '</span>' +
                '</div>';
        });
        $('#aoldWidgetCatalog').html(h || '<div class="text-center text-muted py-3">Widget tidak ditemukan.</div>');
    }

    function renderMiniLineSvg(labels, vals, color) {
        var w = 320, h = 140, padL = 44, padR = 12, padT = 14, padB = 26;
        var cw = w - padL - padR, ch = h - padT - padB;
        var maxV = Math.max.apply(null, vals.concat([1]));
        var pts = [];
        var svg = '<svg viewBox="0 0 ' + w + ' ' + h + '" style="width:100%;height:145px;display:block;">';
        for (var i = 0; i <= 3; i++) {
            var y = padT + ch - (ch * i / 3);
            var yv = (maxV * i / 3);
            var yLbl = yv >= 1000000 ? (Math.round(yv / 1000000) + ' jt') : Math.round(yv);
            svg += '<line x1="' + padL + '" y1="' + y + '" x2="' + (w - padR) + '" y2="' + y + '" stroke="#eef2f6"/>';
            svg += '<text x="' + (padL - 5) + '" y="' + (y + 3) + '" text-anchor="end" font-size="9" fill="#94a3b8">' + yLbl + '</text>';
        }
        var n = Math.max(vals.length - 1, 1);
        vals.forEach(function(v, idx) {
            var x = padL + (cw * idx / n);
            var y = padT + ch - ((v / maxV) * ch);
            pts.push(x.toFixed(1) + ',' + y.toFixed(1));
        });
        svg += '<polyline fill="none" stroke="' + color + '" stroke-width="2" points="' + pts.join(' ') + '"/>';
        vals.forEach(function(v, idx) {
            var x = padL + (cw * idx / n);
            var y = padT + ch - ((v / maxV) * ch);
            svg += '<circle cx="' + x + '" cy="' + y + '" r="3" fill="' + color + '"><title>' + esc(labels[idx]) + ': ' + Math.round(v).toLocaleString('id-ID') + '</title></circle>';
            svg += '<text x="' + x + '" y="' + (h - 6) + '" text-anchor="middle" font-size="9.5" fill="#64748b">' + esc(labels[idx]) + '</text>';
        });
        svg += '</svg>';
        return svg;
    }

    function loadAccurateWidgets() {
        $.getJSON(baseUrl + 'dashboard_accounting/ajax_accurate_widgets', function(res) {
            if (!res || res.status !== 'success') {
                var errMsg = (res && res.message) ? esc(res.message) : 'Gagal memuat data widget.';
                $('#aoldWidgetGrid .aold-card-body').html('<div class="text-danger small text-center py-4"><i class="fas fa-exclamation-triangle mr-1"></i>' + errMsg + '</div>');
                return;
            }
            var d = res.data;

            // 1. Aktifitas
            var akt = d.aktifitas || [];
            if (!akt.length) {
                $('#wBodyAktifitas').html('<div class="text-muted text-center py-4"><em>Belum ada aktivitas jurnal.</em></div>');
            } else {
                var ha = '<div class="aold-timeline">';
                akt.forEach(function(a) {
                    ha += '<div class="aold-tl-item"><div class="aold-tl-date"><div class="aold-tl-day">' + esc(a.hari) + '</div><div class="aold-tl-num">' + esc(a.tgl) + '</div><div class="aold-tl-mon">' + esc(a.bln) + '</div></div>' +
                        '<div class="aold-tl-text"><div class="aold-tl-time">' + esc(a.jam) + '</div><div class="aold-tl-desc" title="' + esc(a.judul) + '">' + esc(a.judul) + '</div><div class="small text-muted">' + esc(a.sub) + '</div></div></div>';
                });
                ha += '</div>';
                $('#wBodyAktifitas').html(ha);
            }

            // 2. Kegiatan Mendatang
            var keg = d.kegiatan || [];
            if (!keg.length) {
                $('#wBodyKegiatan').html('<div class="text-muted text-center py-5"><em>Tidak ada kegiatan</em></div>');
            } else {
                var hk = '<div class="aold-timeline">';
                keg.forEach(function(k) {
                    hk += '<div class="aold-tl-item"><div style="min-width:72px;font-weight:700;color:#1e3a5f;font-size:11.5px;">' + esc(k.tgl) + '</div>' +
                        '<div class="aold-tl-text"><div class="font-weight-bold" style="font-size:12px;">' + esc(k.judul) + '</div><div class="small text-muted">' + esc(k.tipe) + ' &bull; ' + fmtRp(k.nilai) + '</div></div></div>';
                });
                hk += '</div>';
                $('#wBodyKegiatan').html(hk);
            }

            // 3. Laba/Rugi Tahun Ini
            var lr = d.laba_rugi_ytd || {};
            var totPie = Math.max(Number(lr.pendapatan || 0) + Number(lr.hpp || 0) + Number(lr.pengeluaran || 0), 1);
            var p1 = Math.round((Number(lr.pendapatan || 0) / totPie) * 100);
            var p2 = p1 + Math.round((Number(lr.hpp || 0) / totPie) * 100);
            $('#wBodyLabaRugi').html(
                '<div class="text-right small text-primary mb-2">' + esc(d.periode_tahun) + '</div>' +
                '<div class="aold-donut-row">' +
                    '<div class="aold-donut" style="background:conic-gradient(#10b981 0% ' + p1 + '%, #3b82f6 ' + p1 + '% ' + p2 + '%, #f43f5e ' + p2 + '% 100%);"><div class="aold-donut-in"><span>' + esc(lr.margin_pct) + '%</span><span style="font-size:9px;font-weight:400;color:#64748b;">Margin</span></div></div>' +
                    '<div class="flex-fill">' +
                        '<div class="aold-kv"><span><span class="aold-dot" style="background:#10b981;"></span>Pendapatan</span><strong>' + fmtRp(lr.pendapatan) + '</strong></div>' +
                        '<div class="aold-kv"><span><span class="aold-dot" style="background:#3b82f6;"></span>Nilai HPP</span><strong>' + fmtRp(lr.hpp) + '</strong></div>' +
                        '<div class="aold-kv"><span><span class="aold-dot" style="background:#f43f5e;"></span>Pengeluaran</span><strong>' + fmtRp(lr.pengeluaran) + '</strong></div>' +
                    '</div>' +
                '</div>' +
                '<div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top"><strong>Laba</strong><strong class="' + (Number(lr.laba) >= 0 ? 'text-success' : 'text-danger') + '" style="font-size:15px;">' + fmtRp(lr.laba) + '</strong></div>'
            );

            // 4. Penjualan per Hari
            var sd = d.penjualan_hari_ini || {};
            $('#wBodySalesDay').html(
                '<div class="text-right small text-primary mb-1">' + esc(d.hari_ini) + '</div>' +
                '<div class="d-flex justify-content-between align-items-baseline mb-2"><strong style="font-size:15px;">Total</strong><strong class="text-success" style="font-size:16px;">' + fmtRp(sd.total) + '</strong></div>' +
                '<div class="aold-kv"><span>Jumlah Transaksi</span><strong>' + (sd.trx || 0) + ' Kali</strong></div>' +
                '<div class="aold-kv"><span>Rata-rata per Transaksi</span><strong>' + fmtRp(sd.avg) + '</strong></div>' +
                '<div class="aold-kv"><span>Jenis Barang</span><strong>' + (sd.jenis_barang || 0) + '</strong></div>' +
                '<div class="aold-kv"><span>Jumlah Barang</span><strong>' + (sd.qty_barang || 0) + '</strong></div>'
            );

            // 5. Tren Penjualan
            var tr = d.tren_penjualan || [];
            $('#wBodyTren').html('<div class="text-right small text-muted mb-1">6 Bulan Terakhir</div>' + renderMiniLineSvg(tr.map(function(x) { return String(x.label).substring(0, 3); }), tr.map(function(x) { return Number(x.nilai || 0); }), '#3b82f6'));

            // 6. Pertumbuhan Pelanggan
            var cg = d.pertumbuhan_pelanggan || [];
            $('#wBodyCustGrowth').html('<div class="text-right small text-muted mb-1">6 Bulan Terakhir</div>' + renderMiniLineSvg(cg.map(function(x) { return x.label; }), cg.map(function(x) { return Number(x.count || 0); }), '#60a5fa'));

            // 7. Piutang Usaha
            var ar = d.piutang_usaha || {};
            var arTot1 = Math.max(Number(ar.pendapatan || 0), 1);
            var arPaidW = Math.round((Number(ar.faktur_lunas || 0) / arTot1) * 100);
            var arTot2 = Math.max(Number(ar.total_belum_lunas || 0), 1);
            var arNotDueW = Math.round((Number(ar.belum_jatuh_tempo || 0) / arTot2) * 100);
            $('#wBodyPiutang').html(
                '<div class="aold-split-2">' +
                    '<div><div class="text-right small text-primary">' + esc(d.periode_bulan) + '</div>' +
                        '<div class="d-flex justify-content-between"><strong>Pendapatan</strong><strong>' + fmtRp(ar.pendapatan) + '</strong></div>' +
                        '<div class="d-flex justify-content-between small mt-2"><span class="text-success">Faktur Lunas<br><strong>' + fmtRp(ar.faktur_lunas) + '</strong></span><span class="text-warning text-right">Faktur Belum Lunas<br><strong>' + fmtRp(ar.faktur_belum_lunas) + '</strong></span></div>' +
                        '<div class="aold-bar-track"><div class="aold-bar-seg" style="width:' + arPaidW + '%;background:#22c55e;"></div><div class="aold-bar-seg" style="width:' + (100 - arPaidW) + '%;background:#f59e0b;"></div></div></div>' +
                    '<div><div class="text-right small text-muted">Hari ini</div>' +
                        '<div class="d-flex justify-content-between"><strong>Belum Lunas</strong><strong>' + fmtRp(ar.total_belum_lunas) + '</strong></div>' +
                        '<div class="d-flex justify-content-between small mt-2"><span class="text-warning">Belum Jatuh Tempo<br><strong>' + fmtRp(ar.belum_jatuh_tempo) + '</strong></span><span class="text-danger text-right">Lewat Jatuh Tempo<br><strong>' + fmtRp(ar.lewat_jatuh_tempo) + '</strong></span></div>' +
                        '<div class="aold-bar-track"><div class="aold-bar-seg" style="width:' + arNotDueW + '%;background:#f59e0b;"></div><div class="aold-bar-seg" style="width:' + (100 - arNotDueW) + '%;background:#ef4444;"></div></div></div>' +
                '</div>'
            );

            // 8. Hutang Usaha
            var ap = d.hutang_usaha || {};
            var apTot1 = Math.max(Number(ap.pembelian || 0), 1);
            var apPaidW = Math.round((Number(ap.faktur_lunas || 0) / apTot1) * 100);
            var apTot2 = Math.max(Number(ap.total_belum_lunas || 0), 1);
            var apNotDueW = Math.round((Number(ap.belum_jatuh_tempo || 0) / apTot2) * 100);
            $('#wBodyHutang').html(
                '<div class="aold-split-2">' +
                    '<div><div class="text-right small text-primary">' + esc(d.periode_bulan) + '</div>' +
                        '<div class="d-flex justify-content-between"><strong>Pembelian</strong><strong>' + fmtRp(ap.pembelian) + '</strong></div>' +
                        '<div class="d-flex justify-content-between small mt-2"><span class="text-success">Faktur Lunas<br><strong>' + fmtRp(ap.faktur_lunas) + '</strong></span><span class="text-warning text-right">Faktur Belum Lunas<br><strong>' + fmtRp(ap.faktur_belum_lunas) + '</strong></span></div>' +
                        '<div class="aold-bar-track"><div class="aold-bar-seg" style="width:' + apPaidW + '%;background:#22c55e;"></div><div class="aold-bar-seg" style="width:' + (100 - apPaidW) + '%;background:#f59e0b;"></div></div></div>' +
                    '<div><div class="text-right small text-muted">Hari ini</div>' +
                        '<div class="d-flex justify-content-between"><strong>Belum Lunas</strong><strong>' + fmtRp(ap.total_belum_lunas) + '</strong></div>' +
                        '<div class="d-flex justify-content-between small mt-2"><span class="text-warning">Belum Jatuh Tempo<br><strong>' + fmtRp(ap.belum_jatuh_tempo) + '</strong></span><span class="text-danger text-right">Lewat Jatuh Tempo<br><strong>' + fmtRp(ap.lewat_jatuh_tempo) + '</strong></span></div>' +
                        '<div class="aold-bar-track"><div class="aold-bar-seg" style="width:' + apNotDueW + '%;background:#f59e0b;"></div><div class="aold-bar-seg" style="width:' + (100 - apNotDueW) + '%;background:#ef4444;"></div></div></div>' +
                '</div>'
            );

            // 9. Pesanan Pembelian (proporsi bar dinamis dari data aktual)
            var pob = d.pesanan_pembelian || {};
            var pobTot = Number(pob.total || 0);
            var w1 = pobTot > 0 ? Math.round((Number(pob.d1_7 || 0) / pobTot) * 100) : 0;
            var w2 = pobTot > 0 ? Math.round((Number(pob.d8_30 || 0) / pobTot) * 100) : 0;
            var w3 = pobTot > 0 ? Math.max(0, 100 - w1 - w2) : 0;
            $('#wBodyPoBeli').html(
                '<div class="d-flex justify-content-between mb-2"><strong>Total Pesanan</strong><strong style="font-size:15px;">' + pobTot + '</strong></div>' +
                '<div class="aold-bar-track">' + (pobTot > 0
                    ? '<div class="aold-bar-seg" style="width:' + w1 + '%;background:#fcd34d;"></div><div class="aold-bar-seg" style="width:' + w2 + '%;background:#fb923c;"></div><div class="aold-bar-seg" style="width:' + w3 + '%;background:#ef4444;"></div>'
                    : '<div class="aold-bar-seg" style="width:100%;background:#e2e8f0;"></div>') + '</div>' +
                '<div class="d-flex justify-content-between small text-muted mt-2"><span><span class="aold-dot" style="background:#fcd34d;"></span>1-7 Hr (' + (pob.d1_7 || 0) + ')</span><span><span class="aold-dot" style="background:#fb923c;"></span>8-30 Hr (' + (pob.d8_30 || 0) + ')</span><span><span class="aold-dot" style="background:#ef4444;"></span>&gt;30 Hr (' + (pob.d30p || 0) + ')</span></div>' +
                '<div class="small text-muted mt-2"><i class="fas fa-info-circle mr-1"></i>Pesanan Pembelian belum diterima / diproses hingga jatuh tempo</div>'
            );

            // 10. Pesanan Penjualan
            var poj = d.pesanan_penjualan || {};
            $('#wBodyPoJual').html(
                '<div class="d-flex justify-content-between mb-2"><strong>Menunggu diproses</strong><strong style="font-size:15px;">' + (poj.menunggu || 0) + '</strong></div>' +
                '<div class="small text-danger font-weight-semibold mb-2">Pengiriman Hari Ini dan Terlewat</div>' +
                '<div class="d-flex" style="gap:4px;"><div class="flex-fill text-center text-white font-weight-bold py-2 rounded-left" style="background:#f59e0b;font-size:12px;">' + (poj.hari_ini || 0) + ' Pesanan</div><div class="flex-fill text-center text-white font-weight-bold py-2 rounded-right" style="background:#ef4444;font-size:12px;">' + (poj.terlewat || 0) + ' Pesanan</div></div>' +
                '<div class="d-flex justify-content-around small text-muted mt-2"><span><span class="aold-dot" style="background:#f59e0b;"></span>Hari ini</span><span><span class="aold-dot" style="background:#ef4444;"></span>Terlewat</span></div>'
            );

            // 11. Beban Perusahaan (slice donut dinamis berdasarkan proporsi aktual)
            var bb = d.beban_perusahaan || {};
            var bColors = ['#10b981', '#f59e0b', '#3b82f6', '#94a3b8'];
            var bRows = '';
            var bTot = Math.max(Number(bb.total || 0), 0);
            var bStops = [];
            var bAcc = 0;
            (bb.top || []).forEach(function(it, idx) {
                var val = Math.max(Number(it.nilai || 0), 0);
                var pct = bTot > 0 ? Math.round((val / bTot) * 100) : 0;
                if (pct > 0) {
                    bStops.push(bColors[idx] + ' ' + bAcc + '% ' + Math.min(100, bAcc + pct) + '%');
                    bAcc = Math.min(100, bAcc + pct);
                }
                bRows += '<div class="aold-kv"><span style="max-width:140px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="' + esc(it.nama_akun) + '"><span class="aold-dot" style="background:' + bColors[idx] + ';"></span>' + esc(it.nama_akun) + '</span><strong>' + fmtRp(it.nilai) + '</strong></div>';
            });
            if (Number(bb.lainnya || 0) > 0) {
                if (bAcc < 100 && bTot > 0) {
                    bStops.push('#94a3b8 ' + bAcc + '% 100%');
                    bAcc = 100;
                }
                bRows += '<div class="aold-kv"><span><span class="aold-dot" style="background:#94a3b8;"></span>Lainnya</span><strong>' + fmtRp(bb.lainnya) + '</strong></div>';
            }
            var bGrad = bStops.length ? ('conic-gradient(' + bStops.join(', ') + (bAcc < 100 ? ', #e2e8f0 ' + bAcc + '% 100%' : '') + ')') : 'conic-gradient(#e2e8f0 0% 100%)';
            $('#wBodyBeban').html(
                '<div class="text-right small text-primary mb-1">' + esc(d.periode_bulan) + '</div>' +
                '<div class="aold-donut-row">' +
                    '<div class="aold-donut" style="background:' + bGrad + ';"><div class="aold-donut-in"><span>' + (bb.pct_vs_prev >= 0 ? '+' : '') + esc(bb.pct_vs_prev) + '%</span><span style="font-size:8.5px;font-weight:400;color:#64748b;">vs Bln Lalu</span></div></div>' +
                    '<div class="flex-fill"><div class="d-flex justify-content-between mb-1"><strong>Beban</strong><strong>' + fmtRp(bb.total) + '</strong></div>' + (bRows || '<div class="small text-muted">Belum ada beban bulan ini.</div>') + '</div>' +
                '</div>'
            );

            // 12. Aset saat ini
            var as = d.aset_saat_ini || {};
            $('#wBodyAset').html(
                '<div class="text-right small text-muted">Hari ini</div>' +
                '<div class="d-flex justify-content-between align-items-baseline mb-3"><strong style="font-size:15px;">Total</strong><strong style="font-size:17px;color:#0f172a;">' + fmtRp(as.total) + '</strong></div>' +
                '<div class="d-flex justify-content-between small">' +
                    '<div><div class="text-muted">Dibanding Bulan Lalu</div><span class="badge ' + (Number(as.prev_month_pct) >= 0 ? 'badge-success' : 'badge-danger') + ' mt-1">' + (Number(as.prev_month_pct) >= 0 ? '&#9650; ' : '&#9660; ') + Math.abs(as.prev_month_pct) + '%</span><div class="font-weight-bold mt-1">' + fmtRp(as.prev_month) + '</div></div>' +
                    '<div class="text-right"><div class="text-muted">Dibanding Tahun Lalu</div><span class="badge ' + (Number(as.prev_year_pct) >= 0 ? 'badge-success' : 'badge-danger') + ' mt-1">' + (Number(as.prev_year_pct) >= 0 ? '&#9650; ' : '&#9660; ') + Math.abs(as.prev_year_pct) + '%</span><div class="font-weight-bold mt-1">' + fmtRp(as.prev_year) + '</div></div>' +
                '</div>'
            );
        }).fail(function(xhr) {
            var msg = 'Gagal menghubungi server (' + (xhr.status || 'network') + '). Klik Refresh.';
            $('#aoldWidgetGrid .aold-card-body').html('<div class="text-danger small text-center py-4"><i class="fas fa-exclamation-triangle mr-1"></i>' + esc(msg) + '</div>');
        });
    }

    $('#aoldModeSwitch').on('change', function() {
        var isAcc = $(this).val() === 'accurate';
        $('#viewAccurateDash').toggle(isAcc);
        $('#viewClassicAccDash').toggle(!isAcc);
    });
    $('#btnOpenWidgetModal').on('click', function() {
        $('#aoldWidgetSearch').val('');
        renderWidgetModalList();
        $('#modalAccurateWidget').modal('show');
    });
    $('#aoldWidgetSearch').on('input', renderWidgetModalList);
    $(document).on('click', '[data-toggle-wid]', function() {
        var id = $(this).data('toggle-wid');
        var hidden = getHidden();
        var idx = hidden.indexOf(id);
        if (idx === -1) hidden.push(id); else hidden.splice(idx, 1);
        setHidden(hidden);
        applyVisibility();
        renderWidgetModalList();
    });
    $(document).on('click', '[data-hide-wid]', function() {
        var id = $(this).data('hide-wid');
        var hidden = getHidden();
        if (hidden.indexOf(id) === -1) hidden.push(id);
        setHidden(hidden);
        applyVisibility();
    });
    $('#btnResetWidgets').on('click', function() {
        setHidden([]);
        applyVisibility();
        renderWidgetModalList();
    });
    $('#btnRefreshAllWidgets, .btn-w-refresh').on('click', loadAccurateWidgets);

    // Auto-refresh widgets when user returns to Dashboard tab after posting cash/AR/AP in another tab
    var lastWidgetRefresh = Date.now();
    function maybeAutoRefreshWidgets() {
        var now = Date.now();
        if (now - lastWidgetRefresh >= 5000) {
            lastWidgetRefresh = now;
            loadAccurateWidgets();
        }
    }
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) maybeAutoRefreshWidgets();
    });
    window.addEventListener('focus', maybeAutoRefreshWidgets);

    applyVisibility();
    loadAccurateWidgets();
});
</script>
