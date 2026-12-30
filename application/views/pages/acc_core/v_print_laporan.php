<?php
$companyName = !empty($pengaturan->nama_perusahaan) ? (string) $pengaturan->nama_perusahaan : 'PT. Visi Yosindo Medika';
$typeKey     = strtolower((string) ($type ?? 'laba_rugi'));
$isLandscape = in_array($typeKey, ['neraca_skontro', 'nilai_persediaan', 'laba_rugi_cabang', 'neraca_percobaan', 'rincian_buku_besar', 'rekening_koran'], true)
    || ($typeKey === 'generic_catalog' && (($report['orientation'] ?? 'landscape') === 'landscape'));

$fmtDateIndo = function ($ymd) {
    if (!$ymd) return '-';
    $ts = strtotime((string) $ymd);
    if (!$ts) return (string) $ymd;
    $bln = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
    return date('d', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts);
};
$blnFull = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
$printedAt = date('d') . ' ' . $blnFull[(int) date('n')] . ' ' . date('Y') . ' - ' . date('H:i');

$titleMap = [
    'laba_rugi'           => 'Laba/Rugi (Standar)',
    'laba_rugi_cabang'    => 'Laba/Rugi per Cabang / Divisi',
    'neraca_skontro'      => 'Neraca (Induk Skontro)',
    'neraca'              => 'Neraca (Balance Sheet)',
    'neraca_percobaan'    => 'Neraca Percobaan (Trial Balance)',
    'rincian_buku_besar'  => 'Rincian Buku Besar',
    'rekening_koran'      => 'Rekening Koran / Histori Bank',
    'arus_kas'            => 'Laporan Arus Kas (Tak Langsung)',
    'ekuitas'             => 'Laporan Perubahan Ekuitas',
    'grafik_penjualan'    => 'Grafik Penjualan Bulanan',
    'nilai_persediaan'    => 'Nilai Persediaan',
    'penjualan_pelanggan' => 'Penjualan per Pelanggan',
    'penjualan_barang'    => 'Penjualan & Laba Kotor per Barang',
    'penjualan_sales'     => 'Penjualan per Tenaga Penjual',
];
$reportTitle = ($typeKey === 'generic_catalog' && !empty($report['title']))
    ? (string) $report['title']
    : ($titleMap[$typeKey] ?? ('Laporan ' . ucwords(str_replace('_', ' ', $typeKey))));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($reportTitle) ?> - <?= htmlspecialchars($companyName) ?></title>
    <style>
        @page {
            size: A4 <?= $isLandscape ? 'landscape' : 'portrait' ?>;
            margin: <?= $isLandscape ? '10mm 10mm 12mm 10mm' : '12mm 12mm 14mm 12mm' ?>;
        }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111827;
            background: #fff;
            margin: 0;
            padding: 18px 24px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .no-print {
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #cbd5e1;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-print {
            padding: 7px 14px;
            background: #1e3a5f;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }
        .btn-close-win {
            padding: 7px 12px;
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }

        /* Accurate-style Centered Header */
        .aol-head { text-align: center; margin-bottom: 6px; }
        .aol-company { font-size: 13px; color: #334155; letter-spacing: 0.4px; }
        .aol-title { font-size: 19px; font-weight: 700; color: #111827; margin: 3px 0; }
        .aol-period { font-size: 11.5px; color: #1f2937; }
        .aol-meta { text-align: right; font-size: 10px; font-style: italic; color: #334155; margin: 8px 0 10px; }

        /* Accurate-style Borderless Financial Table (Laba/Rugi & Neraca Skontro) */
        .fin-table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .fin-table th {
            border-bottom: 1.5px solid #1e293b;
            padding: 4px 2px 5px;
            text-align: left;
            font-weight: 700;
            color: #1e3a5f;
            background: transparent;
        }
        .fin-table th.num, .fin-table td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .fin-table td { padding: 2.5px 2px; vertical-align: top; border: none; }
        .fin-cat td { font-weight: 700; padding-top: 8px; text-transform: uppercase; color: #111827; font-size: 10px; }
        .fin-grp td { font-weight: 700; padding-top: 6px; color: #111827; }
        .fin-sub td { font-weight: 700; color: #111827; padding-top: 3px; }
        .fin-sub td.num { border-top: 1px solid #111827; }
        .fin-sub-full td { font-weight: 700; border-top: 1px solid #111827; padding-top: 4px; padding-bottom: 5px; color: #111827; }
        .fin-grand td {
            font-weight: 700;
            border-top: 1.2px solid #111827;
            border-bottom: 3px double #111827;
            padding: 5px 2px;
            color: #111827;
        }

        /* Skontro 2-column horizontal layout */
        .skontro-wrap { display: flex; gap: 22px; align-items: flex-start; width: 100%; }
        .skontro-col { flex: 1 1 50%; min-width: 0; }

        /* Grid Table (Nilai Persediaan, Arus Kas, Ekuitas, Neraca Klasik) */
        .grid-table { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 10px; }
        .grid-table th, .grid-table td { border: 1px solid #64748b; padding: 4px 6px; }
        .grid-table th { background: #f8fafc; text-align: center; font-weight: 700; color: #0f172a; }
        .grid-table td.num, .grid-table th.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .grid-table tr.sec td { background: #f8fafc; font-weight: 700; }
        .grid-table tr.tot td { background: #f1f5f9; font-weight: 700; }

        .aol-footer {
            margin-top: 22px;
            border-top: 1px solid #334155;
            padding-top: 5px;
            display: flex;
            justify-content: space-between;
            font-size: 9.5px;
            color: #475569;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        <button class="btn-close-win" onclick="window.close()">Tutup</button>
        <span style="font-size:11.5px;color:#64748b;">Tips: Di dialog Print, pastikan orientasi <strong><?= $isLandscape ? 'Landscape' : 'Portrait' ?></strong> &amp; ukuran kertas <strong>A4</strong>.</span>
    </div>

    <div class="aol-head">
        <div class="aol-company"><?= htmlspecialchars($companyName) ?></div>
        <div class="aol-title"><?= htmlspecialchars($reportTitle) ?></div>
        <div class="aol-period">
            <?php if ($typeKey === 'generic_catalog' && !empty($report['period_label'])): ?>
                <?= htmlspecialchars((string) $report['period_label']) ?>
            <?php elseif (in_array($typeKey, ['neraca', 'neraca_skontro'], true)): ?>
                Per Tgl. <?= htmlspecialchars($fmtDateIndo($report['as_of'] ?? $tgl_sampai)) ?>
            <?php elseif ($typeKey === 'ekuitas'): ?>
                Tahun <?= (int) ($report['tahun'] ?? $tahun) ?>
            <?php else: ?>
                Dari <?= htmlspecialchars($fmtDateIndo($tgl_dari ?? '')) ?> s/d <?= htmlspecialchars($fmtDateIndo($tgl_sampai ?? '')) ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($typeKey === 'neraca_skontro'): ?>
        <?php
            $g = $report['groups'] ?? [];
            $t = $report['totals'] ?? [];
            $opt = $report['options'] ?? [];
            $onlyTotal = !empty($opt['only_total']);
            $showParent = !isset($opt['show_parent']) || !empty($opt['show_parent']);
            $showChild = !isset($opt['show_child']) || !empty($opt['show_child']);
            $showParentBal = !isset($opt['show_parent_balance']) || !empty($opt['show_parent_balance']);
            $renderSkGrp = function ($grpTitle, $parentTitle, $rows, $totLbl, $totVal, $indent = 12) use ($onlyTotal, $showParent, $showChild, $showParentBal) {
                $h = '<tr class="fin-grp"><td colspan="2" style="padding-left:' . $indent . 'px;">' . htmlspecialchars($grpTitle) . '</td></tr>';
                if (!$onlyTotal) {
                    if ($showParent && $parentTitle !== '') {
                        $h .= '<tr class="fin-grp"><td style="padding-left:' . ($indent + 10) . 'px;padding-top:2px;">' . htmlspecialchars($parentTitle) . '</td><td class="num" style="padding-top:2px;">' . ($showParentBal ? number_format(round((float) $totVal), 0, ',', '.') : '') . '</td></tr>';
                    }
                    if ($showChild) {
                        foreach (($rows ?? []) as $it) {
                            $h .= '<tr><td style="padding-left:' . ($indent + 20) . 'px;">' . htmlspecialchars((string) ($it['nama_akun'] ?? '-')) . '</td><td class="num">' . number_format(round((float) $it['nilai']), 0, ',', '.') . '</td></tr>';
                        }
                    }
                }
                $h .= '<tr class="fin-sub"><td style="padding-left:' . $indent . 'px;">' . htmlspecialchars($totLbl) . '</td><td class="num">' . number_format(round((float) $totVal), 0, ',', '.') . '</td></tr>';
                return $h;
            };
        ?>
        <div class="aol-meta">Mata Uang : Indonesian Rupiah</div>
        <div class="skontro-wrap">
            <div class="skontro-col">
                <table class="fin-table">
                    <thead><tr><th>Deskripsi</th><th class="num" style="width:135px;">Nilai (IDR)</th></tr></thead>
                    <tbody>
                        <tr class="fin-cat"><td colspan="2">ASET</td></tr>
                        <tr class="fin-cat"><td colspan="2" style="padding-left:6px;padding-top:3px;">ASET LANCAR</td></tr>
                        <?= $renderSkGrp('Kas dan Setara Kas', 'Kas & Bank', $g['kas_bank'] ?? [], 'Jumlah Kas dan Setara Kas', $t['kas_bank'] ?? 0, 12) ?>
                        <?= $renderSkGrp('Piutang Usaha', 'Piutang Usaha', $g['piutang'] ?? [], 'Jumlah Piutang Usaha', $t['piutang'] ?? 0, 12) ?>
                        <?= $renderSkGrp('Persediaan', 'Persediaan', $g['persediaan'] ?? [], 'Jumlah Persediaan', $t['persediaan'] ?? 0, 12) ?>
                        <?= $renderSkGrp('Aset Lancar Lainnya', 'Aset Lancar Lainnya', $g['aset_lancar_lain'] ?? [], 'Jumlah Aset Lancar Lainnya', $t['aset_lancar_lain'] ?? 0, 12) ?>
                        <tr class="fin-sub"><td style="padding-left:6px;">Jumlah Aset Lancar</td><td class="num"><?= number_format(round((float) ($report['total_aset_lancar'] ?? 0)), 0, ',', '.') ?></td></tr>

                        <tr class="fin-cat"><td colspan="2" style="padding-left:6px;">ASET TIDAK LANCAR</td></tr>
                        <?= $renderSkGrp('Nilai Histori', 'Aset Tetap', $g['aset_tetap'] ?? [], 'Jumlah Nilai Histori', $t['aset_tetap'] ?? 0, 12) ?>
                        <?= $renderSkGrp('Akumulasi Penyusutan', 'Akumulasi Depresiasi Aset Tetap', $g['akum_penyusutan'] ?? [], 'Jumlah Akumulasi Penyusutan', $t['akum_penyusutan'] ?? 0, 12) ?>
                        <tr class="fin-sub"><td style="padding-left:6px;">Jumlah Aset Tidak Lancar</td><td class="num"><?= number_format(round((float) ($report['total_aset_tidak_lancar'] ?? 0)), 0, ',', '.') ?></td></tr>

                        <?= $renderSkGrp('Aset Lainnya', '', $g['aset_lainnya'] ?? [], 'Jumlah Aset Lainnya', $report['total_aset_lainnya'] ?? 0, 12) ?>
                        <tr class="fin-grand"><td>JUMLAH ASET</td><td class="num"><?= number_format(round((float) ($report['total_aset'] ?? 0)), 0, ',', '.') ?></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="skontro-col">
                <table class="fin-table">
                    <thead><tr><th>Deskripsi</th><th class="num" style="width:135px;">Nilai (IDR)</th></tr></thead>
                    <tbody>
                        <tr class="fin-cat"><td colspan="2">LIABILITAS DAN EKUITAS</td></tr>
                        <tr class="fin-cat"><td colspan="2" style="padding-left:6px;padding-top:3px;">LIABILITAS</td></tr>
                        <tr class="fin-cat"><td colspan="2" style="padding-left:10px;padding-top:3px;">LIABILITAS JANGKA PENDEK</td></tr>
                        <?= $renderSkGrp('Utang Usaha', 'Hutang Usaha', $g['utang_usaha'] ?? [], 'Jumlah Utang', $t['utang_usaha'] ?? 0, 16) ?>
                        <?= $renderSkGrp('Kewajiban Jangka Pendek Lainnya', 'Kewajiban Jangka Pendek Lainnya', $g['liabilitas_pendek_lain'] ?? [], 'Jumlah Kewajiban Jangka Pendek Lainnya', $t['liabilitas_pendek_lain'] ?? 0, 16) ?>
                        <tr class="fin-sub"><td style="padding-left:10px;">Jumlah Kewajiban Jangka Pendek</td><td class="num"><?= number_format(round((float) ($report['total_liabilitas_pendek'] ?? 0)), 0, ',', '.') ?></td></tr>

                        <tr class="fin-cat"><td colspan="2" style="padding-left:10px;">LIABILITAS JANGKA PANJANG</td></tr>
                        <?php if (!empty($g['liabilitas_panjang'])): ?>
                            <?= $renderSkGrp('Kewajiban Jangka Panjang', '', $g['liabilitas_panjang'], 'Jumlah Kewajiban Jangka Panjang', $report['total_liabilitas_panjang'] ?? 0, 16) ?>
                        <?php else: ?>
                            <tr class="fin-sub"><td style="padding-left:10px;">Jumlah Kewajiban Jangka Panjang</td><td class="num"><?= number_format(round((float) ($report['total_liabilitas_panjang'] ?? 0)), 0, ',', '.') ?></td></tr>
                        <?php endif; ?>
                        <tr class="fin-sub"><td style="padding-left:6px;">Jumlah Kewajiban</td><td class="num"><?= number_format(round((float) ($report['total_liabilitas'] ?? 0)), 0, ',', '.') ?></td></tr>

                        <tr class="fin-cat"><td colspan="2" style="padding-left:6px;">EKUITAS</td></tr>
                        <?= $renderSkGrp('Modal', 'Modal', $g['ekuitas'] ?? [], 'Jumlah Ekuitas', $report['total_ekuitas'] ?? 0, 12) ?>
                        <tr class="fin-grand"><td>JUMLAH LIABILITAS DAN EKUITAS</td><td class="num"><?= number_format(round((float) ($report['total_liabilitas_ekuitas'] ?? 0)), 0, ',', '.') ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($typeKey === 'neraca'): ?>
        <div class="aol-meta">Mata Uang : Indonesian Rupiah</div>
        <table class="grid-table">
            <thead><tr><th style="width:110px;text-align:left;">Kode</th><th style="text-align:left;">Akun Perkiraan</th><th class="num" style="width:190px;">Saldo (IDR)</th></tr></thead>
            <tbody>
                <?php foreach (['aset_lancar' => 'ASET LANCAR', 'aset_tidak_lancar' => 'ASET TIDAK LANCAR', 'liabilitas_pendek' => 'LIABILITAS JANGKA PENDEK', 'liabilitas_panjang' => 'LIABILITAS JANGKA PANJANG', 'ekuitas' => 'EKUITAS'] as $k => $lbl): ?>
                    <tr class="sec"><td colspan="3"><?= $lbl ?></td></tr>
                    <?php foreach (($report['sections'][$k] ?? []) as $it): ?>
                        <tr><td><?= htmlspecialchars((string) ($it['kode_akun'] ?? '-')) ?></td><td><?= htmlspecialchars((string) ($it['nama_akun'] ?? '-')) ?></td><td class="num"><?= number_format(round((float) $it['nilai']), 0, ',', '.') ?></td></tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <tr class="tot"><td colspan="2">TOTAL ASET</td><td class="num">Rp <?= number_format(round((float) ($report['total_aset'] ?? 0)), 0, ',', '.') ?></td></tr>
                <tr class="tot"><td colspan="2">TOTAL LIABILITAS + EKUITAS</td><td class="num">Rp <?= number_format(round((float) ($report['total_liabilitas_ekuitas'] ?? 0)), 0, ',', '.') ?></td></tr>
            </tbody>
        </table>

    <?php elseif ($typeKey === 'arus_kas'): ?>
        <div class="aol-meta">Mata Uang : Indonesian Rupiah</div>
        <table class="grid-table">
            <thead><tr><th style="text-align:left;">Aktivitas Arus Kas</th><th class="num" style="width:200px;">Kas Masuk / (Keluar)</th></tr></thead>
            <tbody>
                <?php foreach (['operasi' => 'Aktivitas Operasional', 'investasi' => 'Aktivitas Investasi', 'pendanaan' => 'Aktivitas Pendanaan'] as $k => $lbl): ?>
                    <tr class="sec"><td colspan="2"><?= $lbl ?></td></tr>
                    <?php foreach (($report['sections'][$k] ?? []) as $it): ?>
                        <tr><td><?= htmlspecialchars((string) ($it['label'] ?? '-')) ?></td><td class="num"><?= number_format(round((float) $it['nilai']), 0, ',', '.') ?></td></tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <tr class="tot"><td>Kenaikan / (Penurunan) Kas Bersih</td><td class="num">Rp <?= number_format(round((float) ($report['net_change'] ?? 0)), 0, ',', '.') ?></td></tr>
                <tr><td>Saldo Kas Awal</td><td class="num">Rp <?= number_format(round((float) ($report['opening_cash'] ?? 0)), 0, ',', '.') ?></td></tr>
                <tr class="tot"><td>Saldo Kas Akhir</td><td class="num">Rp <?= number_format(round((float) ($report['closing_cash'] ?? 0)), 0, ',', '.') ?></td></tr>
            </tbody>
        </table>

    <?php elseif ($typeKey === 'ekuitas'): ?>
        <div class="aol-meta">Mata Uang : Indonesian Rupiah</div>
        <table class="grid-table">
            <thead><tr><th style="text-align:left;">Perubahan Ekuitas Tahun <?= (int) ($report['tahun'] ?? $tahun) ?></th><th class="num" style="width:220px;">Nilai (IDR)</th></tr></thead>
            <tbody>
                <tr><td>Saldo Ekuitas Awal Tahun</td><td class="num">Rp <?= number_format(round((float) ($report['saldo_awal'] ?? 0)), 0, ',', '.') ?></td></tr>
                <tr><td>Setoran / Penarikan Modal</td><td class="num">Rp <?= number_format(round((float) ($report['mutasi_modal'] ?? 0)), 0, ',', '.') ?></td></tr>
                <tr><td>Laba / (Rugi) Bersih Tahun Berjalan</td><td class="num">Rp <?= number_format(round((float) ($report['laba_bersih'] ?? 0)), 0, ',', '.') ?></td></tr>
                <tr class="tot"><td>Saldo Ekuitas Akhir Tahun</td><td class="num">Rp <?= number_format(round((float) ($report['saldo_akhir'] ?? 0)), 0, ',', '.') ?></td></tr>
            </tbody>
        </table>

    <?php elseif ($typeKey === 'grafik_penjualan'): ?>
        <?php
            $items = $report['items'] ?? [];
            $maxV  = max((float) ($report['max_val'] ?? 0), 1);
            $step  = pow(10, floor(log10($maxV)));
            $axisMax = max(ceil($maxV / $step) * $step, 1000000);
            $svgW = 740; $svgH = 360; $padL = 95; $padR = 25; $padT = 30; $padB = 50;
            $chartW = $svgW - $padL - $padR; $chartH = $svgH - $padT - $padB;
            $n = max(count($items), 1); $slotW = $chartW / $n; $barW = min($slotW * 0.62, 150);
        ?>
        <div class="aol-meta">Cabang : <?= htmlspecialchars((string) ($report['cabang_label'] ?? '[Semua Cabang]')) ?> &nbsp;|&nbsp; Total Penjualan : Rp <?= number_format(round((float) ($report['grand_total'] ?? 0)), 0, ',', '.') ?></div>
        <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" style="width:100%;max-width:740px;height:auto;display:block;margin:10px auto;">
            <?php for ($i = 0; $i <= 8; $i++): $yVal = ($axisMax / 8) * $i; $yPos = $padT + $chartH - ($chartH * ($i / 8)); ?>
                <line x1="<?= $padL ?>" y1="<?= $yPos ?>" x2="<?= $svgW - $padR ?>" y2="<?= $yPos ?>" stroke="#e2e8f0" stroke-width="1"/>
                <text x="<?= $padL - 8 ?>" y="<?= $yPos + 4 ?>" text-anchor="end" font-size="10" fill="#475569"><?= number_format(round($yVal), 0, ',', '.') ?></text>
            <?php endfor; ?>
            <text x="16" y="<?= $padT + $chartH / 2 ?>" text-anchor="middle" font-size="11" font-weight="bold" fill="#334155" transform="rotate(-90 16 <?= $padT + $chartH / 2 ?>)">Penjualan</text>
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
            <text x="<?= $padL + $chartW / 2 ?>" y="<?= $svgH - 8 ?>" text-anchor="middle" font-size="11" font-weight="bold" fill="#334155">Bulan</text>
        </svg>

    <?php elseif ($typeKey === 'nilai_persediaan'): ?>
        <?php $t = $report['totals'] ?? []; ?>
        <div class="aol-meta">Kategori : <?= htmlspecialchars((string) ($report['kategori_label'] ?? '[Semua Kategori]')) ?> &nbsp;|&nbsp; Mata Uang : Indonesian Rupiah</div>
        <table class="grid-table">
            <thead>
                <tr>
                    <th rowspan="2" style="text-align:left;">Nama Barang</th>
                    <th rowspan="2" style="width:95px;">Kode Barang</th>
                    <th colspan="2">Saldo Awal</th>
                    <th colspan="2">Masuk</th>
                    <th colspan="2">Keluar</th>
                    <th colspan="2">Saldo Akhir</th>
                </tr>
                <tr>
                    <th class="num">Kuantitas</th><th class="num">Nilai</th>
                    <th class="num">Kuantitas</th><th class="num">Nilai</th>
                    <th class="num">Kuantitas</th><th class="num">Nilai</th>
                    <th class="num">Kuantitas</th><th class="num">Nilai</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($report['rows'] ?? []) as $it): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $it['nama_barang']) ?></td>
                        <td><?= htmlspecialchars((string) $it['kode_barang']) ?></td>
                        <td class="num"><?= number_format((float) $it['qty_awal'], 0, ',', '.') ?></td>
                        <td class="num"><?= number_format(round((float) $it['nilai_awal']), 0, ',', '.') ?></td>
                        <td class="num"><?= number_format((float) $it['qty_masuk'], 0, ',', '.') ?></td>
                        <td class="num"><?= number_format(round((float) $it['nilai_masuk']), 0, ',', '.') ?></td>
                        <td class="num"><?= number_format((float) $it['qty_keluar'], 0, ',', '.') ?></td>
                        <td class="num"><?= number_format(round((float) $it['nilai_keluar']), 0, ',', '.') ?></td>
                        <td class="num"><?= number_format((float) $it['qty_akhir'], 0, ',', '.') ?></td>
                        <td class="num"><strong><?= number_format(round((float) $it['nilai_akhir']), 0, ',', '.') ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="tot">
                    <td colspan="2">TOTAL</td>
                    <td class="num"><?= number_format((float) ($t['qty_awal'] ?? 0), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format(round((float) ($t['nilai_awal'] ?? 0)), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format((float) ($t['qty_masuk'] ?? 0), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format(round((float) ($t['nilai_masuk'] ?? 0)), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format((float) ($t['qty_keluar'] ?? 0), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format(round((float) ($t['nilai_keluar'] ?? 0)), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format((float) ($t['qty_akhir'] ?? 0), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format(round((float) ($t['nilai_akhir'] ?? 0)), 0, ',', '.') ?></td>
                </tr>
            </tbody>
        </table>

    <?php elseif ($typeKey === 'laba_rugi_cabang'): ?>
        <?php $cols = $report['columns'] ?? []; $mx = $report['matrix'] ?? []; $tot = $report['totals'] ?? []; ?>
        <div class="aol-meta">Mata Uang : Indonesian Rupiah</div>
        <table class="grid-table">
            <thead>
                <tr>
                    <th style="text-align:left;">Pos Laba / Rugi</th>
                    <?php foreach ($cols as $c): ?><th class="num"><?= htmlspecialchars($c['nama']) ?></th><?php endforeach; ?>
                    <th class="num">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (['pendapatan' => 'Pendapatan', 'hpp' => 'Beban Pokok Penjualan (HPP)', 'laba_kotor' => 'LABA KOTOR', 'beban' => 'Beban Operasional', 'pend_lain' => 'Pendapatan Lain', 'beban_lain' => 'Beban Lain', 'laba_bersih' => 'LABA BERSIH'] as $k => $lbl): ?>
                    <tr class="<?= in_array($k, ['laba_kotor', 'laba_bersih'], true) ? 'tot' : '' ?>">
                        <td><?= htmlspecialchars($lbl) ?></td>
                        <?php foreach ($cols as $c): ?><td class="num"><?= number_format(round((float) ($mx[$c['id']][$k] ?? 0)), 0, ',', '.') ?></td><?php endforeach; ?>
                        <td class="num"><strong><?= number_format(round((float) ($tot[$k] ?? 0)), 0, ',', '.') ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php elseif ($typeKey === 'neraca_percobaan'): ?>
        <?php $t = $report['totals'] ?? []; ?>
        <div class="aol-meta">Mata Uang : Indonesian Rupiah</div>
        <table class="grid-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width:90px;">Kode Akun</th>
                    <th rowspan="2" style="text-align:left;">Nama Akun</th>
                    <th colspan="2">Saldo Awal</th>
                    <th colspan="2">Mutasi</th>
                    <th colspan="2">Saldo Akhir</th>
                </tr>
                <tr><th class="num">Debit</th><th class="num">Kredit</th><th class="num">Debit</th><th class="num">Kredit</th><th class="num">Debit</th><th class="num">Kredit</th></tr>
            </thead>
            <tbody>
                <?php foreach (($report['rows'] ?? []) as $it): ?>
                    <tr>
                        <td><?= htmlspecialchars($it['kode_akun']) ?></td>
                        <td><?= htmlspecialchars($it['nama_akun']) ?></td>
                        <td class="num"><?= number_format(round((float) $it['awal_dr']), 0, ',', '.') ?></td>
                        <td class="num"><?= number_format(round((float) $it['awal_cr']), 0, ',', '.') ?></td>
                        <td class="num"><?= number_format(round((float) $it['mut_dr']), 0, ',', '.') ?></td>
                        <td class="num"><?= number_format(round((float) $it['mut_cr']), 0, ',', '.') ?></td>
                        <td class="num"><?= number_format(round((float) $it['akhir_dr']), 0, ',', '.') ?></td>
                        <td class="num"><?= number_format(round((float) $it['akhir_cr']), 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="tot">
                    <td colspan="2">TOTAL NERACA PERCOBAAN</td>
                    <td class="num"><?= number_format(round((float) ($t['awal_dr'] ?? 0)), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format(round((float) ($t['awal_cr'] ?? 0)), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format(round((float) ($t['mut_dr'] ?? 0)), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format(round((float) ($t['mut_cr'] ?? 0)), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format(round((float) ($t['akhir_dr'] ?? 0)), 0, ',', '.') ?></td>
                    <td class="num"><?= number_format(round((float) ($t['akhir_cr'] ?? 0)), 0, ',', '.') ?></td>
                </tr>
            </tbody>
        </table>

    <?php elseif ($typeKey === 'rincian_buku_besar' || $typeKey === 'rekening_koran'): ?>
        <div class="aol-meta">Mata Uang : Indonesian Rupiah</div>
        <?php foreach (($report['accounts'] ?? []) as $ac): ?>
            <div style="font-weight:700;margin-top:10px;font-size:11px;"><?= htmlspecialchars($ac['kode_akun'] . ' â€” ' . $ac['nama_akun']) ?></div>
            <table class="grid-table">
                <thead><tr><th style="width:85px;">Tanggal</th><th style="width:130px;">No. Sumber</th><th style="width:95px;">Tipe</th><th style="text-align:left;">Keterangan</th><th class="num" style="width:110px;">Debit</th><th class="num" style="width:110px;">Kredit</th><th class="num" style="width:115px;">Saldo</th></tr></thead>
                <tbody>
                    <tr class="sec"><td colspan="6">Saldo Awal</td><td class="num"><?= number_format(round((float) $ac['saldo_awal']), 0, ',', '.') ?></td></tr>
                    <?php foreach (($ac['lines'] ?? []) as $ln): ?>
                        <tr>
                            <td><?= htmlspecialchars($ln['tgl_jurnal']) ?></td>
                            <td><?= htmlspecialchars($ln['no_sumber']) ?></td>
                            <td><?= htmlspecialchars($ln['tipe']) ?></td>
                            <td><?= htmlspecialchars($ln['keterangan']) ?></td>
                            <td class="num"><?= number_format(round((float) $ln['debit_idr']), 0, ',', '.') ?></td>
                            <td class="num"><?= number_format(round((float) $ln['kredit_idr']), 0, ',', '.') ?></td>
                            <td class="num"><?= number_format(round((float) $ln['saldo_idr']), 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="tot"><td colspan="4">Saldo Akhir <?= htmlspecialchars($ac['kode_akun']) ?></td><td class="num"><?= number_format(round((float) $ac['total_debit']), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) $ac['total_kredit']), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) $ac['saldo_akhir']), 0, ',', '.') ?></td></tr>
                </tbody>
            </table>
        <?php endforeach; ?>

    <?php elseif (in_array($typeKey, ['penjualan_pelanggan', 'penjualan_barang', 'penjualan_sales'], true)): ?>
        <?php $t = $report['totals'] ?? []; ?>
        <div class="aol-meta">Mata Uang : Indonesian Rupiah</div>
        <?php if ($typeKey === 'penjualan_barang'): ?>
            <table class="grid-table">
                <thead><tr><th style="text-align:left;">Nama Barang</th><th class="num">Qty</th><th class="num">Penjualan (IDR)</th><th class="num">HPP (IDR)</th><th class="num">Laba Kotor</th><th class="num">Margin %</th></tr></thead>
                <tbody>
                    <?php foreach (($report['rows'] ?? []) as $it): ?>
                        <tr><td><?= htmlspecialchars($it['label']) ?></td><td class="num"><?= number_format((float) $it['qty'], 2, ',', '.') ?></td><td class="num"><?= number_format((float) $it['penjualan'], 2, ',', '.') ?></td><td class="num"><?= number_format((float) $it['hpp'], 2, ',', '.') ?></td><td class="num"><?= number_format((float) $it['laba_kotor'], 2, ',', '.') ?></td><td class="num"><?= number_format((float) $it['margin_pct'], 2, ',', '.') ?>%</td></tr>
                    <?php endforeach; ?>
                    <tr class="tot"><td>TOTAL</td><td class="num"><?= number_format(round((float) ($t['qty'] ?? 0)), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) ($t['penjualan'] ?? 0)), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) ($t['hpp'] ?? 0)), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) ($t['laba_kotor'] ?? 0)), 0, ',', '.') ?></td><td class="num">-</td></tr>
                </tbody>
            </table>
        <?php else: ?>
            <table class="grid-table">
                <thead><tr><th style="text-align:left;"><?= $typeKey === 'penjualan_sales' ? 'Tenaga Penjual' : 'Pelanggan' ?></th><th class="num">Faktur</th><th class="num">DPP (IDR)</th><th class="num">PPN (IDR)</th><th class="num">Total (IDR)</th><th class="num">Terbayar</th><th class="num">Sisa Piutang</th></tr></thead>
                <tbody>
                    <?php foreach (($report['rows'] ?? []) as $it): ?>
                        <tr><td><?= htmlspecialchars($it['label']) ?></td><td class="num"><?= (int) $it['cnt_inv'] ?></td><td class="num"><?= number_format(round((float) $it['dpp_idr']), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) $it['ppn_idr']), 0, ',', '.') ?></td><td class="num"><strong><?= number_format(round((float) $it['total_idr']), 0, ',', '.') ?></strong></td><td class="num"><?= number_format(round((float) $it['bayar_idr']), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) $it['sisa_idr']), 0, ',', '.') ?></td></tr>
                    <?php endforeach; ?>
                    <tr class="tot"><td>TOTAL</td><td class="num"><?= (int) ($t['cnt_inv'] ?? 0) ?></td><td class="num"><?= number_format(round((float) ($t['dpp_idr'] ?? 0)), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) ($t['ppn_idr'] ?? 0)), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) ($t['total_idr'] ?? 0)), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) ($t['bayar_idr'] ?? 0)), 0, ',', '.') ?></td><td class="num"><?= number_format(round((float) ($t['sisa_idr'] ?? 0)), 0, ',', '.') ?></td></tr>
                </tbody>
            </table>
        <?php endif; ?>

    <?php elseif ($typeKey === 'generic_catalog'): ?>
        <?php
            $cols   = $report['columns'] ?? [];
            $rows   = $report['rows'] ?? [];
            $totals = $report['totals'] ?? [];
            $colCnt = max(count($cols), 1);
            $fmtCell = function ($val, $ctype) use ($fmtDateIndo) {
                if ($val === null || $val === '') return '';
                if ($ctype === 'num') return number_format(round((float) $val), 0, ',', '.');
                if ($ctype === 'qty') {
                    $f = (float) $val;
                    return abs($f - round($f)) < 0.0001 ? number_format(round($f), 0, ',', '.') : number_format(round($f), 0, ',', '.');
                }
                if ($ctype === 'pct') return number_format((float) $val, 2, ',', '.') . '%';
                if ($ctype === 'date') return htmlspecialchars($fmtDateIndo((string) $val));
                return htmlspecialchars((string) $val);
            };
        ?>
        <div class="aol-meta"><?= htmlspecialchars((string) ($report['meta'] ?? 'Mata Uang : Indonesian Rupiah')) ?></div>
        <table class="grid-table">
            <thead>
                <tr>
                    <?php foreach ($cols as $c):
                        $isNum = in_array($c['type'] ?? 'text', ['num', 'qty', 'pct'], true);
                    ?>
                        <th class="<?= $isNum ? 'num' : '' ?>" style="<?= $isNum ? '' : 'text-align:left;' ?>"><?= htmlspecialchars((string) ($c['label'] ?? $c['key'] ?? '')) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="<?= $colCnt ?>" style="text-align:center;color:#64748b;padding:16px;">Tidak ada data pada periode &amp; filter yang dipilih.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r):
                        $rt = $r['_row_type'] ?? 'data';
                        $trCls = $rt === 'section' ? 'sec' : (($rt === 'subtotal' || $rt === 'total') ? 'tot' : '');
                    ?>
                        <tr class="<?= $trCls ?>">
                            <?php if ($rt === 'section'): ?>
                                <?php
                                    $secLabel = '';
                                    foreach ($cols as $c) {
                                        $k = $c['key'] ?? '';
                                        if (!empty($r[$k])) { $secLabel = (string) $r[$k]; break; }
                                    }
                                ?>
                                <td colspan="<?= $colCnt ?>"><?= htmlspecialchars($secLabel) ?></td>
                            <?php else: ?>
                                <?php foreach ($cols as $c):
                                    $k = $c['key'] ?? '';
                                    $ct = $c['type'] ?? 'text';
                                    $isNum = in_array($ct, ['num', 'qty', 'pct'], true);
                                    $val = $r[$k] ?? '';
                                ?>
                                    <td class="<?= $isNum ? 'num' : '' ?>"><?= $fmtCell($val, $ct) ?></td>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($totals) && is_array($totals)): ?>
                    <tr class="tot">
                        <?php foreach ($cols as $c):
                            $k = $c['key'] ?? '';
                            $ct = $c['type'] ?? 'text';
                            $isNum = in_array($ct, ['num', 'qty', 'pct'], true);
                            $val = $totals[$k] ?? '';
                        ?>
                            <td class="<?= $isNum ? 'num' : '' ?>"><?= $val !== '' ? $fmtCell($val, $ct) : '' ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endif; ?>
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
            $renderLrGrp = function ($catTitle, $parentTitle, $rows, $totLbl, $totVal) use ($onlyTotal, $showParent, $showChild, $showParentBal) {
                $h = '<tr class="fin-cat"><td colspan="2">' . htmlspecialchars($catTitle) . '</td></tr>';
                if (!$onlyTotal) {
                    if ($showParent && $parentTitle !== '') {
                        $h .= '<tr class="fin-grp"><td style="padding-left:12px;">' . htmlspecialchars($parentTitle) . '</td><td class="num">' . ($showParentBal ? number_format(round((float) $totVal), 0, ',', '.') : '') . '</td></tr>';
                    }
                    if ($showChild) {
                        foreach (($rows ?? []) as $it) {
                            $h .= '<tr><td style="padding-left:24px;">' . htmlspecialchars((string) ($it['nama_akun'] ?? '-')) . '</td><td class="num">' . number_format(round((float) $it['nilai']), 0, ',', '.') . '</td></tr>';
                        }
                    }
                }
                $h .= '<tr class="fin-sub-full"><td>' . htmlspecialchars($totLbl) . '</td><td class="num">' . number_format(round((float) $totVal), 0, ',', '.') . '</td></tr>';
                return $h;
            };
        ?>
        <div class="aol-meta">Cabang : <?= htmlspecialchars((string) ($report['cabang_label'] ?? '[Semua Cabang]')) ?> &nbsp;|&nbsp; Mata Uang : Indonesian Rupiah</div>
        <table class="fin-table">
            <thead><tr><th>Deskripsi</th><th class="num" style="width:200px;"><?= htmlspecialchars($fmtDateIndo($tgl_dari ?? '')) ?> - <?= htmlspecialchars($fmtDateIndo($tgl_sampai ?? '')) ?></th></tr></thead>
            <tbody>
                <?= $renderLrGrp('PENDAPATAN', 'Pendapatan Operasional', $report['sections']['pendapatan'] ?? [], 'Jumlah Pendapatan', $report['total_pendapatan'] ?? 0) ?>
                <?= $renderLrGrp('BEBAN POKOK PENJUALAN', 'Beban Pokok Penjualan', $report['sections']['hpp'] ?? [], 'Jumlah Beban Pokok Penjualan', $report['total_hpp'] ?? 0) ?>
                <tr class="fin-grand"><td>LABA KOTOR</td><td class="num"><?= number_format(round((float) ($report['laba_kotor'] ?? 0)), 0, ',', '.') ?></td></tr>
                <?= $renderLrGrp('BEBAN OPERASIONAL', 'Beban Operasional', $report['sections']['beban_operasional'] ?? [], 'Jumlah Beban Operasional', $report['total_beban_ops'] ?? 0) ?>
                <tr class="fin-grand"><td>PENDAPATAN OPERASIONAL</td><td class="num"><?= number_format(round((float) ($report['laba_operasional'] ?? 0)), 0, ',', '.') ?></td></tr>
                <tr class="fin-cat"><td colspan="2">PENDAPATAN DAN BEBAN NON OPERASIONAL</td></tr>
                <?= $renderLrGrp('Pendapatan Non Operasional', 'Pendapatan Diluar Usaha', $report['sections']['pendapatan_lain'] ?? [], 'Jumlah Pendapatan Non Operasional', $report['total_pend_lain'] ?? 0) ?>
                <?= $renderLrGrp('Beban Non Operasional', 'Beban Diluar Usaha', $report['sections']['beban_lain'] ?? [], 'Jumlah Beban Non Operasional', $report['total_beban_lain'] ?? 0) ?>
                <tr class="fin-sub-full"><td>Jumlah Pendapatan dan Beban Non Operasional</td><td class="num"><?= number_format(round($nonOpsNet), 0, ',', '.') ?></td></tr>
                <tr class="fin-grand"><td>LABA BERSIH (Sebelum Pajak)</td><td class="num"><?= number_format(round((float) ($report['laba_bersih'] ?? 0)), 0, ',', '.') ?></td></tr>
                <tr class="fin-grand"><td>LABA BERSIH (Setelah Pajak)</td><td class="num"><?= number_format(round((float) ($report['laba_bersih'] ?? 0)), 0, ',', '.') ?></td></tr>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="aol-footer">
        <span>Tercetak pada <?= htmlspecialchars($printedAt) ?></span>
        <span>Visi Accounting System Report</span>
    </div>
</body>
</html>
