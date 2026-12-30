<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Voucher Jurnal <?= htmlspecialchars((string) ($journal->no_jurnal ?? '')) ?> | PT. Visi Yosindo Medika</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #0f172a; margin: 20px; }
        .no-print { margin-bottom: 14px; text-align: right; }
        .btn-print { background: #c62828; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .sheet { max-width: 820px; margin: 0 auto; border: 1px solid #cbd5e1; padding: 22px 26px; }
        .hdr { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #1e293b; padding-bottom: 10px; margin-bottom: 14px; }
        .company { font-size: 16px; font-weight: bold; color: #1e293b; }
        .doc-title { font-size: 18px; font-weight: bold; color: #c62828; text-align: right; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { padding: 3px 6px; vertical-align: top; }
        .tbl { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .tbl th, .tbl td { border: 1px solid #cbd5e1; padding: 7px 9px; }
        .tbl th { background: #f1f5f9; text-align: left; font-size: 11px; text-transform: uppercase; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .terbilang-box { background: #f8fafc; border: 1px dashed #94a3b8; padding: 8px 12px; margin-bottom: 22px; font-style: italic; }
        .sign-grid { display: flex; justify-content: space-between; text-align: center; margin-top: 28px; }
        .sign-col { width: 30%; }
        .sign-space { height: 64px; border-bottom: 1px solid #334155; margin-bottom: 6px; }
        @media print {
            .no-print { display: none !important; }
            .sheet { border: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
    <div class="sheet">
        <div class="hdr">
            <div>
                <div class="company"><?= htmlspecialchars((string) ($pengaturan->nama_perusahaan ?? 'PT. Visi Yosindo Medika')) ?></div>
                <div><?= nl2br(htmlspecialchars((string) ($pengaturan->alamat_pajak ?? 'Divisi Accounting & Finance'))) ?></div>
            </div>
            <div>
                <div class="doc-title">BUKTI JURNAL (JOURNAL VOUCHER)</div>
                <div style="text-align:right;">Status: <strong><?= htmlspecialchars((string) ($journal->status ?? 'POSTED')) ?></strong></div>
            </div>
        </div>

        <table class="meta">
            <tr>
                <td style="width:130px;"><strong>No. Jurnal</strong></td>
                <td>: <?= htmlspecialchars((string) ($journal->no_jurnal ?? '-')) ?></td>
                <td style="width:120px;"><strong>Tanggal</strong></td>
                <td>: <?= !empty($journal->tgl_jurnal) ? date('d/m/Y', strtotime($journal->tgl_jurnal)) : '-' ?></td>
            </tr>
            <tr>
                <td><strong>Sumber Modul</strong></td>
                <td>: <?= htmlspecialchars((string) ($journal->sumber_modul ?? '-')) ?><?= !empty($journal->sumber_no) ? ' (' . htmlspecialchars((string) $journal->sumber_no) . ')' : '' ?></td>
                <td><strong>Mata Uang / Kurs</strong></td>
                <td>: <?= htmlspecialchars((string) ($journal->currency_code ?? 'IDR')) ?> (Rp <?= number_format((float) $journal->kurs, 2, ',', '.') ?>)</td>
            </tr>
            <tr>
                <td><strong>Keterangan</strong></td>
                <td colspan="3">: <?= htmlspecialchars((string) (($journal->deskripsi ?? '') ?: '-')) ?></td>
            </tr>
        </table>

        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:35px;">No</th>
                    <th style="width:105px;">Kode Akun</th>
                    <th>Nama Akun Perkiraan</th>
                    <th>Keterangan Baris</th>
                    <th class="num" style="width:130px;">Debit (IDR)</th>
                    <th class="num" style="width:130px;">Kredit (IDR)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($journal->lines as $i => $l): ?>
                    <tr>
                        <td style="text-align:center;"><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars((string) ($l->kode_akun ?? '-')) ?></td>
                        <td><?= htmlspecialchars((string) ($l->nama_akun ?? '-')) ?></td>
                        <td><?= htmlspecialchars((string) (($l->keterangan ?? '') ?: '-')) ?></td>
                        <td class="num"><?= (float) $l->debit_idr > 0 ? number_format(round((float) $l->debit_idr), 0, ',', '.') : '-' ?></td>
                        <td class="num"><?= (float) $l->kredit_idr > 0 ? number_format(round((float) $l->kredit_idr), 0, ',', '.') : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background:#f1f5f9;font-weight:bold;">
                    <td colspan="4" class="num">TOTAL (IDR)</td>
                    <td class="num">Rp <?= number_format(round((float) $journal->total_debit_idr), 0, ',', '.') ?></td>
                    <td class="num">Rp <?= number_format(round((float) $journal->total_kredit_idr), 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>

        <div class="terbilang-box">
            <strong>Terbilang:</strong>
            <?= function_exists('terbilang') ? htmlspecialchars((string) terbilang(1, (int) round((float) $journal->total_debit_idr))) : 'Rp ' . number_format((float) $journal->total_debit_idr, 0, ',', '.') ?>
        </div>

        <div class="sign-grid">
            <div class="sign-col">
                <div>Dibuat Oleh,</div>
                <div class="sign-space"></div>
                <div><strong><?= htmlspecialchars((string) (($journal->created_by_name ?? '') ?: 'Staff Accounting')) ?></strong></div>
            </div>
            <div class="sign-col">
                <div>Diperiksa Oleh,</div>
                <div class="sign-space"></div>
                <div><strong>Kepala Accounting</strong></div>
            </div>
            <div class="sign-col">
                <div>Disetujui Oleh,</div>
                <div class="sign-space"></div>
                <div><strong>Direktur / GM</strong></div>
            </div>
        </div>
    </div>
</body>
</html>
