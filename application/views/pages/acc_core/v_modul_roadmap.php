<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-road"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-cubes"></i></div>
            <div>
                <h3 class="acc-topbar-title"><?= htmlspecialchars($modul_info['title']) ?></h3>
                <div class="acc-topbar-sub">Jadwal Pembangunan: <strong><?= htmlspecialchars($modul_info['modul']) ?></strong> &bull; Sprint 7 Hari Full Pengganti Accurate</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <a href="<?= base_url('acc_coa') ?>" class="btn-acc-outline"><i class="fas fa-sitemap"></i> Akun Perkiraan (COA)</a>
            <a href="<?= base_url('acc_preferensi') ?>" class="btn-acc-primary"><i class="fas fa-sliders-h"></i> Preferensi & HPP</a>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-card-body">
            <div class="alert alert-info mb-3" style="border-left:4px solid #2563eb;">
                <strong><i class="fas fa-info-circle mr-1"></i> Status Modul:</strong> <?= htmlspecialchars($modul_info['desc']) ?>
                <div class="mt-1">Pondasi Core Accounting (<strong>Modul 1: COA + Import Excel Accurate, Preferensi HPP Average/FIFO, Mata Uang/Kurs, Periode & Double-Entry Engine</strong>) sudah aktif dan siap digunakan sekarang.</div>
            </div>

            <h6 class="acc-section-title"><i class="fas fa-tasks"></i> Peta Jalan Sprint 7 Hari (OFFICE SYSTEM VYM)</h6>
            <div class="row">
                <?php
                $modul1Links = [
                    ['title' => 'Akun Perkiraan (COA) + Import Excel Accurate', 'url' => base_url('acc_coa'), 'status' => 'AKTIF'],
                    ['title' => 'Preferensi Perusahaan, HPP Average/FIFO & Coretax', 'url' => base_url('acc_preferensi'), 'status' => 'AKTIF'],
                    ['title' => 'Mata Uang & Kurs Valas', 'url' => base_url('acc_mata_uang'), 'status' => 'AKTIF'],
                    ['title' => 'Periode Akuntansi & Tutup Buku', 'url' => base_url('acc_periode'), 'status' => 'AKTIF'],
                    ['title' => 'Jurnal Umum & Penyesuaian (+ Void/Reversal)', 'url' => base_url('acc_jurnal'), 'status' => 'AKTIF'],
                    ['title' => 'Buku Besar & Neraca Saldo (Trial Balance)', 'url' => base_url('acc_buku_besar'), 'status' => 'AKTIF'],
                    ['title' => 'Saldo Awal Cut-Off 31 Des 2026', 'url' => base_url('acc_saldo_awal'), 'status' => 'AKTIF'],
                    ['title' => 'Kartu Stok Bernilai & Valuasi HPP (FIFO / Average)', 'url' => base_url('acc_persediaan'), 'status' => 'AKTIF'],
                    ['title' => 'Penyesuaian Persediaan & Posting Stock Opname', 'url' => base_url('acc_penyesuaian_stok'), 'status' => 'AKTIF'],
                    ['title' => 'Faktur Penjualan (Invoice Terintegrasi Office)', 'url' => base_url('acc_penjualan'), 'status' => 'AKTIF'],
                    ['title' => 'Penerimaan Penjualan (AR) & Aging Piutang', 'url' => base_url('acc_piutang'), 'status' => 'AKTIF'],
                    ['title' => 'Retur Penjualan (Credit Note)', 'url' => base_url('acc_retur_jual'), 'status' => 'AKTIF'],
                    ['title' => 'Faktur Pembelian (AP Bill) & Ekspedisi', 'url' => base_url('acc_pembelian'), 'status' => 'AKTIF'],
                    ['title' => 'Landed Cost & PIB Impor (Tracking Import)', 'url' => base_url('acc_landed_cost'), 'status' => 'AKTIF'],
                    ['title' => 'Pembayaran Pembelian (AP) & Aging Hutang', 'url' => base_url('acc_hutang'), 'status' => 'AKTIF'],
                    ['title' => 'Retur Pembelian (Debit Note)', 'url' => base_url('acc_retur_beli'), 'status' => 'AKTIF'],
                    ['title' => 'Kas & Bank + Rekonsiliasi Bank (CSV/Excel)', 'url' => base_url('acc_kas_bank'), 'status' => 'AKTIF'],
                    ['title' => 'Faktur Pajak Keluaran & Export .XML Coretax', 'url' => base_url('acc_pajak_keluaran'), 'status' => 'AKTIF'],
                    ['title' => 'Faktur Pajak Masukan (Lokal & PIB Impor)', 'url' => base_url('acc_pajak_masukan'), 'status' => 'AKTIF'],
                    ['title' => 'Rekap SPT Masa PPN & Netting GL', 'url' => base_url('acc_spt_ppn'), 'status' => 'AKTIF'],
                    ['title' => 'Bukti Potong PPh (21/22/23/4(2)) & XML e-Bupot', 'url' => base_url('acc_pph'), 'status' => 'AKTIF'],
                    ['title' => 'Penyusutan Aset Tetap Bulanan (Fiskal & Komersial)', 'url' => base_url('acc_aset_penyusutan'), 'status' => 'AKTIF'],
                    ['title' => 'Auto-Jurnal Payroll Bulanan (Salary History)', 'url' => base_url('acc_payroll_posting'), 'status' => 'AKTIF'],
                    ['title' => 'Revaluasi Kurs Valas Akhir Bulan (+ Auto-Reverse)', 'url' => base_url('acc_revaluasi_kurs'), 'status' => 'AKTIF'],
                    ['title' => 'Laporan Keuangan Lengkap (LR, Neraca, Arus Kas, Ekuitas & Divisi)', 'url' => base_url('acc_laporan'), 'status' => 'AKTIF'],
                    ['title' => 'Uang Muka Penjualan (DP Customer) & Alokasi Faktur', 'url' => base_url('acc_uang_muka?tipe=PENJUALAN'), 'status' => 'AKTIF'],
                    ['title' => 'Uang Muka Pembelian (DP Pemasok) & Alokasi Bill', 'url' => base_url('acc_uang_muka?tipe=PEMBELIAN'), 'status' => 'AKTIF'],
                    ['title' => 'Cut-Off Saldo Awal Piutang & Hutang Per Faktur (31 Des 2026)', 'url' => base_url('acc_saldo_awal'), 'status' => 'AKTIF'],
                    ['title' => 'Pelepasan / Penjualan Aset Tetap & Sinkron Transfer Stok Gudang', 'url' => base_url('acc_aset_penyusutan'), 'status' => 'AKTIF'],
                ];
                foreach ($modul1Links as $m1): ?>
                    <div class="col-md-6 mb-2">
                        <a href="<?= $m1['url'] ?>" class="d-flex align-items-center justify-content-between p-2 border rounded text-dark text-decoration-none" style="background:#f8fafc;">
                            <span class="font-weight-semibold"><i class="fas fa-check-circle text-success mr-2"></i><?= htmlspecialchars($m1['title']) ?></span>
                            <span class="acc-badge acc-badge-open"><?= $m1['status'] ?></span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

            <hr>
            <div class="row">
                <?php foreach ($all_modules as $key => $mod): ?>
                    <div class="col-md-4 mb-2">
                        <div class="p-2 border rounded h-100 <?= $key === $slug ? 'border-danger bg-light' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong style="font-size:12.5px;"><?= htmlspecialchars($mod['title']) ?></strong>
                                <span class="acc-badge acc-badge-system"><?= htmlspecialchars($mod['modul']) ?></span>
                            </div>
                            <small class="text-muted"><?= htmlspecialchars($mod['desc']) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
