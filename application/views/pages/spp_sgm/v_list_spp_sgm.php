<?php
$statusMap = [
    ''                                      => 'Semua Status',
    Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING  => 'Menunggu Accounting',
    Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR    => 'Menunggu Direktur',
    Md_spp_sgm::STATUS_DISETUJUI            => 'Disetujui',
    Md_spp_sgm::STATUS_DITOLAK              => 'Ditolak',
];
?>
<header class="page-header">
    <h2><i class="fas fa-file-invoice-dollar mr-2"></i><?= html_escape($page_title) ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span>Surat - Menyurat</span></li>
            <li><span><?= html_escape($page_title) ?></span></li>
        </ol>
    </div>
</header>

<style>
    .spp-sgm-kpi { border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; padding: 14px 16px; transition: all .15s; text-decoration: none !important; display: block; }
    .spp-sgm-kpi:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(15,23,42,.07); }
    .spp-sgm-kpi.active { border-color: #16a34a; box-shadow: 0 0 0 2px rgba(22,163,74,.18); }
    .spp-sgm-kpi .kpi-label { font-size: 12px; color: #64748b; font-weight: 600; }
    .spp-sgm-kpi .kpi-val { font-size: 24px; font-weight: 800; color: #0f172a; line-height: 1.2; margin-top: 2px; }
    .spp-sgm-badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; }
</style>

<div class="container-fluid px-0">
    <!-- Banner Header & Action -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
        <div>
            <span class="badge badge-success px-2 py-1" style="background:#16a34a;">PT. SUMPAH GAJAH MADA (SGM)</span>
            <span class="text-muted ml-2" style="font-size:13px;">Alur: Karyawan SGM &rarr; Accounting (Meilina Safitri) &rarr; Direktur (Bob Ariyos)</span>
        </div>
        <?php if (!empty($can_create)): ?>
            <a href="<?= base_url('spp_sgm/create') ?>" class="btn btn-success btn-sm font-weight-bold shadow-sm" style="background:#16a34a; border-color:#16a34a;">
                <i class="fas fa-plus mr-1"></i> Ajukan SPP SGM Baru
            </a>
        <?php endif; ?>
    </div>

    <!-- KPI Status Cards -->
    <div class="row mb-3">
        <?php
        $kpiCards = [
            ['key' => '', 'title' => 'Total Pengajuan', 'count' => $counts['all'] ?? 0, 'color' => '#0f172a'],
            ['key' => Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING, 'title' => 'Menunggu Accounting', 'count' => $counts[Md_spp_sgm::STATUS_MENUNGGU_ACCOUNTING] ?? 0, 'color' => '#d97706'],
            ['key' => Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR, 'title' => 'Menunggu Direktur', 'count' => $counts[Md_spp_sgm::STATUS_MENUNGGU_DIREKTUR] ?? 0, 'color' => '#0284c7'],
            ['key' => Md_spp_sgm::STATUS_DISETUJUI, 'title' => 'Disetujui', 'count' => $counts[Md_spp_sgm::STATUS_DISETUJUI] ?? 0, 'color' => '#15803d'],
            ['key' => Md_spp_sgm::STATUS_DITOLAK, 'title' => 'Ditolak / Revisi', 'count' => $counts[Md_spp_sgm::STATUS_DITOLAK] ?? 0, 'color' => '#b91c1c'],
        ];
        foreach ($kpiCards as $card):
            $isActive = ((string) $filter_status === (string) $card['key']);
            $qs = http_build_query(array_filter([
                'status' => $card['key'],
                'tahun'  => $filter_tahun ?: '',
                'q'      => $filter_q,
                'mine'   => $filter_mine ? 1 : '',
            ], function ($v) { return $v !== ''; }));
            $url = base_url('spp_sgm') . ($qs !== '' ? '?' . $qs : '');
        ?>
            <div class="col-6 col-md mb-2">
                <a href="<?= $url ?>" class="spp-sgm-kpi <?= $isActive ? 'active' : '' ?>">
                    <div class="kpi-label"><?= html_escape($card['title']) ?></div>
                    <div class="kpi-val" style="color: <?= $card['color'] ?>;"><?= (int) $card['count'] ?></div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Filter & Table Card -->
    <div class="card shadow-sm" style="border-radius:10px; border:1px solid #e2e8f0;">
        <div class="card-body">
            <form method="get" action="<?= base_url('spp_sgm') ?>" class="form-row align-items-end mb-3">
                <div class="col-md-4 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Cari No. SPP / Keterangan / Bank / Pengaju</label>
                    <input type="text" name="q" class="form-control form-control-sm" value="<?= html_escape($filter_q) ?>" placeholder="Ketik kata kunci...">
                </div>
                <div class="col-md-3 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Status</label>
                    <select name="status" class="form-control form-control-sm">
                        <?php foreach ($statusMap as $k => $lbl): ?>
                            <option value="<?= html_escape($k) ?>" <?= ((string) $filter_status === (string) $k) ? 'selected' : '' ?>><?= html_escape($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Tahun</label>
                    <select name="tahun" class="form-control form-control-sm">
                        <option value="">Semua Tahun</option>
                        <?php $curY = (int) date('Y'); for ($y = $curY; $y >= $curY - 3; $y--): ?>
                            <option value="<?= $y ?>" <?= ((int) $filter_tahun === $y) ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2 d-flex align-items-center" style="gap: 8px;">
                    <?php if (!empty($can_view_all) && !empty($can_create)): ?>
                        <div class="custom-control custom-checkbox mr-1">
                            <input type="checkbox" class="custom-control-input" id="chkMine" name="mine" value="1" <?= !empty($filter_mine) ? 'checked' : '' ?>>
                            <label class="custom-control-label small" for="chkMine">Saya saja</label>
                        </div>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i> Filter</button>
                    <a href="<?= base_url('spp_sgm') ?>" class="btn btn-light btn-sm border">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr class="text-center">
                            <th style="width:42px;">#</th>
                            <th style="width:170px;">No. SPP</th>
                            <th style="width:110px;">Tgl. Bayar</th>
                            <th>Keterangan &amp; Rekening Tujuan</th>
                            <th style="width:135px;">Nominal</th>
                            <th style="width:140px;">Pengaju</th>
                            <th style="width:185px;">Status</th>
                            <th style="width:150px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block text-secondary"></i>
                                    Belum ada pengajuan SPP Khusus SGM yang sesuai filter.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $idx => $r):
                                $meta = Md_spp_sgm::statusMeta($r->status);
                                $canAct = Md_spp_sgm::canApprove($r->status, $roles)['allowed'];
                                $canRev = Md_spp_sgm::canRevise($r->status, $r->created_by, $current_uid, !empty($roles['is_admin']));
                            ?>
                                <tr>
                                    <td class="text-center align-middle"><?= $idx + 1 ?></td>
                                    <td class="align-middle">
                                        <a href="<?= base_url('spp_sgm/detail/' . (int) $r->id) ?>" class="font-weight-bold text-primary">
                                            <?= html_escape($r->no_spp) ?>
                                        </a>
                                        <div class="small text-muted">Aju: <?= date('d/m/Y', strtotime($r->tanggal_pengajuan)) ?></div>
                                        <?php if ((int) $r->revisi_ke > 0): ?>
                                            <span class="badge badge-light border text-muted" style="font-size:10px;">Revisi ke-<?= (int) $r->revisi_ke ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center align-middle"><?= date('d/m/Y', strtotime($r->tanggal_pembayaran)) ?></td>
                                    <td class="align-middle">
                                        <div class="font-weight-bold text-dark" style="font-size:13px;">
                                            <?= html_escape(mb_strimwidth((string) $r->keterangan, 0, 110, '...')) ?>
                                        </div>
                                        <div class="small text-muted">
                                            <i class="fas fa-university mr-1"></i><?= html_escape($r->nama_bank) ?> &bull; <?= html_escape($r->no_rekening) ?> &bull; a.n. <?= html_escape($r->atas_nama) ?>
                                        </div>
                                        <?php if (!empty($r->lampiran_file) || !empty($r->lampiran_link)): ?>
                                            <span class="badge badge-light border text-primary mt-1" style="font-size:10.5px;"><i class="fas fa-paperclip mr-1"></i>Ada Lampiran</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right align-middle font-weight-bold text-dark">
                                        <?= html_escape(Md_spp_sgm::formatRupiah($r->total_nominal)) ?>
                                    </td>
                                    <td class="align-middle">
                                        <div class="font-weight-bold" style="font-size:12.5px;"><?= html_escape($r->pengaju_nama ?: '-') ?></div>
                                        <div class="small text-muted"><?= html_escape($r->pengaju_jabatan ?: 'Karyawan SGM') ?></div>
                                    </td>
                                    <td class="text-center align-middle">
                                        <span class="spp-sgm-badge" style="color:<?= $meta['color'] ?>; background:<?= $meta['bg'] ?>;">
                                            <?= html_escape($meta['label']) ?>
                                        </span>
                                        <?php if ($canAct): ?>
                                            <div class="mt-1"><span class="badge badge-primary" style="font-size:10px;">Perlu Tindakan Anda</span></div>
                                        <?php endif; ?>
                                        <?php if ($r->status === Md_spp_sgm::STATUS_DITOLAK && !empty($r->alasan_penolakan)): ?>
                                            <div class="small text-danger mt-1 text-left" style="font-size:11px; line-height:1.3;">
                                                <strong>Alasan:</strong> <?= html_escape(mb_strimwidth((string) $r->alasan_penolakan, 0, 80, '...')) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center align-middle">
                                        <a href="<?= base_url('spp_sgm/detail/' . (int) $r->id) ?>" class="btn btn-xs btn-info" title="Lihat Detail & Approval">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                        <?php if ($canRev): ?>
                                            <a href="<?= base_url('spp_sgm/edit/' . (int) $r->id) ?>" class="btn btn-xs btn-warning text-dark" title="<?= $r->status === Md_spp_sgm::STATUS_DITOLAK ? 'Revisi & Ajukan Ulang' : 'Edit' ?>">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= base_url('spp_sgm/print_pdf/' . (int) $r->id) ?>" target="_blank" class="btn btn-xs btn-secondary" title="Cetak PDF SPP SGM">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
