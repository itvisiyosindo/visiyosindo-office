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
    <?php elseif ($type === 'neraca_skontro'): ?>
        <?php
            $g = $report['groups'] ?? [];
            $t = $report['totals'] ?? [];
            $opt = $report['options'] ?? [];
            $onlyTotal = !empty($opt['only_total']);
            $showParent = !isset($opt['show_parent']) || !empty($opt['show_parent']);
            $showChild = !isset($opt['show_child']) || !empty($opt['show_child']);
            $showParentBal = !isset($opt['show_parent_balance']) || !empty($opt['show_parent_balance']);
            $renderSkGrp = function ($grpTitle, $parentTitle, $rows, $totLbl, $totVal) use ($onlyTotal, $showParent, $showChild, $showParentBal) {
                $h = '<tr class="sec"><td colspan="2">' . htmlspecialchars($grpTitle) . '</td></tr>';
                if (!$onlyTotal) {
                    if ($showParent && $parentTitle !== '') {
                        $h .= '<tr><td style="padding-left:14px;font-weight:bold;">' . htmlspecialchars($parentTitle) . '</td><td class="num" style="font-weight:bold;">' . ($showParentBal ? number_format((float) $totVal, 2, ',', '.') : '') . '</td></tr>';
                    }
                    if ($showChild) {
                        foreach (($rows ?? []) as $it) {
                            $h .= '<tr><td style="padding-left:24px;">' . htmlspecialchars((string) ($it['nama_akun'] ?? '-')) . '</td><td class="num">' . number_format((float) $it['nilai'], 2, ',', '.') . '</td></tr>';
                        }
                    }
                }
                $h .= '<tr class="sec"><td style="padding-left:10px;">' . htmlspecialchars($totLbl) . '</td><td class="num">' . number_format((float) $totVal, 2, ',', '.') . '</td></tr>';
                return $h;
            };
        ?>
        <div style="text-align:right;font-size:11px;color:#475569;margin-bottom:8px;">Per Tgl. <?= htmlspecialchars((string) ($report['as_of'] ?? $tgl_sampai)) ?> &bull; Mata Uang: Indonesian Rupiah</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">
            <table style="font-size:10.5px;margin-top:0;">
                <thead><tr><th>Deskripsi (ASET)</th><th class="num" style="width:130px;">Nilai (IDR)</th></tr></thead>
                <tbody>
                    <tr class="sec"><td colspan="2">ASET LANCAR</td></tr>
                    <?= $renderSkGrp('Kas dan Setara Kas', 'Kas & Bank', $g['kas_bank'] ?? [], 'Jumlah Kas dan Setara Kas', $t['kas_bank'] ?? 0) ?>
                    <?= $renderSkGrp('Piutang Usaha', 'Piutang Usaha', $g['piutang'] ?? [], 'Jumlah Piutang Usaha', $t['piutang'] ?? 0) ?>
                    <?= $renderSkGrp('Persediaan', 'Persediaan', $g['persediaan'] ?? [], 'Jumlah Persediaan', $t['persediaan'] ?? 0) ?>
                    <?= $renderSkGrp('Aset Lancar Lainnya', 'Aset Lancar Lainnya', $g['aset_lancar_lain'] ?? [], 'Jumlah Aset Lancar Lainnya', $t['aset_lancar_lain'] ?? 0) ?>
                    <tr class="tot"><td>Jumlah Aset Lancar</td><td class="num"><?= number_format((float) ($report['total_aset_lancar'] ?? 0), 2, ',', '.') ?></td></tr>
                    <tr class="sec"><td colspan="2">ASET TIDAK LANCAR</td></tr>
                    <?= $renderSkGrp('Nilai Histori', 'Aset Tetap', $g['aset_tetap'] ?? [], 'Jumlah Nilai Histori', $t['aset_tetap'] ?? 0) ?>
                    <?= $renderSkGrp('Akumulasi Penyusutan', 'Akumulasi Depresiasi Aset Tetap', $g['akum_penyusutan'] ?? [], 'Jumlah Akumulasi Penyusutan', $t['akum_penyusutan'] ?? 0) ?>
                    <tr class="tot"><td>Jumlah Aset Tidak Lancar</td><td class="num"><?= number_format((float) ($report['total_aset_tidak_lancar'] ?? 0), 2, ',', '.') ?></td></tr>
                    <?= $renderSkGrp('Aset Lainnya', '', $g['aset_lainnya'] ?? [], 'Jumlah Aset Lainnya', $report['total_aset_lainnya'] ?? 0) ?>
                    <tr class="tot"><td>JUMLAH ASET</td><td class="num"><?= number_format((float) ($report['total_aset'] ?? 0), 2, ',', '.') ?></td></tr>
                </tbody>
            </table>
            <table style="font-size:10.5px;margin-top:0;">
                <thead><tr><th>Deskripsi (LIABILITAS &amp; EKUITAS)</th><th class="num" style="width:130px;">Nilai (IDR)</th></tr></thead>
                <tbody>
                    <tr class="sec"><td colspan="2">LIABILITAS JANGKA PENDEK</td></tr>
                    <?= $renderSkGrp('Utang Usaha', 'Hutang Usaha', $g['utang_usaha'] ?? [], 'Jumlah Utang', $t['utang_usaha'] ?? 0) ?>
                    <?= $renderSkGrp('Kewajiban Jangka Pendek Lainnya', 'Kewajiban Jangka Pendek Lainnya', $g['liabilitas_pendek_lain'] ?? [], 'Jumlah Kewajiban Jangka Pendek Lainnya', $t['liabilitas_pendek_lain'] ?? 0) ?>
                    <tr class="tot"><td>Jumlah Kewajiban Jangka Pendek</td><td class="num"><?= number_format((float) ($report['total_liabilitas_pendek'] ?? 0), 2, ',', '.') ?></td></tr>
                    <tr class="sec"><td colspan="2">LIABILITAS JANGKA PANJANG</td></tr>
                    <tr class="sec"><td>Jumlah Kewajiban Jangka Panjang</td><td class="num"><?= number_format((float) ($report['total_liabilitas_panjang'] ?? 0), 2, ',', '.') ?></td></tr>
                    <tr class="tot"><td>Jumlah Kewajiban</td><td class="num"><?= number_format((float) ($report['total_liabilitas'] ?? 0), 2, ',', '.') ?></td></tr>
                    <tr class="sec"><td colspan="2">EKUITAS</td></tr>
                    <?= $renderSkGrp('Modal', 'Modal', $g['ekuitas'] ?? [], 'Jumlah Ekuitas', $report['total_ekuitas'] ?? 0) ?>
                    <tr class="tot"><td>JUMLAH LIABILITAS DAN EKUITAS</td><td class="num"><?= number_format((float) ($report['total_liabilitas_ekuitas'] ?? 0), 2, ',', '.') ?></td></tr>
                </tbody>
            </table>
        </div>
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
    <?php elseif ($type === 'grafik_penjualan'): ?>
        <?php
            $items = $report['items'] ?? [];
            $maxV  = max((float) ($report['max_val'] ?? 0), 1);
            $step  = pow(10, floor(log10($maxV)));
            $axisMax = max(ceil($maxV / $step) * $step, 1000000);
            $svgW = 760; $svgH = 360; $padL = 95; $padR = 25; $padT = 30; $padB = 50;
            $chartW = $svgW - $padL - $padR; $chartH = $svgH - $padT - $padB;
            $n = max(count($items), 1); $slotW = $chartW / $n; $barW = min($slotW * 0.62, 150);
        ?>
        <div style="text-align:right;font-size:11px;color:#475569;margin-bottom:8px;">
            Cabang: <?= htmlspecialchars((string) ($report['cabang_label'] ?? '[Semua Cabang]')) ?> &bull;
            Total Penjualan: <strong>Rp <?= number_format((float) ($report['grand_total'] ?? 0), 2, ',', '.') ?></strong>
        </div>
        <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" style="width:100%;max-width:760px;height:auto;display:block;margin:10px auto;">
            <?php for ($i = 0; $i <= 8; $i++): $yVal = ($axisMax / 8) * $i; $yPos = $padT + $chartH - ($chartH * ($i / 8)); ?>
                <line x1="<?= $padL ?>" y1="<?= $yPos ?>" x2="<?= $svgW - $padR ?>" y2="<?= $yPos ?>" stroke="#e2e8f0" stroke-width="1"/>
                <text x="<?= $padL - 8 ?>" y="<?= $yPos + 4 ?>" text-anchor="end" font-size="10" fill="#475569"><?= number_format(round($yVal), 0, ',', '.') ?></text>
            <?php endfor; ?>
            <line x1="<?= $padL ?>" y1="<?= $padT + $chartH ?>" x2="<?= $svgW - $padR ?>" y2="<?= $padT + $chartH ?>" stroke="#64748b" stroke-width="1.2"/>
            <?php foreach ($items as $idx => $it):
                $val = max(0, (float) ($it['nilai'] ?? 0));
                $bh  = ($val / $axisMax) * $chartH;
                $bx  = $padL + $idx * $slotW + ($slotW - $barW) / 2;
                $by  = $padT + $chartH - $bh;
            ?>
                <rect x="<?= $bx ?>" y="<?= $by ?>" width="<?= $barW ?>" height="<?= $bh ?>" fill="#3366cc" rx="2"/>
                <?php if ($val > 0): ?>
                    <text x="<?= $bx + $barW / 2 ?>" y="<?= $by - 5 ?>" text-anchor="middle" font-size="10" font-weight="bold" fill="#1e293b"><?= number_format(round($val), 0, ',', '.') ?></text>
                <?php endif; ?>
                <text x="<?= $bx + $barW / 2 ?>" y="<?= $padT + $chartH + 16 ?>" text-anchor="middle" font-size="10" fill="#334155"><?= htmlspecialchars((string) $it['label']) ?></text>
            <?php endforeach; ?>
        </svg>
        <table>
            <thead><tr><th>Bulan</th><th class="num" style="width:220px;">Penjualan (IDR)</th></tr></thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr><td><?= htmlspecialchars((string) $it['label']) ?></td><td class="num"><?= number_format((float) $it['nilai'], 2, ',', '.') ?></td></tr>
                <?php endforeach; ?>
                <tr class="tot"><td>TOTAL PENJUALAN</td><td class="num">Rp <?= number_format((float) ($report['grand_total'] ?? 0), 2, ',', '.') ?></td></tr>
            </tbody>
        </table>
    <?php elseif ($type === 'nilai_persediaan'): ?>
        <?php $t = $report['totals'] ?? []; ?>
        <div style="text-align:right;font-size:11px;color:#475569;margin-bottom:6px;">
            Kategori: <?= htmlspecialchars((string) ($report['kategori_label'] ?? '[Semua Kategori]')) ?> &bull; Mata Uang: Indonesian Rupiah
        </div>
        <table style="font-size:10.5px;">
            <thead>
                <tr>
                    <th rowspan="2">Nama Barang</th>
                    <th rowspan="2" style="width:95px;">Kode Barang</th>
                    <th colspan="2" style="text-align:center;">Saldo Awal</th>
                    <th colspan="2" style="text-align:center;">Masuk</th>
                    <th colspan="2" style="text-align:center;">Keluar</th>
                    <th colspan="2" style="text-align:center;">Saldo Akhir</th>
                </tr>
                <tr>
                    <th class="num">Qty</th><th class="num">Nilai</th>
                    <th class="num">Qty</th><th class="num">Nilai</th>
                    <th class="num">Qty</th><th class="num">Nilai</th>
                    <th class="num">Qty</th><th class="num">Nilai</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($report['rows'] ?? []) as $it): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $it['nama_barang']) ?></td>
                        <td><?= htmlspecialchars((string) $it['kode_barang']) ?></td>
                        <td class="num"><?= number_format((float) $it['qty_awal'], 0, ',', '.') ?></td>
                        <td class="num"><?= number_format((float) $it['nilai_awal'], 2, ',', '.') ?></td>
                        <td class="num"><?= number_format((float) $it['qty_masuk'], 0, ',', '.') ?></td>
                        <td class="num"><?= number_format((float) $it['nilai_masuk'], 2, ',', '.') ?></td>
                        <td class="num"><?= number_format((float) $it['qty_keluar'], 0, ',', '.') ?></td>
                        <td class="num"><?= number_format((float) $it['nilai_keluar'], 2, ',', '.') ?></td>
                        <td class="num"><?= number_format((float) $it['qty_akhir'], 0, ',', '.') ?></td>
                        <td class="num"><strong><?= number_format((float) $it['nilai_akhir'], 2, ',', '.') ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="tot">
                    <td colspan="2">TOTAL</td>
                    <td class="num"><?= number_format((float) ($t['qty_awal'] ?? 0), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format((float) ($t['nilai_awal'] ?? 0), 2, ',', '.') ?></td>
                    <td class="num"><?= number_format((float) ($t['qty_masuk'] ?? 0), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format((float) ($t['nilai_masuk'] ?? 0), 2, ',', '.') ?></td>
                    <td class="num"><?= number_format((float) ($t['qty_keluar'] ?? 0), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format((float) ($t['nilai_keluar'] ?? 0), 2, ',', '.') ?></td>
                    <td class="num"><?= number_format((float) ($t['qty_akhir'] ?? 0), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format((float) ($t['nilai_akhir'] ?? 0), 2, ',', '.') ?></td>
                </tr>
            </tbody>
        </table>
    <?php else: ?>
        <?php
            $opt = $report['options'] ?? [];
            $onlyTotal = !empty($opt['only_total']);
            $showParent = !isset($opt['show_parent']) || !empty($opt['show_parent']);
            $showChild = !isset($opt['show_child']) || !empty($opt['show_child']);
            $showParentBal = !isset($opt['show_parent_balance']) || !empty($opt['show_parent_balance']);
            $nonOpsNet = (float) ($report['total_pend_lain'] ?? 0) - (float) ($report['total_beban_lain'] ?? 0);
        ?>
        <div style="text-align:right;font-size:11px;color:#475569;margin-bottom:6px;">
            Cabang: <?= htmlspecialchars((string) ($report['cabang_label'] ?? '[Semua Cabang]')) ?> &bull; Mata Uang: Indonesian Rupiah
        </div>
        <table>
            <thead><tr><th>Deskripsi</th><th class="num" style="width:200px;"><?= htmlspecialchars((string) ($tgl_dari ?? '')) ?> s/d <?= htmlspecialchars((string) ($tgl_sampai ?? '')) ?></th></tr></thead>
            <tbody>
                <?php
                $lrGroups = [
                    ['PENDAPATAN', 'Pendapatan Operasional', 'pendapatan', 'Jumlah Pendapatan', $report['total_pendapatan'] ?? 0],
                    ['BEBAN POKOK PENJUALAN', 'Beban Pokok Penjualan', 'hpp', 'Jumlah Beban Pokok Penjualan', $report['total_hpp'] ?? 0],
                ];
                foreach ($lrGroups as $g): ?>
                    <tr class="sec"><td colspan="2"><?= $g[0] ?></td></tr>
                    <?php if (!$onlyTotal): ?>
                        <?php if ($showParent): ?><tr><td style="padding-left:16px;font-weight:bold;"><?= $g[1] ?></td><td class="num" style="font-weight:bold;"><?= $showParentBal ? number_format((float) $g[4], 2, ',', '.') : '' ?></td></tr><?php endif; ?>
                        <?php if ($showChild): foreach (($report['sections'][$g[2]] ?? []) as $it): ?>
                            <tr><td style="padding-left:30px;"><?= htmlspecialchars((string) ($it['nama_akun'] ?? '-')) ?></td><td class="num"><?= number_format((float) $it['nilai'], 2, ',', '.') ?></td></tr>
                        <?php endforeach; endif; ?>
                    <?php endif; ?>
                    <tr class="sec"><td><?= $g[3] ?></td><td class="num"><?= number_format((float) $g[4], 2, ',', '.') ?></td></tr>
                <?php endforeach; ?>
                <tr class="tot"><td>LABA KOTOR (Margin <?= $report['gross_margin_pct'] ?>%)</td><td class="num"><?= number_format((float) $report['laba_kotor'], 2, ',', '.') ?></td></tr>
                <tr class="sec"><td colspan="2">BEBAN OPERASIONAL</td></tr>
                <?php if (!$onlyTotal): ?>
                    <?php if ($showParent): ?><tr><td style="padding-left:16px;font-weight:bold;">Beban Operasional</td><td class="num" style="font-weight:bold;"><?= $showParentBal ? number_format((float) ($report['total_beban_ops'] ?? 0), 2, ',', '.') : '' ?></td></tr><?php endif; ?>
                    <?php if ($showChild): foreach (($report['sections']['beban_operasional'] ?? []) as $it): ?>
                        <tr><td style="padding-left:30px;"><?= htmlspecialchars((string) ($it['nama_akun'] ?? '-')) ?></td><td class="num"><?= number_format((float) $it['nilai'], 2, ',', '.') ?></td></tr>
                    <?php endforeach; endif; ?>
                <?php endif; ?>
                <tr class="sec"><td>Jumlah Beban Operasional</td><td class="num"><?= number_format((float) ($report['total_beban_ops'] ?? 0), 2, ',', '.') ?></td></tr>
                <tr class="tot"><td>PENDAPATAN OPERASIONAL</td><td class="num"><?= number_format((float) $report['laba_operasional'], 2, ',', '.') ?></td></tr>
                <tr class="sec"><td colspan="2">PENDAPATAN DAN BEBAN NON OPERASIONAL</td></tr>
                <?php if (!$onlyTotal && $showChild): foreach (($report['sections']['pendapatan_lain'] ?? []) as $it): ?>
                    <tr><td style="padding-left:30px;"><?= htmlspecialchars((string) ($it['nama_akun'] ?? '-')) ?></td><td class="num"><?= number_format((float) $it['nilai'], 2, ',', '.') ?></td></tr>
                <?php endforeach; endif; ?>
                <tr class="sec"><td>Jumlah Pendapatan Non Operasional</td><td class="num"><?= number_format((float) ($report['total_pend_lain'] ?? 0), 2, ',', '.') ?></td></tr>
                <?php if (!$onlyTotal && $showChild): foreach (($report['sections']['beban_lain'] ?? []) as $it): ?>
                    <tr><td style="padding-left:30px;"><?= htmlspecialchars((string) ($it['nama_akun'] ?? '-')) ?></td><td class="num"><?= number_format((float) $it['nilai'], 2, ',', '.') ?></td></tr>
                <?php endforeach; endif; ?>
                <tr class="sec"><td>Jumlah Beban Non Operasional</td><td class="num"><?= number_format((float) ($report['total_beban_lain'] ?? 0), 2, ',', '.') ?></td></tr>
                <tr class="sec"><td>Jumlah Pendapatan dan Beban Non Operasional</td><td class="num"><?= number_format($nonOpsNet, 2, ',', '.') ?></td></tr>
                <tr class="tot"><td>LABA BERSIH (Sebelum Pajak)</td><td class="num">Rp <?= number_format((float) $report['laba_bersih'], 2, ',', '.') ?></td></tr>
                <tr class="tot"><td>LABA BERSIH (Setelah Pajak)</td><td class="num">Rp <?= number_format((float) $report['laba_bersih'], 2, ',', '.') ?></td></tr>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
