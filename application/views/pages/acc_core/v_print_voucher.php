<?php
defined('BASEPATH') or exit('No direct script access allowed');
$this->load->helper('terbilang');
$v = $voucher ?? [];
$totalIdr = (float) ($v['total_idr'] ?? 0);
$terbilangText = ucwords(trim((string) terbilang(1, (int) round($totalIdr)))) . ' Rupiah';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars((string) (($v['title'] ?? 'Voucher') . ' - ' . ($v['no_dokumen'] ?? ''))) ?></title>
    <style>
        @page { size: A4 portrait; margin: 12mm 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #1e293b; font-size: 12px; margin: 0; padding: 16px; background: #f8fafc; }
        .sheet { max-width: 210mm; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; padding: 20px 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
        .no-print { margin-bottom: 14px; text-align: right; max-width: 210mm; margin-left: auto; margin-right: auto; }
        .btn-print { background: #b91c1c; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .hdr { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .co-name { font-size: 16px; font-weight: bold; color: #0f172a; letter-spacing: 0.3px; }
        .co-sub { font-size: 11px; color: #475569; margin-top: 2px; }
        .doc-title { text-align: right; }
        .doc-title h2 { margin: 0; font-size: 16px; color: #b91c1c; text-transform: uppercase; }
        .doc-title .doc-no { font-family: monospace; font-size: 13px; font-weight: bold; margin-top: 4px; }
        .meta-grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-grid td { padding: 4px 6px; vertical-align: top; }
        .meta-lbl { width: 140px; color: #64748b; font-weight: bold; }
        .tbl-lines { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .tbl-lines th, .tbl-lines td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .tbl-lines th { background: #f1f5f9; text-align: left; font-size: 11px; text-transform: uppercase; color: #334155; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .terbilang-box { background: #f8fafc; border: 1px dashed #94a3b8; padding: 8px 12px; margin-bottom: 18px; font-style: italic; }
        .sign-grid { display: flex; justify-content: space-between; margin-top: 28px; text-align: center; }
        .sign-box { width: 23%; }
        .sign-line { border-top: 1px solid #334155; margin-top: 52px; padding-top: 4px; font-size: 11px; color: #475569; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: none; box-shadow: none; padding: 0; max-width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">Cetak Voucher A4 / PDF</button>
    </div>
    <div class="sheet">
        <div class="hdr">
            <div>
                <div class="co-name">PT. VISI YOSINDO MEDIKA</div>
                <div class="co-sub">Sistem Akuntansi & Keuangan Terintegrasi &bull; Voucher Resmi</div>
            </div>
            <div class="doc-title">
                <h2><?= htmlspecialchars((string) ($v['title'] ?? 'VOUCHER TRANSAKSI')) ?></h2>
                <div class="doc-no"><?= htmlspecialchars((string) ($v['no_dokumen'] ?? '-')) ?></div>
            </div>
        </div>

        <table class="meta-grid">
            <tr>
                <td class="meta-lbl">Tanggal</td>
                <td>: <?= htmlspecialchars((string) ($v['tgl_transaksi'] ?? '-')) ?></td>
                <td class="meta-lbl">No. Jurnal GL</td>
                <td>: <?= htmlspecialchars((string) ($v['no_jurnal'] ?? '-')) ?> (<?= htmlspecialchars((string) ($v['status'] ?? 'POSTED')) ?>)</td>
            </tr>
            <tr>
                <td class="meta-lbl"><?= htmlspecialchars((string) ($v['pihak_label'] ?? 'Pihak Terkait')) ?></td>
                <td>: <strong><?= htmlspecialchars((string) ($v['pihak_nama'] ?? '-')) ?></strong></td>
                <td class="meta-lbl">Mata Uang / Kurs</td>
                <td>: <?= htmlspecialchars((string) ($v['currency_code'] ?? 'IDR')) ?> (Kurs <?= number_format((float) ($v['kurs'] ?? 1), 2, ',', '.') ?>)</td>
            </tr>
            <tr>
                <td class="meta-lbl">Akun Kas / Bank</td>
                <td>: <?= htmlspecialchars((string) ($v['akun_kas_bank'] ?? '-')) ?></td>
                <td class="meta-lbl">Referensi / Metode</td>
                <td>: <?= htmlspecialchars((string) ($v['metode_ref'] ?? '-')) ?></td>
            </tr>
            <?php if (!empty($v['catatan'])): ?>
            <tr>
                <td class="meta-lbl">Keterangan</td>
                <td colspan="3">: <?= htmlspecialchars((string) $v['catatan']) ?></td>
            </tr>
            <?php endif; ?>
        </table>

        <table class="tbl-lines">
            <thead>
                <tr>
                    <th style="width:36px;">No</th>
                    <th><?= htmlspecialchars((string) ($v['col_ref_title'] ?? 'Akun / No. Faktur')) ?></th>
                    <th>Uraian / Keterangan</th>
                    <th class="num" style="width:140px;">Nominal (<?= htmlspecialchars((string) ($v['currency_code'] ?? 'IDR')) ?>)</th>
                    <th class="num" style="width:150px;">Ekuivalen (IDR)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($v['lines'])): $no = 1; foreach ($v['lines'] as $ln): ?>
                <tr>
                    <td style="text-align:center;"><?= $no++ ?></td>
                    <td style="font-family:monospace;"><?= htmlspecialchars((string) ($ln['ref'] ?? '-')) ?></td>
                    <td><?= htmlspecialchars((string) ($ln['keterangan'] ?? '-')) ?></td>
                    <td class="num"><?= number_format(round((float) ($ln['nominal_orig'] ?? 0)), 0, ',', '.') ?></td>
                    <td class="num">Rp <?= number_format(round((float) ($ln['nominal_idr'] ?? 0)), 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; else: ?>
                <tr>
                    <td colspan="5" style="text-align:center;color:#64748b;">Tidak ada rincian baris.</td>
                </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr style="background:#f8fafc;font-weight:bold;">
                    <td colspan="3" style="text-align:right;">TOTAL</td>
                    <td class="num"><?= htmlspecialchars((string) ($v['currency_code'] ?? 'IDR')) ?> <?= number_format(round((float) ($v['total_orig'] ?? 0)), 0, ',', '.') ?></td>
                    <td class="num">Rp <?= number_format(round($totalIdr), 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>

        <div class="terbilang-box">
            <strong>Terbilang:</strong> # <?= htmlspecialchars((string) $terbilangText) ?> #
        </div>

        <div class="sign-grid">
            <div class="sign-box">
                <div>Dibuat Oleh,</div>
                <div class="sign-line">Admin / Accounting</div>
            </div>
            <div class="sign-box">
                <div>Diperiksa Oleh,</div>
                <div class="sign-line">Finance / Tax</div>
            </div>
            <div class="sign-box">
                <div>Disetujui Oleh,</div>
                <div class="sign-line">Direktur / Manager</div>
            </div>
            <div class="sign-box">
                <div>Diterima / Diserahkan,</div>
                <div class="sign-line"><?= htmlspecialchars((string) ($v['pihak_nama'] ?? 'Pihak Terkait')) ?></div>
            </div>
        </div>
    </div>
</body>
</html>
