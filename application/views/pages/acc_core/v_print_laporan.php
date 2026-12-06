<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Laporan Keuangan - PT. Visi Yosindo Medika</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #1e293b; margin: 24px; }
        .kop { border-bottom: 3px solid #c62828; padding-bottom: 10px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: flex-end; }
        .kop h2 { margin: 0; font-size: 18px; color: #0f172a; }
        .kop p { margin: 2px 0 0; font-size: 11px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background: #f1f5f9; text-align: left; font-size: 11px; text-transform: uppercase; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .sec { background: #f8fafc; font-weight: bold; }
        .tot { background: #eff6ff; font-weight: bold; }
        @media print { .no-print { display: none; } body { margin: 8mm; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:14px;">
        <button onclick="window.print()" style="padding:7px 14px;background:#c62828;color:#fff;border:none;border-radius:4px;cursor:pointer;">Cetak / Simpan PDF</button>
    </div>

    <div class="kop">
        <div>
            <h2><?= htmlspecialchars((string) ($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medika')) ?></h2>
            <p><?= htmlspecialchars((string) ($pengaturan->alamat_pajak ?? 'Distributor Alat Kesehatan')) ?><?= !empty($pengaturan->npwp_16) ? ' &bull; NPWP: ' . htmlspecialchars((string) $pengaturan->npwp_16) : '' ?></p>
        </div>
        <div style="text-align:right;">
            <strong>LAPORAN <?= strtoupper(str_replace('_', ' ', (string) ($type ?? ''))) ?></strong><br>
            <small>Periode: <?= $type === 'neraca' ? ('Per ' . htmlspecialchars((string) ($tgl_sampai ?? ''))) : (htmlspecialchars((string) ($tgl_dari ?? '')) . ' s/d ' . htmlspecialchars((string) ($tgl_sampai ?? ''))) ?></small>
        </div>
    </div>

    <?php if ($type === 'neraca'): ?>
        <table>
            <thead><tr><th style="width:110px;">Kode</th><th>Akun Perkiraan</th><th class="num" style="width:190px;">Saldo (IDR)</th></tr></thead>
            <tbody>
                <?php foreach (['aset_lancar' => 'ASET LANCAR', 'aset_tidak_lancar' => 'ASET TIDAK LANCAR', 'liabilitas_pendek' => 'LIABILITAS JANGKA PENDEK', 'liabilitas_panjang' => 'LIABILITAS JANGKA PANJANG', 'ekuitas' => 'EKUITAS'] as $k => $lbl): ?>
                    <tr class="sec"><td colspan="3"><?= $lbl ?></td></tr>
                    <?php foreach ($report['sections'][$k] as $it): ?>
                        <tr><td><?= htmlspecialchars((string) ($it['kode_akun'] ?? '-')) ?></td><td><?= htmlspecialchars((string) ($it['nama_akun'] ?? '-')) ?></td><td class="num"><?= number_format((float) $it['nilai'], 2, ',', '.') ?></td></tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <tr class="tot"><td colspan="2">TOTAL ASET</td><td class="num">Rp <?= number_format((float) $report['total_aset'], 2, ',', '.') ?></td></tr>
                <tr class="tot"><td colspan="2">TOTAL LIABILITAS + EKUITAS</td><td class="num">Rp <?= number_format((float) $report['total_liabilitas_ekuitas'], 2, ',', '.') ?></td></tr>
            </tbody>
        </table>
    <?php elseif ($type === 'arus_kas'): ?>
        <table>
            <thead><tr><th>Aktivitas Arus Kas</th><th class="num" style="width:200px;">Kas Masuk / (Keluar)</th></tr></thead>
            <tbody>
                <?php foreach (['operasi' => 'Aktivitas Operasional', 'investasi' => 'Aktivitas Investasi', 'pendanaan' => 'Aktivitas Pendanaan'] as $k => $lbl): ?>
                    <tr class="sec"><td colspan="2"><?= $lbl ?></td></tr>
                    <?php foreach ($report['sections'][$k] as $it): ?>
                        <tr><td><?= htmlspecialchars((string) ($it['label'] ?? '-')) ?></td><td class="num"><?= number_format((float) $it['nilai'], 2, ',', '.') ?></td></tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <tr class="tot"><td>Kenaikan / (Penurunan) Kas Bersih</td><td class="num">Rp <?= number_format((float) $report['net_change'], 2, ',', '.') ?></td></tr>
                <tr><td>Saldo Kas Awal</td><td class="num">Rp <?= number_format((float) $report['opening_cash'], 2, ',', '.') ?></td></tr>
                <tr class="tot"><td>Saldo Kas Akhir</td><td class="num">Rp <?= number_format((float) $report['closing_cash'], 2, ',', '.') ?></td></tr>
            </tbody>
        </table>
    <?php elseif ($type === 'ekuitas'): ?>
        <table>
            <thead><tr><th>Perubahan Ekuitas Tahun <?= (int) $report['tahun'] ?></th><th class="num" style="width:220px;">Nilai (IDR)</th></tr></thead>
            <tbody>
                <tr><td>Saldo Ekuitas Awal Tahun</td><td class="num">Rp <?= number_format((float) $report['saldo_awal'], 2, ',', '.') ?></td></tr>
                <tr><td>Setoran / Penarikan Modal</td><td class="num">Rp <?= number_format((float) $report['mutasi_modal'], 2, ',', '.') ?></td></tr>
                <tr><td>Laba / (Rugi) Bersih Tahun Berjalan</td><td class="num">Rp <?= number_format((float) $report['laba_bersih'], 2, ',', '.') ?></td></tr>
                <tr class="tot"><td>Saldo Ekuitas Akhir Tahun</td><td class="num">Rp <?= number_format((float) $report['saldo_akhir'], 2, ',', '.') ?></td></tr>
            </tbody>
        </table>
    <?php else: ?>
        <table>
            <thead><tr><th style="width:110px;">Kode</th><th>Akun Perkiraan</th><th class="num" style="width:190px;">Jumlah (IDR)</th></tr></thead>
            <tbody>
                <?php foreach (['pendapatan' => 'PENDAPATAN USAHA', 'hpp' => 'HARGA POKOK PENJUALAN', 'beban_operasional' => 'BEBAN OPERASIONAL', 'pendapatan_lain' => 'PENDAPATAN LAIN', 'beban_lain' => 'BEBAN LAIN'] as $k => $lbl): ?>
                    <tr class="sec"><td colspan="3"><?= $lbl ?></td></tr>
                    <?php foreach ($report['sections'][$k] as $it): ?>
                        <tr><td><?= htmlspecialchars((string) ($it['kode_akun'] ?? '-')) ?></td><td><?= htmlspecialchars((string) ($it['nama_akun'] ?? '-')) ?></td><td class="num"><?= number_format((float) $it['nilai'], 2, ',', '.') ?></td></tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <tr class="tot"><td colspan="2">LABA KOTOR (Margin <?= $report['gross_margin_pct'] ?>%)</td><td class="num">Rp <?= number_format((float) $report['laba_kotor'], 2, ',', '.') ?></td></tr>
                <tr class="tot"><td colspan="2">LABA OPERASIONAL</td><td class="num">Rp <?= number_format((float) $report['laba_operasional'], 2, ',', '.') ?></td></tr>
                <tr class="tot"><td colspan="2">LABA / (RUGI) BERSIH</td><td class="num">Rp <?= number_format((float) $report['laba_bersih'], 2, ',', '.') ?></td></tr>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
