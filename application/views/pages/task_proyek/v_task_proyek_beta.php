<style>
    .beta-hero-banner {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #0284c7 100%);
        color: #f8fafc;
        border-radius: 14px;
        padding: 20px 24px;
        margin-bottom: 18px;
        box-shadow: 0 10px 25px -8px rgba(15, 23, 42, 0.25);
        position: relative;
        overflow: hidden;
    }
    .beta-pill-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 999px;
        background: rgba(251, 191, 36, 0.18);
        border: 1px solid rgba(251, 191, 36, 0.5);
        color: #fde68a;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .beta-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        height: 100%;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .beta-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.08);
    }
    .beta-kpi-card.border-teal { border-left: 4px solid #0d9488; }
    .beta-kpi-card.border-blue { border-left: 4px solid #2563eb; }
    .beta-kpi-card.border-indigo { border-left: 4px solid #4f46e5; }
    .beta-kpi-card.border-amber { border-left: 4px solid #f59e0b; }
    .beta-kpi-value {
        font-size: 26px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
    }
    .beta-kpi-label {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 4px;
    }
    .beta-nav-tabs {
        border-bottom: 2px solid #e2e8f0;
        gap: 6px;
    }
    .beta-nav-tabs .nav-link {
        border: none;
        border-bottom: 3px solid transparent;
        color: #475569;
        font-weight: 600;
        padding: 10px 16px;
        border-radius: 8px 8px 0 0;
        transition: all 0.15s ease;
    }
    .beta-nav-tabs .nav-link:hover {
        color: #0f172a;
        background: #f1f5f9;
    }
    .beta-nav-tabs .nav-link.active {
        color: #1d4ed8;
        background: #eff6ff;
        border-bottom-color: #2563eb;
    }
    .beta-filter-btn {
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        padding: 5px 14px;
    }
    .beta-filter-btn.active {
        background: #1d4ed8 !important;
        color: #ffffff !important;
        border-color: #1d4ed8 !important;
    }
    .beta-jobdesk-badge {
        display: inline-block;
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        border-radius: 6px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
    }
    .beta-cat-card {
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        cursor: pointer;
        transition: all 0.15s ease;
        background: #ffffff;
    }
    .beta-cat-card:hover {
        border-color: #93c5fd;
        background: #f8fafc;
    }
    .beta-cat-card.selected-rutin {
        border-color: #0d9488;
        background: #f0fdfa;
        box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15);
    }
    .beta-cat-card.selected-project {
        border-color: #2563eb;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }
    .beta-star-picker .beta-star-btn {
        font-size: 26px;
        color: #cbd5e1;
        cursor: pointer;
        transition: transform 0.1s ease, color 0.1s ease;
        padding: 0 4px;
    }
    .beta-star-picker .beta-star-btn.active,
    .beta-star-picker .beta-star-btn:hover {
        color: #f59e0b;
        transform: scale(1.12);
    }
    .beta-timeline-item {
        border-left: 3px solid #cbd5e1;
        padding-left: 14px;
        margin-bottom: 14px;
        position: relative;
    }
    .beta-timeline-item::before {
        content: "";
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #2563eb;
        position: absolute;
        left: -6.5px;
        top: 5px;
    }
    .beta-timeline-item.tipe-rutin::before { background: #0d9488; }
    .beta-timeline-item.tipe-nilai::before { background: #f59e0b; }
    .beta-rekap-group {
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 16px;
        background: #ffffff;
    }
    .beta-rekap-group-hdr {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .beta-chip-tag {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        font-size: 11.5px;
        color: #334155;
        cursor: pointer;
        margin: 2px 4px 2px 0;
    }
    .beta-chip-tag:hover {
        background: #e0f2fe;
        border-color: #38bdf8;
        color: #0369a1;
    }

    @media print {
        .sidebar-left, header.header, .beta-no-print, .beta-nav-tabs, .beta-hero-banner, .beta-kpi-row {
            display: none !important;
        }
        .content-body {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        .tab-pane {
            display: none !important;
        }
        #tab-rekap-beta {
            display: block !important;
            opacity: 1 !important;
        }
        .beta-print-header {
            display: block !important;
        }
        .card, .beta-rekap-group {
            box-shadow: none !important;
            border: 1px solid #94a3b8 !important;
        }
    }
</style>

<div class="container-fluid px-0">

    <!-- HERO BANNER -->
    <div class="beta-hero-banner">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 14px;">
            <div>
                <div class="beta-pill-badge mb-2">
                    <?php if (!empty($is_go_live)): ?>
                        <i class="fas fa-sync-alt"></i> Auto-Sync Aktif ke Laporan Mingguan Ver. 2
                    <?php else: ?>
                        <i class="fas fa-flask"></i> Mode Uji Coba (Beta) — Auto-Sync Laporan Mingguan Mulai 1 Januari 2027
                    <?php endif; ?>
                </div>
                <h3 class="mb-1 font-weight-bold text-white">
                    <i class="fas fa-tasks mr-2"></i>Penugasan &amp; Aktivitas Rutin<?= empty($is_go_live) ? ' (Beta)' : '' ?>
                </h3>
                <p class="mb-0 text-light" style="opacity: 0.9; font-size: 13px;">
                    <?php if (!empty($is_go_live)): ?>
                        Setiap update aktivitas Rutin &amp; Project di sini <strong>otomatis masuk ke Laporan Mingguan Ver. 2</strong> Anda (dan Pemberi Tugas untuk penugasan delegasi) — karyawan tidak perlu mengisi Laporan Mingguan secara manual.
                    <?php else: ?>
                        Aktivitas s/d <strong>31 Desember 2026</strong> tetap di sandbox agar tidak mengganggu audit 2026. Mulai <strong>1 Januari 2027</strong>, setiap update Rutin &amp; Project <strong>otomatis masuk ke Laporan Mingguan Ver. 2</strong> dan pengisian manual Laporan Mingguan ditutup.
                    <?php endif; ?>
                </p>
            </div>
            <div class="d-flex flex-wrap" style="gap: 8px;">
                <button type="button" class="btn btn-warning font-weight-bold shadow-sm" id="btnOpenBuatBeta">
                    <i class="fas fa-plus-circle mr-1"></i> Buat Penugasan / Tugas Rutin
                </button>
                <button type="button" class="btn btn-outline-light font-weight-bold" id="btnJumpRekapBeta">
                    <i class="fas fa-file-alt mr-1"></i> Rekap Otomatis
                </button>
            </div>
        </div>
    </div>

    <!-- 4 KPI SUMMARY CARDS -->
    <div class="row beta-kpi-row mb-3">
        <div class="col-md-3 col-sm-6 mb-2">
            <div class="beta-kpi-card border-teal">
                <div class="beta-kpi-label"><i class="fas fa-sync-alt text-teal mr-1"></i> Tugas Rutin Aktif Saya</div>
                <div class="beta-kpi-value"><?= (int)$kpi['rutin_aktif_saya'] ?></div>
                <div class="text-muted small mt-1">Berjalan berkelanjutan tanpa batas deadline</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-2">
            <div class="beta-kpi-card border-blue">
                <div class="beta-kpi-label"><i class="fas fa-calendar-check text-primary mr-1"></i> Update Rutin Minggu Ini</div>
                <div class="beta-kpi-value"><?= (int)$kpi['update_rutin_minggu_saya'] ?></div>
                <div class="text-muted small mt-1">Periode <?= date('d/m', strtotime($weekStart)) ?> – <?= date('d/m/Y', strtotime($weekEnd)) ?></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-2">
            <div class="beta-kpi-card border-indigo">
                <div class="beta-kpi-label"><i class="fas fa-project-diagram text-indigo mr-1"></i> Project Saya (Aktif / Selesai)</div>
                <div class="beta-kpi-value"><?= (int)$kpi['project_aktif_saya'] ?> <span class="text-muted" style="font-size:16px;">/ <?= (int)$kpi['project_selesai_saya'] ?></span></div>
                <div class="text-muted small mt-1">Tugas berbasis target deadline</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-2">
            <div class="beta-kpi-card border-amber">
                <div class="beta-kpi-label"><i class="fas fa-star text-warning mr-1"></i> Skor Arahan Pemberi (Saya)</div>
                <div class="beta-kpi-value">
                    <?= $kpi['cnt_kejelasan_pemberi_saya'] > 0 ? number_format($kpi['avg_kejelasan_pemberi_saya'], 1) . ' ★' : '-' ?>
                </div>
                <div class="text-muted small mt-1">Dari <?= (int)$kpi['cnt_kejelasan_pemberi_saya'] ?> penilaian silang penerima tugas</div>
            </div>
        </div>
    </div>

    <!-- MAIN CARD WITH 4 TABS -->
    <div class="card shadow-sm border-0" style="border-radius: 12px;">
        <div class="card-header bg-white pt-3 pb-0 px-3 border-0">
            <ul class="nav nav-tabs beta-nav-tabs" id="betaMainTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="link-tab-rutin" data-toggle="tab" href="#tab-rutin-beta" role="tab">
                        <i class="fas fa-redo-alt mr-1 text-info"></i> Tugas Rutin
                        <span class="badge badge-info ml-1"><?= count($rutin_list) ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="link-tab-project" data-toggle="tab" href="#tab-project-beta" role="tab">
                        <i class="fas fa-flag-checkered mr-1 text-primary"></i> Tugas Project
                        <span class="badge badge-primary ml-1"><?= count($project_list) ?></span>
                        <?php if (!empty($pending_hr_count)): ?>
                            <span class="badge badge-warning text-dark ml-1" title="Project mandiri menunggu verifikasi HR"><?= (int)$pending_hr_count ?> Verif HR</span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="link-tab-rekap" data-toggle="tab" href="#tab-rekap-beta" role="tab">
                        <i class="fas fa-layer-group mr-1 text-success"></i> Rekap Export Laporan Mingguan<?= empty($is_go_live) ? ' (Simulasi)' : '' ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="link-tab-kpi" data-toggle="tab" href="#tab-kpi-silang" role="tab">
                        <i class="fas fa-balance-scale mr-1 text-warning"></i> Preview KPI Silang (Head & Staf)
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body p-3">
            <div class="tab-content">

                <!-- TAB 1: TUGAS RUTIN -->
                <div class="tab-pane fade show active" id="tab-rutin-beta" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 10px;">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-sm btn-outline-secondary beta-filter-btn active" data-rutin-filter="mine">Rutin Saya</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary beta-filter-btn" data-rutin-filter="given">Yang Saya Berikan</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary beta-filter-btn" data-rutin-filter="all">Semua Rutin Tim</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary beta-filter-btn" data-rutin-filter="archived">Arsip</button>
                        </div>
                        <div class="input-group input-group-sm" style="max-width: 280px;">
                            <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span></div>
                            <input type="text" class="form-control" id="searchRutinInput" placeholder="Cari tugas rutin / jobdesc / nama...">
                        </div>
                    </div>

                    <?php if (empty($rutin_list)): ?>
                        <div class="text-center py-5 text-muted border rounded bg-light">
                            <i class="fas fa-redo-alt fa-2x mb-2 text-info"></i>
                            <h6 class="font-weight-bold text-dark">Belum Ada Tugas Rutin (Beta)</h6>
                            <p class="small mb-3">Buat Tugas Rutin dari Jobdesc agar aktivitas harian/mingguan langsung ter-export ke Laporan Mingguan.</p>
                            <button type="button" class="btn btn-sm btn-info btn-quick-create-rutin">
                                <i class="fas fa-plus mr-1"></i> Buat Tugas Rutin Pertama
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered mb-0" id="tableRutinBeta">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 125px;">Kode</th>
                                        <th>Tugas Rutin & Jobdesc</th>
                                        <th style="width: 195px;">Pelaksana & Pemberi</th>
                                        <th style="width: 165px;">Aktivitas & Bukti</th>
                                        <th style="width: 185px;">Penilaian Minggu Ini</th>
                                        <th style="width: 215px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rutin_list as $r):
                                        $isMine    = ((int)$r->id_penerima === (int)$myId);
                                        $isGiven   = ((int)$r->id_pemberi === (int)$myId && !$isMine);
                                        $isMandiri = !empty($r->is_mandiri);
                                        $isArchived = ((int)$r->status_task === 9);
                                        $hasWeekUpdate = ((int)$r->update_minggu_ini > 0);
                                        $canRatePemberiWeek = (!$isArchived && $isMine && !$isMandiri && $hasWeekUpdate);
                                        $canRatePelaksanaWeek = (!$isArchived && !$isMine && $hasWeekUpdate && ($isMandiri ? (!empty($r->is_penilai_laporan) || $isHrdAdmin) : ($isGiven || !empty($r->is_penilai_laporan) || $isHrdAdmin)));
                                        $searchText = strtolower($r->kode_task . ' ' . $r->judul . ' ' . $r->nama_jobdesk . ' ' . ($r->nama_jobdesk_pemberi ?? '') . ' ' . $r->nama_penerima . ' ' . $r->nama_pemberi);
                                    ?>
                                        <tr class="beta-rutin-row"
                                            data-mine="<?= $isMine ? '1' : '0' ?>"
                                            data-given="<?= $isGiven ? '1' : '0' ?>"
                                            data-archived="<?= $isArchived ? '1' : '0' ?>"
                                            data-search="<?= htmlspecialchars($searchText) ?>">
                                            <td>
                                                <span class="badge badge-info"><?= htmlspecialchars($r->kode_task) ?></span>
                                                <div class="mt-1">
                                                    <?php if ($isArchived): ?>
                                                        <span class="badge badge-secondary">Diarsipkan</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-success">Aktif Rutin</span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($r->verifikasi_hr_status === 'converted_rutin'): ?>
                                                    <div class="mt-1"><span class="badge badge-light border text-info" style="font-size:10px;">Dialihkan HR</span></div>
                                                <?php endif; ?>
                                                <div class="small text-muted mt-1">Export Lap. Mingguan</div>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold text-dark"><?= htmlspecialchars($r->judul) ?></div>
                                                <?php if (!empty($r->deskripsi)): ?>
                                                    <div class="small text-muted mb-1"><?= htmlspecialchars(mb_strimwidth($r->deskripsi, 0, 110, '...')) ?></div>
                                                <?php endif; ?>
                                                <div>
                                                    <span class="beta-jobdesk-badge">
                                                        <i class="fas fa-bullseye mr-1"></i>Jobdesc Penerima: <?= htmlspecialchars($r->nama_jobdesk ?: 'Operasional') ?>
                                                    </span>
                                                </div>
                                                <?php if (!$isMandiri && !empty($r->nama_jobdesk_pemberi)): ?>
                                                    <div class="mt-1">
                                                        <span class="badge badge-light border text-primary" style="font-size:10px; white-space:normal; text-align:left;">
                                                            <i class="fas fa-share-square mr-1"></i>Jobdesc Pemberi: <?= htmlspecialchars($r->nama_jobdesk_pemberi) ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small">
                                                <div><i class="fas fa-user text-primary mr-1"></i> <strong><?= htmlspecialchars($r->nama_penerima ?: '-') ?></strong></div>
                                                <div class="text-muted"><?= htmlspecialchars($r->divisi_penerima ?: '-') ?></div>
                                                <?php if ($isMandiri): ?>
                                                    <div class="mt-1 text-info">Mandiri · Penilai Lap: <strong><?= htmlspecialchars($r->penilai_laporan_nama ?: 'Atasan') ?></strong></div>
                                                <?php else: ?>
                                                    <div class="mt-1 text-muted">Pemberi: <strong><?= htmlspecialchars($r->nama_pemberi ?: '-') ?></strong></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small">
                                                <div><strong><?= (int)$r->update_minggu_ini ?></strong> update minggu ini</div>
                                                <div class="text-muted">Total: <?= (int)$r->total_update ?> log aktivitas</div>
                                                <div class="text-muted mt-1">
                                                    <?= !empty($r->last_update_at) ? 'Terakhir: ' . date('d/m/Y H:i', strtotime($r->last_update_at)) : 'Belum ada update' ?>
                                                </div>
                                            </td>
                                            <td class="small">
                                                <?php if (!$hasWeekUpdate): ?>
                                                    <span class="text-muted">Muncul setelah ada update minggu ini</span>
                                                <?php else: ?>
                                                    <div>
                                                        <strong>Pelaksana:</strong>
                                                        <?php if (!empty($r->rutin_rating_pelaksana_minggu)): ?>
                                                            <span class="badge badge-success"><?= (int)$r->rutin_rating_pelaksana_minggu ?>/5 ★</span>
                                                        <?php else: ?>
                                                            <span class="text-muted">Belum dinilai</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if ($isMandiri): ?>
                                                        <div class="text-muted mt-1" style="font-size:11px;">Penilai: Lap. Mingguan</div>
                                                    <?php else: ?>
                                                        <div class="mt-1">
                                                            <strong>Arahan:</strong>
                                                            <?php if (!empty($r->rutin_rating_pemberi_minggu)): ?>
                                                                <span class="badge badge-warning text-dark"><?= (int)$r->rutin_rating_pemberi_minggu ?>/5 ★</span>
                                                            <?php else: ?>
                                                                <span class="text-muted">Belum dinilai</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column" style="gap: 5px;">
                                                    <?php if (!$isArchived && ($isMine || $isHrdAdmin)): ?>
                                                        <button type="button" class="btn btn-xs btn-success btn-open-rutin-update"
                                                            data-id="<?= (int)$r->id_task ?>"
                                                            data-judul="<?= htmlspecialchars($r->judul) ?>"
                                                            data-jobdesk="<?= htmlspecialchars($r->nama_jobdesk) ?>">
                                                            <i class="fas fa-plus-circle mr-1"></i> Update Aktivitas & Bukti
                                                        </button>
                                                    <?php endif; ?>
                                                    <button type="button" class="btn btn-xs btn-outline-primary btn-open-detail-beta" data-id="<?= (int)$r->id_task ?>">
                                                        <i class="fas fa-eye mr-1"></i> Detail<?= $canRatePelaksanaWeek ? ' & Nilai Pelaksana' : ' & Riwayat' ?>
                                                    </button>
                                                    <?php if ($canRatePemberiWeek): ?>
                                                        <button type="button" class="btn btn-xs btn-outline-warning text-dark btn-open-nilai-pemberi"
                                                            data-id="<?= (int)$r->id_task ?>"
                                                            data-judul="<?= htmlspecialchars($r->judul) ?>"
                                                            data-pemberi="<?= htmlspecialchars($r->nama_pemberi) ?>"
                                                            data-rating="<?= (int)$r->rutin_rating_pemberi_minggu ?>"
                                                            data-ulasan="<?= htmlspecialchars((string)$r->rutin_ulasan_pemberi_minggu) ?>">
                                                            <i class="fas fa-star mr-1"></i> <?= !empty($r->rutin_rating_pemberi_minggu) ? 'Ubah Nilai Arahan (Minggu Ini)' : 'Nilai Arahan Pemberi (Minggu Ini)' ?>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB 2: TUGAS PROJECT -->
                <div class="tab-pane fade" id="tab-project-beta" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 10px;">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-sm btn-outline-secondary beta-filter-btn active" data-proj-filter="mine">Project Saya</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary beta-filter-btn" data-proj-filter="given">Yang Saya Berikan</button>
                            <?php if ($isHrdAdmin || !empty($pending_hr_count)): ?>
                                <button type="button" class="btn btn-sm btn-outline-warning text-dark beta-filter-btn" data-proj-filter="pending_hr">
                                    Verifikasi HR <?php if (!empty($pending_hr_count)): ?><span class="badge badge-danger ml-1"><?= (int)$pending_hr_count ?></span><?php endif; ?>
                                </button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary beta-filter-btn" data-proj-filter="all">Semua Project</button>
                        </div>
                        <div class="input-group input-group-sm" style="max-width: 280px;">
                            <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span></div>
                            <input type="text" class="form-control" id="searchProjectInput" placeholder="Cari project / jobdesc / nama...">
                        </div>
                    </div>

                    <?php if (empty($project_list)): ?>
                        <div class="text-center py-5 text-muted border rounded bg-light">
                            <i class="fas fa-project-diagram fa-2x mb-2 text-primary"></i>
                            <h6 class="font-weight-bold text-dark">Belum Ada Tugas Project (Beta)</h6>
                            <p class="small mb-3">Tugas non-rutin berbasis deadline (Project mandiri akan diverifikasi HR terlebih dahulu).</p>
                            <button type="button" class="btn btn-sm btn-primary btn-quick-create-project">
                                <i class="fas fa-plus mr-1"></i> Buat Tugas Project
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered mb-0" id="tableProjectBeta">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 135px;">Kode & Jenis</th>
                                        <th>Project & Jobdesc (Penerima & Pemberi)</th>
                                        <th style="width: 200px;">Pihak Terlibat</th>
                                        <th style="width: 135px;">Deadline & Progres</th>
                                        <th style="width: 165px;">Status & Penilaian</th>
                                        <th style="width: 175px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $statusLabels = [
                                        0 => ['Baru', 'badge-secondary'],
                                        1 => ['Dikerjakan', 'badge-info'],
                                        2 => ['Menunggu Penilaian', 'badge-warning text-dark'],
                                        3 => ['Perlu Revisi', 'badge-danger'],
                                        4 => ['Selesai & Dinilai', 'badge-success'],
                                        5 => ['Menunggu Verifikasi HR', 'badge-warning text-dark']
                                    ];
                                    foreach ($project_list as $p):
                                        $stInt     = (int)$p->status_task;
                                        $isMine    = ((int)$p->id_penerima === (int)$myId);
                                        $isMandiri = !empty($p->is_mandiri);
                                        $isGiven   = ((int)$p->id_pemberi === (int)$myId && !$isMine) || ((int)$p->id_mengetahui === (int)$myId);
                                        $isPendingHr = ($stInt === 5);
                                        $isLate    = (!empty($p->tgl_deadline) && !in_array($stInt, [4, 5], true) && date('Y-m-d') > $p->tgl_deadline);
                                        $stInfo    = isset($statusLabels[$stInt]) ? $statusLabels[$stInt] : ['Aktif', 'badge-secondary'];
                                        $canRatePemberiProj = ($isMine && !$isMandiri && in_array($stInt, [2, 4], true));
                                        $searchText = strtolower($p->kode_task . ' ' . $p->judul . ' ' . $p->nama_proyek . ' ' . $p->nama_jobdesk . ' ' . ($p->nama_jobdesk_pemberi ?? '') . ' ' . $p->nama_penerima . ' ' . $p->nama_pemberi);
                                    ?>
                                        <tr class="beta-proj-row"
                                            data-mine="<?= $isMine ? '1' : '0' ?>"
                                            data-given="<?= $isGiven ? '1' : '0' ?>"
                                            data-pending-hr="<?= $isPendingHr ? '1' : '0' ?>"
                                            data-search="<?= htmlspecialchars($searchText) ?>">
                                            <td>
                                                <span class="badge badge-primary"><?= htmlspecialchars($p->kode_task) ?></span>
                                                <div class="small font-weight-bold text-dark mt-1"><?= htmlspecialchars($p->jenis_project ?: 'Proyek') ?></div>
                                                <span class="badge badge-light border mt-1">Prioritas: <?= htmlspecialchars($p->prioritas ?: 'Medium') ?></span>
                                                <?php if ($p->verifikasi_hr_status === 'approved_project'): ?>
                                                    <div class="mt-1"><span class="badge badge-success" style="font-size:10px;"><i class="fas fa-check mr-1"></i>Terverifikasi HR</span></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold text-dark"><?= htmlspecialchars($p->judul) ?></div>
                                                <?php if (!empty($p->nama_proyek)): ?>
                                                    <div class="small text-primary font-weight-bold">Proyek: <?= htmlspecialchars($p->nama_proyek) ?></div>
                                                <?php endif; ?>
                                                <div class="mt-1">
                                                    <span class="beta-jobdesk-badge">
                                                        <i class="fas fa-bullseye mr-1"></i>Jobdesc Penerima: <?= htmlspecialchars($p->nama_jobdesk ?: 'Operasional') ?>
                                                    </span>
                                                </div>
                                                <?php if (!$isMandiri && !empty($p->nama_jobdesk_pemberi)): ?>
                                                    <div class="mt-1">
                                                        <span class="badge badge-light border text-primary" style="font-size:10px; white-space:normal; text-align:left;">
                                                            <i class="fas fa-share-square mr-1"></i>Jobdesc Pemberi: <?= htmlspecialchars($p->nama_jobdesk_pemberi) ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small">
                                                <div><strong>Pelaksana:</strong> <?= htmlspecialchars($p->nama_penerima ?: '-') ?></div>
                                                <?php if ($isMandiri): ?>
                                                    <div class="text-info"><strong>Mandiri</strong> (Penilai Lap: <?= htmlspecialchars($p->penilai_laporan_nama ?: 'Atasan') ?>)</div>
                                                <?php else: ?>
                                                    <div class="text-muted"><strong>Pemberi:</strong> <?= htmlspecialchars($p->nama_pemberi ?: '-') ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($p->nama_mengetahui)): ?>
                                                    <div class="text-info"><strong>Mengetahui:</strong> <?= htmlspecialchars($p->nama_mengetahui) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small">
                                                <div class="<?= $isLate ? 'text-danger font-weight-bold' : '' ?>">
                                                    <i class="far fa-calendar-alt mr-1"></i>
                                                    <?= !empty($p->tgl_deadline) ? date('d-m-Y', strtotime($p->tgl_deadline)) : '-' ?>
                                                    <?= $isLate ? '<span class="badge badge-danger ml-1">Lewat</span>' : '' ?>
                                                </div>
                                                <div class="progress mt-2" style="height: 8px;">
                                                    <div class="progress-bar bg-primary" style="width: <?= (int)$p->progres ?>%;"></div>
                                                </div>
                                                <div class="text-muted mt-1"><?= (int)$p->progres ?>% selesai</div>
                                            </td>
                                            <td class="small">
                                                <span class="badge <?= $stInfo[1] ?>"><?= $stInfo[0] ?></span>
                                                <?php if (!empty($p->rating_pelaksana)): ?>
                                                    <div class="mt-1 font-weight-bold text-warning">Pelaksana: <?= (int)$p->rating_pelaksana ?>/5 ★</div>
                                                <?php endif; ?>
                                                <?php if (!empty($p->rating_pemberi)): ?>
                                                    <div class="mt-1 font-weight-bold text-info">Arahan: <?= (int)$p->rating_pemberi ?>/5 ★</div>
                                                <?php elseif (!$isMandiri && !in_array($stInt, [2, 4], true)): ?>
                                                    <div class="text-muted mt-1" style="font-size:11px;">Penilaian muncul saat project selesai</div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($isPendingHr && $isHrdAdmin): ?>
                                                    <button type="button" class="btn btn-xs btn-warning text-dark font-weight-bold btn-block mb-1 btn-open-detail-beta" data-id="<?= (int)$p->id_task ?>">
                                                        <i class="fas fa-user-check mr-1"></i> Verifikasi HR (Project / Rutin)
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-xs btn-primary btn-block btn-open-detail-beta" data-id="<?= (int)$p->id_task ?>">
                                                    <i class="fas fa-folder-open mr-1"></i> Detail / Update / Nilai
                                                </button>
                                                <?php if ($canRatePemberiProj): ?>
                                                    <button type="button" class="btn btn-xs btn-outline-warning text-dark btn-block mt-1 btn-open-nilai-pemberi"
                                                        data-id="<?= (int)$p->id_task ?>"
                                                        data-judul="<?= htmlspecialchars($p->judul) ?>"
                                                        data-pemberi="<?= htmlspecialchars($p->nama_pemberi) ?>"
                                                        data-rating="<?= (int)$p->rating_pemberi ?>"
                                                        data-ulasan="<?= htmlspecialchars((string)$p->ulasan_kejelasan) ?>">
                                                        <i class="fas fa-star mr-1"></i> <?= !empty($p->rating_pemberi) ? 'Ubah Nilai Arahan' : 'Nilai Arahan Pemberi' ?>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB 3: REKAP OTOMATIS (PREVIEW LAPORAN MINGGUAN & AUDIT) -->
                <div class="tab-pane fade" id="tab-rekap-beta" role="tabpanel">
                    <div class="beta-print-header d-none mb-3 pb-2 border-bottom">
                        <h4 class="font-weight-bold mb-0">Rekap Aktivitas Kerja Otomatis (Preview Laporan & Audit)</h4>
                        <div class="small text-muted" id="rekapPrintMeta"></div>
                    </div>

                    <div class="card bg-light border mb-3 beta-no-print">
                        <div class="card-body py-2 px-3">
                            <div class="row align-items-end">
                                <div class="col-md-3 mb-2">
                                    <label class="small font-weight-bold mb-1">Karyawan</label>
                                    <select id="rekapFilterKaryawan" class="form-control form-control-sm">
                                        <option value="all">-- Semua Karyawan --</option>
                                        <?php foreach ($list_karyawan as $lk): ?>
                                            <option value="<?= (int)$lk->pengguna_id ?>" <?= ((int)$lk->pengguna_id === (int)$myId) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($lk->nama) ?> (<?= htmlspecialchars($lk->nama_divisi ?: 'Umum') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2">
                                    <label class="small font-weight-bold mb-1">Tanggal Mulai</label>
                                    <input type="date" id="rekapTglMulai" class="form-control form-control-sm" value="<?= htmlspecialchars($weekStart) ?>">
                                </div>
                                <div class="col-md-2 mb-2">
                                    <label class="small font-weight-bold mb-1">Tanggal Selesai</label>
                                    <input type="date" id="rekapTglSelesai" class="form-control form-control-sm" value="<?= htmlspecialchars($weekEnd) ?>">
                                </div>
                                <div class="col-md-2 mb-2">
                                    <label class="small font-weight-bold mb-1">Kategori</label>
                                    <select id="rekapFilterKategori" class="form-control form-control-sm">
                                        <option value="all">Semua (Rutin & Project)</option>
                                        <option value="rutin">Hanya Rutin</option>
                                        <option value="project">Hanya Project</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2 d-flex flex-wrap" style="gap: 6px;">
                                    <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnLoadRekapBeta">
                                        <i class="fas fa-sync-alt mr-1"></i> Tampilkan Rekap
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-dark" id="btnPrintRekapBeta">
                                        <i class="fas fa-print mr-1"></i> Print Preview
                                    </button>
                                </div>
                            </div>
                            <div class="mt-1 d-flex align-items-center flex-wrap" style="gap: 6px;">
                                <span class="small text-muted mr-1">Preset cepat:</span>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-rekap-preset" data-preset="week">Minggu Ini</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-rekap-preset" data-preset="month">Bulan Ini</button>
                            </div>
                        </div>
                    </div>

                    <div id="rekapSummaryWrap" class="mb-3"></div>
                    <div id="rekapContentWrap">
                        <div class="text-center py-4 text-muted">Memuat data rekap otomatis...</div>
                    </div>
                </div>

                <!-- TAB 4: PREVIEW KPI SILANG -->
                <div class="tab-pane fade" id="tab-kpi-silang" role="tabpanel">
                    <div class="alert alert-warning border-warning mb-3" style="font-size: 13px;">
                        <i class="fas fa-lightbulb mr-1"></i>
                        <strong>Simulasi Draft untuk Review 1 Desember:</strong>
                        Skor ini memodelkan penilaian dua arah agar <strong>level Head/Atasan</strong> yang banyak melakukan koordinasi &amp; memberi tugas tetap mendapat poin KPI dari <strong>Penilaian Silang Kejelasan Arahan</strong> oleh penerima tugas. Rumus bobot final dapat disepakati bersama HRD &amp; Manajemen sebelum go-live Januari.
                    </div>

                    <?php if (empty($kpi_silang_rows)): ?>
                        <div class="text-center py-5 text-muted border rounded bg-light">
                            <i class="fas fa-balance-scale fa-2x mb-2 text-warning"></i>
                            <h6 class="font-weight-bold text-dark">Belum Ada Data Simulasi KPI Silang</h6>
                            <p class="small mb-0">Buat penugasan, isi update rutin / selesaikan project, lalu isi penilaian silang untuk melihat simulasinya di sini.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 55px;" class="text-center">#</th>
                                        <th>Karyawan / Jabatan</th>
                                        <th class="text-center">Update Rutin</th>
                                        <th class="text-center">Project Selesai &amp; ★ Pelaksana</th>
                                        <th class="text-center">Tugas Diberikan</th>
                                        <th class="text-center">★ Kejelasan Arahan (Silang)</th>
                                        <th class="text-center">Skor Simulasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($kpi_silang_rows as $idx => $kr): ?>
                                        <tr>
                                            <td class="text-center font-weight-bold"><?= $idx + 1 ?></td>
                                            <td>
                                                <div class="font-weight-bold text-dark"><?= htmlspecialchars($kr['nama']) ?></div>
                                                <div class="small text-muted"><?= htmlspecialchars($kr['jabatan']) ?> · <?= htmlspecialchars($kr['divisi']) ?></div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-info"><?= (int)$kr['rutin_updates'] ?> update</span>
                                                <div class="small text-muted"><?= (int)$kr['rutin_aktif'] ?> tugas rutin aktif</div>
                                            </td>
                                            <td class="text-center">
                                                <div><strong><?= (int)$kr['project_done'] ?></strong> selesai</div>
                                                <div class="small text-warning font-weight-bold">
                                                    <?= $kr['avg_rating_pelaksana'] > 0 ? number_format($kr['avg_rating_pelaksana'], 2) . ' / 5 ★' : '-' ?>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-light border"><?= (int)$kr['tugas_diberikan'] ?> tugas</span>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($kr['cnt_rating_pemberi'] > 0): ?>
                                                    <span class="badge badge-warning text-dark font-weight-bold" style="font-size: 12px;">
                                                        <?= number_format($kr['avg_rating_pemberi'], 2) ?> / 5 ★
                                                    </span>
                                                    <div class="small text-muted">(<?= (int)$kr['cnt_rating_pemberi'] ?> ulasan)</div>
                                                <?php else: ?>
                                                    <span class="text-muted small">Belum ada ulasan</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-primary" style="font-size: 13px;"><?= number_format($kr['skor_preview'], 1) ?></span>
                                                <div class="small text-muted mt-1">
                                                    Pelaksana: <?= number_format($kr['skor_pelaksana'], 1) ?> + Koordinasi: <?= number_format($kr['skor_koordinasi'], 1) ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="small text-muted mt-2">
                            * Rumus sementara Beta: <code>Skor Pelaksana = (Rata-rata ★ Project × 10) + min(20, Update Rutin × 2)</code>; <code>Skor Koordinasi = (Rata-rata ★ Kejelasan Arahan × 6)</code>.
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- MODAL 1: BUAT PENUGASAN / TUGAS RUTIN (BETA) -->
<div class="modal fade" id="modalBuatBeta" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-plus-circle mr-2"></i>Buat Penugasan / Tugas Rutin (Beta)</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formBuatBeta">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold d-block mb-2">1. Pilih Kategori Tugas <span class="text-danger">*</span></label>
                        <input type="hidden" name="kategori_tugas" id="inputKategoriTugas" value="rutin">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <div class="beta-cat-card selected-rutin" id="cardPilihRutin">
                                    <div class="font-weight-bold text-dark"><i class="fas fa-redo-alt text-info mr-1"></i> Tugas Rutin (Berkelanjutan)</div>
                                    <div class="small text-muted mt-1">Tanpa deadline & tanpa Mengetahui. Pelaksana bisa update aktivitas harian & upload bukti terus-menerus.</div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="beta-cat-card" id="cardPilihProject">
                                    <div class="font-weight-bold text-dark"><i class="fas fa-flag-checkered text-primary mr-1"></i> Tugas Project (Ada Deadline)</div>
                                    <div class="small text-muted mt-1">Memiliki batas waktu, jenis proyek (Mingguan/Bulanan/Urgent), prioritas, dan pihak Mengetahui.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 px-3 small mb-3" id="betaRuleBanner">
                        <i class="fas fa-info-circle mr-1"></i>
                        <span id="betaRuleBannerText">Aktivitas rutin dipilih dari <strong>Jobdesc</strong> dan otomatis ter-export ke Laporan Mingguan (jangan dimasukkan ke Project).</span>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Karyawan Pelaksana (Penerima) <span class="text-danger">*</span></label>
                            <select name="id_penerima[]" id="betaSelectPenerima" class="form-control" multiple="multiple" required style="width: 100%;">
                                <?php foreach ($list_karyawan as $lk): ?>
                                    <option value="<?= (int)$lk->pengguna_id ?>" <?= ((int)$lk->pengguna_id === (int)$myId) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($lk->nama) ?> — <?= htmlspecialchars($lk->jabatan ?: ($lk->nama_divisi ?: 'Karyawan')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Pilih 1 karyawan untuk memuat Jobdesk resminya secara otomatis.</small>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Jobdesc Penerima Tugas <span class="text-danger">*</span></label>
                            <select id="betaSelectJobdesk" class="form-control" style="width: 100%;">
                                <option value="">Memuat daftar jobdesk...</option>
                            </select>
                            <input type="hidden" name="id_sasaran_mutu" id="betaHiddenIdSm" value="SM_CUSTOM_TASK">
                            <input type="hidden" name="nama_jobdesk" id="betaHiddenNamaJobdesk" value="Tugas & Tanggung Jawab Operasional">
                            <small class="text-muted" id="betaJobdeskInfo">Masuk ke Laporan Mingguan penerima sesuai jobdesc ini.</small>
                            <div id="betaJobdeskSopPreview" class="mt-1" style="display: none;"></div>
                        </div>
                    </div>

                    <!-- POIN 7 HR: JOBDESC PEMBERI TUGAS (WAJIB SAAT DELEGASI KE ORANG LAIN) -->
                    <div class="form-group p-3 rounded border mb-3" id="betaWrapJobdeskPemberi" style="display: none; background: #eff6ff; border-color: #bfdbfe !important;">
                        <label class="font-weight-bold text-primary mb-1">
                            <i class="fas fa-share-square mr-1"></i> Jobdesc Pemberi Tugas (Anda: <?= htmlspecialchars($me ? $me->nama : 'Saya') ?>) <span class="text-danger">*</span>
                        </label>
                        <select id="betaSelectJobdeskPemberi" class="form-control" style="width: 100%;">
                            <option value="">Memuat daftar jobdesk Anda...</option>
                        </select>
                        <input type="hidden" name="id_jobdesk_pemberi" id="betaHiddenIdJobPemberi" value="">
                        <input type="hidden" name="nama_jobdesk_pemberi" id="betaHiddenNamaJobPemberi" value="">
                        <small class="text-muted d-block mt-1" id="betaJobdeskPemberiInfo">Wajib dipilih agar penugasan ini otomatis ter-export ke Laporan Mingguan Anda dan Penerima sekaligus.</small>
                        <div id="betaJobdeskPemberiSopPreview" class="mt-1" style="display: none;"></div>
                    </div>

                    <div class="row">
                        <div class="col-md-7 form-group">
                            <label class="font-weight-bold">Judul Tugas <span class="text-danger">*</span></label>
                            <input type="text" name="judul" id="betaInputJudul" class="form-control" required placeholder="Contoh: Rekap Harian Follow-up Customer / Pembuatan Modul Audit">
                        </div>
                        <div class="col-md-5 form-group">
                            <label class="font-weight-bold">Label Proyek / Kelompok Kerja</label>
                            <input type="text" name="nama_proyek" class="form-control" placeholder="Opsional (misal: Operasional Harian / Q1)">
                        </div>
                    </div>

                    <!-- KHUSUS PROJECT -->
                    <div class="beta-project-only" style="display: none;">
                        <div class="p-3 mb-3 rounded border bg-light">
                            <div class="small font-weight-bold text-primary mb-2"><i class="fas fa-sliders-h mr-1"></i> Pengaturan Khusus Tugas Project</div>
                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold">Jenis Project</label>
                                    <select name="jenis_project" class="form-control form-control-sm">
                                        <option value="Proyek Mingguan">Proyek Mingguan</option>
                                        <option value="Proyek Bulanan / Khusus">Proyek Bulanan / Khusus</option>
                                        <option value="Urgent / Insidental">Urgent / Insidental</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold">Prioritas</label>
                                    <select name="prioritas" class="form-control form-control-sm">
                                        <option value="Low">Low</option>
                                        <option value="Medium" selected>Medium</option>
                                        <option value="High">High</option>
                                        <option value="Urgent">Urgent</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold text-danger">Target Selesai (Deadline) *</label>
                                    <input type="date" name="tgl_deadline" id="betaInputDeadline" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+7 days')) ?>">
                                </div>
                                <div class="col-md-12 form-group mb-0">
                                    <label class="small font-weight-bold">Mengetahui (Pihak Terkait / Atasan)</label>
                                    <select name="id_mengetahui" id="betaSelectMengetahui" class="form-control form-control-sm" style="width: 100%;">
                                        <option value="">-- Opsional --</option>
                                        <?php foreach ($list_karyawan as $lk): ?>
                                            <option value="<?= (int)$lk->pengguna_id ?>"><?= htmlspecialchars($lk->nama) ?> (<?= htmlspecialchars($lk->jabatan ?: 'Karyawan') ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold">Tanggal Mulai</label>
                            <input type="date" name="tgl_mulai" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-8 form-group">
                            <label class="font-weight-bold">Link Referensi / Dokumen Awal</label>
                            <input type="text" name="lampiran_atasan" class="form-control" placeholder="https://drive.google.com/... (opsional)">
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Arahan / Deskripsi Tugas</label>
                        <textarea name="deskripsi" rows="3" class="form-control" placeholder="Tuliskan ekspektasi hasil dan detail arahan agar jelas bagi penerima tugas..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold" id="btnSubmitBuatBeta">
                        <i class="fas fa-save mr-1"></i> Simpan Penugasan (Beta)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 2: UPDATE AKTIVITAS RUTIN & UPLOAD BUKTI -->
<div class="modal fade" id="modalUpdateRutin" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-check-circle mr-2"></i>Update Aktivitas Rutin & Bukti</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formUpdateRutin" enctype="multipart/form-data">
                <input type="hidden" name="id_task" id="rutinUpdateTaskId">
                <div class="modal-body">
                    <div class="p-2 rounded bg-light border mb-3 small">
                        <div class="font-weight-bold text-dark" id="rutinUpdateJudul">-</div>
                        <div class="text-success" id="rutinUpdateJobdesk">-</div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold small">Tanggal Aktivitas <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_aktivitas" id="rutinUpdateTgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Apa yang dikerjakan hari ini? <span class="text-danger">*</span></label>
                        <input type="text" name="judul_update" id="rutinUpdateRingkasan" class="form-control" required placeholder="Contoh: Verifikasi 15 dokumen berkas / Follow-up 8 klien">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Catatan Detail</label>
                        <textarea name="catatan" id="rutinUpdateCatatan" rows="3" class="form-control" placeholder="Rincian hasil kerja atau kendala (otomatis masuk ke Rekap Laporan)..."></textarea>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Upload File Bukti (Gambar / PDF / Office / ZIP, maks 10 MB)</label>
                        <input type="file" name="bukti_file" id="rutinUpdateFile" class="form-control-file">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Atau Link Bukti (Google Drive / Spreadsheet / URL)</label>
                        <input type="text" name="bukti_link" id="rutinUpdateLink" class="form-control form-control-sm" placeholder="https://...">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-success btn-sm font-weight-bold" id="btnSubmitRutinUpdate">
                        <i class="fas fa-upload mr-1"></i> Simpan Update & Bukti
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 3: DETAIL TASK, UPDATE PROJECT, REVIEW, & TIMELINE -->
<div class="modal fade" id="modalDetailBeta" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-folder-open mr-2"></i>Detail Penugasan <span id="dtBetaKode" class="badge badge-info ml-2"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-start flex-wrap mb-3" style="gap: 10px;">
                    <div>
                        <span id="dtBetaKategoriBadge" class="badge badge-info mr-1"></span>
                        <span id="dtBetaStatusBadge" class="badge badge-secondary"></span>
                        <h5 class="font-weight-bold text-dark mt-2 mb-1" id="dtBetaJudul">-</h5>
                        <div class="small text-muted" id="dtBetaMeta">-</div>
                        <div class="mt-1"><span class="beta-jobdesk-badge" id="dtBetaJobdesk">-</span></div>
                        <div class="mt-1" id="dtBetaSopWrap" style="display: none;"></div>
                        <div class="mt-1" id="dtBetaJobdeskPemberiWrap" style="display: none;">
                            <span class="badge badge-light border text-primary" id="dtBetaJobdeskPemberi" style="font-size: 11px; white-space: normal; text-align: left;">-</span>
                            <div class="mt-1" id="dtBetaSopPemberiWrap" style="display: none;"></div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap" style="gap: 6px;" id="dtBetaHeaderActions"></div>
                </div>

                <!-- PANEL VERIFIKASI HR UNTUK PROJECT MANDIRI (POIN 9 HR) -->
                <div id="dtHrVerifyBox" class="card border-warning mb-3" style="display: none;">
                    <div class="card-header bg-warning text-dark py-2 small font-weight-bold">
                        <i class="fas fa-user-check mr-1"></i> Verifikasi HR — Tentukan Kategori Project Mandiri (Project vs Tugas Rutin)
                    </div>
                    <div class="card-body p-3" style="background: #fffbeb;">
                        <form id="formHrVerifyBeta">
                            <input type="hidden" name="id_task" id="hrVerifTaskId">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Keputusan HR <span class="text-danger">*</span></label>
                                <select name="keputusan" class="form-control form-control-sm">
                                    <option value="project">Setujui sebagai Tugas Project (Aktif dengan Deadline)</option>
                                    <option value="rutin">Alihkan ke Tugas Rutin (Bukan Project — tanpa deadline)</option>
                                </select>
                            </div>
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Catatan Verifikasi HR (Opsional)</label>
                                <textarea name="catatan_hr" rows="2" class="form-control form-control-sm" placeholder="Alasan penetapan sebagai Project atau pengalihan ke Tugas Rutin..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-warning font-weight-bold text-dark">
                                <i class="fas fa-check-circle mr-1"></i> Simpan Verifikasi HR
                            </button>
                        </form>
                    </div>
                </div>

                <div class="p-3 rounded bg-light border mb-3 small">
                    <div class="font-weight-bold text-dark mb-1">Deskripsi / Arahan Tugas:</div>
                    <div id="dtBetaDeskripsi" style="white-space: pre-line;">-</div>
                    <div id="dtBetaLampiranWrap" class="mt-2" style="display: none;">
                        <a href="#" id="dtBetaLampiranLink" target="_blank" class="btn btn-xs btn-outline-primary">
                            <i class="fas fa-paperclip mr-1"></i> Buka Referensi Awal
                        </a>
                    </div>
                </div>

                <!-- PANEL PENILAIAN MINGGUAN TUGAS RUTIN (PEMBERI / PENILAI LAPORAN -> PELAKSANA) -->
                <div id="dtRutinReviewBox" class="card border-success mb-3" style="display: none;">
                    <div class="card-header bg-success text-white py-2 small font-weight-bold">
                        <i class="fas fa-star mr-1"></i> Penilaian Pelaksanaan Tugas Rutin (Minggu <span id="dtRutinWeekLabel"></span>)
                    </div>
                    <div class="card-body p-3">
                        <form id="formRutinReviewBeta">
                            <input type="hidden" name="id_task" id="rutinRevTaskId">
                            <div class="row">
                                <div class="col-md-5 form-group mb-2">
                                    <label class="small font-weight-bold">Rating Pelaksana (1–5 ★)</label>
                                    <select name="rating_pelaksana" id="rutinRevRating" class="form-control form-control-sm">
                                        <option value="5">5 ★ — Sangat Baik</option>
                                        <option value="4">4 ★ — Baik</option>
                                        <option value="3">3 ★ — Cukup</option>
                                        <option value="2">2 ★ — Kurang</option>
                                        <option value="1">1 ★ — Perlu Perbaikan</option>
                                    </select>
                                </div>
                                <div class="col-md-7 form-group mb-2">
                                    <label class="small font-weight-bold">Ulasan Pelaksanaan Minggu Ini</label>
                                    <input type="text" name="ulasan_pelaksana" id="rutinRevUlasan" class="form-control form-control-sm" placeholder="Catatan kualitas/ketepatan aktivitas rutin minggu ini...">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-success font-weight-bold">
                                <i class="fas fa-check mr-1"></i> Simpan Penilaian Rutin Minggu Ini
                            </button>
                        </form>
                    </div>
                </div>

                <!-- PANEL PENILAIAN SILANG (JIKA SUDAH ADA ATAU BISA MENILAI) -->
                <div id="dtBetaCrossBox" class="p-3 rounded border mb-3" style="display: none; background: #fffbeb; border-color: #fde68a !important;">
                    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                        <div>
                            <div class="font-weight-bold text-dark small"><i class="fas fa-star text-warning mr-1"></i> Penilaian Silang Kejelasan Arahan Pemberi Tugas</div>
                            <div class="small text-muted" id="dtBetaCrossText">-</div>
                        </div>
                        <button type="button" class="btn btn-xs btn-warning font-weight-bold text-dark" id="dtBtnOpenCrossFromDetail" style="display: none;">
                            <i class="fas fa-edit mr-1"></i> Beri / Ubah Nilai Arahan
                        </button>
                    </div>
                </div>

                <!-- PANEL UPDATE & SUBMIT SELESAI PROJECT -->
                <div id="dtProjectUpdateBox" class="card border-primary mb-3" style="display: none;">
                    <div class="card-header bg-primary text-white py-2 small font-weight-bold">
                        <i class="fas fa-tasks mr-1"></i> Update Progres / Laporkan Project Selesai
                    </div>
                    <div class="card-body p-3">
                        <form id="formProjectProgresBeta" enctype="multipart/form-data">
                            <input type="hidden" name="id_task" id="projUpdTaskId">
                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold">Tanggal Aktivitas</label>
                                    <input type="date" name="tgl_aktivitas" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold">Progres (%)</label>
                                    <input type="number" name="progres" id="projUpdProgres" class="form-control form-control-sm" min="0" max="100" value="50">
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold">Jenis Aksi</label>
                                    <select name="aksi_submit" id="projUpdAksi" class="form-control form-control-sm">
                                        <option value="progres">Update Progres Saja</option>
                                        <option value="selesai">Submit Selesai (100%)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Catatan Progres / Ringkasan Hasil <span class="text-danger">*</span></label>
                                <textarea name="catatan" id="projUpdCatatan" rows="2" class="form-control form-control-sm" placeholder="Jelaskan progres atau hasil pengerjaan project..."></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group mb-2">
                                    <label class="small font-weight-bold">Upload Bukti (Opsional)</label>
                                    <input type="file" name="bukti_file" class="form-control-file small">
                                </div>
                                <div class="col-md-6 form-group mb-2">
                                    <label class="small font-weight-bold">Link Bukti (Opsional)</label>
                                    <input type="text" name="bukti_link" class="form-control form-control-sm" placeholder="https://...">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary font-weight-bold">
                                <i class="fas fa-paper-plane mr-1"></i> Simpan Progres Project
                            </button>
                        </form>
                    </div>
                </div>

                <!-- PANEL REVIEW ATASAN PROJECT -->
                <div id="dtProjectReviewBox" class="card border-warning mb-3" style="display: none;">
                    <div class="card-header bg-warning text-dark py-2 small font-weight-bold">
                        <i class="fas fa-award mr-1"></i> Penilaian Atasan / Pemberi Tugas (Project)
                    </div>
                    <div class="card-body p-3">
                        <form id="formProjectReviewBeta">
                            <input type="hidden" name="id_task" id="projRevTaskId">
                            <div class="row">
                                <div class="col-md-6 form-group mb-2">
                                    <label class="small font-weight-bold">Keputusan</label>
                                    <select name="keputusan" id="projRevKeputusan" class="form-control form-control-sm">
                                        <option value="terima">Terima &amp; Beri Rating Bintang</option>
                                        <option value="revisi">Minta Revisi</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group mb-2" id="projRevStarWrap">
                                    <label class="small font-weight-bold">Rating Pelaksana (1–5 ★)</label>
                                    <select name="rating_pelaksana" class="form-control form-control-sm">
                                        <option value="5">5 ★ — Sangat Baik</option>
                                        <option value="4">4 ★ — Baik</option>
                                        <option value="3">3 ★ — Cukup</option>
                                        <option value="2">2 ★ — Kurang</option>
                                        <option value="1">1 ★ — Perlu Perbaikan</option>
                                    </select>
                                </div>
                            </div>
                            <div id="projRevDeadlineWrap" class="p-2 mb-2 rounded" style="display:none; background:#fef2f2; border:1px dashed #ef4444;">
                                <div class="form-row">
                                    <div class="col-md-6 form-group mb-1">
                                        <label class="small font-weight-bold text-danger">Tanggal Deadline Revisi <span class="text-danger">*</span></label>
                                        <input type="date" name="tgl_deadline_revisi" id="projRevDeadlineTgl" class="form-control form-control-sm" min="<?= date('Y-m-d') ?>">
                                    </div>
                                    <div class="col-md-6 form-group mb-1">
                                        <label class="small font-weight-bold text-danger">Batas Waktu (Jam WIB) <span class="text-danger">*</span></label>
                                        <input type="time" name="jam_deadline_revisi" id="projRevDeadlineJam" class="form-control form-control-sm" value="17:00">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Ulasan / Catatan Revisi</label>
                                <textarea name="ulasan_atasan" rows="2" class="form-control form-control-sm" placeholder="Tulis ulasan hasil kerja atau bagian yang perlu direvisi..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-warning font-weight-bold text-dark">
                                <i class="fas fa-check mr-1"></i> Simpan Keputusan Review
                            </button>
                        </form>
                    </div>
                </div>

                <!-- RIWAYAT LOG & BUKTI -->
                <h6 class="font-weight-bold text-dark border-bottom pb-2 mb-3">
                    <i class="fas fa-history mr-1 text-primary"></i> Riwayat Aktivitas & Bukti Kerja
                </h6>
                <div id="dtBetaTimelineWrap" style="max-height: 320px; overflow-y: auto; padding-left: 6px;"></div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 4: PENILAIAN SILANG KEJELASAN ARAHAN PEMBERI TUGAS -->
<div class="modal fade" id="modalNilaiPemberi" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-star mr-2"></i>Nilai Kejelasan Arahan Pemberi Tugas</h5>
                <button type="button" class="close text-dark" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formNilaiPemberi">
                <input type="hidden" name="id_task" id="npTaskId">
                <input type="hidden" name="rating_pemberi" id="npRatingInput" value="5">
                <div class="modal-body">
                    <div class="p-2 rounded bg-light border mb-3 small">
                        <div><strong>Tugas:</strong> <span id="npJudul">-</span></div>
                        <div><strong>Pemberi Tugas:</strong> <span id="npPemberi" class="text-primary font-weight-bold">-</span></div>
                    </div>

                    <div class="text-center mb-3">
                        <div class="small font-weight-bold text-muted mb-1">Seberapa jelas informasi &amp; arahan yang diberikan?</div>
                        <div class="beta-star-picker" id="npStarPicker">
                            <i class="fas fa-star beta-star-btn active" data-val="1"></i>
                            <i class="fas fa-star beta-star-btn active" data-val="2"></i>
                            <i class="fas fa-star beta-star-btn active" data-val="3"></i>
                            <i class="fas fa-star beta-star-btn active" data-val="4"></i>
                            <i class="fas fa-star beta-star-btn active" data-val="5"></i>
                        </div>
                        <div class="small font-weight-bold text-warning mt-1" id="npStarLabel">5 / 5 — Sangat Jelas &amp; Terstruktur</div>
                    </div>

                    <div class="mb-2">
                        <div class="small text-muted mb-1">Pilih catatan cepat (opsional):</div>
                        <span class="beta-chip-tag" data-chip="Arahan jelas dan mudah dipahami.">Arahan jelas</span>
                        <span class="beta-chip-tag" data-chip="Target dan ekspektasi output terukur.">Target terukur</span>
                        <span class="beta-chip-tag" data-chip="Referensi dan koordinasi lengkap.">Referensi lengkap</span>
                        <span class="beta-chip-tag" data-chip="Perlu detail tambahan di awal penugasan.">Perlu detail tambahan</span>
                    </div>

                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Ulasan Kejelasan Arahan</label>
                        <textarea name="ulasan_kejelasan" id="npUlasan" rows="3" class="form-control" placeholder="Masukan singkat mengenai kejelasan arahan dari pemberi tugas..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-sm font-weight-bold text-dark">
                        <i class="fas fa-check mr-1"></i> Simpan Penilaian Silang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';
    var csrfName = '<?= $this->security->get_csrf_token_name() ?>';
    function getCsrfHash() {
        return $('input[name="token"]').val() || '<?= $this->security->get_csrf_hash() ?>';
    }
    function escHtml(str) {
        return $('<div>').text(str == null ? '' : String(str)).html();
    }

    var myUserId = <?= (int)$myId ?>;
    var pemberiJobdesksLoaded = false;

    // Init Select2 with dropdownParent inside modal & rekap
    if ($.fn.select2) {
        $('#betaSelectPenerima').select2({
            dropdownParent: $('#modalBuatBeta'),
            placeholder: 'Pilih Karyawan Pelaksana'
        });
        $('#betaSelectJobdesk').select2({
            dropdownParent: $('#modalBuatBeta')
        });
        $('#betaSelectJobdeskPemberi').select2({
            dropdownParent: $('#modalBuatBeta')
        });
        $('#betaSelectMengetahui').select2({
            dropdownParent: $('#modalBuatBeta')
        });
        $('#rekapFilterKaryawan').select2();
    }

    var betaPenerimaSopMap = {};
    var betaPemberiSopMap = {};

    function renderBetaSopHtml(sopLinks, titleLabel) {
        if (!Array.isArray(sopLinks) || sopLinks.length === 0) return '';
        var lbl = titleLabel || 'Link SOP Terkait';
        var html = '<div class="d-flex flex-wrap align-items-center px-2 py-1 rounded" style="gap: 5px; background:#e0f2fe; border:1px solid #7dd3fc;">' +
            '<span class="font-weight-bold" style="color:#0369a1; font-size:11.5px;"><i class="fas fa-book-open mr-1"></i>' + escHtml(lbl) + ':</span>';
        sopLinks.forEach(function(sl, idx) {
            if (!sl || !sl.url) return;
            var text = (sl.judul && String(sl.judul).trim() !== '') ? sl.judul : ('SOP ' + (idx + 1));
            html += '<a href="' + escHtml(sl.url) + '" target="_blank" rel="noopener noreferrer" ' +
                'class="badge badge-info" style="font-size:11px; padding:4px 8px; white-space:normal; text-align:left;" ' +
                'title="' + escHtml(sl.url) + '">' +
                '<i class="fas fa-external-link-alt mr-1"></i>' + escHtml(text) + '</a>';
        });
        html += '</div>';
        return html;
    }

    function updateBetaSopPreview($box, sopLinks, titleLabel) {
        if (Array.isArray(sopLinks) && sopLinks.length > 0) {
            $box.html(renderBetaSopHtml(sopLinks, titleLabel)).show();
        } else {
            $box.hide().empty();
        }
    }

    function loadPemberiJobdesks() {
        if (pemberiJobdesksLoaded) return;
        var $sel = $('#betaSelectJobdeskPemberi');
        $sel.html('<option value="">Memuat daftar jobdesk Anda...</option>');
        $.getJSON(baseUrl + 'task_proyek_beta/get_karyawan_jobdesks', { id_pengguna: myUserId }, function(res) {
            pemberiJobdesksLoaded = true;
            betaPemberiSopMap = {};
            if (res && res.status === 'success' && res.jobdesks && res.jobdesks.length) {
                var html = '';
                res.jobdesks.forEach(function(j) {
                    var sops = Array.isArray(j.sop_links) ? j.sop_links : [];
                    betaPemberiSopMap[String(j.id)] = sops;
                    var sopSuffix = sops.length > 0 ? (' [SOP: ' + sops.length + ']') : '';
                    html += '<option value="' + escHtml(j.id) + '" data-job="' + escHtml(j.jobdesk) + '">' + escHtml(j.no + '. ' + j.jobdesk + sopSuffix) + '</option>';
                });
                $sel.html(html).trigger('change');
                var first = res.jobdesks[0];
                $('#betaHiddenIdJobPemberi').val(first.id);
                $('#betaHiddenNamaJobPemberi').val(first.jobdesk);
                $('#betaJobdeskPemberiInfo').text('Ditemukan ' + res.total + ' jobdesk aktif Anda — otomatis dipakai untuk export Laporan Mingguan Anda.');
            } else {
                $sel.html('<option value="SM_CUSTOM_TASK">Tugas &amp; Tanggung Jawab Operasional</option>').trigger('change');
                $('#betaHiddenIdJobPemberi').val('SM_CUSTOM_TASK');
                $('#betaHiddenNamaJobPemberi').val('Tugas & Tanggung Jawab Operasional');
            }
        });
    }

    function refreshModalRuleHints() {
        var kat = $('#inputKategoriTugas').val();
        var vals = ($('#betaSelectPenerima').val() || []).map(function(v) { return parseInt(v, 10); });
        var hasOther = vals.some(function(v) { return v !== myUserId; });
        var hasSelf  = vals.some(function(v) { return v === myUserId; });

        if (hasOther) {
            $('#betaWrapJobdeskPemberi').slideDown(120);
            loadPemberiJobdesks();
        } else {
            $('#betaWrapJobdeskPemberi').slideUp(120);
        }

        var $banner = $('#betaRuleBanner');
        var $txt = $('#betaRuleBannerText');
        if (kat === 'project' && hasSelf && !hasOther) {
            $banner.attr('class', 'alert alert-warning py-2 px-3 small mb-3');
            $txt.html('<strong>Project Mandiri:</strong> Pengajuan ini akan masuk <strong>Verifikasi HR</strong> terlebih dahulu (apakah Project atau Tugas Rutin), dan penilaiannya mengikuti <strong>Penilai Laporan Mingguan</strong> Anda.');
        } else if (hasOther) {
            $banner.attr('class', 'alert alert-primary py-2 px-3 small mb-3');
            $txt.html('<strong>Penugasan ke Orang Lain:</strong> Pilih <strong>2 Jobdesc</strong> (Penerima &amp; Pemberi) agar otomatis ter-export ke Laporan Mingguan kedua pihak, dengan mekanisme <strong>penilaian silang</strong>' + (kat === 'project' ? ' setelah Project selesai.' : ' mingguan setelah ada update rutin.'));
        } else {
            $banner.attr('class', 'alert alert-info py-2 px-3 small mb-3');
            $txt.html('<strong>Tugas Rutin Mandiri:</strong> Dipilih dari <strong>Jobdesc</strong> dan otomatis ter-export ke Laporan Mingguan (penilaian mengikuti Penilai Laporan Mingguan).');
        }
    }

    // Toggle Rutin vs Project in Modal Buat
    function setKategoriMode(kat) {
        $('#inputKategoriTugas').val(kat);
        if (kat === 'rutin') {
            $('#cardPilihRutin').addClass('selected-rutin');
            $('#cardPilihProject').removeClass('selected-project');
            $('.beta-project-only').slideUp(150);
            $('#betaInputDeadline').prop('required', false);
        } else {
            $('#cardPilihProject').addClass('selected-project');
            $('#cardPilihRutin').removeClass('selected-rutin');
            $('.beta-project-only').slideDown(150);
            $('#betaInputDeadline').prop('required', true);
        }
        refreshModalRuleHints();
    }

    $('#cardPilihRutin').on('click', function() { setKategoriMode('rutin'); });
    $('#cardPilihProject').on('click', function() { setKategoriMode('project'); });

    function openCreateModal(defaultKat) {
        setKategoriMode(defaultKat || 'rutin');
        $('#modalBuatBeta').modal('show');
        loadJobdesksForSelected();
        refreshModalRuleHints();
    }

    $('#btnOpenBuatBeta').on('click', function() { openCreateModal('rutin'); });
    $('.btn-quick-create-rutin').on('click', function() { openCreateModal('rutin'); });
    $('.btn-quick-create-project').on('click', function() { openCreateModal('project'); });

    $('#btnJumpRekapBeta').on('click', function() {
        $('#link-tab-rekap').tab('show');
        loadRekapBeta();
    });

    // Load Jobdesks when selected employee changes
    function loadJobdesksForSelected() {
        var vals = $('#betaSelectPenerima').val() || [];
        var $sel = $('#betaSelectJobdesk');
        if (vals.length !== 1) {
            betaPenerimaSopMap = {};
            $sel.html('<option value="SM_CUSTOM_TASK">Tugas &amp; Tanggung Jawab Operasional (Multi Karyawan)</option>').trigger('change');
            $('#betaHiddenIdSm').val('SM_CUSTOM_TASK');
            $('#betaHiddenNamaJobdesk').val('Tugas & Tanggung Jawab Operasional');
            $('#betaJobdeskInfo').text(vals.length > 1 ? 'Mode multi-karyawan menggunakan jobdesk operasional umum.' : 'Pilih 1 karyawan untuk melihat daftar jobdesk.');
            $('#betaJobdeskSopPreview').hide().empty();
            return;
        }
        var empId = vals[0];
        $sel.html('<option value="">Memuat jobdesk...</option>');
        $('#betaJobdeskSopPreview').hide().empty();
        $.getJSON(baseUrl + 'task_proyek_beta/get_karyawan_jobdesks', { id_pengguna: empId }, function(res) {
            betaPenerimaSopMap = {};
            if (res && res.status === 'success' && res.jobdesks && res.jobdesks.length) {
                var html = '';
                res.jobdesks.forEach(function(j) {
                    var sops = Array.isArray(j.sop_links) ? j.sop_links : [];
                    betaPenerimaSopMap[String(j.id)] = sops;
                    var sopSuffix = sops.length > 0 ? (' [SOP: ' + sops.length + ']') : '';
                    html += '<option value="' + escHtml(j.id) + '" data-job="' + escHtml(j.jobdesk) + '">' + escHtml(j.no + '. ' + j.jobdesk + sopSuffix) + '</option>';
                });
                $sel.html(html).trigger('change');
                var first = res.jobdesks[0];
                $('#betaHiddenIdSm').val(first.id);
                $('#betaHiddenNamaJobdesk').val(first.jobdesk);
                $('#betaJobdeskInfo').text('Ditemukan ' + res.total + ' jobdesk aktif untuk ' + res.karyawan.nama + '.');
            } else {
                $sel.html('<option value="SM_CUSTOM_TASK">Tugas &amp; Tanggung Jawab Operasional</option>').trigger('change');
                $('#betaHiddenIdSm').val('SM_CUSTOM_TASK');
                $('#betaHiddenNamaJobdesk').val('Tugas & Tanggung Jawab Operasional');
            }
        });
    }

    $('#betaSelectPenerima').on('change', function() {
        loadJobdesksForSelected();
        refreshModalRuleHints();
    });
    $('#betaSelectJobdesk').on('change', function() {
        var opt = $(this).find('option:selected');
        var idSm = $(this).val() || 'SM_CUSTOM_TASK';
        var nmJob = opt.data('job') || opt.text() || 'Tugas & Tanggung Jawab Operasional';
        $('#betaHiddenIdSm').val(idSm);
        $('#betaHiddenNamaJobdesk').val(nmJob);
        updateBetaSopPreview($('#betaJobdeskSopPreview'), betaPenerimaSopMap[String(idSm)] || [], 'Link SOP Terkait');
    });
    $('#betaSelectJobdeskPemberi').on('change', function() {
        var opt = $(this).find('option:selected');
        var idSm = $(this).val() || 'SM_CUSTOM_TASK';
        var nmJob = opt.data('job') || opt.text() || 'Tugas & Tanggung Jawab Operasional';
        $('#betaHiddenIdJobPemberi').val(idSm);
        $('#betaHiddenNamaJobPemberi').val(nmJob);
        updateBetaSopPreview($('#betaJobdeskPemberiSopPreview'), betaPemberiSopMap[String(idSm)] || [], 'Link SOP Jobdesc Pemberi');
    });

    // Submit Form Buat Penugasan
    $('#formBuatBeta').on('submit', function(e) {
        e.preventDefault();
        var data = $(this).serializeArray();
        data.push({ name: csrfName, value: getCsrfHash() });
        $('#btnSubmitBuatBeta').prop('disabled', true);
        $.post(baseUrl + 'task_proyek_beta/add', data, function(res) {
            $('#btnSubmitBuatBeta').prop('disabled', false);
            if (res && res.status === 'success') {
                Swal.fire('Berhasil!', res.message, 'success').then(function() { location.reload(); });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Terjadi kesalahan', 'error');
            }
        }, 'json').fail(function() {
            $('#btnSubmitBuatBeta').prop('disabled', false);
            Swal.fire('Error', 'Gagal menghubungi server.', 'error');
        });
    });

    // Filter Tab 1 (Rutin)
    var currentRutinFilter = 'mine';
    function applyRutinFilter() {
        var q = ($('#searchRutinInput').val() || '').toLowerCase().trim();
        $('.beta-rutin-row').each(function() {
            var $tr = $(this);
            var mine = $tr.attr('data-mine') === '1';
            var given = $tr.attr('data-given') === '1';
            var archived = $tr.attr('data-archived') === '1';
            var txt = $tr.attr('data-search') || '';
            var show = true;
            if (currentRutinFilter === 'mine') show = mine && !archived;
            else if (currentRutinFilter === 'given') show = given && !archived;
            else if (currentRutinFilter === 'all') show = !archived;
            else if (currentRutinFilter === 'archived') show = archived;
            if (show && q !== '') show = txt.indexOf(q) !== -1;
            $tr.toggle(show);
        });
    }
    $('[data-rutin-filter]').on('click', function() {
        $('[data-rutin-filter]').removeClass('active');
        $(this).addClass('active');
        currentRutinFilter = $(this).data('rutin-filter');
        applyRutinFilter();
    });
    $('#searchRutinInput').on('input', applyRutinFilter);
    applyRutinFilter();

    // Filter Tab 2 (Project)
    var currentProjFilter = 'mine';
    function applyProjectFilter() {
        var q = ($('#searchProjectInput').val() || '').toLowerCase().trim();
        $('.beta-proj-row').each(function() {
            var $tr = $(this);
            var mine = $tr.attr('data-mine') === '1';
            var given = $tr.attr('data-given') === '1';
            var pendingHr = $tr.attr('data-pending-hr') === '1';
            var txt = $tr.attr('data-search') || '';
            var show = true;
            if (currentProjFilter === 'mine') show = mine;
            else if (currentProjFilter === 'given') show = given;
            else if (currentProjFilter === 'pending_hr') show = pendingHr;
            if (show && q !== '') show = txt.indexOf(q) !== -1;
            $tr.toggle(show);
        });
    }
    $('[data-proj-filter]').on('click', function() {
        $('[data-proj-filter]').removeClass('active');
        $(this).addClass('active');
        currentProjFilter = $(this).data('proj-filter');
        applyProjectFilter();
    });
    $('#searchProjectInput').on('input', applyProjectFilter);
    applyProjectFilter();

    // Modal Update Aktivitas Rutin
    $(document).on('click', '.btn-open-rutin-update', function() {
        $('#rutinUpdateTaskId').val($(this).data('id'));
        $('#rutinUpdateJudul').text($(this).data('judul'));
        $('#rutinUpdateJobdesk').text('Jobdesk: ' + ($(this).data('jobdesk') || '-'));
        $('#formUpdateRutin')[0].reset();
        $('#rutinUpdateTaskId').val($(this).data('id'));
        $('#rutinUpdateTgl').val('<?= date('Y-m-d') ?>');
        $('#modalUpdateRutin').modal('show');
    });

    $('#formUpdateRutin').on('submit', function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.append(csrfName, getCsrfHash());
        $('#btnSubmitRutinUpdate').prop('disabled', true);
        $.ajax({
            url: baseUrl + 'task_proyek_beta/add_rutin_update',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                $('#btnSubmitRutinUpdate').prop('disabled', false);
                if (res && res.status === 'success') {
                    Swal.fire('Tersimpan!', res.message, 'success').then(function() { location.reload(); });
                } else {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan update.', 'error');
                }
            },
            error: function() {
                $('#btnSubmitRutinUpdate').prop('disabled', false);
                Swal.fire('Error', 'Gagal mengirim data ke server.', 'error');
            }
        });
    });

    // Modal Penilaian Silang Pemberi Tugas
    var starLabels = {
        1: '1 / 5 — Sangat Tidak Jelas',
        2: '2 / 5 — Kurang Jelas',
        3: '3 / 5 — Cukup Jelas',
        4: '4 / 5 — Jelas',
        5: '5 / 5 — Sangat Jelas & Terstruktur'
    };
    function paintCrossStars(val) {
        $('#npRatingInput').val(val);
        $('#npStarPicker .beta-star-btn').each(function() {
            var v = parseInt($(this).data('val'), 10);
            $(this).toggleClass('active', v <= val);
        });
        $('#npStarLabel').text(starLabels[val] || '');
    }
    $('#npStarPicker .beta-star-btn').on('click', function() {
        paintCrossStars(parseInt($(this).data('val'), 10));
    });
    $('.beta-chip-tag').on('click', function() {
        var chip = $(this).data('chip');
        var cur = ($('#npUlasan').val() || '').trim();
        $('#npUlasan').val(cur ? (cur + ' ' + chip) : chip);
    });

    function openCrossModal(id, judul, pemberi, rating, ulasan) {
        $('#npTaskId').val(id);
        $('#npJudul').text(judul || '-');
        $('#npPemberi').text(pemberi || '-');
        $('#npUlasan').val(ulasan || '');
        paintCrossStars(rating > 0 ? rating : 5);
        $('#modalNilaiPemberi').modal('show');
    }

    $(document).on('click', '.btn-open-nilai-pemberi', function() {
        openCrossModal(
            $(this).data('id'),
            $(this).data('judul'),
            $(this).data('pemberi'),
            parseInt($(this).data('rating'), 10) || 5,
            $(this).data('ulasan')
        );
    });

    $('#formNilaiPemberi').on('submit', function(e) {
        e.preventDefault();
        var data = $(this).serializeArray();
        data.push({ name: csrfName, value: getCsrfHash() });
        $.post(baseUrl + 'task_proyek_beta/nilai_pemberi', data, function(res) {
            if (res && res.status === 'success') {
                Swal.fire('Tersimpan!', res.message, 'success').then(function() { location.reload(); });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan penilaian.', 'error');
            }
        }, 'json');
    });

    // Modal Detail Beta
    function openDetailBeta(idTask) {
        $.post(baseUrl + 'task_proyek_beta/get_detail', { id_task: idTask, [csrfName]: getCsrfHash() }, function(res) {
            if (!res || res.status !== 'success') {
                Swal.fire('Error', (res && res.message) ? res.message : 'Gagal memuat detail.', 'error');
                return;
            }
            var t = res.task;
            var perm = res.permissions || {};
            var stInt = parseInt(t.status_task, 10);
            $('#dtBetaKode').text(t.kode_task);
            $('#dtBetaJudul').text(t.judul);
            $('#dtBetaJobdesk').html('<i class="fas fa-bullseye mr-1"></i>Jobdesc Penerima: ' + escHtml(t.nama_jobdesk || 'Operasional'));
            updateBetaSopPreview($('#dtBetaSopWrap'), t.sop_links || [], 'Link SOP Terkait');
            if (!t.is_mandiri && t.nama_jobdesk_pemberi) {
                $('#dtBetaJobdeskPemberi').html('<i class="fas fa-share-square mr-1"></i>Jobdesc Pemberi: ' + escHtml(t.nama_jobdesk_pemberi));
                updateBetaSopPreview($('#dtBetaSopPemberiWrap'), t.sop_links_pemberi || [], 'Link SOP Jobdesc Pemberi');
                $('#dtBetaJobdeskPemberiWrap').show();
            } else {
                $('#dtBetaSopPemberiWrap').hide().empty();
                $('#dtBetaJobdeskPemberiWrap').hide();
            }
            $('#dtBetaDeskripsi').text(t.deskripsi || 'Tidak ada deskripsi tambahan.');

            if (t.kategori_tugas === 'rutin') {
                $('#dtBetaKategoriBadge').attr('class', 'badge badge-info mr-1').text('Tugas Rutin (Tanpa Deadline)');
                $('#dtBetaStatusBadge').attr('class', (stInt === 9 ? 'badge badge-secondary' : 'badge badge-success'))
                    .text(stInt === 9 ? 'Diarsipkan' : 'Aktif Berkelanjutan');
                var rMeta = 'Pelaksana: <strong>' + escHtml(t.nama_penerima) + '</strong>';
                if (t.is_mandiri) {
                    rMeta += ' · Mandiri (Penilai Lap. Mingguan: <strong>' + escHtml(t.penilai_laporan_nama || 'Atasan') + '</strong>)';
                } else {
                    rMeta += ' · Pemberi: <strong>' + escHtml(t.nama_pemberi) + '</strong>';
                }
                rMeta += ' · Mulai: ' + escHtml(t.tgl_mulai_fmt);
                $('#dtBetaMeta').html(rMeta);
            } else {
                $('#dtBetaKategoriBadge').attr('class', 'badge badge-primary mr-1').text('Project: ' + (t.jenis_project || 'Proyek'));
                var stMap = { 0: 'Baru', 1: 'Dikerjakan', 2: 'Menunggu Penilaian', 3: 'Perlu Revisi', 4: 'Selesai & Dinilai', 5: 'Menunggu Verifikasi HR' };
                $('#dtBetaStatusBadge').attr('class', stInt === 5 ? 'badge badge-warning text-dark' : 'badge badge-dark')
                    .text((stMap[stInt] || 'Aktif') + (stInt === 5 ? '' : ' (' + t.progres + '%)'));
                var metaHtml = 'Pelaksana: <strong>' + escHtml(t.nama_penerima) + '</strong>';
                if (t.is_mandiri) {
                    metaHtml += ' · Mandiri (Penilai Lap. Mingguan: <strong>' + escHtml(t.penilai_laporan_nama || 'Atasan') + '</strong>)';
                } else {
                    metaHtml += ' · Pemberi: <strong>' + escHtml(t.nama_pemberi) + '</strong>';
                }
                if (t.nama_mengetahui) metaHtml += ' · Mengetahui: <strong>' + escHtml(t.nama_mengetahui) + '</strong>';
                metaHtml += ' · Deadline: <strong class="' + (t.is_overdue ? 'text-danger' : '') + '">' + escHtml(t.tgl_deadline_fmt) + '</strong>';
                $('#dtBetaMeta').html(metaHtml);
            }

            if (t.lampiran_atasan) {
                $('#dtBetaLampiranLink').attr('href', t.lampiran_atasan);
                $('#dtBetaLampiranWrap').show();
            } else {
                $('#dtBetaLampiranWrap').hide();
            }

            // Panel Verifikasi HR (Poin 9 HR)
            if (perm.can_verify_hr) {
                $('#hrVerifTaskId').val(t.id_task);
                $('#dtHrVerifyBox').show();
            } else {
                $('#dtHrVerifyBox').hide();
            }

            // Header action buttons
            var hdrBtns = '';
            if (t.kategori_tugas === 'rutin' && stInt === 1 && perm.can_update) {
                hdrBtns += '<button type="button" class="btn btn-xs btn-success btn-open-rutin-update" data-id="' + t.id_task + '" data-judul="' + escHtml(t.judul) + '" data-jobdesk="' + escHtml(t.nama_jobdesk) + '"><i class="fas fa-plus-circle mr-1"></i> Update Aktivitas</button>';
            }
            if (perm.can_archive) {
                var archLabel = (stInt === 9) ? 'Aktifkan Kembali' : 'Arsipkan Rutin';
                hdrBtns += '<button type="button" class="btn btn-xs btn-outline-secondary btn-toggle-archive-beta" data-id="' + t.id_task + '"><i class="fas fa-archive mr-1"></i> ' + archLabel + '</button>';
            }
            if (perm.can_delete) {
                hdrBtns += '<button type="button" class="btn btn-xs btn-outline-danger btn-delete-beta" data-id="' + t.id_task + '"><i class="fas fa-trash mr-1"></i> Hapus</button>';
            }
            $('#dtBetaHeaderActions').html(hdrBtns);

            // Panel Penilaian Mingguan Tugas Rutin (Pemberi / Penilai Lap. Mingguan -> Pelaksana)
            if (perm.can_rate_rutin_pelaksana) {
                $('#rutinRevTaskId').val(t.id_task);
                $('#dtRutinWeekLabel').text(res.week_label || 'Minggu Ini');
                var rn = t.rutin_nilai_minggu || {};
                $('#rutinRevRating').val(rn.rating_pelaksana || 5);
                $('#rutinRevUlasan').val(rn.ulasan_pelaksana || '');
                $('#dtRutinReviewBox').show();
            } else {
                $('#dtRutinReviewBox').hide();
            }

            // Cross assessment box (Poin 1, 3, 5 HR)
            if (!t.is_mandiri) {
                $('#dtBetaCrossBox').show();
                var curRating = 0;
                var curUlasan = '';
                if (t.kategori_tugas === 'rutin') {
                    var rn2 = t.rutin_nilai_minggu || {};
                    curRating = parseInt(rn2.rating_pemberi, 10) || 0;
                    curUlasan = rn2.ulasan_pemberi || '';
                    if (curRating > 0) {
                        $('#dtBetaCrossText').html('Minggu ' + escHtml(res.week_label || '') + ': Dinilai <strong>' + curRating + '/5 ★</strong> oleh pelaksana — "' + escHtml(curUlasan) + '"');
                    } else if (parseInt(t.update_minggu_ini, 10) <= 0) {
                        $('#dtBetaCrossText').text('Penilaian silang mingguan baru terbuka setelah pelaksana mengisi minimal 1 update rutin minggu ini.');
                    } else {
                        $('#dtBetaCrossText').text('Pelaksana belum memberikan penilaian kejelasan arahan untuk minggu ini.');
                    }
                } else {
                    curRating = parseInt(t.rating_pemberi, 10) || 0;
                    curUlasan = t.ulasan_kejelasan || '';
                    if (curRating > 0) {
                        $('#dtBetaCrossText').html('Dinilai <strong>' + curRating + '/5 ★</strong> oleh pelaksana — "' + escHtml(curUlasan) + '"');
                    } else if (stInt !== 2 && stInt !== 4) {
                        $('#dtBetaCrossText').text('Penilaian silang akan otomatis terbuka setelah Project disubmit selesai.');
                    } else {
                        $('#dtBetaCrossText').text('Project sudah selesai. Pelaksana dapat memberikan penilaian kejelasan arahan pemberi tugas.');
                    }
                }
                if (perm.can_rate_pemberi) {
                    $('#dtBtnOpenCrossFromDetail').show().off('click').on('click', function() {
                        $('#modalDetailBeta').modal('hide');
                        openCrossModal(t.id_task, t.judul, t.nama_pemberi, curRating > 0 ? curRating : 5, curUlasan);
                    });
                } else {
                    $('#dtBtnOpenCrossFromDetail').hide();
                }
            } else {
                $('#dtBetaCrossBox').hide();
            }

            // Project update & review panels (jangan tampil saat menunggu Verifikasi HR status 5)
            if (t.kategori_tugas === 'project' && perm.can_update && stInt < 4) {
                $('#projUpdTaskId').val(t.id_task);
                $('#projUpdProgres').val(t.progres || 50);
                $('#dtProjectUpdateBox').show();
            } else {
                $('#dtProjectUpdateBox').hide();
            }

            if (perm.can_review_project) {
                var todayBeta = '<?= date('Y-m-d') ?>';
                var tomorrowBeta = '<?= date('Y-m-d', strtotime('+1 day')) ?>';
                var defRevDate = (t.tgl_deadline && t.tgl_deadline >= todayBeta) ? t.tgl_deadline : tomorrowBeta;
                $('#projRevTaskId').val(t.id_task);
                $('#projRevKeputusan').val('terima');
                $('#projRevStarWrap').show();
                $('#projRevDeadlineWrap').hide();
                $('#projRevDeadlineTgl').val(defRevDate);
                $('#projRevDeadlineJam').val(t.jam_deadline_revisi || '17:00');
                $('#dtProjectReviewBox').show();
            } else {
                $('#dtProjectReviewBox').hide();
            }

            // Timeline
            var tlHtml = '';
            if (res.logs && res.logs.length) {
                res.logs.forEach(function(lg) {
                    var tipeCls = '';
                    if (lg.tipe_log === 'update_rutin') tipeCls = 'tipe-rutin';
                    else if (lg.tipe_log === 'nilai_pemberi' || lg.tipe_log === 'review_atasan') tipeCls = 'tipe-nilai';

                    var attHtml = '';
                    if (lg.bukti_file_url) {
                        attHtml += '<a href="' + escHtml(lg.bukti_file_url) + '" target="_blank" class="btn btn-xs btn-outline-success mr-1 mt-1"><i class="fas fa-file-download mr-1"></i> Lihat File Bukti</a>';
                    }
                    if (lg.bukti_link) {
                        attHtml += '<a href="' + escHtml(lg.bukti_link) + '" target="_blank" class="btn btn-xs btn-outline-info mt-1"><i class="fas fa-external-link-alt mr-1"></i> Buka Link Bukti</a>';
                    }

                    tlHtml += '<div class="beta-timeline-item ' + tipeCls + '">' +
                        '<div class="d-flex justify-content-between align-items-center flex-wrap">' +
                            '<strong class="small text-dark">' + escHtml(lg.judul_update || lg.tipe_log) + '</strong>' +
                            '<span class="badge badge-light border">' + escHtml(lg.tgl_aktivitas_fmt) + '</span>' +
                        '</div>' +
                        '<div class="small text-muted">Oleh: ' + escHtml(lg.nama_pengguna || '-') + ' · Dicatat ' + escHtml(lg.created_at_fmt) + '</div>' +
                        (lg.catatan ? '<div class="small text-dark mt-1" style="white-space:pre-line;">' + escHtml(lg.catatan) + '</div>' : '') +
                        (attHtml ? '<div>' + attHtml + '</div>' : '') +
                    '</div>';
                });
            } else {
                tlHtml = '<div class="text-muted small">Belum ada log aktivitas.</div>';
            }
            $('#dtBetaTimelineWrap').html(tlHtml);

            $('#modalDetailBeta').modal('show');
        }, 'json');
    }

    $(document).on('click', '.btn-open-detail-beta', function() {
        openDetailBeta($(this).data('id'));
    });

    $('#projRevKeputusan').on('change', function() {
        var isRev = ($(this).val() === 'revisi');
        $('#projRevStarWrap').toggle(!isRev);
        $('#projRevDeadlineWrap').toggle(isRev);
    });

    $('#formProjectProgresBeta').on('submit', function(e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.append(csrfName, getCsrfHash());
        $.ajax({
            url: baseUrl + 'task_proyek_beta/update_project_progres',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res && res.status === 'success') {
                    Swal.fire('Berhasil!', res.message, 'success').then(function() { location.reload(); });
                } else {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal update project.', 'error');
                }
            }
        });
    });

    $('#formProjectReviewBeta').on('submit', function(e) {
        e.preventDefault();
        if ($('#projRevKeputusan').val() === 'revisi') {
            if (!$.trim($('#projRevDeadlineTgl').val())) {
                Swal.fire('Perhatian', 'Harap tentukan tanggal batas waktu (deadline) revisi terlebih dahulu.', 'warning');
                return;
            }
            if (!$.trim($('#projRevDeadlineJam').val())) {
                Swal.fire('Perhatian', 'Harap tentukan jam batas waktu revisi terlebih dahulu.', 'warning');
                return;
            }
        }
        var data = $(this).serializeArray();
        data.push({ name: csrfName, value: getCsrfHash() });
        $.post(baseUrl + 'task_proyek_beta/review_project', data, function(res) {
            if (res && res.status === 'success') {
                Swal.fire('Tersimpan!', res.message, 'success').then(function() { location.reload(); });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan review.', 'error');
            }
        }, 'json');
    });

    $('#formHrVerifyBeta').on('submit', function(e) {
        e.preventDefault();
        var data = $(this).serializeArray();
        data.push({ name: csrfName, value: getCsrfHash() });
        $.post(baseUrl + 'task_proyek_beta/verifikasi_hr_project', data, function(res) {
            if (res && res.status === 'success') {
                Swal.fire('Terverifikasi!', res.message, 'success').then(function() { location.reload(); });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal memverifikasi HR.', 'error');
            }
        }, 'json');
    });

    $('#formRutinReviewBeta').on('submit', function(e) {
        e.preventDefault();
        var data = $(this).serializeArray();
        data.push({ name: csrfName, value: getCsrfHash() });
        $.post(baseUrl + 'task_proyek_beta/nilai_rutin_pelaksana', data, function(res) {
            if (res && res.status === 'success') {
                Swal.fire('Tersimpan!', res.message, 'success').then(function() { location.reload(); });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan penilaian rutin.', 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-toggle-archive-beta', function() {
        var id = $(this).data('id');
        $.post(baseUrl + 'task_proyek_beta/toggle_archive_rutin', { id_task: id, [csrfName]: getCsrfHash() }, function(res) {
            if (res && res.status === 'success') {
                Swal.fire('Berhasil!', res.message, 'success').then(function() { location.reload(); });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal mengubah status arsip.', 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-delete-beta', function() {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Hapus data Beta ini?',
            text: 'Data uji coba akan dihapus dari daftar.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (r.isConfirmed || r.value) {
                $.post(baseUrl + 'task_proyek_beta/delete', { id_task: id, [csrfName]: getCsrfHash() }, function(res) {
                    if (res && res.status === 'success') {
                        Swal.fire('Terhapus!', res.message, 'success').then(function() { location.reload(); });
                    } else {
                        Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menghapus.', 'error');
                    }
                }, 'json');
            }
        });
    });

    // Tab 3: Rekap Otomatis
    function loadRekapBeta() {
        var params = {
            id_pengguna: $('#rekapFilterKaryawan').val(),
            tgl_mulai: $('#rekapTglMulai').val(),
            tgl_selesai: $('#rekapTglSelesai').val(),
            kategori: $('#rekapFilterKategori').val()
        };
        $('#rekapContentWrap').html('<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Menarik aktivitas rutin & project otomatis...</div>');
        $.getJSON(baseUrl + 'task_proyek_beta/get_rekap', params, function(res) {
            if (!res || res.status !== 'success') {
                $('#rekapContentWrap').html('<div class="alert alert-danger">Gagal memuat rekap aktivitas.</div>');
                return;
            }
            var s = res.summary;
            var empLabel = $('#rekapFilterKaryawan option:selected').text();
            $('#rekapPrintMeta').text('Karyawan: ' + empLabel + ' | Periode: ' + s.tgl_mulai_fmt + ' s/d ' + s.tgl_selesai_fmt);

            var sumHtml = '<div class="d-flex flex-wrap" style="gap: 8px;">' +
                '<span class="badge badge-primary p-2">Total Entri Laporan: ' + s.total_aktivitas + '</span>' +
                '<span class="badge badge-info p-2">Export Rutin: ' + s.total_rutin + '</span>' +
                '<span class="badge badge-dark p-2">Export Project: ' + s.total_project + '</span>' +
                '<span class="badge badge-warning text-dark p-2">Export Sisi Pemberi: ' + (s.total_export_beri || 0) + '</span>' +
                '<span class="badge badge-success p-2">Bukti Terlampir: ' + s.total_bukti + '</span>' +
                '<span class="badge badge-secondary p-2">Jobdesc Tercakup: ' + s.total_jobdesk + '</span>' +
            '</div>';
            $('#rekapSummaryWrap').html(sumHtml);

            if (!res.groups || !res.groups.length) {
                $('#rekapContentWrap').html('<div class="text-center py-5 text-muted border rounded bg-light"><i class="fas fa-inbox fa-2x mb-2"></i><div class="font-weight-bold text-dark">Belum ada aktivitas pada rentang tanggal ini</div><div class="small">Isi update pada Tugas Rutin atau Project untuk melihat hasil simulasi export ke Laporan Mingguan (Pemberi &amp; Penerima) di sini.</div></div>');
                return;
            }

            var html = '';
            res.groups.forEach(function(g) {
                html += '<div class="beta-rekap-group">' +
                    '<div class="beta-rekap-group-hdr">' +
                        '<div class="font-weight-bold text-dark"><i class="fas fa-bullseye text-success mr-1"></i> ' + escHtml(g.nama_jobdesk) + '</div>' +
                        '<span class="badge badge-success">' + g.items.length + ' entri ter-export</span>' +
                    '</div>' +
                    '<div class="table-responsive"><table class="table table-sm table-bordered mb-0">' +
                        '<thead class="thead-light"><tr>' +
                            '<th style="width:95px;">Tanggal</th>' +
                            '<th style="width:110px;">Tipe &amp; Peran</th>' +
                            '<th style="width:170px;">Pemilik Laporan</th>' +
                            '<th style="width:205px;">Nama Tugas</th>' +
                            '<th>Ringkasan &amp; Detail Aktivitas</th>' +
                            '<th style="width:145px;">Bukti Kerja</th>' +
                        '</tr></thead><tbody>';
                g.items.forEach(function(it) {
                    var badgeKat = it.kategori_tugas === 'rutin'
                        ? '<span class="badge badge-info">Rutin</span>'
                        : '<span class="badge badge-primary">Project</span>';
                    var badgePeran = it.peran_export === 'Pemberi Tugas'
                        ? '<div class="mt-1"><span class="badge badge-warning text-dark">Pemberi</span></div>'
                        : '<div class="mt-1"><span class="badge badge-light border">Pelaksana</span></div>';
                    var buktiHtml = '';
                    if (it.bukti_file_url) {
                        buktiHtml += '<a href="' + escHtml(it.bukti_file_url) + '" target="_blank" class="btn btn-xs btn-outline-success mr-1 mb-1"><i class="fas fa-file mr-1"></i> File</a>';
                    }
                    if (it.bukti_link) {
                        buktiHtml += '<a href="' + escHtml(it.bukti_link) + '" target="_blank" class="btn btn-xs btn-outline-info mb-1"><i class="fas fa-link mr-1"></i> Link</a>';
                    }
                    if (!buktiHtml) buktiHtml = '<span class="text-muted small">-</span>';

                    html += '<tr>' +
                        '<td class="small">' + escHtml(it.tgl_aktivitas_fmt) + '</td>' +
                        '<td>' + badgeKat + badgePeran + '</td>' +
                        '<td class="small"><strong>' + escHtml(it.nama_karyawan) + '</strong><div class="text-muted">' + escHtml(it.divisi_karyawan) + '</div>' + (it.mitra_label ? '<div class="text-info" style="font-size:11px;">' + escHtml(it.mitra_label) + '</div>' : '') + '</td>' +
                        '<td class="small"><strong>' + escHtml(it.judul_task) + '</strong><div class="text-muted">' + escHtml(it.kode_task) + '</div></td>' +
                        '<td class="small"><strong>' + escHtml(it.judul_update) + '</strong>' + (it.catatan && it.catatan !== it.judul_update ? '<div class="text-muted">' + escHtml(it.catatan) + '</div>' : '') + '</td>' +
                        '<td>' + buktiHtml + '</td>' +
                    '</tr>';
                });
                html += '</tbody></table></div></div>';
            });
            $('#rekapContentWrap').html(html);
        });
    }

    $('#btnLoadRekapBeta').on('click', loadRekapBeta);
    $('#link-tab-rekap').on('shown.bs.tab', loadRekapBeta);
    $('#btnPrintRekapBeta').on('click', function() { window.print(); });
    $('.btn-rekap-preset').on('click', function() {
        var preset = $(this).data('preset');
        if (preset === 'week') {
            $('#rekapTglMulai').val('<?= htmlspecialchars($weekStart) ?>');
            $('#rekapTglSelesai').val('<?= htmlspecialchars($weekEnd) ?>');
        } else {
            $('#rekapTglMulai').val('<?= date('Y-m-01') ?>');
            $('#rekapTglSelesai').val('<?= date('Y-m-t') ?>');
        }
        loadRekapBeta();
    });
});
</script>
