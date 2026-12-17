<?php
defined('BASEPATH') or exit('No direct script access allowed');
$esc = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$fmtDt = function ($dt) {
    if (empty($dt)) return '-';
    $ts = strtotime((string) $dt);
    return $ts ? date('d M Y H:i', $ts) : (string) $dt;
};
$statusLabel = ($room->room_type === 'division')
    ? 'Grup Divisi'
    : ('Project / Case — ' . (($room->status === 'finished') ? 'SELESAI' : 'ON-GOING'));
$ackLabels = ['paham' => 'Paham', 'setuju' => 'Setuju', 'diskusi' => 'Butuh Diskusi'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Notulen Diskusi — <?= $esc($room->title) ?></title>
<style>
* { box-sizing: border-box; }
body {
    font-family: 'Segoe UI', Arial, sans-serif;
    color: #0f172a;
    background: #f1f5f9;
    margin: 0;
    padding: 20px;
    font-size: 12.5px;
    line-height: 1.5;
}
.sheet {
    max-width: 820px;
    margin: 0 auto;
    background: #fff;
    padding: 28px 34px;
    border-radius: 10px;
    box-shadow: 0 8px 28px rgba(15, 23, 42, 0.08);
}
.toolbar {
    max-width: 820px;
    margin: 0 auto 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}
.btn {
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #0f172a;
    padding: 7px 14px;
    border-radius: 7px;
    font-weight: 600;
    font-size: 12.5px;
    cursor: pointer;
    text-decoration: none;
}
.btn-pri { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
.header {
    border-bottom: 2px solid #0f172a;
    padding-bottom: 12px;
    margin-bottom: 18px;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px;
}
.company { font-size: 11px; font-weight: 700; color: #1d4ed8; letter-spacing: 0.4px; text-transform: uppercase; }
h1 { margin: 3px 0 4px; font-size: 20px; }
.meta-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 6px 16px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 10px 14px;
    margin-bottom: 16px;
    font-size: 12px;
}
.stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    margin-bottom: 18px;
}
.stat-box {
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px 10px;
    text-align: center;
    background: #fff;
}
.stat-num { font-size: 18px; font-weight: 700; color: #1d4ed8; }
.stat-lbl { font-size: 10.5px; color: #64748b; }
h2 {
    font-size: 13.5px;
    margin: 18px 0 8px;
    padding-bottom: 4px;
    border-bottom: 1px solid #cbd5e1;
    color: #0f172a;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.summary-box {
    background: #eff6ff;
    border-left: 4px solid #2563eb;
    padding: 10px 14px;
    border-radius: 6px;
    white-space: pre-wrap;
}
table { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 12px; }
th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; vertical-align: top; }
th { background: #f1f5f9; font-weight: 700; }
.badge {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 700;
    background: #dcfce7;
    color: #166534;
}
.muted { color: #64748b; font-size: 11px; }
.members-list { display: flex; flex-wrap: wrap; gap: 5px; }
.mem-chip {
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    padding: 2px 9px;
    font-size: 11px;
}
@media print {
    body { background: #fff; padding: 0; }
    .toolbar { display: none; }
    .sheet { box-shadow: none; padding: 0; max-width: 100%; }
}
</style>
</head>
<body>
<div class="toolbar">
    <span class="muted">Notulen Internal Chat — Siap Cetak / Simpan sebagai PDF</span>
    <div>
        <button type="button" class="btn btn-pri" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" class="btn" onclick="window.close()">Tutup</button>
    </div>
</div>

<div class="sheet">
    <div class="header">
        <div>
            <div class="company">PT. Visi Yosindo Medikal — Internal Chat Office</div>
            <h1>Notulen: <?= $esc($room->title) ?></h1>
            <div class="muted"><?= $esc($statusLabel) ?><?= !empty($room->ref_label) ? (' • Ref: ' . $esc($room->ref_label)) : '' ?></div>
        </div>
        <div style="text-align:right;" class="muted">
            <div>Dicetak oleh: <strong><?= $esc($exported_by) ?></strong></div>
            <div>Tanggal: <?= $esc($exported_at) ?></div>
        </div>
    </div>

    <div class="meta-grid">
        <div><strong>Dibuat:</strong> <?= $esc($fmtDt($room->created_at)) ?></div>
        <div><strong>Aktivitas Terakhir:</strong> <?= $esc($fmtDt($stats['last_at'])) ?></div>
        <div><strong>Jumlah Peserta:</strong> <?= count($members) ?> orang</div>
        <div><strong>Status Room:</strong> <span class="badge"><?= $esc($statusLabel) ?></span></div>
    </div>

    <div class="stats-row">
        <div class="stat-box"><div class="stat-num"><?= (int) $stats['total_messages'] ?></div><div class="stat-lbl">Total Pesan</div></div>
        <div class="stat-box"><div class="stat-num"><?= (int) $stats['decisions'] ?></div><div class="stat-lbl">Keputusan Final</div></div>
        <div class="stat-box"><div class="stat-num"><?= (int) $stats['polls'] ?></div><div class="stat-lbl">Polling / Checklist</div></div>
        <div class="stat-box"><div class="stat-num"><?= (int) $stats['gdrive_files'] ?></div><div class="stat-lbl">Lampiran GDrive</div></div>
    </div>

    <?php if (!empty($room->summary_note)): ?>
        <h2>Kesimpulan / Ringkasan Penutup</h2>
        <div class="summary-box"><?= $esc($room->summary_note) ?></div>
    <?php endif; ?>

    <h2>1. Daftar Keputusan Final (<?= count($decisions) ?>)</h2>
    <?php if (empty($decisions)): ?>
        <div class="muted">Belum ada pesan yang ditandai sebagai Keputusan Final pada room ini.</div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th style="width:36px;">No</th>
                    <th>Isi Keputusan</th>
                    <th style="width:150px;">Pengirim</th>
                    <th style="width:155px;">Disahkan Oleh</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($decisions as $idx => $dec): ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td style="white-space:pre-wrap;"><?= $esc($dec->message ?: ($dec->gdrive_title ?: '[Kartu Data]')) ?></td>
                    <td><?= $esc($dec->sender_name) ?><br><span class="muted"><?= $esc($fmtDt($dec->created_at)) ?></span></td>
                    <td><?= $esc($dec->decision_by_name ?: '-') ?><br><span class="muted"><?= $esc($fmtDt($dec->decision_at)) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2>2. Hasil Polling &amp; Checklist (<?= count($polls) ?>)</h2>
    <?php if (empty($polls)): ?>
        <div class="muted">Tidak ada polling atau checklist pada room ini.</div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th style="width:36px;">No</th>
                    <th>Judul &amp; Detail</th>
                    <th style="width:150px;">Dibuat Oleh</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($polls as $idx => $pm): $p = $pm->poll; if (!$p) continue; ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td>
                        <strong>[<?= ($p['kind'] ?? '') === 'checklist' ? 'Checklist' : 'Polling' ?>] <?= $esc(($p['kind'] ?? '') === 'checklist' ? ($p['title'] ?? '') : ($p['question'] ?? '')) ?></strong>
                        <ul style="margin:5px 0 0 18px;padding:0;">
                            <?php if (($p['kind'] ?? '') === 'checklist'): ?>
                                <?php foreach ((array) ($p['items'] ?? []) as $it): ?>
                                    <li><?= !empty($it['done']) ? '☑' : '☐' ?> <?= $esc($it['text'] ?? '') ?><?= !empty($it['done_by']) ? (' <span class="muted">(' . $esc($it['done_by']) . ')</span>') : '' ?></li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php foreach ((array) ($p['options'] ?? []) as $opt): ?>
                                    <li><?= $esc($opt['text'] ?? '') ?> — <strong><?= (int) ($opt['votes'] ?? 0) ?> suara</strong><?= !empty($opt['voters']) ? (' <span class="muted">(' . $esc(implode(', ', $opt['voters'])) . ')</span>') : '' ?></li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </td>
                    <td><?= $esc($pm->sender_name) ?><br><span class="muted"><?= $esc($fmtDt($pm->created_at)) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if (!empty($acks)): ?>
        <h2>3. Konfirmasi Instruksi Wajib (<?= count($acks) ?>)</h2>
        <table>
            <thead>
                <tr>
                    <th style="width:36px;">No</th>
                    <th>Instruksi</th>
                    <th style="width:230px;">Status Konfirmasi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($acks as $idx => $am): $ak = $am->ack; ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td><?= $esc($am->message ?: '[Lampiran]') ?><br><span class="muted">Oleh <?= $esc($am->sender_name) ?> • <?= $esc($fmtDt($am->created_at)) ?></span></td>
                    <td>
                        <strong><?= (int) ($ak['confirmed_count'] ?? 0) ?> / <?= count($members) ?> anggota</strong><br>
                        <span class="muted">
                            Paham: <?= (int) ($ak['counts']['paham'] ?? 0) ?> •
                            Setuju: <?= (int) ($ak['counts']['setuju'] ?? 0) ?> •
                            Diskusi: <?= (int) ($ak['counts']['diskusi'] ?? 0) ?>
                        </span>
                        <?php if (!empty($ak['entries'])): ?>
                            <div class="muted" style="margin-top:4px;">
                                <?php foreach ($ak['entries'] as $en): ?>
                                    <div>• <?= $esc($en['nama']) ?> (<?= $esc($ackLabels[$en['status']] ?? $en['status']) ?>)</div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2><?= !empty($acks) ? '4' : '3' ?>. Lampiran Google Drive (<?= count($gdrive_files) ?>)</h2>
    <?php if (empty($gdrive_files)): ?>
        <div class="muted">Tidak ada lampiran Google Drive pada room ini.</div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th style="width:36px;">No</th>
                    <th>Nama / Link</th>
                    <th style="width:150px;">Pengirim</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($gdrive_files as $idx => $gf): ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td>
                        <strong><?= $esc($gf->gdrive_title ?: 'Lampiran Google Drive') ?></strong><br>
                        <a href="<?= $esc($gf->gdrive_url) ?>" target="_blank" rel="noopener noreferrer" style="word-break:break-all;font-size:11px;"><?= $esc($gf->gdrive_url) ?></a>
                    </td>
                    <td><?= $esc($gf->sender_name ?: '-') ?><br><span class="muted"><?= $esc($fmtDt($gf->created_at)) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2><?= !empty($acks) ? '5' : '4' ?>. Peserta Diskusi (<?= count($members) ?>)</h2>
    <div class="members-list">
        <?php foreach ($members as $mem): ?>
            <span class="mem-chip"><?= $esc($mem->nama) ?><?= !empty($mem->nama_divisi) ? (' (' . $esc($mem->nama_divisi) . ')') : '' ?></span>
        <?php endforeach; ?>
    </div>
</div>
</body>
</html>
