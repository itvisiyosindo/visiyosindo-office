<header class="page-header">
    <h2><i class="fas fa-file-invoice text-primary mr-2"></i><?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <?php
                $home_dash = 'dashboard_helpdesk';
                if (($switch ?? '') === 'marketing') $home_dash = 'dashboard_marketing';
                elseif (($switch ?? '') === 'accounting') $home_dash = 'dashboard_accounting';
                elseif (($switch ?? '') === 'inventory') $home_dash = 'dashboard_inventory';
                elseif (($switch ?? '') === 'visilab') $home_dash = 'dashboard_visilab';
                $is_visilab_flow = !empty($is_proses_visilab) || !empty($po->is_proses_visilab);
                $is_visilab_tempo = ($is_visilab_flow && empty($requires_payment));
                $can_stage2 = isset($can_stage2) ? $can_stage2 : ($is_visilab_flow ? !empty($can_admin_visilab) : !empty($can_acc));
                $can_stage4 = isset($can_stage4) ? $can_stage4 : ($is_visilab_flow ? !empty($can_mgr_visilab) : !empty($can_gm));
                $finalApproverLabel = $is_visilab_flow ? 'Manager Visilab (Bu Mega)' : 'General Manager (GM)';
                $finalApproverShort = $is_visilab_flow ? 'Bu Mega (Visilab)' : 'GM';
                $hidePoNominal = Md_po_system::shouldHidePoNominalForUser(
                    $po,
                    sessPenggunaId(),
                    isTeamMarketing(),
                    (isAdmin() || isCRO() || isEksekutif())
                );
                $fmtRp = function($val) use ($hidePoNominal) {
                    if ($hidePoNominal) return 'Rp xxxx';
                    if ($val === null || $val === '') return 'Rp 0';
                    $num = (float)$val;
                    if (abs($num - round($num)) > 0.0001) {
                        return 'Rp ' . rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',');
                    }
                    return 'Rp ' . number_format($num, 0, ',', '.');
                };
            ?>
            <li><a href="<?= base_url($home_dash) ?>"><i class="fas fa-home"></i></a></li>
            <li><a href="<?= base_url('po_system') ?>">Daftar PO Masuk</a></li>
            <li><span>Detail PO: <?= htmlspecialchars($po->no_po) ?></span></li>
        </ol>
    </div>
</header>

<style>
    :root {
        --primary-blue: #1e40af;
        --card-radius: 12px;
        --text-dark: #1e293b;
        --text-muted: #64748b;
        --border-color: #e2e8f0;
    }

    .card-modern {
        border: 1px solid var(--border-color);
        border-radius: var(--card-radius);
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        background: #ffffff;
        margin-bottom: 24px;
        overflow: hidden;
    }

    .card-header-modern {
        background: #ffffff;
        border-bottom: 1px solid var(--border-color);
        padding: 1.1rem 1.4rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-header-modern h6 {
        margin: 0;
        font-weight: 700;
        color: var(--text-dark);
        font-size: 0.98rem;
        display: flex;
        align-items: center;
    }

    .card-header-modern h6 i {
        margin-right: 10px;
        color: #2563eb;
    }

    .text-label {
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        color: var(--text-muted);
        font-weight: 700;
        display: block;
        margin-bottom: 3px;
    }

    .text-value {
        font-size: 0.92rem;
        color: var(--text-dark);
        font-weight: 600;
        line-height: 1.45;
    }

    .badge-pill-status {
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
    }

    .badge-pill-status i {
        margin-right: 6px;
    }

    /* Step Timeline */
    .approval-step-box {
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 16px;
        background: #fff;
        height: 100%;
        position: relative;
        transition: all 0.2s ease;
    }

    .approval-step-box:hover {
        border-color: #93c5fd;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.08);
    }

    .approval-step-box.approved {
        border-left: 4px solid #10b981;
        background: #f0fdf4;
    }

    .approval-step-box.pending {
        border-left: 4px solid #f59e0b;
        background: #fffbeb;
    }

    .approval-step-box.rejected {
        border-left: 4px solid #ef4444;
        background: #fef2f2;
    }

    .doc-fulfillment-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 16px;
        background: #f8fafc;
        height: 100%;
    }

    .doc-fulfillment-card.filled {
        background: #f0fdf4;
        border-color: #86efac;
    }

    .table-items thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        font-weight: 700;
        padding: 10px 12px;
        border-bottom: 1px solid #e2e8f0;
    }

    .table-items tbody td {
        padding: 10px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.88rem;
    }

    /* Notice Release CRO -> Warehouse & Tracking Pengiriman */
    .po-wh-notice-banner {
        border-radius: 12px;
        padding: 14px 18px;
        border: 1.5px solid #c7d2fe;
        background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 100%);
        margin-bottom: 18px;
    }
    .po-wh-notice-banner.is-terkirim {
        border-color: #86efac;
        background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%);
    }
    .po-wh-notice-banner.is-kirim {
        border-color: #7dd3fc;
        background: linear-gradient(135deg, #f0f9ff 0%, #ffffff 100%);
    }
    .po-wh-notice-banner.is-diproses {
        border-color: #fde68a;
        background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);
    }
    .po-wh-notice-banner.is-belum {
        border-color: #cbd5e1;
        background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
    }
    .po-wh-stepper {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
    }
    .po-wh-step {
        flex: 1 1 200px;
        border: 1.5px solid #e2e8f0;
        border-radius: 11px;
        padding: 12px 14px;
        background: #f8fafc;
        position: relative;
        transition: all 0.2s ease;
    }
    .po-wh-step.is-done {
        border-color: #86efac;
        background: #f0fdf4;
    }
    .po-wh-step.is-current {
        border-color: #3b82f6;
        background: #eff6ff;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
    }
    .po-wh-step-icon {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 700;
        flex-shrink: 0;
        background: #cbd5e1;
        color: #ffffff;
    }
    .po-wh-step.is-done .po-wh-step-icon {
        background: #16a34a;
    }
    .po-wh-step.is-current .po-wh-step-icon {
        background: #2563eb;
    }
    .po-wh-info-grid {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
    }
</style>

<div class="row">
    <div class="col-12">

        <!-- Flash Message -->
        <?php if ($this->session->flashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-check-circle mr-2"></i><?= $this->session->flashdata('success') ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-exclamation-circle mr-2"></i><?= $this->session->flashdata('error') ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <!-- BANNER STATUS UTAMA -->
        <div class="card-modern bg-white">
            <div class="card-body p-4">
                <div class="row align-items-center">
                    <div class="col-lg-7 col-md-7 col-12 mb-3 mb-md-0">
                        <div class="d-flex align-items-center flex-wrap mb-2" style="gap: 6px;">
                            <span class="badge badge-primary px-3 py-1 font-weight-bold" style="font-size: 0.82rem; letter-spacing: 0.5px;">KODE: <?= htmlspecialchars($po->kode_masuk ?? '-') ?></span>
                            <span class="badge badge-light border text-muted px-2 py-1" style="font-size: 0.8rem;">Status Kroscek: <b class="text-dark"><?= strtoupper($po->status) ?></b></span>
                            <?php if ($is_visilab_flow): ?>
                                <?php
                                    $vJenisCode  = $po->visilab_jenis ?? ($visilab_jenis_effective ?? 'barang');
                                    $vJenisShort = ['jasa' => 'Jasa', 'barang' => 'Barang', 'tld' => 'TLD', 'tld_soca' => 'TLD Soca Mata'][$vJenisCode] ?? 'Unit Visilab';
                                ?>
                                <span class="badge text-white px-2 py-1 font-weight-bold" style="background: #6d28d9; font-size: 0.78rem;" title="PO ini diproses melalui Alur PO Visilab (Admin Visilab ➔ Pak Azhari ➔ Bu Mega)">
                                    <i class="fas fa-flask mr-1"></i> Proses PO Visilab &bull; <?= htmlspecialchars($vJenisShort) ?>
                                </span>
                            <?php elseif (!empty($po->is_visilab)): ?>
                                <span class="badge text-white px-2 py-1 font-weight-bold" style="background: #7c3aed; font-size: 0.78rem;" title="Notifikasi WA PO ini juga dikirim ke Grup VISILAB">
                                    <i class="fas fa-flask mr-1"></i> Produk Visilab
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($visilab_ops['customer_tipe'])): ?>
                                <span class="badge badge-light border text-dark px-2 py-1" style="font-size: 0.76rem;">
                                    <i class="fas fa-building mr-1 text-secondary"></i><?= strtoupper($visilab_ops['customer_tipe']) === 'RSUD' ? 'RSUD / Pemerintah' : 'Customer Swasta' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h3 class="font-weight-bold mb-2 text-dark" style="font-size: 1.45rem;">
                            PO No: <?= htmlspecialchars($po->no_po) ?>
                        </h3>
                        <div class="text-muted small" style="line-height: 1.6;">
                            <div><i class="fas fa-hospital mr-1 text-primary"></i> <b class="text-dark"><?= htmlspecialchars($po->nama_customer) ?></b></div>
                            <div class="mt-1 text-muted">
                                <span class="mr-3"><i class="fas fa-calendar-alt mr-1 text-secondary"></i> Tanggal PO: <?= date('d M Y', strtotime($po->tanggal_po)) ?></span>
                                <span><i class="fas fa-user-tie mr-1 text-info"></i> Sales/Marketing: <?= htmlspecialchars($po->nama_sales ?? '-') ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5 col-md-5 col-12 text-md-right text-left">
                        <div class="d-inline-block text-md-right text-left">
                            <div class="text-label mb-1" style="font-size: 0.72rem; letter-spacing: 0.7px;">STATUS PROSES PO</div>
                            <?php
                                $sp = $po->status_proses ?? 'BELUM DI PROSES';
                                $isCancelledBanner = !empty($is_cancelled_po) || strtoupper(trim((string)$sp)) === 'DIBATALKAN';
                                $spBadge = 'badge-warning';
                                $spTextCls = 'text-white';
                                $spIcon = 'fa-clock';
                                $spLabel = $sp;
                                if ($isCancelledBanner) {
                                    $spBadge = 'badge-danger'; $spIcon = 'fa-ban';
                                    $spLabel = 'PO DIBATALKAN (DP BELUM DITERIMA)';
                                } elseif ($sp === 'MENUNGGU PEMBAYARAN' || !empty($is_waiting_payment)) {
                                    $spBadge = 'badge-warning'; $spTextCls = 'text-dark'; $spIcon = 'fa-money-bill-wave';
                                    $spLabel = !empty($is_payment_pending_finance)
                                        ? 'Menunggu Approval Finance (Bukti Bayar)'
                                        : 'PO dapat di Proses setelah pembayaran';
                                } elseif ($sp === 'HOLD PENDING' || ($po->cro_status ?? '') === 'hold_pending') {
                                    $spBadge = 'badge-info'; $spIcon = 'fa-pause-circle';
                                    $spLabel = 'HOLD PENDING (Timer Dijeda)';
                                } elseif ($sp === 'SUDAH DI PROSES') {
                                    $spBadge = 'badge-success'; $spIcon = 'fa-check-double';
                                    if ($po->gm_status === 'disetujui') {
                                        $spLabel = !empty($is_payment_approved) ? 'PO DAPAT DIPROSES SELURUHNYA' : 'PO BISA DIPROSES';
                                    }
                                } elseif ($sp === 'PROSES SEBAGIAN') { $spBadge = 'badge-info'; $spIcon = 'fa-truck-loading'; }
                                elseif ($sp === 'HOLD / INDENT') { $spBadge = 'badge-danger'; $spIcon = 'fa-pause-circle'; }
                                elseif ($sp === 'DITOLAK') { $spBadge = 'badge-dark'; $spIcon = 'fa-times-circle'; }
                            ?>
                            <div class="mb-2">
                                <span class="badge-pill-status badge <?= $spBadge ?> <?= $spTextCls ?> font-weight-bold shadow-sm" style="font-size: 0.92rem; padding: 7px 16px;">
                                    <i class="fas <?= $spIcon ?> mr-1"></i> <?= htmlspecialchars($spLabel) ?>
                                </span>
                            </div>
                            <div class="d-flex align-items-center justify-content-md-end justify-content-start flex-wrap" style="gap: 6px;">
                                <?php $is_gm_locked = in_array(strtolower(trim($po->gm_status ?? '')), ['disetujui', 'sesuai'], true); ?>
                                <?php if ($isCancelledBanner): ?>
                                    <span class="badge badge-danger px-2 py-1" style="font-size: 0.78rem;" title="PO telah dibatalkan karena DP/pembayaran belum diterima">
                                        <i class="fas fa-ban mr-1"></i> Dibatalkan (DP Belum Diterima)
                                    </span>
                                <?php elseif ($is_gm_locked): ?>
                                    <span class="badge badge-secondary px-2 py-1" style="font-size: 0.78rem;" title="PO telah disetujui <?= htmlspecialchars($finalApproverLabel) ?> dan tidak dapat diedit">
                                        <i class="fas fa-lock mr-1"></i> Terkunci (Approved <?= htmlspecialchars($finalApproverShort) ?>)
                                    </span>
                                    <?php if (!empty($can_revisi_post_gm)): ?>
                                        <button type="button" class="btn btn-xs btn-warning text-dark font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalRevisiPostGm" title="Buka revisi untuk PO yang sudah disetujui <?= htmlspecialchars($finalApproverLabel) ?> (wajib isi alasan revisi)">
                                            <i class="fas fa-undo-alt mr-1"></i> Revisi PO
                                        </button>
                                    <?php endif; ?>
                                    <?php if (!empty($can_cancel_unpaid_po)): ?>
                                        <button type="button" class="btn btn-xs btn-danger font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalBatalPoBelumDp" title="Batalkan PO ini karena DP / pembayaran belum diterima">
                                            <i class="fas fa-ban mr-1"></i> Batalkan PO (DP Belum Diterima)
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($can_stage4): ?>
                                        <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalGmReject" title="Khusus <?= htmlspecialchars($finalApproverLabel) ?>: Batalkan persetujuan dan tolak PO ini">
                                            <i class="fas fa-times-circle mr-1"></i> Tolak PO (<?= $is_visilab_flow ? 'Manager Visilab' : 'GM' ?>)
                                        </button>
                                    <?php endif; ?>
                                <?php elseif (in_array($po->status, ['revisi', 'menunggu_kroscek']) || isAdmin() || isCRO()): ?>
                                    <a href="<?= base_url('po_system/edit/' . $id_encrypt) ?>" class="btn btn-xs btn-warning text-dark font-weight-bold shadow-sm">
                                        <i class="fas fa-edit mr-1"></i> Edit / Revisi PO
                                    </a>
                                <?php endif; ?>
                                <?php if (isAdmin()): ?>
                                    <a href="<?= base_url('po_system/hapus/' . $id_encrypt) ?>" class="btn btn-xs btn-outline-danger font-weight-bold shadow-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data PO No: <?= htmlspecialchars($po->no_po, ENT_QUOTES) ?>?')">
                                        <i class="fas fa-trash-alt mr-1"></i> Hapus PO
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BANNER INDIKATOR WARNA CATATAN & INFORMASI STATUS PO -->
        <?php
            $infoBg = '#eff6ff';
            $infoBorder = '#3b82f6';
            $infoText = '#1e40af';
            $infoBadgeBg = '#2563eb';
            $infoStatusTitle = 'MENUNGGU VERIFIKASI / KROSCEK';
            $infoDot = '🔵';

            if ($isCancelledBanner) {
                $infoBg = '#fef2f2';
                $infoBorder = '#dc2626';
                $infoText = '#991b1b';
                $infoBadgeBg = '#dc2626';
                $infoStatusTitle = 'PO DIBATALKAN (DP / PEMBAYARAN BELUM DITERIMA)';
                $infoDot = '🚫';
            } elseif (!empty($is_waiting_payment)) {
                $infoBg = '#fffbeb';
                $infoBorder = '#f59e0b';
                $infoText = '#92400e';
                $infoBadgeBg = '#d97706';
                $infoStatusTitle = !empty($is_payment_pending_finance)
                    ? 'BUKTI BAYAR DIUPLOAD — MENUNGGU APPROVAL SENIOR FINANCE (PAK DIRANGGA)'
                    : 'PO DAPAT DI PROSES SETELAH PEMBAYARAN (MENUNGGU BUKTI BAYAR & APPROVAL FINANCE)';
                $infoDot = '🟡';
            } elseif ($sp === 'HOLD PENDING' || ($po->cro_status ?? '') === 'hold_pending') {
                $infoBg = '#ecfeff';
                $infoBorder = '#06b6d4';
                $infoText = '#155e75';
                $infoBadgeBg = '#0891b2';
                $infoStatusTitle = 'HOLD PENDING — DOKUMEN MARKETING BELUM LENGKAP (TIMER CRO DIJEDA)';
                $infoDot = '⏸️';
            } elseif ($po->gm_status === 'disetujui' || $sp === 'SUDAH DI PROSES') {
                $infoBg = '#f0fdf4';
                $infoBorder = '#22c55e';
                $infoText = '#166534';
                $infoBadgeBg = '#16a34a';
                $infoStatusTitle = !empty($is_payment_approved)
                    ? 'PO DAPAT DI PROSES SELURUHNYA (PEMBAYARAN APPROVED FINANCE)'
                    : 'PO BISA DIPROSES (SUDAH DI-ACC SEMUA)';
                $infoDot = '🟢';
            } elseif ($sp === 'HOLD / INDENT' || $po->cro_status === 'hold_indent') {
                $infoBg = '#fff7ed';
                $infoBorder = '#f97316';
                $infoText = '#9a3412';
                $infoBadgeBg = '#ea580c';
                $infoStatusTitle = 'STATUS PO INDENT (HOLD MENUNGGU STOK GUDANG)';
                $infoDot = '🟠';
            } elseif ($sp === 'PROSES SEBAGIAN' || (!empty($count_indent) && $count_indent > 0)) {
                $infoBg = '#fefce8';
                $infoBorder = '#eab308';
                $infoText = '#854d0e';
                $infoBadgeBg = '#ca8a04';
                $infoStatusTitle = 'PROSES SEBAGIAN (ADA BARANG INDENT)';
                $infoDot = '🟡';
            } elseif (in_array($po->status, ['revisi', 'ditolak']) || $sp === 'DITOLAK') {
                $infoBg = '#fef2f2';
                $infoBorder = '#ef4444';
                $infoText = '#991b1b';
                $infoBadgeBg = '#dc2626';
                $infoStatusTitle = ($po->status === 'revisi') ? 'PERLU REVISI DATA PO' : 'PO DITOLAK';
                $infoDot = '🔴';
            }

            $activeNotes = [];
            $catatanPengaju = !empty($po->keterangan) ? $po->keterangan : ($po->catatan ?? '');
            if (!empty($catatanPengaju)) $activeNotes[] = ['label' => 'Catatan Pengaju', 'text' => $catatanPengaju];
            if (!empty($po->cro_catatan)) $activeNotes[] = ['label' => 'Catatan CRO', 'text' => $po->cro_catatan];
            if (!empty($po->acc_catatan)) $activeNotes[] = ['label' => ($is_visilab_flow ? 'Catatan Admin Visilab' : 'Catatan Accounting'), 'text' => $po->acc_catatan];
            if (!empty($po->pajak_catatan)) $activeNotes[] = ['label' => 'Catatan Pajak', 'text' => $po->pajak_catatan];
            if (!empty($po->gm_catatan)) $activeNotes[] = ['label' => ($is_visilab_flow ? 'Catatan Manager Visilab' : 'Catatan GM'), 'text' => $po->gm_catatan];
            if (!empty($po->batal_alasan)) $activeNotes[] = ['label' => 'Alasan Pembatalan (' . ($po->nama_pembatal ?? 'CRO') . ')', 'text' => $po->batal_alasan];
            if (!empty($po->revisi_gm_alasan)) {
                $revMetaTxt = ($po->nama_perevisi_gm ?? 'Tim') . (!empty($po->revisi_gm_date) ? ', ' . date('d/m/y H:i', strtotime($po->revisi_gm_date)) : '');
                $activeNotes[] = ['label' => 'Alasan Revisi Pasca-' . $finalApproverShort . ' (' . $revMetaTxt . ')', 'text' => $po->revisi_gm_alasan];
            }
        ?>
        <div class="mb-4 p-3 rounded shadow-sm" style="background: <?= $infoBg ?>; border-left: 6px solid <?= $infoBorder ?>; color: <?= $infoText ?>;">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <div class="font-weight-bold" style="font-size: 0.95rem;">
                    <?= $infoDot ?> INFORMASI & CATATAN STATUS PO:
                    <span class="badge text-white ml-1 px-2 py-1" style="background: <?= $infoBadgeBg ?>; font-size: 0.82rem;">
                        <?= htmlspecialchars($infoStatusTitle) ?>
                    </span>
                </div>
                <?php if (!empty($count_indent) && $count_indent > 0): ?>
                    <span class="badge badge-warning text-dark font-weight-bold mt-1 mt-md-0 px-2 py-1">
                        <i class="fas fa-box-open mr-1"></i> Terdapat <?= $count_indent ?> Item Barang Indent
                    </span>
                <?php endif; ?>
            </div>
            <?php
                $isRejectedPo  = ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak');
                $payJenisCur   = $payment_approval_jenis ?? Md_po_system::getPaymentApprovalJenis($po);
                $payLabelCur   = $payment_approval_label ?? Md_po_system::getPaymentApprovalLabel($po);
                $payNominalCur = !empty($po->finance_bayar_nominal) ? (float)$po->finance_bayar_nominal : 0.0;
                $poTotalCur    = (float)($po->nominal_total_akhir ?: ($po->nominal_po ?: 0));
                $paySisaCur    = ($payJenisCur === 'dp' && $payNominalCur > 0 && $poTotalCur > $payNominalCur) ? ($poTotalCur - $payNominalCur) : 0.0;
            ?>
            <?php if ($isCancelledBanner): ?>
                <div class="mt-2 pt-2" style="border-top: 1px dashed #dc2626; font-size: 0.86rem; background: #fee2e2; padding: 10px 12px; border-radius: 8px; color: #991b1b;">
                    <i class="fas fa-ban mr-1"></i>
                    <b>PO DIBATALKAN (DP / PEMBAYARAN BELUM DITERIMA):</b>
                    Dibatalkan oleh <b><?= htmlspecialchars($po->nama_pembatal ?? 'CRO') ?></b><?= !empty($po->batal_date) ? ' pada ' . date('d M Y, H:i', strtotime($po->batal_date)) . ' WIB' : '' ?>.
                    <?php if (!empty($po->batal_alasan)): ?>
                        <span class="d-block mt-1">Alasan: <i>"<?= nl2br(htmlspecialchars($po->batal_alasan)) ?>"</i></span>
                    <?php endif; ?>
                </div>
            <?php elseif (!empty($is_payment_approved)): ?>
                <?php
                    $isDpApproved = ($payJenisCur === 'dp');
                    $payBanBg     = $isDpApproved ? '#eff6ff' : '#f0fdf4';
                    $payBanBdr    = $isDpApproved ? '#2563eb' : '#16a34a';
                    $payBanTxt    = $isDpApproved ? '#1e40af' : '#166534';
                ?>
                <div class="mt-2 pt-2 d-flex flex-wrap justify-content-between align-items-center" style="border-top: 1px dashed <?= $payBanBdr ?>; gap: 10px; font-size: 0.86rem; background: <?= $payBanBg ?>; padding: 10px 12px; border-radius: 8px; color: <?= $payBanTxt ?>;">
                    <div>
                        <i class="fas fa-check-double mr-1"></i>
                        <b>APPROVAL PEMBAYARAN ACCOUNTING — <?= htmlspecialchars($payLabelCur) ?>:</b>
                        <?php if ($payNominalCur > 0): ?>
                            Dana masuk <b><?= $fmtRp($payNominalCur) ?></b><?= $paySisaCur > 0 ? ' (Sisa pelunasan: <b>' . $fmtRp($paySisaCur) . '</b>)' : '' ?>.
                        <?php else: ?>
                            Pembayaran telah dikonfirmasi masuk ke rekening perusahaan.
                        <?php endif; ?>
                        <?php if (!empty($po->nama_finance_bayar)): ?>
                            Disetujui oleh <b><?= htmlspecialchars($po->nama_finance_bayar) ?></b><?= !empty($po->finance_bayar_date) ? ' (' . date('d/m/y H:i', strtotime($po->finance_bayar_date)) . ')' : '' ?>.
                        <?php endif; ?>
                        <?php if (!empty($po->finance_bayar_catatan)): ?>
                            <span class="font-italic">"<?= htmlspecialchars($po->finance_bayar_catatan) ?>"</span>
                        <?php endif; ?>
                        <?php if (!empty($po->doc_finance_bukti_mutasi)): ?>
                            <a href="<?= htmlspecialchars($po->doc_finance_bukti_mutasi) ?>" target="_blank" class="ml-2 font-weight-bold text-success"><i class="fas fa-university mr-1"></i>Lihat Bukti Mutasi Bank</a>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($can_senior_finance) && !$isRejectedPo): ?>
                        <button type="button" class="btn btn-sm <?= $isDpApproved ? 'btn-success' : 'btn-outline-success' ?> font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalFinanceBayar">
                            <i class="fas fa-check-double mr-1"></i> <?= $isDpApproved ? 'Update ke LUNAS / Edit Approval' : 'Edit Approval Pembayaran' ?>
                        </button>
                    <?php endif; ?>
                </div>
            <?php elseif (!empty($is_payment_pending_finance)): ?>
                <div class="mt-2 pt-2 d-flex flex-wrap justify-content-between align-items-center" style="border-top: 1px dashed #d97706; gap: 10px; font-size: 0.86rem; background: #fffbeb; padding: 10px 12px; border-radius: 8px; color: #92400e;">
                    <div>
                        <i class="fas fa-hourglass-half mr-1"></i>
                        <b>MENUNGGU APPROVAL PEMBAYARAN ACCOUNTING (LUNAS / DP):</b> Bukti pembayaran telah diupload oleh <b><?= htmlspecialchars($po->nama_bukti_bayar ?? 'Staf') ?></b>.
                        Menunggu konfirmasi Team Accounting / Senior Finance (Pak Dirangga) apakah dana sudah masuk (Lunas atau DP).
                        <a href="<?= htmlspecialchars($po->doc_cro_bukti_bayar) ?>" target="_blank" class="ml-2 font-weight-bold text-primary"><i class="fas fa-external-link-alt mr-1"></i>Lihat Bukti Bayar</a>
                    </div>
                    <?php if (!empty($can_senior_finance)): ?>
                        <button type="button" class="btn btn-sm btn-success font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalFinanceBayar">
                            <i class="fas fa-check-double mr-1"></i> Approve Pembayaran (Lunas / DP)
                        </button>
                    <?php endif; ?>
                </div>
            <?php elseif (strtolower(trim((string)($po->finance_bayar_status ?? ''))) === 'ditolak'): ?>
                <div class="mt-2 pt-2 d-flex flex-wrap justify-content-between align-items-center" style="border-top: 1px dashed #dc2626; gap: 10px; font-size: 0.86rem; background: #fef2f2; padding: 10px 12px; border-radius: 8px; color: #991b1b;">
                    <div>
                        <i class="fas fa-times-circle mr-1"></i>
                        <b>PEMBAYARAN DITOLAK ACCOUNTING (<?= htmlspecialchars($po->nama_finance_bayar ?? 'Team Accounting') ?>):</b>
                        "<?= htmlspecialchars($po->finance_bayar_catatan ?: 'Pembayaran belum sesuai / belum masuk') ?>"
                    </div>
                    <div class="d-flex flex-wrap" style="gap: 6px;">
                        <?php if (!empty($can_upload_bukti_bayar)): ?>
                            <button type="button" class="btn btn-sm btn-danger font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalBuktiBayar">
                                <i class="fas fa-upload mr-1"></i> Upload Ulang Bukti Bayar
                            </button>
                        <?php endif; ?>
                        <?php if (!empty($can_senior_finance) && !$isRejectedPo): ?>
                            <button type="button" class="btn btn-sm btn-outline-success font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalFinanceBayar">
                                <i class="fas fa-check-double mr-1"></i> Approve Lunas / DP
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif (!empty($is_waiting_payment)): ?>
                <div class="mt-2 pt-2 d-flex flex-wrap justify-content-between align-items-center" style="border-top: 1px dashed <?= $infoBorder ?>; gap: 10px; font-size: 0.86rem;">
                    <div>
                        <i class="fas fa-money-check-alt mr-1"></i>
                        PO dengan sistem pembayaran <b><?= htmlspecialchars($po->sistem_pembayaran ?: 'DP / Cash') ?></b> telah disetujui <?= htmlspecialchars($finalApproverShort) ?>.
                        Status saat ini: <b>PO dapat di Proses setelah pembayaran</b> (Menunggu Approval Pembayaran Lunas/DP oleh Team Accounting).
                    </div>
                    <div class="d-flex flex-wrap" style="gap: 6px;">
                        <?php if (!empty($can_senior_finance) && !$isRejectedPo): ?>
                            <button type="button" class="btn btn-sm btn-success font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalFinanceBayar">
                                <i class="fas fa-check-double mr-1"></i> Approve Pembayaran (Lunas / DP)
                            </button>
                        <?php endif; ?>
                        <?php if (!empty($can_upload_bukti_bayar)): ?>
                            <button type="button" class="btn btn-sm btn-warning text-dark font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalBuktiBayar">
                                <i class="fas fa-receipt mr-1"></i> Input Bukti Pembayaran
                            </button>
                        <?php endif; ?>
                        <?php if (!empty($can_cancel_unpaid_po)): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalBatalPoBelumDp">
                                <i class="fas fa-ban mr-1"></i> Batalkan PO (DP Belum Diterima)
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif (!empty($po->doc_visilab_pi) && !empty($can_senior_finance) && !$isRejectedPo): ?>
                <div class="mt-2 pt-2 d-flex flex-wrap justify-content-between align-items-center" style="border-top: 1px dashed #7c3aed; gap: 10px; font-size: 0.86rem; background: #faf5ff; padding: 10px 12px; border-radius: 8px; color: #5b21b6;">
                    <div>
                        <i class="fas fa-file-invoice-dollar mr-1"></i>
                        <b>PROFORMA INVOICE (PI) SUDAH TERBIT — MENUNGGU APPROVAL PEMBAYARAN ACCOUNTING:</b>
                        Jika pembayaran customer (Lunas / DP) sudah masuk ke rekening perusahaan, Team Accounting dapat langsung klik tombol Approval di samping.
                    </div>
                    <button type="button" class="btn btn-sm btn-success font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalFinanceBayar">
                        <i class="fas fa-check-double mr-1"></i> Approve Pembayaran (Lunas / DP)
                    </button>
                </div>
            <?php elseif ($sp === 'HOLD PENDING' || ($po->cro_status ?? '') === 'hold_pending'): ?>
                <div class="mt-2 pt-2 d-flex flex-wrap justify-content-between align-items-center" style="border-top: 1px dashed <?= $infoBorder ?>; gap: 10px; font-size: 0.86rem;">
                    <div>
                        <i class="fas fa-pause-circle mr-1"></i>
                        <b>Timer SLA CRO Dijeda</b><?= !empty($po->cro_timer_paused_at) ? (' sejak ' . date('d M Y, H:i', strtotime($po->cro_timer_paused_at)) . ' WIB') : '' ?>
                        (waktu terpakai: <b><?= number_format((float)($cro_active_wait_hours ?? 0), 2) ?> jam kerja</b>).
                        Timer akan otomatis berjalan kembali setelah Marketing melengkapi dokumen PO.
                    </div>
                    <?php if (!$is_gm_locked): ?>
                        <a href="<?= base_url('po_system/edit/' . $id_encrypt) ?>" class="btn btn-sm btn-info text-white font-weight-bold shadow-sm">
                            <i class="fas fa-file-upload mr-1"></i> Lengkapi Dokumen &amp; Lanjutkan ke CRO
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($activeNotes)): ?>
                <div class="mt-2 pt-2" style="border-top: 1px dashed <?= $infoBorder ?>; font-size: 0.86rem;">
                    <?php foreach ($activeNotes as $an): ?>
                        <div class="mb-1">
                            <b><?= htmlspecialchars($an['label']) ?>:</b> "<?= nl2br(htmlspecialchars($an['text'])) ?>"
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="mt-1" style="font-size: 0.82rem; opacity: 0.85;">
                    <i>Belum ada catatan tambahan dari pengaju maupun verifikator.</i>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($po->id_member_afiliasi)): ?>
            <?php
                $afSubtotalDpp = (float)($po->nominal_subtotal ?? 0);
                $afPersen      = isset($po->afiliasi_persen_komisi) ? (float)$po->afiliasi_persen_komisi : (float)($po->persen_komisi_afiliasi ?? 2.0);
                $afNominal     = isset($po->afiliasi_nominal_komisi) ? (float)$po->afiliasi_nominal_komisi : round(($afSubtotalDpp * $afPersen) / 100, 2);
                $afStatusDeal  = $po->afiliasi_status_deal ?? 'Pending';
                $afStatusBayar = $po->afiliasi_status_bayar ?? '';
                $afBadgeClass  = ($afStatusDeal === 'Deal') ? 'badge-success' : (($afStatusDeal === 'Batal') ? 'badge-danger' : 'badge-warning text-dark');
                $afPersenStr   = (fmod($afPersen, 1) == 0) ? number_format($afPersen, 0, ',', '.') : rtrim(rtrim(number_format($afPersen, 2, ',', '.'), '0'), ',');
                $afNavTarget   = (($switch ?? '') === 'accounting') ? 'accounting' : 'marketing';
            ?>
            <div class="mb-4 p-3 rounded shadow-sm bg-white border" style="border-left: 5px solid #4f46e5 !important;">
                <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                    <div>
                        <div class="font-weight-bold text-primary mb-1" style="font-size: 0.92rem;">
                            <i class="fas fa-handshake mr-1"></i> Informasi Visiyosindo Afiliasi
                            <span class="badge <?= $afBadgeClass ?> ml-1">Status Deal: <?= htmlspecialchars($afStatusDeal) ?></span>
                            <?php if ($afStatusDeal === 'Deal' && $afStatusBayar === 'Sudah Ditransfer'): ?>
                                <span class="badge badge-success ml-1"><i class="fas fa-check-double mr-1"></i>Sudah Ditransfer</span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-dark">
                            <strong><?= htmlspecialchars($po->nama_afiliator ?: '-') ?></strong>
                            <?php if (!empty($po->kode_afiliator)): ?>
                                <span class="badge badge-light border ml-1"><?= htmlspecialchars($po->kode_afiliator) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($po->institusi_afiliator)): ?>
                                <span class="text-muted ml-1">&bull; <?= htmlspecialchars($po->institusi_afiliator) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-muted mt-1">
                            Basis DPP: <strong class="text-dark"><?= $fmtRp($afSubtotalDpp) ?></strong>
                            &bull; Komisi: <strong class="text-info"><?= $afPersenStr ?>%</strong> (<strong class="text-success"><?= $fmtRp($afNominal) ?></strong>)
                        </div>
                    </div>
                    <div>
                        <a href="<?= base_url('Member_visiacademy?nav=' . $afNavTarget) ?>" class="btn btn-sm btn-outline-primary font-weight-bold">
                            <i class="fas fa-external-link-alt mr-1"></i> Buka di Visiyosindo Afiliasi
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- TIMELINE & TRACKING BAR WAKTU APPROVAL PO (SLA MONITOR) -->
        <?php
        if (function_exists('renderApprovalTimelineBar')) {
            $croSt = (($po->cro_status ?? '') === 'hold_pending')
                ? 'paused'
                : (($po->cro_status === 'sesuai') ? 'approved'
                    : (($po->cro_status === 'hold_indent') ? 'hold_indent'
                        : (($po->cro_status === 'revisi') ? 'revisi'
                            : (($po->cro_status === 'ditolak') ? 'rejected' : 'pending'))));
            $accSt = ($po->acc_status === 'sesuai') ? 'approved' : (($po->acc_status === 'revisi') ? 'revisi' : (($po->acc_status === 'ditolak') ? 'rejected' : (($po->cro_status === 'sesuai') ? 'pending' : 'waiting_prev')));
            $pjkSt = ($po->pajak_status === 'sesuai') ? 'approved' : (($po->pajak_status === 'revisi') ? 'revisi' : (($po->pajak_status === 'ditolak') ? 'rejected' : (($po->acc_status === 'sesuai') ? 'pending' : 'waiting_prev')));
            $gmSt  = ($po->gm_status === 'disetujui') ? 'approved' : (($po->gm_status === 'ditolak') ? 'rejected' : (($po->pajak_status === 'sesuai') ? 'pending' : 'waiting_prev'));

            $poTimelineStages = [
                [
                    'label'            => '1. Verifikasi CRO',
                    'approver'         => !empty($po->nama_kroscek) ? $po->nama_kroscek : 'Syarifah Annisa (CRO)',
                    'role'             => 'Customer Relationship Officer',
                    'status'           => $croSt,
                    'timestamp'        => $po->cro_date ?? null,
                    'prev_timestamp'   => $po->created_at ?? $po->tanggal_po,
                    'is_paused'        => !empty($is_cro_paused),
                    'paused_at'        => $po->cro_timer_paused_at ?? ($po->cro_date ?? null),
                    'override_seconds' => isset($cro_active_wait_hours) ? (int)round(((float)$cro_active_wait_hours) * 3600) : null,
                    'alasan_terlambat' => $po->cro_alasan_terlambat ?? null
                ],
                [
                    'label'            => $is_visilab_flow ? '2. Admin Visilab (Adm & Invoice)' : '2. Verifikasi Accounting',
                    'approver'         => !empty($po->nama_acc) ? $po->nama_acc : ($is_visilab_flow ? 'Admin Visilab' : 'Dirangga Madali / Mulia'),
                    'role'             => $is_visilab_flow ? 'Administrasi & Invoice Visilab' : 'Accounting & Finance',
                    'status'           => $accSt,
                    'timestamp'        => $po->acc_date ?? null,
                    'prev_timestamp'   => $po->cro_date ?: ($po->created_at ?? $po->tanggal_po),
                    'alasan_terlambat' => $po->acc_alasan_terlambat ?? null
                ],
                [
                    'label'            => $is_visilab_flow ? '3. Faktur Pajak (Pak Azhari)' : '3. Verifikasi Pajak',
                    'approver'         => !empty($po->nama_pajak) ? $po->nama_pajak : 'Azhari Pratama',
                    'role'             => 'Tax Officer',
                    'status'           => $pjkSt,
                    'timestamp'        => $po->pajak_date ?? null,
                    'prev_timestamp'   => $po->acc_date ?: ($po->cro_date ?: ($po->created_at ?? $po->tanggal_po)),
                    'alasan_terlambat' => $po->pajak_alasan_terlambat ?? null
                ],
                [
                    'label'            => $is_visilab_flow ? '4. Approval Manager Visilab' : '4. Approval GM',
                    'approver'         => !empty($po->nama_gm) ? $po->nama_gm : ($is_visilab_flow ? 'Mega Ratu (Bu Mega)' : 'Yolanda Pratiwi'),
                    'role'             => $is_visilab_flow ? 'Manager Visilab' : 'General Manager',
                    'status'           => $gmSt,
                    'timestamp'        => $po->gm_date ?? null,
                    'prev_timestamp'   => $po->pajak_date ?: ($po->acc_date ?: ($po->cro_date ?: ($po->created_at ?? $po->tanggal_po))),
                    'alasan_terlambat' => $po->gm_alasan_terlambat ?? null
                ],
            ];
            echo renderApprovalTimelineBar(
                $is_visilab_flow
                    ? 'Tracking Waktu & Kecepatan Approval PO Visilab (CRO ➔ Admin Visilab ➔ Pak Azhari ➔ Manager Visilab Bu Mega)'
                    : 'Tracking Waktu & Kecepatan Approval PO (CRO ➔ ACC ➔ Pajak ➔ GM)',
                $poTimelineStages,
                $po->created_at ?? $po->tanggal_po,
                !empty($po->nama_pembuat) ? $po->nama_pembuat : ($po->nama_sales ?? 'Sales / Marketing')
            );
        }
        ?>

        <!-- CARD 1: INFORMASI PO, CUSTOMER & TRANSAKSI -->
        <div class="card-modern">
            <div class="card-header-modern">
                <h6><i class="fas fa-id-card"></i> 1. Informasi Lengkap PO & Customer</h6>
            </div>
            <div class="card-body p-4">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <span class="text-label">Nama Customer / Pelanggan</span>
                        <div class="text-value"><?= htmlspecialchars($po->nama_customer) ?></div>
                    </div>
                    <div class="col-md-5 mb-3">
                        <span class="text-label">Alamat Customer</span>
                        <div class="text-value"><?= nl2br(htmlspecialchars($po->alamat_customer ?: '-')) ?></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <span class="text-label">NPWP Customer</span>
                        <div class="text-value"><?= htmlspecialchars($po->npwp_customer ?: '-') ?></div>
                    </div>
                </div>

                <div class="row pt-2 border-top">
                    <div class="col-md-6 mb-3">
                        <span class="text-label">Alamat Pengiriman Barang</span>
                        <div class="text-value"><?= nl2br(htmlspecialchars($po->alamat_pengiriman ?: '-')) ?></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <span class="text-label">PIC Penerima Barang</span>
                        <div class="text-value">
                            <b><?= htmlspecialchars($po->pic_penerima_nama ?: '-') ?></b><br>
                            <small class="text-muted"><i class="fas fa-phone mr-1"></i><?= htmlspecialchars($po->pic_penerima_nohp ?: '-') ?></small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <span class="text-label">PIC Penagihan / Keuangan</span>
                        <div class="text-value">
                            <b><?= htmlspecialchars($po->pic_penagihan_nama ?: '-') ?></b><br>
                            <small class="text-muted"><i class="fas fa-phone mr-1"></i><?= htmlspecialchars($po->pic_penagihan_nohp ?: '-') ?></small>
                        </div>
                    </div>
                </div>

                <div class="row pt-2 border-top">
                    <div class="col-md-3 mb-3">
                        <span class="text-label">Sistem Pembayaran</span>
                        <div class="text-value">
                            <span class="badge badge-info"><?= htmlspecialchars($po->sistem_pembayaran ?: 'Cash') ?></span>
                            <?php if ($po->sistem_pembayaran === 'Cicilan'): ?>
                                <?php
                                    $dpTipe = $po->cicilan_dp_tipe ?? 'persen';
                                    $dpPersen = (float)($po->cicilan_dp_persen ?? 0);
                                    $dpNominal = (float)($po->cicilan_dp_nominal ?? 0);
                                    $totalRef = (float)($po->nominal_total_akhir ?: $po->nominal_po ?: 0);
                                    if ($dpNominal <= 0 && $dpPersen > 0 && $totalRef > 0) {
                                        $dpNominal = round(($dpPersen / 100) * $totalRef, 2);
                                    }
                                    $dpPersenStr = rtrim(rtrim(number_format($dpPersen, 2, ',', '.'), '0'), ',');
                                    $dpNominalStr = $fmtRp($dpNominal);
                                ?>
                                <small class="d-block text-muted mt-1">
                                    <?php if ($dpTipe === 'nominal'): ?>
                                        DP: <b><?= $dpNominalStr ?></b> (<?= $dpPersenStr ?>%)
                                    <?php else: ?>
                                        DP: <b><?= $dpPersenStr ?>%</b> (<?= $dpNominalStr ?>)
                                    <?php endif; ?>
                                    | <?= (int)$po->cicilan_kali ?>x Cicilan
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <span class="text-label">Sistem Perpajakan</span>
                        <div class="text-value">
                            <span class="badge badge-primary"><?= htmlspecialchars($po->sistem_perpajakan ?: 'PPN') ?></span>
                            <small class="d-block text-muted">NPWP/KTP: <?= htmlspecialchars($po->no_npwp_ktp ?: '-') ?></small>
                            <small class="d-block text-muted">Faktur: <?= htmlspecialchars($po->info_pengiriman_faktur ?: '-') ?></small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <span class="text-label">Dokumen Pembayaran</span>
                        <div class="text-value">
                            <b><?= htmlspecialchars($po->dokumen_pembayaran_tipe ?: 'Hardfile') ?></b>
                            <small class="d-block text-muted">Lampiran: <?= htmlspecialchars($po->dokumen_dilampirkan ?: '-') ?></small>
                            <?php
                                $hasSyaratFaktur = stripos((string)($po->dokumen_dilampirkan ?? ''), 'Syarat Pembayaran') !== false;
                            ?>
                            <div class="mt-1">
                                <?php if ($hasSyaratFaktur): ?>
                                    <span class="badge badge-primary" style="white-space: normal; text-align: left;">
                                        <i class="fas fa-check-square mr-1"></i> Pembayaran Faktur Pajak sbg Syarat Pembayaran
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-light border text-muted" style="white-space: normal; text-align: left;">
                                        Faktur Pajak Bukan Syarat Pembayaran
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <span class="text-label">Ongkos Kirim Ditanggung</span>
                        <div class="text-value">
                            <span class="badge badge-secondary"><?= htmlspecialchars($po->ongkir_ditanggung ?: 'PERUSAHAAN') ?></span>
                            <small class="d-block text-muted">Nominal Ongkir: <?= $fmtRp($po->nominal_ongkir ?? 0) ?></small>
                        </div>
                    </div>
                </div>

                <!-- Link Dokumen Pengajuan -->
                <div class="row pt-2 border-top">
                    <div class="col-md-4 mb-2">
                        <span class="text-label">Link Dokumen PO Customer</span>
                        <?php if (!empty($po->link_po_customer) || !empty($po->file_po)): ?>
                            <a href="<?= htmlspecialchars($po->link_po_customer ?: $po->file_po) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-external-link-alt mr-1"></i> Buka Lembar PO Customer
                            </a>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 mb-2">
                        <span class="text-label">Link Penawaran / SPH</span>
                        <?php if (!empty($po->link_penawaran)): ?>
                            <a href="<?= htmlspecialchars($po->link_penawaran) ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-external-link-alt mr-1"></i> Buka Surat Penawaran
                            </a>
                        <?php else: ?>
                            <span class="text-muted font-italic">Tidak dilampirkan</span>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 mb-2">
                        <span class="text-label">Link Approval Harga Khusus</span>
                        <?php if (!empty($po->link_approval_harga)): ?>
                            <a href="<?= htmlspecialchars($po->link_approval_harga) ?>" target="_blank" class="btn btn-sm btn-outline-warning">
                                <i class="fas fa-external-link-alt mr-1"></i> Buka Approval Harga
                            </a>
                        <?php else: ?>
                            <span class="text-muted font-italic">Tidak ada diskon khusus</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARD 2: RINCIAN BARANG & KALKULASI TOTAL -->
        <div class="card-modern">
            <div class="card-header-modern d-flex justify-content-between align-items-center">
                <h6><i class="fas fa-boxes"></i> 2. Rincian Barang / Modalitas (Integrasi Stok Inventory)</h6>
                <?php
                $isPoRejected = ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak');
                if (!empty($items) && !empty($can_update_inden) && !$isPoRejected):
                ?>
                    <?php if (!empty($count_indent) && $count_indent > 0): ?>
                        <button type="button" class="btn btn-sm btn-warning text-dark font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalUpdateBarangInden">
                            <i class="fas fa-truck-loading mr-1"></i> Update Status Barang Inden (<?= $count_indent ?> Item)
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" data-toggle="modal" data-target="#modalUpdateBarangInden">
                            <i class="fas fa-sliders-h mr-1"></i> Update Qty Ready / Inden
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-items mb-0">
                        <thead>
                            <tr>
                                <th style="width: 4%; text-align: center;">No</th>
                                <th>Nama Barang (Type, Ukuran, Warna)</th>
                                <th style="width: 14%; text-align: right;">Harga Satuan</th>
                                <th style="width: 8%; text-align: center;">Qty</th>
                                <th style="width: 8%;">Satuan</th>
                                <th style="width: 15%; text-align: right;">Total Harga</th>
                                <th style="width: 18%; text-align: center;">Status Pemenuhan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($items)): ?>
                                <?php $no = 1; foreach ($items as $it): ?>
                                    <tr>
                                        <td class="text-center font-weight-bold"><?= $no++ ?></td>
                                        <td>
                                            <span class="font-weight-bold text-dark"><?= htmlspecialchars($it->nama_barang) ?></span>
                                            <?php if (Md_po_system::isItemNameVisilab($it->nama_barang ?? '', $it->tipe_barang ?? '')): ?>
                                                <span class="badge text-white ml-1" style="background: #7c3aed; font-size: 0.7rem;" title="Terdeteksi sebagai unit/produk Visilab"><i class="fas fa-flask mr-1"></i>Unit Visilab</span>
                                            <?php endif; ?>
                                            <?php if (!empty($it->catatan)): ?>
                                                <small class="d-block text-muted">Spesifikasi: <?= htmlspecialchars($it->catatan) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right"><?= $fmtRp($it->harga_satuan) ?></td>
                                        <td class="text-center font-weight-bold"><?= (float)$it->qty ?></td>
                                        <td><?= htmlspecialchars($it->satuan) ?></td>
                                        <td class="text-right font-weight-bold text-primary"><?= $fmtRp($it->total_harga) ?></td>
                                        <td class="text-center">
                                            <?php
                                            $qInfo = Md_po_system::resolveItemQty($it);
                                            $satItem = htmlspecialchars($it->satuan ?: 'Unit');
                                            ?>
                                            <?php if ($qInfo['state'] === 'partial'): ?>
                                                <span class="badge badge-info px-2 py-1">
                                                    <i class="fas fa-check-circle mr-1"></i> Ready <?= (float)$qInfo['qty_ready'] ?> / <?= (float)$qInfo['qty_total'] ?> <?= $satItem ?>
                                                </span>
                                                <span class="badge badge-warning text-dark px-2 py-1 mt-1 d-inline-block">
                                                    <i class="fas fa-hourglass-half mr-1"></i> Inden: <?= (float)$qInfo['qty_indent'] ?> <?= $satItem ?>
                                                </span>
                                                <?php if (!empty($it->tanggal_ready)): ?>
                                                    <small class="d-block text-muted mt-1"><i class="fas fa-calendar-alt mr-1"></i> Tgl/Est: <?= date('d/m/Y', strtotime($it->tanggal_ready)) ?></small>
                                                <?php endif; ?>
                                            <?php elseif ($qInfo['state'] === 'indent'): ?>
                                                <span class="badge badge-warning text-dark px-2 py-1">
                                                    <i class="fas fa-hourglass-half mr-1"></i> Inden (0 / <?= (float)$qInfo['qty_total'] ?> <?= $satItem ?>)
                                                </span>
                                                <?php if (!empty($it->tanggal_ready)): ?>
                                                    <small class="d-block text-muted mt-1"><i class="fas fa-calendar-alt mr-1"></i> Est: <?= date('d/m/Y', strtotime($it->tanggal_ready)) ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge badge-success px-2 py-1">
                                                    <i class="fas fa-check-circle mr-1"></i> Ready (<?= (float)$qInfo['qty_ready'] ?> / <?= (float)$qInfo['qty_total'] ?> <?= $satItem ?>)
                                                </span>
                                                <?php if (!empty($it->tanggal_ready)): ?>
                                                    <small class="d-block text-muted mt-1"><i class="fas fa-calendar-check mr-1"></i> Tgl: <?= date('d/m/Y', strtotime($it->tanggal_ready)) ?></small>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <?php if (!empty($it->catatan_item)): ?>
                                                <small class="d-block text-muted font-italic mt-1"><i class="fas fa-info-circle mr-1"></i> <?= htmlspecialchars($it->catatan_item) ?></small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-3">Tidak ada rincian item (Nominal global tercatat).</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Footer Summary Breakdown -->
                <div class="p-3 bg-light border-top">
                    <div class="row justify-content-end">
                        <div class="col-md-5">
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-muted">Subtotal Barang:</span>
                                <span class="font-weight-bold"><?= $fmtRp($po->nominal_subtotal ?? $po->nominal_po) ?></span>
                            </div>
                            <?php if (in_array(($po->sistem_perpajakan ?? 'PPN'), ['PPN', 'ENDORSEMENT'])): ?>
                                <div class="d-flex justify-content-between py-1">
                                    <span class="text-muted"><?= ($po->sistem_perpajakan === 'ENDORSEMENT') ? 'Pajak (11%):' : 'PPN (11%):' ?></span>
                                    <span class="font-weight-bold"><?= $fmtRp($po->nominal_ppn ?? 0) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($po->nominal_ongkir) && $po->nominal_ongkir > 0): ?>
                                <div class="d-flex justify-content-between py-1">
                                    <span class="text-muted">Ongkos Kirim (<?= htmlspecialchars($po->ongkir_ditanggung) ?>):</span>
                                    <span class="font-weight-bold"><?= $fmtRp($po->nominal_ongkir) ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between py-2 border-top mt-1" style="font-size: 1.15rem;">
                                <span class="font-weight-bold text-dark">TOTAL AKHIR:</span>
                                <span class="font-weight-bold text-primary"><?= $fmtRp($po->nominal_total_akhir ?: $po->nominal_po) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PANEL PENENTUAN JALUR PO UNIT VISILAB (KHUSUS CRO & INFO ALUR VISILAB) -->
                <?php if ($is_visilab_flow): ?>
                    <div class="p-3 border-top" style="background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%); border-top: 2px solid #c4b5fd !important;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                            <div>
                                <div class="font-weight-bold" style="color: #5b21b6; font-size: 0.92rem;">
                                    <i class="fas fa-flask mr-1"></i> PO Diproses melalui Alur Unit Visilab
                                    <span class="badge text-white ml-1 px-2 py-1" style="background: #6d28d9; font-size: 0.74rem;">
                                        <i class="fas fa-check-circle mr-1"></i> Diberitahukan ke Grup Visilab
                                    </span>
                                </div>
                                <div class="small text-dark mt-1">
                                    Alur Proses: <b>CRO</b> ➔ <b>Admin Visilab</b> (Cek Administrasi &amp; Invoice) ➔ <b>Pak Azhari</b> (Faktur Pajak) ➔ <b>Manager Visilab Bu Mega</b> (Approval Akhir) ➔ <b>Grup Gudang</b>.
                                    <?php if (!empty($po->visilab_notified_at)): ?>
                                        <span class="d-block text-muted mt-1">
                                            <i class="far fa-clock mr-1"></i>Dialihkan oleh <b><?= htmlspecialchars($po->nama_visilab_notifier ?? ($po->nama_kroscek ?? 'CRO')) ?></b> pada <?= date('d M Y, H:i', strtotime($po->visilab_notified_at)) ?> WIB
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($can_cro && !$is_gm_locked && !$isPoRejected): ?>
                                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                    <button type="button" class="btn btn-sm text-white font-weight-bold shadow-sm" style="background: #7c3aed; border-radius: 8px;" data-toggle="modal" data-target="#modalKirimVisilab">
                                        <i class="fas fa-bell mr-1"></i> Kirim Ulang Pemberitahuan Grup Visilab
                                    </button>
                                    <?php if (($po->acc_status ?? '') !== 'sesuai'): ?>
                                        <form action="<?= base_url('po_system/alihkan_ke_visilab') ?>" method="post" class="d-inline" onsubmit="return confirm('Kembalikan PO ini ke jalur reguler (Accounting ➔ Pajak ➔ GM)?');">
                                            <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                                            <input type="hidden" name="aksi" value="batalkan">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary font-weight-bold" style="border-radius: 8px;">
                                                <i class="fas fa-undo mr-1"></i> Kembalikan ke Jalur Reguler
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ((!empty($can_switch_visilab) || $can_cro) && !$is_gm_locked && !$isPoRejected): ?>
                    <div class="p-3 border-top" style="background: #f5f3ff; border-top: 2px dashed #c4b5fd !important;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                            <div>
                                <label class="mb-1 d-flex align-items-center font-weight-bold" style="cursor: pointer; color: #5b21b6; font-size: 0.9rem;">
                                    <input type="checkbox" id="chkCroProsesVisilab" class="mr-2" style="transform: scale(1.2);" <?= !empty($has_visilab_item_hint) ? 'checked' : '' ?>>
                                    <i class="fas fa-flask mr-1"></i> Barang yang di-PO adalah Unit Visilab — PO Diproses Visilab
                                </label>
                                <div class="small text-muted">
                                    <?php if (!empty($has_visilab_item_hint)): ?>
                                        <span class="font-weight-bold" style="color: #6d28d9;"><i class="fas fa-info-circle mr-1"></i>Terdeteksi item terkait Visilab.</span>
                                    <?php endif; ?>
                                    Centang jika PO ini dialihkan ke alur Visilab (Admin Visilab ➔ Pak Azhari ➔ Bu Mega). Jika PO campuran / package bundling yang tetap diproses reguler oleh CRO, biarkan tidak dicentang.
                                </div>
                            </div>
                            <div id="wrapBtnNotifVisilab" style="<?= !empty($has_visilab_item_hint) ? '' : 'display: none;' ?>">
                                <button type="button" id="btnNotifGrupVisilab" class="btn btn-sm text-white font-weight-bold shadow-sm" style="background: #7c3aed; border-radius: 8px; padding: 7px 14px;" data-toggle="modal" data-target="#modalKirimVisilab">
                                    <i class="fas fa-bell mr-1"></i> Pemberitahuan Proses ke Grup Visilab
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- CARD 3: ALUR 4-STAGE MULTI-TIER APPROVAL -->
        <div class="card-modern">
            <div class="card-header-modern">
                <h6>
                    <i class="fas fa-check-double"></i>
                    <?= $is_visilab_flow
                        ? '3. Alur Proses PO Visilab (CRO ➔ Admin Visilab ➔ Pajak Pak Azhari ➔ Manager Visilab Bu Mega)'
                        : '3. Alur Verifikasi & Persetujuan Bertingkat (CRO ➔ ACC ➔ PAJAK ➔ GM)' ?>
                </h6>
            </div>
            <div class="card-body p-4">
                <div class="row">

                    <!-- TAHAP 1: APPROVAL CRO -->
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="approval-step-box <?= ($po->cro_status === 'sesuai') ? 'approved' : (in_array($po->cro_status, ['hold_indent', 'revisi', 'ditolak']) ? 'rejected' : 'pending') ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold text-primary">1. Tahap CRO</span>
                                <?php if ($po->cro_status === 'sesuai'): ?>
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Sesuai</span>
                                <?php elseif ($po->cro_status === 'hold_pending'): ?>
                                    <span class="badge badge-info"><i class="fas fa-pause-circle"></i> Hold Pending</span>
                                <?php elseif ($po->cro_status === 'hold_indent'): ?>
                                    <span class="badge badge-warning text-dark"><i class="fas fa-pause"></i> Indent</span>
                                <?php elseif ($po->cro_status === 'revisi'): ?>
                                    <span class="badge badge-warning text-dark"><i class="fas fa-undo"></i> Revisi</span>
                                <?php elseif ($po->cro_status === 'ditolak'): ?>
                                    <span class="badge badge-danger"><i class="fas fa-times"></i> Ditolak</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Menunggu</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.82rem;" class="mb-3">
                                <div><b>Kelengkapan:</b> <?= htmlspecialchars($po->cro_cek_data ?: '-') ?></div>
                                <div><b>Cek Piutang:</b> <?= htmlspecialchars($po->cro_cek_piutang ?: '-') ?></div>
                                <div><b>Stok Gudang:</b> <span class="text-primary font-weight-bold"><?= htmlspecialchars($po->cro_cek_stok ?: '-') ?></span></div>
                                <?php if (!empty($is_cro_paused)): ?>
                                    <div class="small mt-1 px-2 py-1 rounded" style="background:#ecfeff; border:1px solid #a5f3fc; color:#155e75;">
                                        <i class="fas fa-pause-circle mr-1"></i><b>Timer Dijeda</b> (Terpakai: <?= number_format((float)($cro_active_wait_hours ?? 0), 2) ?> jam kerja)
                                    </div>
                                <?php elseif (!empty($po->cro_timer_elapsed_sec) && (int)$po->cro_timer_elapsed_sec > 0): ?>
                                    <div class="small mt-1 px-2 py-1 rounded" style="background:#f8fafc; border:1px solid #cbd5e1; color:#334155;">
                                        <i class="fas fa-stopwatch mr-1"></i><b>Durasi Aktif CRO:</b> <?= number_format((float)($cro_active_wait_hours ?? 0), 2) ?> jam kerja
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($po->cro_link_pjb)): ?>
                                    <div><a href="<?= htmlspecialchars($po->cro_link_pjb) ?>" target="_blank" class="text-info"><i class="fas fa-link mr-1"></i>Link PJB</a></div>
                                <?php endif; ?>
                                <?php if (!empty($po->cro_catatan)): ?>
                                    <div class="text-muted font-italic mt-1">"<?= htmlspecialchars($po->cro_catatan) ?>"</div>
                                <?php endif; ?>
                                <?php if (!empty($po->cro_alasan_terlambat)): ?>
                                    <div class="small mt-1 px-2 py-1 rounded" style="background:#fff1f2; border:1px solid #fecdd3; color:#9f1239;">
                                        <i class="fas fa-exclamation-circle mr-1"></i><b>Alasan Terlambat:</b> <?= htmlspecialchars($po->cro_alasan_terlambat) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($po->cro_date)): ?>
                                    <small class="text-muted d-block mt-2"><i class="fas fa-user-check mr-1"></i><?= htmlspecialchars($po->nama_kroscek ?? 'CRO') ?> (<?= date('d/m/y H:i', strtotime($po->cro_date)) ?>)</small>
                                <?php endif; ?>
                            </div>

                            <?php if ($can_cro): ?>
                                <?php if ($is_gm_locked): ?>
                                    <button type="button" class="btn btn-sm btn-light border btn-block text-muted" disabled title="PO sudah disetujui General Manager">
                                        <i class="fas fa-lock mr-1"></i> Terkunci (Approved GM)
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-block" data-toggle="modal" data-target="#modalCro">
                                        <i class="fas fa-edit mr-1"></i> Verifikasi CRO
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- TAHAP 2: APPROVAL ACCOUNTING / ADMIN VISILAB -->
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="approval-step-box <?= ($po->acc_status === 'sesuai') ? 'approved' : (in_array($po->acc_status, ['ditolak', 'revisi']) ? 'rejected' : 'pending') ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold" style="color: <?= $is_visilab_flow ? '#6d28d9' : '#2563eb' ?>;">
                                    <?= $is_visilab_flow ? '2. Admin Visilab' : '2. Accounting' ?>
                                </span>
                                <?php if ($po->acc_status === 'sesuai'): ?>
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Sesuai</span>
                                <?php elseif ($po->acc_status === 'revisi'): ?>
                                    <span class="badge badge-warning text-dark"><i class="fas fa-undo"></i> Revisi</span>
                                <?php elseif ($po->acc_status === 'ditolak'): ?>
                                    <span class="badge badge-danger"><i class="fas fa-times"></i> Ditolak</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Menunggu</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.82rem;" class="mb-3">
                                <div><b><?= $is_visilab_flow ? 'Cek Adm & Harga:' : 'Cek Harga:' ?></b> <?= htmlspecialchars($po->acc_cek_harga ?: '-') ?></div>
                                <div><b>Sistem Harga:</b> <?= htmlspecialchars($po->acc_sistem_harga ?: '-') ?></div>
                                <div><b>Sistem Bayar:</b> <?= htmlspecialchars($po->acc_sistem_pembayaran ?: '-') ?></div>
                                <?php
                                    $piGateUrl      = base_url('po_system/akses_dokumen/pi/' . $id_encrypt);
                                    $invoiceGateUrl = base_url('po_system/akses_dokumen/invoice/' . $id_encrypt);
                                    $docMktBlocked  = !empty($is_doc_marketing_blocked);
                                ?>
                                <?php if (!empty($po->doc_visilab_pi) || !empty($requires_payment)): ?>
                                    <div><b>Proforma Invoice (PI):</b>
                                        <?php if (empty($po->doc_visilab_pi)): ?>
                                            <span class="text-muted">Belum terbit</span>
                                        <?php elseif ($docMktBlocked): ?>
                                            <span class="badge badge-light border text-muted"><i class="fas fa-lock mr-1"></i>Terkunci (Khusus)</span>
                                        <?php else: ?>
                                            <a href="<?= $piGateUrl ?>" target="_blank" class="text-info font-weight-bold"><i class="fas fa-lock mr-1"></i>Lihat PI</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($is_visilab_flow && (!$is_visilab_tempo || !empty($po->doc_acc_invoice))): ?>
                                    <div><b>Invoice Final:</b>
                                        <?php if (empty($po->doc_acc_invoice)): ?>
                                            <span class="text-muted">Belum diinput</span>
                                        <?php elseif ($docMktBlocked): ?>
                                            <span class="badge badge-light border text-muted"><i class="fas fa-lock mr-1"></i>Terkunci (Khusus)</span>
                                        <?php else: ?>
                                            <a href="<?= $invoiceGateUrl ?>" target="_blank" class="text-primary font-weight-bold"><i class="fas fa-lock mr-1"></i>Lihat Invoice</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div><b>Syarat Faktur:</b> <?= $hasSyaratFaktur ? '<span class="badge badge-warning text-dark font-weight-bold"><i class="fas fa-exclamation-circle mr-1"></i>WAJIB FAKTUR</span>' : '<span class="text-muted">Bukan Syarat</span>' ?></div>
                                <?php if (!empty($po->acc_catatan)): ?>
                                    <div class="text-muted font-italic mt-1">"<?= htmlspecialchars($po->acc_catatan) ?>"</div>
                                <?php endif; ?>
                                <?php if (!empty($po->acc_alasan_terlambat)): ?>
                                    <div class="small mt-1 px-2 py-1 rounded" style="background:#fff1f2; border:1px solid #fecdd3; color:#9f1239;">
                                        <i class="fas fa-exclamation-circle mr-1"></i><b>Alasan Terlambat:</b> <?= htmlspecialchars($po->acc_alasan_terlambat) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($po->acc_date)): ?>
                                    <small class="text-muted d-block mt-2"><i class="fas fa-user-check mr-1"></i><?= htmlspecialchars($po->nama_acc ?? ($is_visilab_flow ? 'Admin Visilab' : 'Accounting')) ?> (<?= date('d/m/y H:i', strtotime($po->acc_date)) ?>)</small>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($can_terbit_pi) && !$isPoRejected && !$is_gm_locked && !empty($requires_payment)): ?>
                                <button type="button" class="btn btn-xs btn-outline-info btn-block mb-2 font-weight-bold" data-toggle="modal" data-target="#modalPi">
                                    <i class="fas fa-file-alt mr-1"></i> <?= !empty($po->doc_visilab_pi) ? 'Update Proforma Invoice (PI)' : 'Terbitkan PI (Proforma Invoice)' ?>
                                </button>
                            <?php endif; ?>

                            <?php if ($can_stage2): ?>
                                <?php if ($is_gm_locked): ?>
                                    <button type="button" class="btn btn-sm btn-light border btn-block text-muted" disabled title="PO sudah disetujui <?= htmlspecialchars($finalApproverLabel) ?>">
                                        <i class="fas fa-lock mr-1"></i> Terkunci (Approved <?= htmlspecialchars($finalApproverShort) ?>)
                                    </button>
                                <?php elseif ($po->cro_status === 'sesuai'): ?>
                                    <button type="button" class="btn btn-sm <?= $is_visilab_flow ? 'text-white font-weight-bold' : 'btn-outline-primary' ?> btn-block" <?= $is_visilab_flow ? 'style="background:#7c3aed;"' : '' ?> data-toggle="modal" data-target="#modalAcc">
                                        <i class="fas <?= $is_visilab_flow ? ($is_visilab_tempo ? 'fa-check-circle' : 'fa-file-invoice') : 'fa-edit' ?> mr-1"></i> <?= $is_visilab_flow ? ($is_visilab_tempo ? 'Cek Adm & Approval (Visilab)' : 'Cek Adm & Invoice (Visilab)') : 'Verifikasi ACC' ?>
                                    </button>
                                <?php elseif ($po->cro_status === 'hold_pending'): ?>
                                    <button type="button" class="btn btn-sm btn-info btn-block text-white" disabled title="Menunggu Marketing melengkapi dokumen (Status: HOLD PENDING)">
                                        <i class="fas fa-pause-circle mr-1"></i> Menunggu Dokumen Marketing
                                    </button>
                                <?php elseif ($po->cro_status === 'hold_indent'): ?>
                                    <button type="button" class="btn btn-sm btn-secondary btn-block text-white" disabled title="Menunggu stok gudang ready (Status: HOLD / INDENT)">
                                        <i class="fas fa-pause-circle mr-1"></i> Menunggu Stok Ready
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-light border btn-block text-muted" disabled title="Menunggu persetujuan tahap CRO">
                                        <i class="fas fa-lock mr-1"></i> Menunggu Tahap CRO
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- TAHAP 3: APPROVAL PAJAK -->
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="approval-step-box <?= ($po->pajak_status === 'sesuai') ? 'approved' : (in_array($po->pajak_status, ['ditolak', 'revisi']) ? 'rejected' : 'pending') ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold text-primary"><?= $is_visilab_flow ? '3. Pajak (Pak Azhari)' : '3. Pajak (Tax)' ?></span>
                                <?php if ($po->pajak_status === 'sesuai'): ?>
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Sesuai</span>
                                <?php elseif ($po->pajak_status === 'revisi'): ?>
                                    <span class="badge badge-warning text-dark"><i class="fas fa-undo"></i> Revisi</span>
                                <?php elseif ($po->pajak_status === 'ditolak'): ?>
                                    <span class="badge badge-danger"><i class="fas fa-times"></i> Ditolak</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Menunggu</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.82rem;" class="mb-3">
                                <div><b>Cek Pajak:</b> <?= htmlspecialchars($po->pajak_cek_pajak ?: '-') ?></div>
                                <div><b>Sistem Pajak:</b> <?= htmlspecialchars($po->pajak_sistem_perpajakan ?: '-') ?></div>
                                <div><b>Faktur Syarat Bayar:</b> <?= $hasSyaratFaktur ? '<span class="badge badge-danger font-weight-bold"><i class="fas fa-exclamation-triangle mr-1"></i>WAJIB SEBAGAI SYARAT</span>' : '<span class="badge badge-light border text-muted">Bukan Syarat</span>' ?></div>
                                <?php if (!empty($po->pajak_link_approval_faktur)): ?>
                                    <div><a href="<?= htmlspecialchars($po->pajak_link_approval_faktur) ?>" target="_blank" class="text-info"><i class="fas fa-link mr-1"></i>Link Faktur Pajak</a></div>
                                <?php endif; ?>
                                <?php if (!empty($po->pajak_catatan)): ?>
                                    <div class="text-muted font-italic mt-1">"<?= htmlspecialchars($po->pajak_catatan) ?>"</div>
                                <?php endif; ?>
                                <?php if (!empty($po->pajak_alasan_terlambat)): ?>
                                    <div class="small mt-1 px-2 py-1 rounded" style="background:#fff1f2; border:1px solid #fecdd3; color:#9f1239;">
                                        <i class="fas fa-exclamation-circle mr-1"></i><b>Alasan Terlambat:</b> <?= htmlspecialchars($po->pajak_alasan_terlambat) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($po->pajak_date)): ?>
                                    <small class="text-muted d-block mt-2"><i class="fas fa-user-check mr-1"></i><?= htmlspecialchars($po->nama_pajak ?? 'Pak Azhari') ?> (<?= date('d/m/y H:i', strtotime($po->pajak_date)) ?>)</small>
                                <?php endif; ?>
                            </div>

                            <?php if ($can_pajak): ?>
                                <?php if ($is_gm_locked): ?>
                                    <button type="button" class="btn btn-sm btn-light border btn-block text-muted" disabled title="PO sudah disetujui <?= htmlspecialchars($finalApproverLabel) ?>">
                                        <i class="fas fa-lock mr-1"></i> Terkunci (Approved <?= htmlspecialchars($finalApproverShort) ?>)
                                    </button>
                                <?php elseif ($po->acc_status === 'sesuai'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-block" data-toggle="modal" data-target="#modalPajak">
                                        <i class="fas fa-edit mr-1"></i> <?= $is_visilab_flow ? 'Faktur Pajak (Pak Azhari)' : 'Verifikasi Pajak' ?>
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-light border btn-block text-muted" disabled title="Menunggu persetujuan tahap <?= $is_visilab_flow ? 'Admin Visilab' : 'Accounting' ?>">
                                        <i class="fas fa-lock mr-1"></i> <?= $is_visilab_flow ? 'Menunggu Admin Visilab' : 'Menunggu Tahap ACC' ?>
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- TAHAP 4: APPROVAL FINAL (GENERAL MANAGER / MANAGER VISILAB BU MEGA) -->
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="approval-step-box <?= ($po->gm_status === 'disetujui') ? 'approved' : (($po->gm_status === 'ditolak') ? 'rejected' : 'pending') ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold" style="color: <?= $is_visilab_flow ? '#6d28d9' : '#2563eb' ?>;">
                                    <?= $is_visilab_flow ? '4. Manager Visilab' : '4. General Manager' ?>
                                </span>
                                <?php if ($po->gm_status === 'disetujui'): ?>
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Disetujui</span>
                                <?php elseif ($po->gm_status === 'ditolak'): ?>
                                    <span class="badge badge-danger"><i class="fas fa-times"></i> Ditolak</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Menunggu</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.82rem;" class="mb-3">
                                <?php if ($is_visilab_flow): ?>
                                    <div><b>Approver Akhir:</b> <span class="font-weight-bold" style="color: #5b21b6;">Bu Mega (Manager Visilab)</span></div>
                                <?php endif; ?>
                                <div><b>Persetujuan PO:</b>
                                    <?php if ($po->gm_status === 'disetujui'): ?>
                                        <?php if (!empty($is_waiting_payment)): ?>
                                            <span class="badge badge-warning text-dark px-2 py-1">🟡 PO dapat di Proses setelah pembayaran</span>
                                        <?php elseif (!empty($is_payment_approved)): ?>
                                            <span class="badge badge-success px-2 py-1">🟢 PO dapat di proses seluruhnya</span>
                                        <?php else: ?>
                                            <span class="badge badge-success px-2 py-1">🟢 PO BISA DIPROSES</span>
                                        <?php endif; ?>
                                    <?php elseif ($po->gm_status === 'ditolak'): ?>
                                        <span class="badge badge-danger px-2 py-1">🔴 PO DITOLAK</span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($po->gm_catatan)): ?>
                                    <div class="text-muted font-italic mt-1">"<?= htmlspecialchars($po->gm_catatan) ?>"</div>
                                <?php endif; ?>
                                <?php if (!empty($po->gm_alasan_terlambat)): ?>
                                    <div class="small mt-1 px-2 py-1 rounded" style="background:#fff1f2; border:1px solid #fecdd3; color:#9f1239;">
                                        <i class="fas fa-exclamation-circle mr-1"></i><b>Alasan Terlambat:</b> <?= htmlspecialchars($po->gm_alasan_terlambat) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($po->gm_date)): ?>
                                    <small class="text-muted d-block mt-2"><i class="fas fa-user-check mr-1"></i><?= htmlspecialchars($po->nama_gm ?? ($is_visilab_flow ? 'Bu Mega' : 'GM')) ?> (<?= date('d/m/y H:i', strtotime($po->gm_date)) ?>)</small>
                                <?php endif; ?>
                            </div>

                            <?php if ($can_stage4): ?>
                                <?php if ($isCancelledBanner): ?>
                                    <button type="button" class="btn btn-sm btn-light border btn-block text-danger font-weight-bold" disabled>
                                        <i class="fas fa-ban mr-1"></i> PO Dibatalkan (DP Belum Diterima)
                                    </button>
                                <?php elseif ($is_gm_locked): ?>
                                    <button type="button" class="btn btn-sm btn-light border btn-block text-success font-weight-bold mb-2" disabled title="PO sudah disetujui <?= htmlspecialchars($finalApproverLabel) ?>">
                                        <i class="fas fa-check-double mr-1"></i> Sudah Disetujui <?= htmlspecialchars($finalApproverShort) ?>
                                    </button>
                                    <?php if (!empty($can_revisi_post_gm)): ?>
                                        <button type="button" class="btn btn-sm btn-warning text-dark btn-block font-weight-bold shadow-sm mb-2" data-toggle="modal" data-target="#modalRevisiPostGm" title="Buka kunci PO ini untuk direvisi (wajib isi alasan revisi)">
                                            <i class="fas fa-undo-alt mr-1"></i> Revisi PO (Pasca-<?= htmlspecialchars($finalApproverShort) ?>)
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-block font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalGmReject" title="Khusus <?= htmlspecialchars($finalApproverLabel) ?>: Batalkan persetujuan dan tolak PO ini">
                                        <i class="fas fa-times-circle mr-1"></i> Tolak PO Ini (<?= $is_visilab_flow ? 'Manager Visilab' : 'Khusus GM' ?>)
                                    </button>
                                <?php elseif ($po->pajak_status === 'sesuai'): ?>
                                    <button type="button" class="btn btn-sm btn-success btn-block font-weight-bold" data-toggle="modal" data-target="#modalGm">
                                        <i class="fas fa-signature mr-1"></i> <?= $is_visilab_flow ? 'Approval Akhir (Bu Mega)' : 'Approval GM' ?>
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-light border btn-block text-muted" disabled title="Menunggu persetujuan tahap Pajak">
                                        <i class="fas fa-lock mr-1"></i> Menunggu Tahap Pajak
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- CARD 3C: TINDAK LANJUT OPERASIONAL KHUSUS PO VISILAB (JASA / BARANG / TLD / TLD SOCA MATA) -->
        <?php if ($is_visilab_flow): ?>
            <?php
                $vJenisCur   = $po->visilab_jenis ?? ($visilab_jenis_effective ?? 'barang');
                $vCustTipe   = $visilab_ops['customer_tipe'] ?? '';
                $vSpStatus   = $visilab_ops['sp_status'] ?? 'belum';
                $vFinSt      = strtolower(trim((string)($po->finance_bayar_status ?? '')));
                $vDanaOk     = !empty($is_payment_approved);
                $vKtpSt      = $visilab_ops['ktp_status'] ?? 'belum';
                $vIsTld      = in_array($vJenisCur, ['tld', 'tld_soca'], true);
            ?>
            <div class="card-modern" style="border-color: #ddd6fe;">
                <div class="card-header-modern flex-wrap" style="background: linear-gradient(135deg, #f5f3ff 0%, #ffffff 100%); gap: 8px;">
                    <h6 style="color: #5b21b6;">
                        <i class="fas fa-flask" style="color: #7c3aed;"></i>
                        3A. Operasional PO Visilab — <?= htmlspecialchars(Md_po_system::getVisilabJenisLabel($vJenisCur)) ?>
                    </h6>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                        <?php if ($vJenisCur === 'jasa'): ?>
                            <a href="<?= base_url('visilab_jadwal') ?>" target="_blank" class="btn btn-xs btn-outline-primary font-weight-bold">
                                <i class="fas fa-calendar-week mr-1"></i> Buka Jadwal Ukes &amp; Upar
                            </a>
                        <?php elseif ($vJenisCur === 'tld_soca'): ?>
                            <a href="<?= base_url('po_visilab/show/permintaan/purchase_order') ?>" target="_blank" class="btn btn-xs btn-outline-primary font-weight-bold">
                                <i class="fas fa-shopping-cart mr-1"></i> Pengajuan PO Aset Visilab
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body p-4">
                    <!-- Ringkasan Kepatuhan Administrasi & Pembayaran Visilab -->
                    <div class="row mb-3">
                        <div class="col-md-3 col-6 mb-2">
                            <span class="text-label">Kategori Customer</span>
                            <div class="text-value" style="font-size: 0.85rem;">
                                <?= $vCustTipe === 'rsud' ? '<span class="badge badge-info">RSUD / Pemerintah</span>' : ($vCustTipe === 'swasta' ? '<span class="badge badge-secondary">Swasta</span>' : '<span class="text-muted">Belum diset CRO</span>') ?>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-2">
                            <span class="text-label">Kelengkapan SP (RSUD)</span>
                            <div class="text-value" style="font-size: 0.85rem;">
                                <?php if ($vSpStatus === 'ecatalog'): ?>
                                    <span class="badge badge-success">SP e-Catalog Lengkap</span>
                                <?php elseif ($vSpStatus === 'manual_ttd'): ?>
                                    <span class="badge badge-success">SP Manual Cap TTD Direktur</span>
                                <?php else: ?>
                                    <span class="text-muted"><?= $vCustTipe === 'swasta' ? 'Non-RSUD' : 'Belum / Tidak Ada' ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-2">
                            <span class="text-label">Proforma Invoice (PI)</span>
                            <div class="text-value" style="font-size: 0.85rem;">
                                <?php if (!empty($po->doc_visilab_pi)): ?>
                                    <?php if (!empty($is_doc_marketing_blocked)): ?>
                                        <span class="badge badge-light border text-muted px-2 py-1"><i class="fas fa-lock mr-1"></i>Terkunci (Khusus)</span>
                                    <?php else: ?>
                                        <a href="<?= base_url('po_system/akses_dokumen/pi/' . $id_encrypt) ?>" target="_blank" class="badge badge-info px-2 py-1"><i class="fas fa-lock mr-1"></i>Lihat PI</a>
                                    <?php endif; ?>
                                <?php elseif (empty($requires_payment)): ?>
                                    <span class="badge badge-light border text-muted">Belum Perlu (<?= htmlspecialchars($po->sistem_pembayaran ?: 'Tempo') ?>)</span>
                                <?php else: ?>
                                    <span class="text-muted">Belum Terbit</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-2">
                            <span class="text-label">Approval Pembayaran (Accounting)</span>
                            <div class="text-value" style="font-size: 0.85rem;">
                                <?php if ($vDanaOk): ?>
                                    <?php $vPayJenis = $payment_approval_jenis ?? Md_po_system::getPaymentApprovalJenis($po); ?>
                                    <span class="badge <?= $vPayJenis === 'dp' ? 'badge-primary' : 'badge-success' ?>">
                                        <i class="fas fa-check-double mr-1"></i><?= htmlspecialchars($payment_approval_label ?? Md_po_system::getPaymentApprovalLabel($po)) ?><?= !empty($po->finance_bayar_nominal) ? ' (' . $fmtRp($po->finance_bayar_nominal) . ')' : '' ?>
                                    </span>
                                    <?php if (!empty($po->doc_finance_bukti_mutasi)): ?>
                                        <a href="<?= htmlspecialchars($po->doc_finance_bukti_mutasi) ?>" target="_blank" class="d-inline-block mt-1 small font-weight-bold text-success"><i class="fas fa-university mr-1"></i>Bukti Mutasi Bank</a>
                                    <?php endif; ?>
                                <?php elseif (!empty($is_payment_pending_finance)): ?>
                                    <span class="badge badge-warning text-dark"><i class="fas fa-clock mr-1"></i>Menunggu Accounting</span>
                                <?php elseif ($vFinSt === 'ditolak'): ?>
                                    <span class="badge badge-danger"><i class="fas fa-times mr-1"></i>Ditolak Accounting</span>
                                <?php else: ?>
                                    <span class="text-muted"><?= ($po->sistem_pembayaran === 'Tempo' && $vCustTipe === 'rsud') ? 'Tempo RSUD' : 'Belum Di-approve' ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($vJenisCur === 'jasa'): ?>
                        <!-- OPERASIONAL PO VISILAB: JASA -->
                        <form action="<?= base_url('po_system/update_operasional_visilab') ?>" method="post" class="p-3 rounded border" style="background: #faf5ff; border-color: #e9d5ff !important;">
                            <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                            <input type="hidden" name="ops_section" value="jasa">
                            <div class="font-weight-bold mb-2" style="color: #5b21b6; font-size: 0.9rem;">
                                <i class="fas fa-tasks mr-1"></i> Tindak Lanjut PO Jasa (Form Customer/Marketing &amp; Jadwal Staff Teknis)
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">1. Pengisian Form Customer / Marketing</label>
                                    <select name="form_status" class="form-control form-control-sm" <?= empty($can_update_visilab_ops) ? 'disabled' : '' ?>>
                                        <option value="belum" <?= (($visilab_ops['form_status'] ?? '') === 'belum') ? 'selected' : '' ?>>Belum Diminta</option>
                                        <option value="diminta" <?= (($visilab_ops['form_status'] ?? '') === 'diminta') ? 'selected' : '' ?>>Sudah Diminta ke Customer/Marketing</option>
                                        <option value="diterima" <?= (($visilab_ops['form_status'] ?? '') === 'diterima') ? 'selected' : '' ?>>Form Sudah Diisi &amp; Diterima</option>
                                    </select>
                                </div>
                                <div class="col-md-8 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Link / Catatan Form Pengujian</label>
                                    <input type="text" name="form_link" class="form-control form-control-sm" placeholder="Link Google Form / Drive atau catatan form..." value="<?= htmlspecialchars($visilab_ops['form_link'] ?? '') ?>" <?= empty($can_update_visilab_ops) ? 'readonly' : '' ?>>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">2. Tanggal Jadwal Staff Teknis</label>
                                    <input type="date" name="jadwal_tanggal" class="form-control form-control-sm" value="<?= htmlspecialchars($visilab_ops['jadwal_tanggal'] ?? '') ?>" <?= empty($can_update_visilab_ops) ? 'readonly' : '' ?>>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Nama Staff Teknis / Penguji</label>
                                    <input type="text" name="jadwal_teknisi" class="form-control form-control-sm" placeholder="Nama staff teknis Visilab..." value="<?= htmlspecialchars($visilab_ops['jadwal_teknisi'] ?? '') ?>" <?= empty($can_update_visilab_ops) ? 'readonly' : '' ?>>
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Catatan Jadwal</label>
                                    <input type="text" name="jadwal_catatan" class="form-control form-control-sm" placeholder="Lokasi / estimasi waktu..." value="<?= htmlspecialchars($visilab_ops['jadwal_catatan'] ?? '') ?>" <?= empty($can_update_visilab_ops) ? 'readonly' : '' ?>>
                                </div>
                            </div>
                            <?php if (!empty($can_update_visilab_ops)): ?>
                                <div class="d-flex justify-content-between align-items-center flex-wrap mt-2 pt-2 border-top" style="gap: 8px;">
                                    <label class="small mb-0 font-weight-bold text-dark">
                                        <input type="checkbox" name="kirim_notif_grup" value="1" class="mr-1"> Kirim update ke Grup Visilab &amp; Marketing
                                    </label>
                                    <button type="submit" class="btn btn-sm text-white font-weight-bold" style="background: #7c3aed;">
                                        <i class="fas fa-save mr-1"></i> Simpan Progres Jasa
                                    </button>
                                </div>
                            <?php endif; ?>
                        </form>
                    <?php elseif ($vIsTld): ?>
                        <!-- OPERASIONAL PO VISILAB: BARANG TLD & TLD SOCA MATA -->
                        <form action="<?= base_url('po_system/update_operasional_visilab') ?>" method="post" enctype="multipart/form-data" class="p-3 rounded border" style="background: #faf5ff; border-color: #e9d5ff !important;">
                            <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                            <input type="hidden" name="ops_section" value="tld">
                            <input type="hidden" name="notif_event" id="inpTldNotifEvent" value="">
                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 6px;">
                                <div class="font-weight-bold" style="color: #5b21b6; font-size: 0.9rem;">
                                    <i class="fas fa-radiation mr-1"></i> Checklist Operasional <?= $vJenisCur === 'tld_soca' ? 'TLD Soca Mata' : 'TLD' ?>
                                </div>
                                <div>
                                    <?php if (($vDanaOk || $vCustTipe === 'rsud') && $vKtpSt === 'diterima'): ?>
                                        <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i>Dana/Adm &amp; KTP User Lengkap — Siap Diproses</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning text-dark px-2 py-1"><i class="fas fa-info-circle mr-1"></i>Syarat TLD: <?= $vDanaOk ? 'Dana OK' : ($vCustTipe === 'rsud' ? 'RSUD' : 'Tunggu Dana Finance') ?> &bull; KTP User: <?= strtoupper($vKtpSt) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="row">
                                <!-- 1. KTP User -->
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">1. KTP User TLD (Marketing / CRO)</label>
                                    <select name="ktp_status" class="form-control form-control-sm mb-1" <?= empty($can_update_visilab_ops) ? 'disabled' : '' ?>>
                                        <option value="belum" <?= ($vKtpSt === 'belum') ? 'selected' : '' ?>>Belum Diminta</option>
                                        <option value="diminta" <?= ($vKtpSt === 'diminta') ? 'selected' : '' ?>>Sudah Diminta</option>
                                        <option value="diterima" <?= ($vKtpSt === 'diterima') ? 'selected' : '' ?>>Sudah Diterima</option>
                                    </select>
                                    <?php if (!empty($can_update_visilab_ops)): ?>
                                        <input type="file" name="file_ktp_tld" class="form-control-file small mb-1" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                        <input type="url" name="ktp_link" class="form-control form-control-sm" placeholder="Atau link KTP..." value="<?= htmlspecialchars($visilab_ops['ktp_link'] ?? '') ?>">
                                    <?php endif; ?>
                                    <?php if (!empty($visilab_ops['ktp_link'])): ?>
                                        <a href="<?= htmlspecialchars($visilab_ops['ktp_link']) ?>" target="_blank" class="small font-weight-bold text-primary d-inline-block mt-1"><i class="fas fa-id-card mr-1"></i>Lihat KTP User</a>
                                    <?php endif; ?>
                                </div>

                                <!-- 2. Pindah Stok Warehouse -->
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">2. Pindah Stok TLD ke Stok Customer (WH)</label>
                                    <div class="p-2 bg-white rounded border">
                                        <label class="small mb-1 font-weight-bold d-block">
                                            <input type="checkbox" name="wh_pindah_stok" value="1" class="mr-1" <?= !empty($visilab_ops['wh_pindah_stok']) ? 'checked' : '' ?> <?= empty($can_update_visilab_ops) ? 'disabled' : '' ?>>
                                            Stok TLD sudah dipindahkan ke stok customer
                                        </label>
                                        <?php if (!empty($visilab_ops['wh_pindah_stok_by'])): ?>
                                            <small class="text-muted d-block">Oleh: <?= htmlspecialchars($visilab_ops['wh_pindah_stok_by']) ?> (<?= !empty($visilab_ops['wh_pindah_stok_at']) ? date('d/m/y H:i', strtotime($visilab_ops['wh_pindah_stok_at'])) : '' ?>)</small>
                                        <?php endif; ?>
                                        <?php if (!empty($can_admin_visilab) || !empty($can_cro)): ?>
                                            <button type="submit" class="btn btn-xs btn-outline-primary mt-1 font-weight-bold" onclick="document.getElementById('inpTldNotifEvent').value='instruksi_stok_tld';">
                                                <i class="fas fa-bullhorn mr-1"></i> Instruksikan Warehouse (WA Grup)
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- 3. Surat Permohonan Zero Check -->
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">3. Surat Permohonan Zero Check (Admin Visilab)</label>
                                    <?php if (!empty($can_update_visilab_ops)): ?>
                                        <input type="file" name="file_zero_check" class="form-control-file small mb-1" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx">
                                        <input type="url" name="zero_check_link" class="form-control form-control-sm mb-1" placeholder="Atau link Surat Zero Check..." value="<?= htmlspecialchars($visilab_ops['zero_check_link'] ?? '') ?>">
                                    <?php endif; ?>
                                    <?php if (!empty($visilab_ops['zero_check_link'])): ?>
                                        <a href="<?= htmlspecialchars($visilab_ops['zero_check_link']) ?>" target="_blank" class="small font-weight-bold text-info d-inline-block mr-2"><i class="fas fa-file-pdf mr-1"></i>Buka Surat Zero Check</a>
                                    <?php endif; ?>
                                    <?php if (!empty($visilab_ops['zero_check_sent_at'])): ?>
                                        <small class="text-success d-block"><i class="fas fa-check mr-1"></i>Terkirim ke grup (<?= date('d/m/y H:i', strtotime($visilab_ops['zero_check_sent_at'])) ?>)</small>
                                    <?php endif; ?>
                                    <?php if (!empty($can_admin_visilab) || !empty($can_cro)): ?>
                                        <button type="submit" class="btn btn-xs text-white font-weight-bold mt-1" style="background: #6d28d9;" onclick="document.getElementById('inpTldNotifEvent').value='zero_check';">
                                            <i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Kirim Zero Check ke Grup
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($vJenisCur === 'tld_soca'): ?>
                                <!-- 4. Khusus TLD Soca Mata -->
                                <div class="mt-2 pt-2 border-top">
                                    <div class="small font-weight-bold mb-2" style="color: #5b21b6;"><i class="fas fa-sync-alt mr-1"></i> Alur Khusus TLD Soca Mata (WH Ajukan PO TLD ➔ Finance ➔ Admin ➔ Pemesanan Nuklindo)</div>
                                    <div class="row">
                                        <div class="col-md-4 form-group mb-2">
                                            <label class="small font-weight-bold mb-1">A. PO TLD oleh Warehouse</label>
                                            <select name="soca_po_tld_status" class="form-control form-control-sm mb-1" <?= empty($can_update_visilab_ops) ? 'disabled' : '' ?>>
                                                <option value="belum" <?= (($visilab_ops['soca_po_tld_status'] ?? '') === 'belum') ? 'selected' : '' ?>>Belum Diajukan</option>
                                                <option value="diajukan" <?= (($visilab_ops['soca_po_tld_status'] ?? '') === 'diajukan') ? 'selected' : '' ?>>Sudah Diajukan WH</option>
                                                <option value="selesai" <?= (($visilab_ops['soca_po_tld_status'] ?? '') === 'selesai') ? 'selected' : '' ?>>PO Selesai</option>
                                            </select>
                                            <input type="text" name="soca_po_tld_no" class="form-control form-control-sm" placeholder="No. PO TLD / Link..." value="<?= htmlspecialchars($visilab_ops['soca_po_tld_no'] ?? '') ?>" <?= empty($can_update_visilab_ops) ? 'readonly' : '' ?>>
                                        </div>
                                        <div class="col-md-4 form-group mb-2">
                                            <label class="small font-weight-bold mb-1">B. Proses Finance &amp; Info ke Admin</label>
                                            <select name="soca_finance_status" class="form-control form-control-sm" <?= empty($can_update_visilab_ops) ? 'disabled' : '' ?>>
                                                <option value="belum" <?= (($visilab_ops['soca_finance_status'] ?? '') === 'belum') ? 'selected' : '' ?>>Menunggu Finance</option>
                                                <option value="diproses" <?= (($visilab_ops['soca_finance_status'] ?? '') === 'diproses') ? 'selected' : '' ?>>Sedang Diproses Finance</option>
                                                <option value="info_admin" <?= (($visilab_ops['soca_finance_status'] ?? '') === 'info_admin') ? 'selected' : '' ?>>Selesai — Info ke Admin Visilab (Notif)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 form-group mb-2">
                                            <label class="small font-weight-bold mb-1">C. Pemesanan ke Nuklindo (Admin Visilab)</label>
                                            <select name="soca_nuklindo_status" class="form-control form-control-sm mb-1" <?= empty($can_update_visilab_ops) ? 'disabled' : '' ?>>
                                                <option value="belum" <?= (($visilab_ops['soca_nuklindo_status'] ?? '') === 'belum') ? 'selected' : '' ?>>Belum Dipesan</option>
                                                <option value="dipesan" <?= (($visilab_ops['soca_nuklindo_status'] ?? '') === 'dipesan') ? 'selected' : '' ?>>Sudah Dipesan ke Nuklindo</option>
                                                <option value="selesai" <?= (($visilab_ops['soca_nuklindo_status'] ?? '') === 'selesai') ? 'selected' : '' ?>>TLD Selesai dari Nuklindo (Siap Kirim WH)</option>
                                            </select>
                                            <input type="text" name="soca_nuklindo_catatan" class="form-control form-control-sm" placeholder="No. order / estimasi Nuklindo..." value="<?= htmlspecialchars($visilab_ops['soca_nuklindo_catatan'] ?? '') ?>" <?= empty($can_update_visilab_ops) ? 'readonly' : '' ?>>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- 5. Kelengkapan Dokumen Kirim Warehouse -->
                            <div class="mt-2 pt-2 border-top d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                                <div class="small">
                                    <b>Kelengkapan Kirim WH ke Customer:</b>
                                    <span class="badge <?= !empty($po->doc_acc_invoice) ? 'badge-success' : 'badge-light border text-muted' ?> ml-1">Invoice <?= !empty($po->doc_acc_invoice) ? '✓' : '—' ?></span>
                                    <span class="badge <?= (!empty($po->doc_pajak_faktur) || !empty($po->pajak_link_approval_faktur)) ? 'badge-success' : 'badge-light border text-muted' ?> ml-1">Faktur Pajak <?= (!empty($po->doc_pajak_faktur) || !empty($po->pajak_link_approval_faktur)) ? '✓' : '—' ?></span>
                                    <span class="badge <?= !empty($po->doc_acc_kwitansi) ? 'badge-success' : 'badge-light border text-muted' ?> ml-1">Kwitansi <?= !empty($po->doc_acc_kwitansi) ? '✓' : (!empty($visilab_ops['tld_kirim_kwitansi_diminta']) ? '(Diminta)' : '(Opsional)') ?></span>
                                    <label class="ml-2 mb-0 small text-muted">
                                        <input type="checkbox" name="tld_kirim_kwitansi_diminta" value="1" <?= !empty($visilab_ops['tld_kirim_kwitansi_diminta']) ? 'checked' : '' ?> <?= empty($can_update_visilab_ops) ? 'disabled' : '' ?>> Kwitansi diminta
                                    </label>
                                </div>
                                <?php if (!empty($can_update_visilab_ops)): ?>
                                    <div class="d-flex align-items-center" style="gap: 10px;">
                                        <label class="small mb-0 font-weight-bold text-dark">
                                            <input type="checkbox" name="kirim_notif_grup" value="1" class="mr-1"> Kirim update ke Grup
                                        </label>
                                        <button type="submit" class="btn btn-sm text-white font-weight-bold" style="background: #7c3aed;" onclick="document.getElementById('inpTldNotifEvent').value='';">
                                            <i class="fas fa-save mr-1"></i> Simpan Progres TLD
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="small text-muted">
                            <i class="fas fa-box mr-1 text-primary"></i>
                            PO Barang Pure Visilab — setelah approval akhir Bu Mega (&amp; verifikasi dana Finance jika Cash/DP), notifikasi otomatis masuk ke <b>Grup Gudang</b> untuk pengiriman beserta Invoice, Faktur Pajak, dan Kwitansi.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif (!empty($has_visilab_item_hint) && in_array($visilab_jenis_effective ?? '', ['tld', 'tld_soca'], true)): ?>
            <?php $earlyKtpSt = $visilab_ops['ktp_status'] ?? 'belum'; ?>
            <div class="card-modern" style="border-color: #ddd6fe;">
                <div class="card-header-modern flex-wrap" style="background: linear-gradient(135deg, #f5f3ff 0%, #ffffff 100%); gap: 8px;">
                    <h6 style="color: #5b21b6;">
                        <i class="fas fa-id-card" style="color: #7c3aed;"></i>
                        3A. Kelengkapan Awal KTP User TLD (Marketing / CRO)
                    </h6>
                    <span class="badge <?= !empty($is_tld_ktp_complete) ? 'badge-success' : 'badge-warning text-dark' ?> px-2 py-1">
                        <?= !empty($is_tld_ktp_complete) ? '✓ KTP User Lengkap' : 'KTP User Belum Lengkap' ?>
                    </span>
                </div>
                <div class="card-body p-3">
                    <form action="<?= base_url('po_system/update_operasional_visilab') ?>" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                        <input type="hidden" name="ops_section" value="tld_ktp_early">
                        <div class="row align-items-end">
                            <div class="col-md-3 form-group mb-2">
                                <label class="small font-weight-bold mb-1">Status KTP User TLD</label>
                                <select name="ktp_status" class="form-control form-control-sm" <?= empty($can_update_visilab_ops) ? 'disabled' : '' ?>>
                                    <option value="belum" <?= ($earlyKtpSt === 'belum') ? 'selected' : '' ?>>Belum Diminta</option>
                                    <option value="diminta" <?= ($earlyKtpSt === 'diminta') ? 'selected' : '' ?>>Sudah Diminta</option>
                                    <option value="diterima" <?= ($earlyKtpSt === 'diterima') ? 'selected' : '' ?>>Sudah Diterima</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group mb-2">
                                <label class="small font-weight-bold mb-1">Upload File KTP (PDF / Gambar)</label>
                                <input type="file" name="file_ktp_tld" class="form-control-file small" accept=".pdf,.jpg,.jpeg,.png,.webp" <?= empty($can_update_visilab_ops) ? 'disabled' : '' ?>>
                            </div>
                            <div class="col-md-3 form-group mb-2">
                                <label class="small font-weight-bold mb-1">Atau Link Google Drive KTP</label>
                                <input type="url" name="ktp_link" class="form-control form-control-sm" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($visilab_ops['ktp_link'] ?? '') ?>" <?= empty($can_update_visilab_ops) ? 'readonly' : '' ?>>
                            </div>
                            <div class="col-md-2 form-group mb-2 text-md-right">
                                <?php if (!empty($can_update_visilab_ops)): ?>
                                    <button type="submit" class="btn btn-sm btn-block text-white font-weight-bold" style="background: #7c3aed;">
                                        <i class="fas fa-save mr-1"></i> Simpan KTP
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center flex-wrap small text-muted">
                            <span>Item TLD terdeteksi — Marketing/CRO dapat melengkapi KTP User sejak awal sebelum PO dialihkan ke Visilab.</span>
                            <?php if (!empty($visilab_ops['ktp_link'])): ?>
                                <a href="<?= htmlspecialchars($visilab_ops['ktp_link']) ?>" target="_blank" class="font-weight-bold text-primary"><i class="fas fa-external-link-alt mr-1"></i>Lihat KTP User</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- CARD 3B: NOTICE RELEASE PO (WAREHOUSE / SISTEM TICKETING / SISTEM INSTALASI) & PROGRES TINDAK LANJUT -->
        <?php
            $relMeta      = $release_meta ?? Md_po_system::getReleaseMeta($po);
            $relTarget    = $relMeta['target'];
            $relStatus    = !empty($po->release_wh_status) ? $po->release_wh_status : 'belum_release';
            $isRejectedPo = ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak' || $isCancelledBanner);
            $isGmAccPo    = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
            $relIdxMap    = [
                'belum_release'    => 0,
                'released'         => 1,
                'diproses_gudang'  => 2,
                'dalam_pengiriman' => 3,
                'terkirim'         => 4,
            ];
            $curStepIdx   = $relIdxMap[$relStatus] ?? 0;

            $relBannerCls = $relMeta['banner_class'];
            $relBadgeBg   = $relMeta['badge_bg'];
            $relTitle     = $relMeta['banner_title'];
            $relIcon      = $relMeta['icon'];

            $card3bHeaderTitle = '3B. Release PO (Warehouse / Ticketing / Instalasi) &amp; Progres Tindak Lanjut';
            $card3bHeaderIcon  = 'fa-shipping-fast';
            if ($curStepIdx > 0 && $relTarget === 'ticketing') {
                $card3bHeaderTitle = '3B. Release PO Jasa (CRO ➔ Sistem Ticketing — Approval Teknisi)';
                $card3bHeaderIcon  = 'fa-ticket-alt';
            } elseif ($curStepIdx > 0 && $relTarget === 'instalasi') {
                $card3bHeaderTitle = '3B. Release PO Jasa (CRO ➔ Sistem Instalasi — Grup Teknisi / Visilab)';
                $card3bHeaderIcon  = 'fa-tools';
            } elseif ($curStepIdx > 0 && $relTarget === 'warehouse') {
                $card3bHeaderTitle = '3B. Notice Release PO (CRO ➔ Warehouse) &amp; Progres Pengiriman Customer';
            }

            $toDtLocal = function ($dtVal) {
                $dtVal = trim((string)$dtVal);
                if ($dtVal === '' || $dtVal === '0000-00-00 00:00:00') {
                    return '';
                }
                $ts = strtotime($dtVal);
                return $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
            };
        ?>
        <div class="card-modern">
            <div class="card-header-modern flex-wrap" style="gap: 10px;">
                <h6><i class="fas <?= $card3bHeaderIcon ?>"></i> <?= $card3bHeaderTitle ?></h6>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <?php if (!empty($can_release_wh)): ?>
                        <button type="button" class="btn btn-sm font-weight-bold text-white shadow-sm" style="background: #4f46e5; border-radius: 8px;" data-toggle="modal" data-target="#modalReleaseWarehouse">
                            <i class="fas fa-paper-plane mr-1"></i> <?= $curStepIdx === 0 ? 'Release PO (WH / Ticketing / Instalasi)' : 'Ubah / Edit Release CRO' ?>
                        </button>
                    <?php endif; ?>
                    <?php if (!empty($can_update_pengiriman)): ?>
                        <button type="button" class="btn btn-sm btn-primary font-weight-bold shadow-sm" style="border-radius: 8px;" data-toggle="modal" data-target="#modalUpdatePengiriman">
                            <i class="fas fa-truck-loading mr-1"></i> Update Progres Pengiriman
                        </button>
                    <?php endif; ?>
                    <?php if (!empty($can_update_release_jasa)): ?>
                        <button type="button" class="btn btn-sm btn-info font-weight-bold shadow-sm" style="border-radius: 8px;" data-toggle="modal" data-target="#modalUpdateReleaseJasa">
                            <i class="fas <?= $relTarget === 'ticketing' ? 'fa-user-check' : 'fa-tools' ?> mr-1"></i>
                            <?= $relTarget === 'ticketing' ? 'Approval Teknisi / Update Ticketing' : 'Update Progres Instalasi' ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body p-4">

                <!-- NOTICE BANNER -->
                <div class="po-wh-notice-banner <?= $relBannerCls ?>">
                    <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap: 10px;">
                        <div style="flex: 1;">
                            <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                                <span class="badge text-white px-3 py-1" style="background: <?= $relBadgeBg ?>; border-radius: 20px; font-size: 0.78rem;">
                                    <i class="<?= $relIcon ?> mr-1"></i> <?= htmlspecialchars($relTitle) ?>
                                </span>
                                <?php if ($curStepIdx > 0 && !empty($relMeta['is_arsip'])): ?>
                                    <span class="badge badge-info px-2 py-1" style="font-size: 0.74rem;">
                                        <i class="fas fa-archive mr-1"></i> Perapian Administrasi (Tertaut Data Existing — Tiket Lama Tidak Berubah)
                                    </span>
                                <?php elseif ($curStepIdx > 0 && !$isGmAccPo && $relTarget === 'warehouse'): ?>
                                    <span class="badge badge-warning text-dark px-2 py-1" style="font-size: 0.74rem;">
                                        <i class="fas fa-bolt mr-1"></i> Early Release (Approval ACC/Pajak/GM berjalan paralel)
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($curStepIdx === 0): ?>
                                <?php if ($isCancelledBanner): ?>
                                    <div class="small text-danger mt-1">
                                        PO ini berstatus <b>DIBATALKAN (DP / Pembayaran Belum Diterima)</b>, sehingga tidak dapat di-release.
                                    </div>
                                <?php elseif ($isRejectedPo): ?>
                                    <div class="small text-danger mt-1">
                                        PO ini berstatus <b>DITOLAK</b>, sehingga tidak dapat di-release.
                                    </div>
                                <?php elseif (!empty($is_visilab_jasa)): ?>
                                    <div class="small mt-1" style="color: #5b21b6;">
                                        <i class="fas fa-flask mr-1"></i>
                                        PO ini merupakan <b>PO Visilab Jasa</b> — tidak memerlukan Release Warehouse. CRO dapat me-release PO ini ke <b>Sistem Ticketing</b> (Approval Teknisi/Visilab) atau <b>Sistem Instalasi</b> (Grup Visilab/Teknisi), termasuk <b>Mode Perapian Administrasi</b> untuk menautkan tiket/jadwal yang sudah selesai.
                                    </div>
                                <?php elseif (!empty($is_payment_blocking_wh)): ?>
                                    <div class="small mt-1" style="color:#92400e;">
                                        <i class="fas fa-lock mr-1"></i>
                                        <b>Release Baru Terkunci:</b> PO pembayaran <b><?= htmlspecialchars($po->sistem_pembayaran ?: 'DP / Cash') ?></b> wajib memiliki <b>Bukti Pembayaran yang sudah di-approve Pak Dirangga (Senior Finance)</b> terlebih dahulu.
                                        <span class="d-block text-muted mt-1">Catatan: Untuk perapian administrasi PO Jasa lama yang sudah selesai &amp; sudah ada nomor tiket/jadwal, CRO dapat memilih <b>Mode Perapian Administrasi</b> pada tombol Release PO di kanan atas.</span>
                                        <?php if (!empty($is_payment_pending_finance)): ?>
                                            <span class="badge badge-warning text-dark ml-1">Bukti bayar sudah diupload — Menunggu Approval Finance</span>
                                        <?php endif; ?>
                                        <?php if (!empty($can_upload_bukti_bayar)): ?>
                                            <button type="button" class="btn btn-xs btn-warning text-dark font-weight-bold ml-1 mt-1" data-toggle="modal" data-target="#modalBuktiBayar">
                                                <i class="fas fa-receipt mr-1"></i> <?= !empty($po->doc_cro_bukti_bayar) ? 'Update Bukti Bayar' : 'Upload Bukti Bayar' ?>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (!empty($can_senior_finance)): ?>
                                            <button type="button" class="btn btn-xs btn-success font-weight-bold ml-1 mt-1" data-toggle="modal" data-target="#modalFinanceBayar">
                                                <i class="fas fa-check-double mr-1"></i> Approval Lunas / DP
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif (!empty($is_tld_po) && empty($is_tld_ktp_complete)): ?>
                                    <div class="small mt-1" style="color:#92400e;">
                                        <i class="fas fa-id-card mr-1"></i>
                                        <b>Release ke Warehouse Terkunci (TLD):</b> Mohon lengkapi <b>KTP User TLD</b> terlebih dahulu pada Card 3A sebelum me-release PO TLD ke Warehouse.
                                    </div>
                                <?php elseif (($po->cro_status ?? '') !== 'sesuai'): ?>
                                    <div class="small text-muted mt-1">
                                        PO menunggu hasil <b>Kroscek CRO (Sesuai)</b> sebelum dapat di-release ke Warehouse, Sistem Ticketing, atau Sistem Instalasi.
                                    </div>
                                <?php else: ?>
                                    <div class="small text-dark mt-1">
                                        PO telah lolos <b>Kroscek CRO</b>. <?= !empty($can_release_wh) ? 'Silakan klik tombol <b>Release PO</b> di kanan atas untuk memilih tujuan: <b>Warehouse</b> (PO Barang), <b>Sistem Ticketing</b> (Approval Teknisi), atau <b>Sistem Instalasi</b> (Grup Teknisi / Visilab).' : 'Menunggu CRO melakukan Release PO.' ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="small text-dark mt-1">
                                    Di-release oleh <b><?= htmlspecialchars($po->nama_release_wh ?: ($po->nama_kroscek ?: 'CRO')) ?></b>
                                    <?php if (!empty($po->release_wh_date)): ?>
                                        pada <b><?= date('d M Y, H:i', strtotime($po->release_wh_date)) ?> WIB</b>
                                    <?php endif; ?>
                                    <?php if (in_array($relTarget, ['ticketing', 'instalasi'], true)): ?>
                                        &bull; Tujuan: <b><?= $relTarget === 'ticketing' ? 'Sistem Ticketing' : 'Sistem Instalasi' ?> (<?= htmlspecialchars($relMeta['sub_label']) ?>)</b>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($po->release_wh_catatan)): ?>
                                    <div class="mt-2 p-2 rounded bg-white border small text-dark">
                                        <i class="fas fa-bullhorn text-primary mr-1"></i> <b>Catatan Release CRO:</b> <?= nl2br(htmlspecialchars($po->release_wh_catatan)) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($po->release_teknisi_catatan)): ?>
                                    <div class="mt-2 p-2 rounded bg-white border small text-dark">
                                        <i class="fas fa-user-cog text-info mr-1"></i> <b>Catatan <?= htmlspecialchars($po->nama_release_teknisi ?: 'Teknisi / Visilab') ?>:</b> <?= nl2br(htmlspecialchars($po->release_teknisi_catatan)) ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (in_array($relTarget, ['ticketing', 'instalasi'], true)): ?>
                                    <div class="mt-2 d-flex flex-wrap align-items-center" style="gap: 8px;">
                                        <?php if (!empty($linked_tiket)): ?>
                                            <a href="<?= base_url('tiket/show/detail_tiket/' . encrypt($linked_tiket->id_tiket)) ?>" target="_blank" class="btn btn-xs btn-success font-weight-bold shadow-sm">
                                                <i class="fas fa-ticket-alt mr-1"></i> Buka Tiket Tertaut: <?= htmlspecialchars($linked_tiket->kode_tiket) ?>
                                            </a>
                                            <span class="small text-muted">(<?= htmlspecialchars(mb_strimwidth((string)$linked_tiket->subject, 0, 50, '...')) ?>)</span>
                                        <?php elseif (!empty($po->release_tiket_kode)): ?>
                                            <span class="badge badge-info px-2 py-1"><i class="fas fa-ticket-alt mr-1"></i> No. Tiket: <?= htmlspecialchars($po->release_tiket_kode) ?></span>
                                        <?php endif; ?>

                                        <?php if (!empty($linked_jadwal)): ?>
                                            <a href="<?= base_url('jadwal_instalasi') ?>" target="_blank" class="btn btn-xs btn-primary font-weight-bold shadow-sm">
                                                <i class="fas fa-calendar-check mr-1"></i> Buka Sistem Instalasi: <?= htmlspecialchars($linked_jadwal->kode_jadwal) ?> (<?= htmlspecialchars($linked_jadwal->jenis_po) ?>)
                                            </a>
                                        <?php elseif (!empty($po->release_jadwal_kode)): ?>
                                            <a href="<?= base_url('jadwal_instalasi') ?>" target="_blank" class="badge badge-primary px-2 py-1"><i class="fas fa-tools mr-1"></i> Kode Jadwal: <?= htmlspecialchars($po->release_jadwal_kode) ?></a>
                                        <?php endif; ?>

                                        <?php if (empty($relMeta['is_arsip'])): ?>
                                            <?php if ($relTarget === 'ticketing'): ?>
                                                <a href="<?= base_url('tiket') ?>" target="_blank" class="btn btn-xs btn-outline-primary font-weight-bold">
                                                    <i class="fas fa-external-link-alt mr-1"></i> Buka Menu Sistem Ticketing
                                                </a>
                                            <?php elseif ($relTarget === 'instalasi'): ?>
                                                <a href="<?= base_url('jadwal_instalasi') ?>" target="_blank" class="btn btn-xs btn-outline-primary font-weight-bold">
                                                    <i class="fas fa-external-link-alt mr-1"></i> Open Sistem Instalasi
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($curStepIdx > 0 && in_array($relTarget, ['ticketing', 'instalasi'], true)): ?>
                    <?php
                        $jasaStepDoneIdx = ($relMeta['status'] === 'terkirim') ? 3 : (($relMeta['status'] === 'diproses_gudang') ? 2 : 1);
                        $jasaMilestones = ($relTarget === 'ticketing')
                            ? [
                                1 => [
                                    'title' => '1. Released ke Sistem Ticketing',
                                    'icon'  => 'fas fa-paper-plane',
                                    'time'  => !empty($po->release_wh_date) ? date('d/m/y H:i', strtotime($po->release_wh_date)) : '-',
                                    'info'  => !empty($po->nama_release_wh) ? 'Oleh: ' . $po->nama_release_wh . ' (' . $relMeta['sub_label'] . ')' : 'Release CRO',
                                ],
                                2 => [
                                    'title' => '2. Approval Teknisi (Support Ticketing)',
                                    'icon'  => 'fas fa-user-check',
                                    'time'  => !empty($po->release_teknisi_date) ? date('d/m/y H:i', strtotime($po->release_teknisi_date)) : '-',
                                    'info'  => !empty($relMeta['is_arsip'])
                                        ? 'Mode Perapian Arsip (Tiket lama tertaut)'
                                        : (($po->release_teknisi_status ?? '') === 'ditolak'
                                            ? 'Ditolak / Perlu Koordinasi'
                                            : (!empty($po->nama_release_teknisi) ? 'Approved: ' . $po->nama_release_teknisi : 'Menunggu approval PIC ' . $relMeta['sub_label'])),
                                ],
                                3 => [
                                    'title' => '3. Ticketing Selesai',
                                    'icon'  => 'fas fa-check-circle',
                                    'time'  => !empty($po->wh_terkirim_date) ? date('d/m/y H:i', strtotime($po->wh_terkirim_date)) : '-',
                                    'info'  => !empty($po->release_tiket_kode) ? 'Tiket: ' . $po->release_tiket_kode : 'Menunggu penyelesaian tiket',
                                ],
                            ]
                            : [
                                1 => [
                                    'title' => '1. Released ke Grup ' . $relMeta['sub_label'],
                                    'icon'  => 'fas fa-paper-plane',
                                    'time'  => !empty($po->release_wh_date) ? date('d/m/y H:i', strtotime($po->release_wh_date)) : '-',
                                    'info'  => !empty($po->nama_release_wh) ? 'Oleh: ' . $po->nama_release_wh : 'Release CRO',
                                ],
                                2 => [
                                    'title' => '2. Open Sistem Instalasi',
                                    'icon'  => 'fas fa-tools',
                                    'time'  => !empty($po->release_teknisi_date) ? date('d/m/y H:i', strtotime($po->release_teknisi_date)) : '-',
                                    'info'  => !empty($po->release_jadwal_kode)
                                        ? 'Jadwal: ' . $po->release_jadwal_kode
                                        : (!empty($relMeta['is_arsip']) ? 'Tertaut arsip existing' : 'Menunggu open jadwal di Sistem Instalasi'),
                                ],
                                3 => [
                                    'title' => '3. Instalasi Selesai',
                                    'icon'  => 'fas fa-check-circle',
                                    'time'  => !empty($po->wh_terkirim_date) ? date('d/m/y H:i', strtotime($po->wh_terkirim_date)) : '-',
                                    'info'  => $jasaStepDoneIdx === 3 ? 'Pekerjaan jasa / instalasi selesai' : 'Menunggu penyelesaian instalasi',
                                ],
                            ];
                    ?>
                    <div class="po-wh-stepper">
                        <?php foreach ($jasaMilestones as $stepNo => $ms):
                            $stepCls = '';
                            if ($jasaStepDoneIdx > $stepNo || ($jasaStepDoneIdx === 3 && $stepNo === 3)) {
                                $stepCls = 'is-done';
                            } elseif ($jasaStepDoneIdx === $stepNo) {
                                $stepCls = 'is-current';
                            }
                        ?>
                            <div class="po-wh-step <?= $stepCls ?>">
                                <div class="d-flex align-items-start" style="gap: 10px;">
                                    <div class="po-wh-step-icon">
                                        <?php if ($stepCls === 'is-done'): ?>
                                            <i class="fas fa-check"></i>
                                        <?php else: ?>
                                            <i class="<?= $ms['icon'] ?>"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div style="min-width: 0; flex: 1;">
                                        <div class="font-weight-bold text-dark" style="font-size: 0.82rem; line-height: 1.25;">
                                            <?= htmlspecialchars($ms['title']) ?>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.75rem; word-break: break-word;">
                                            <?= htmlspecialchars($ms['info']) ?>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            <i class="far fa-clock mr-1"></i><?= htmlspecialchars($ms['time']) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                <!-- 4-STEP SHIPPING PROGRESS STEPPER (UNTUK WAREHOUSE, CRO, & TEAM MARKETING) -->
                <?php
                    $shippingMilestones = [
                        1 => [
                            'title' => '1. Released ke Warehouse',
                            'icon'  => 'fas fa-paper-plane',
                            'time'  => !empty($po->release_wh_date) ? date('d/m/y H:i', strtotime($po->release_wh_date)) : '-',
                            'info'  => !empty($po->nama_release_wh) ? 'Oleh: ' . $po->nama_release_wh : 'Menunggu release CRO',
                        ],
                        2 => [
                            'title' => '2. Diproses / Packing Gudang',
                            'icon'  => 'fas fa-box-open',
                            'time'  => !empty($po->wh_proses_date) ? date('d/m/y H:i', strtotime($po->wh_proses_date)) : '-',
                            'info'  => !empty($po->nama_wh_proses) ? 'PIC: ' . $po->nama_wh_proses : 'Persiapan barang & packing',
                        ],
                        3 => [
                            'title' => '3. Dalam Pengiriman',
                            'icon'  => 'fas fa-truck',
                            'time'  => !empty($po->wh_kirim_date) ? date('d/m/y H:i', strtotime($po->wh_kirim_date)) : '-',
                            'info'  => !empty($po->wh_ekspedisi)
                                ? $po->wh_ekspedisi . (!empty($po->wh_no_resi) ? ' (' . $po->wh_no_resi . ')' : '')
                                : (!empty($po->wh_no_resi) ? 'Resi/SJ: ' . $po->wh_no_resi : 'Menunggu pengiriman'),
                        ],
                        4 => [
                            'title' => '4. Diterima Customer',
                            'icon'  => 'fas fa-check-circle',
                            'time'  => !empty($po->wh_terkirim_date) ? date('d/m/y H:i', strtotime($po->wh_terkirim_date)) : '-',
                            'info'  => !empty($po->wh_penerima_nama) ? 'Penerima: ' . $po->wh_penerima_nama : 'Konfirmasi tiba di customer',
                        ],
                    ];
                ?>
                <div class="po-wh-stepper">
                    <?php foreach ($shippingMilestones as $stepNo => $ms):
                        $stepCls = '';
                        if ($curStepIdx > $stepNo || ($curStepIdx === 4 && $stepNo === 4)) {
                            $stepCls = 'is-done';
                        } elseif ($curStepIdx === $stepNo && $curStepIdx > 0) {
                            $stepCls = 'is-current';
                        }
                    ?>
                        <div class="po-wh-step <?= $stepCls ?>">
                            <div class="d-flex align-items-start" style="gap: 10px;">
                                <div class="po-wh-step-icon">
                                    <?php if ($stepCls === 'is-done'): ?>
                                        <i class="fas fa-check"></i>
                                    <?php else: ?>
                                        <i class="<?= $ms['icon'] ?>"></i>
                                    <?php endif; ?>
                                </div>
                                <div style="min-width: 0; flex: 1;">
                                    <div class="font-weight-bold text-dark" style="font-size: 0.82rem; line-height: 1.25;">
                                        <?= htmlspecialchars($ms['title']) ?>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.75rem; word-break: break-word;">
                                        <?= htmlspecialchars($ms['info']) ?>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        <i class="far fa-clock mr-1"></i><?= htmlspecialchars($ms['time']) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- RINGKASAN DETAIL PENGIRIMAN UNTUK MARKETING & CRO (WAREHOUSE) -->
                <?php if ($relTarget === 'warehouse' && ($curStepIdx > 0 || !empty($po->wh_ekspedisi) || !empty($po->wh_no_resi) || !empty($po->wh_catatan) || !empty($po->doc_gudang_sj) || !empty($po->doc_gudang_dokumentasi))): ?>
                    <div class="po-wh-info-grid">
                        <div class="row">
                            <div class="col-md-3 col-6 mb-2 mb-md-0">
                                <span class="text-label">Ekspedisi / Kurir</span>
                                <div class="text-value" style="font-size: 0.85rem;"><?= htmlspecialchars($po->wh_ekspedisi ?: '-') ?></div>
                            </div>
                            <div class="col-md-3 col-6 mb-2 mb-md-0">
                                <span class="text-label">No. Resi / No. SJ</span>
                                <div class="text-value" style="font-size: 0.85rem;"><?= htmlspecialchars($po->wh_no_resi ?: '-') ?></div>
                            </div>
                            <div class="col-md-3 col-6">
                                <span class="text-label">Tanggal Kirim</span>
                                <div class="text-value" style="font-size: 0.85rem;"><?= !empty($po->wh_kirim_date) ? date('d M Y, H:i', strtotime($po->wh_kirim_date)) : '-' ?></div>
                            </div>
                            <div class="col-md-3 col-6">
                                <span class="text-label">Diterima Customer</span>
                                <div class="text-value" style="font-size: 0.85rem;">
                                    <?= htmlspecialchars($po->wh_penerima_nama ?: '-') ?>
                                    <?php if (!empty($po->wh_terkirim_date)): ?>
                                        <div class="small text-muted font-weight-normal"><?= date('d M Y, H:i', strtotime($po->wh_terkirim_date)) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php if (!empty($po->wh_catatan) || !empty($po->doc_gudang_sj) || !empty($po->doc_gudang_resi) || !empty($po->doc_gudang_packing_list) || !empty($po->doc_gudang_sstb) || !empty($po->doc_gudang_dokumentasi)): ?>
                            <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px; font-size: 0.82rem;">
                                <div>
                                    <?php if (!empty($po->wh_catatan)): ?>
                                        <span class="text-dark"><i class="fas fa-comment-alt text-primary mr-1"></i><b>Catatan Gudang:</b> <?= nl2br(htmlspecialchars($po->wh_catatan)) ?></span>
                                        <?php if (!empty($po->nama_wh_updater)): ?>
                                            <span class="text-muted ml-1">(<?= htmlspecialchars($po->nama_wh_updater) ?><?= !empty($po->wh_updated_at) ? ', ' . date('d/m/y H:i', strtotime($po->wh_updated_at)) : '' ?>)</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex flex-wrap" style="gap: 6px;">
                                    <?php if (!empty($po->doc_gudang_sj)): ?>
                                        <a href="<?= htmlspecialchars($po->doc_gudang_sj) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-primary"><i class="fas fa-file-alt mr-1"></i>Surat Jalan</a>
                                    <?php endif; ?>
                                    <?php if (!empty($po->doc_gudang_resi)): ?>
                                        <a href="<?= htmlspecialchars($po->doc_gudang_resi) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-info"><i class="fas fa-receipt mr-1"></i>Link Resi</a>
                                    <?php endif; ?>
                                    <?php if (!empty($po->doc_gudang_packing_list)): ?>
                                        <a href="<?= htmlspecialchars($po->doc_gudang_packing_list) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-secondary"><i class="fas fa-boxes mr-1"></i>Packing List</a>
                                    <?php endif; ?>
                                    <?php if (!empty($po->doc_gudang_sstb)): ?>
                                        <a href="<?= htmlspecialchars($po->doc_gudang_sstb) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-success"><i class="fas fa-file-signature mr-1"></i>SSTB / BAST</a>
                                    <?php endif; ?>
                                    <?php if (!empty($po->doc_gudang_dokumentasi)): ?>
                                        <a href="<?= htmlspecialchars($po->doc_gudang_dokumentasi) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-outline-warning text-dark"><i class="fas fa-camera mr-1"></i>Dokumentasi Kirim</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- CARD 4: DOKUMEN PEMENUHAN (POST-APPROVAL GM) -->
        <div class="card-modern">
            <div class="card-header-modern">
                <h6><i class="fas fa-folder-plus"></i> 4. Dokumen Kelengkapan PO Diproses (Fulfillment Antar Divisi)</h6>
                <span class="text-muted" style="font-size: 0.8rem;">Diisi oleh <?= $is_visilab_flow ? 'Admin Visilab, Gudang, Pajak (Pak Azhari), dan CRO' : 'Accounting, Gudang, Pajak, dan CRO' ?></span>
            </div>
            <div class="card-body p-4">
                <div class="row">
                    <!-- ACCOUNTING (ACC) / ADMIN VISILAB -->
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="doc-fulfillment-card <?= (!empty($po->doc_acc_invoice) || !empty($po->doc_acc_kwitansi)) ? 'filled' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold text-dark">
                                    <i class="fas <?= $is_visilab_flow ? 'fa-flask' : 'fa-calculator' ?> mr-1" style="color: <?= $is_visilab_flow ? '#7c3aed' : '#2563eb' ?>;"></i>
                                    <?= $is_visilab_flow ? 'Admin Visilab (Invoice)' : 'Accounting (ACC)' ?>
                                </span>
                                <?php if (!empty($po->doc_acc_invoice)): ?>
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Terisi</span>
                                <?php else: ?>
                                    <span class="badge badge-light border">Kosong</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.8rem;" class="mb-3">
                                <div><b>Invoice:</b>
                                    <?php if (empty($po->doc_acc_invoice)): ?>
                                        -
                                    <?php elseif (!empty($is_doc_marketing_blocked)): ?>
                                        <span class="text-muted"><i class="fas fa-lock mr-1"></i>Terkunci (Khusus)</span>
                                    <?php else: ?>
                                        <a href="<?= base_url('po_system/akses_dokumen/invoice/' . $id_encrypt) ?>" target="_blank"><i class="fas fa-lock mr-1"></i>Buka Dokumen</a>
                                    <?php endif; ?>
                                </div>
                                <div><b>Kwitansi:</b> <?= !empty($po->doc_acc_kwitansi) ? '<a href="'.htmlspecialchars($po->doc_acc_kwitansi).'" target="_blank">Buka Link</a>' : '-' ?></div>
                                <div><b>Berkas Lain:</b> <?= !empty($po->doc_acc_lainnya) ? '<a href="'.htmlspecialchars($po->doc_acc_lainnya).'" target="_blank">Buka Link</a>' : '-' ?></div>
                            </div>
                            <?php if ($can_upload_doc): ?>
                                <button type="button" class="btn btn-xs btn-outline-primary btn-block" data-toggle="modal" data-target="#modalDocAcc">
                                    <i class="fas fa-edit mr-1"></i> <?= $is_visilab_flow ? 'Update Invoice Visilab' : 'Update Dokumen ACC' ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- GUDANG / LOGISTIK -->
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="doc-fulfillment-card <?= (!empty($po->doc_gudang_sj) || !empty($po->doc_gudang_resi) || !empty($po->doc_gudang_dokumentasi)) ? 'filled' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold text-dark"><i class="fas fa-warehouse mr-1 text-primary"></i> Gudang / Logistik</span>
                                <?php if (!empty($po->doc_gudang_sj) || !empty($po->doc_gudang_dokumentasi)): ?>
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Terisi</span>
                                <?php else: ?>
                                    <span class="badge badge-light border">Kosong</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.8rem;" class="mb-3">
                                <div><b>Surat Jalan:</b> <?= !empty($po->doc_gudang_sj) ? '<a href="'.htmlspecialchars($po->doc_gudang_sj).'" target="_blank">Buka Link</a>' : '-' ?></div>
                                <div><b>No. Resi:</b> <?= !empty($po->doc_gudang_resi) ? '<a href="'.htmlspecialchars($po->doc_gudang_resi).'" target="_blank">Buka Link</a>' : '-' ?></div>
                                <div><b>Packing List:</b> <?= !empty($po->doc_gudang_packing_list) ? '<a href="'.htmlspecialchars($po->doc_gudang_packing_list).'" target="_blank">Buka Link</a>' : '-' ?></div>
                                <div><b>SSTB / BAST:</b> <?= !empty($po->doc_gudang_sstb) ? '<a href="'.htmlspecialchars($po->doc_gudang_sstb).'" target="_blank">Buka Link</a>' : '-' ?></div>
                                <div><b>Dokumentasi Kirim:</b> <?= !empty($po->doc_gudang_dokumentasi) ? '<a href="'.htmlspecialchars($po->doc_gudang_dokumentasi).'" target="_blank">Buka Link</a>' : '-' ?></div>
                            </div>
                            <?php if ($can_upload_doc): ?>
                                <button type="button" class="btn btn-xs btn-outline-primary btn-block" data-toggle="modal" data-target="#modalDocGudang">
                                    <i class="fas fa-edit mr-1"></i> Update Dokumen Gudang
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- PAJAK (TAX) -->
                    <div class="col-md-6 col-lg-3 mb-3">
                        <?php
                        $fakturItems = [];
                        if (!empty($po->doc_pajak_faktur)) {
                            $rawF = trim($po->doc_pajak_faktur);
                            if (strpos($rawF, '[') === 0) {
                                $arrF = json_decode($rawF, true);
                                if (is_array($arrF)) {
                                    foreach ($arrF as $itemF) {
                                        if (is_array($itemF)) {
                                            $u = trim($itemF['url'] ?? '');
                                            $k = trim($itemF['ket'] ?? '');
                                            if ($u !== '' || $k !== '') {
                                                $fakturItems[] = ['url' => $u, 'ket' => $k];
                                            }
                                        } elseif (is_string($itemF) && trim($itemF) !== '') {
                                            $fakturItems[] = ['url' => trim($itemF), 'ket' => ''];
                                        }
                                    }
                                }
                            }
                            if (empty($fakturItems) && strpos($rawF, '{') === 0) {
                                $objF = json_decode($rawF, true);
                                if (is_array($objF) && (!empty($objF['url']) || !empty($objF['ket']))) {
                                    $fakturItems[] = ['url' => trim($objF['url'] ?? ''), 'ket' => trim($objF['ket'] ?? '')];
                                }
                            }
                            if (empty($fakturItems)) {
                                $linesF = preg_split('/[\r\n]+/', $rawF);
                                foreach ($linesF as $lineF) {
                                    $lineF = trim($lineF);
                                    if ($lineF !== '') {
                                        $fakturItems[] = ['url' => $lineF, 'ket' => ''];
                                    }
                                }
                            }
                        }
                        ?>
                        <div class="doc-fulfillment-card <?= (!empty($fakturItems) || !empty($po->doc_pajak_bukti_potong)) ? 'filled' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold text-dark"><i class="fas fa-receipt mr-1 text-primary"></i> Pajak (Tax)</span>
                                <?php if (!empty($fakturItems)): ?>
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Terisi<?= count($fakturItems) > 1 ? ' (' . count($fakturItems) . ')' : '' ?></span>
                                <?php else: ?>
                                    <span class="badge badge-light border">Kosong</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.8rem;" class="mb-3">
                                <div>
                                    <b>Faktur Pajak:</b>
                                    <?php if (!empty($fakturItems)): ?>
                                        <?php if (count($fakturItems) === 1): ?>
                                            <?php if (!empty($fakturItems[0]['url'])): ?>
                                                <a href="<?= htmlspecialchars($fakturItems[0]['url']) ?>" target="_blank">
                                                    <?= !empty($fakturItems[0]['ket']) ? htmlspecialchars($fakturItems[0]['ket']) : 'Buka Link' ?>
                                                </a>
                                            <?php else: ?>
                                                <span><?= htmlspecialchars($fakturItems[0]['ket']) ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="mt-1" style="display: flex; flex-direction: column; gap: 3px;">
                                                <?php foreach ($fakturItems as $idxF => $itemF): ?>
                                                    <div>
                                                        <span class="text-muted small">#<?= ($idxF + 1) ?>:</span>
                                                        <?php if (!empty($itemF['url'])): ?>
                                                            <a href="<?= htmlspecialchars($itemF['url']) ?>" target="_blank">
                                                                <?= !empty($itemF['ket']) ? htmlspecialchars($itemF['ket']) : ('Buka Link Faktur ' . ($idxF + 1)) ?>
                                                            </a>
                                                        <?php else: ?>
                                                            <span><?= htmlspecialchars($itemF['ket']) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </div>
                                <div><b>Bukti Potong:</b> <?= !empty($po->doc_pajak_bukti_potong) ? '<a href="'.htmlspecialchars($po->doc_pajak_bukti_potong).'" target="_blank">Buka Link</a>' : '-' ?></div>
                                <div><b>PPBJ / Endorsement:</b> <?= !empty($po->doc_pajak_ppbj_endorsement) ? '<a href="'.htmlspecialchars($po->doc_pajak_ppbj_endorsement).'" target="_blank">Buka Link</a>' : '-' ?></div>
                            </div>
                            <?php if ($can_upload_doc): ?>
                                <button type="button" class="btn btn-xs btn-outline-primary btn-block" data-toggle="modal" data-target="#modalDocPajak">
                                    <i class="fas fa-edit mr-1"></i> Update Dokumen Pajak
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- CRO DIGITAL DELIVERY & BUKTI PEMBAYARAN -->
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="doc-fulfillment-card <?= (!empty($po->doc_cro_digital_delivery) || !empty($is_payment_approved)) ? 'filled' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold text-dark"><i class="fas fa-laptop-code mr-1 text-primary"></i> CRO &amp; Pembayaran</span>
                                <?php if ($isCancelledBanner): ?>
                                    <span class="badge badge-danger"><i class="fas fa-ban"></i> Dibatalkan</span>
                                <?php elseif (!empty($is_payment_approved)): ?>
                                    <span class="badge <?= ($payJenisCur === 'dp') ? 'badge-primary' : 'badge-success' ?>"><i class="fas fa-check-double"></i> <?= htmlspecialchars($payLabelCur) ?></span>
                                <?php elseif (!empty($is_payment_pending_finance)): ?>
                                    <span class="badge badge-warning text-dark"><i class="fas fa-hourglass-half"></i> Cek Accounting</span>
                                <?php elseif (strtolower(trim((string)($po->finance_bayar_status ?? ''))) === 'ditolak'): ?>
                                    <span class="badge badge-danger"><i class="fas fa-times"></i> Ditolak Acc</span>
                                <?php elseif (!empty($is_waiting_payment)): ?>
                                    <span class="badge badge-warning text-dark"><i class="fas fa-clock"></i> Tunggu Bayar</span>
                                <?php elseif (!empty($po->doc_cro_digital_delivery)): ?>
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Terisi</span>
                                <?php else: ?>
                                    <span class="badge badge-light border">Kosong</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.8rem;" class="mb-3">
                                <div class="mb-2 pb-2 border-bottom">
                                    <div><b>Status &amp; Bukti Pembayaran (Lunas / DP):</b></div>
                                    <div class="mt-1">
                                        <?php if (!empty($po->doc_cro_bukti_bayar)): ?>
                                            <a href="<?= htmlspecialchars($po->doc_cro_bukti_bayar) ?>" target="_blank" class="btn btn-xs <?= !empty($is_payment_approved) ? 'btn-outline-secondary' : 'btn-warning text-dark' ?> font-weight-bold">
                                                <i class="fas fa-receipt mr-1"></i>Bukti Bayar Customer
                                            </a>
                                            <?php if (!empty($po->cro_bukti_bayar_date)): ?>
                                                <small class="d-block text-muted mt-1">
                                                    Upload: <?= htmlspecialchars($po->nama_bukti_bayar ?? 'Staf') ?> (<?= date('d/m/y H:i', strtotime($po->cro_bukti_bayar_date)) ?>)
                                                </small>
                                            <?php endif; ?>
                                            <?php if (!empty($po->cro_bukti_bayar_catatan)): ?>
                                                <small class="d-block text-muted font-italic">"<?= htmlspecialchars($po->cro_bukti_bayar_catatan) ?>"</small>
                                            <?php endif; ?>
                                        <?php elseif (!empty($is_payment_approved)): ?>
                                            <small class="text-muted d-block">Dikonfirmasi langsung via mutasi Accounting</small>
                                        <?php elseif (!empty($requires_payment)): ?>
                                            <span class="badge badge-warning text-dark">Belum Dibayar / Belum Upload</span>
                                        <?php else: ?>
                                            <span class="text-muted">- (<?= htmlspecialchars($po->sistem_pembayaran ?: 'Non-DP') ?>)</span>
                                        <?php endif; ?>

                                        <div class="mt-1">
                                            <?php if (!empty($is_payment_pending_finance)): ?>
                                                <span class="badge badge-warning text-dark">⏳ Menunggu Approval Accounting</span>
                                            <?php elseif (!empty($is_payment_approved)): ?>
                                                <span class="badge <?= ($payJenisCur === 'dp') ? 'badge-primary' : 'badge-success' ?>">
                                                    ✓ <?= htmlspecialchars($payLabelCur) ?><?= $payNominalCur > 0 ? ' • ' . $fmtRp($payNominalCur) : '' ?>
                                                </span>
                                                <?php if ($paySisaCur > 0): ?>
                                                    <small class="d-block text-danger font-weight-bold mt-1">Sisa Pelunasan: <?= $fmtRp($paySisaCur) ?></small>
                                                <?php endif; ?>
                                                <?php if (!empty($po->nama_finance_bayar)): ?>
                                                    <small class="d-block text-muted">
                                                        Approved: <?= htmlspecialchars($po->nama_finance_bayar) ?><?= !empty($po->finance_bayar_date) ? ' (' . date('d/m/y H:i', strtotime($po->finance_bayar_date)) . ')' : '' ?>
                                                    </small>
                                                <?php endif; ?>
                                                <?php if (!empty($po->finance_bayar_catatan)): ?>
                                                    <small class="d-block text-muted font-italic">"<?= htmlspecialchars($po->finance_bayar_catatan) ?>"</small>
                                                <?php endif; ?>
                                                <?php if (!empty($po->doc_finance_bukti_mutasi)): ?>
                                                    <div class="mt-1">
                                                        <a href="<?= htmlspecialchars($po->doc_finance_bukti_mutasi) ?>" target="_blank" class="btn btn-xs btn-success font-weight-bold">
                                                            <i class="fas fa-university mr-1"></i>Lihat Bukti Mutasi Bank
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                            <?php elseif (strtolower(trim((string)($po->finance_bayar_status ?? ''))) === 'ditolak'): ?>
                                                <span class="badge badge-danger">✕ Ditolak Accounting: <?= htmlspecialchars($po->finance_bayar_catatan ?: '-') ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div><b>Bukti Pengiriman Digital:</b></div>
                                <div class="mt-1">
                                    <?= !empty($po->doc_cro_digital_delivery) ? '<a href="'.htmlspecialchars($po->doc_cro_digital_delivery).'" target="_blank" class="btn btn-xs btn-info"><i class="fas fa-link mr-1"></i>Lihat Bukti Kirim</a>' : '<span class="text-muted">-</span>' ?>
                                </div>
                            </div>
                            <?php if (!empty($can_senior_finance) && !$isRejectedPo): ?>
                                <?php
                                    $btnAccPayClass = (!empty($is_payment_pending_finance) || !empty($is_waiting_payment) || $payJenisCur === 'dp') ? 'btn-success font-weight-bold' : 'btn-outline-success';
                                    $btnAccPayLabel = ($payJenisCur === 'dp') ? 'Update ke LUNAS / Edit Approval' : (!empty($is_payment_approved) ? 'Edit Approval Pembayaran' : 'Approve Pembayaran (Lunas / DP)');
                                ?>
                                <button type="button" class="btn btn-xs <?= $btnAccPayClass ?> btn-block mb-1" data-toggle="modal" data-target="#modalFinanceBayar">
                                    <i class="fas fa-check-double mr-1"></i> <?= $btnAccPayLabel ?>
                                </button>
                            <?php endif; ?>
                            <?php if (!empty($can_upload_bukti_bayar) && !$isRejectedPo): ?>
                                <button type="button" class="btn btn-xs <?= !empty($is_waiting_payment) ? 'btn-warning text-dark font-weight-bold' : 'btn-outline-success' ?> btn-block mb-1" data-toggle="modal" data-target="#modalBuktiBayar">
                                    <i class="fas fa-receipt mr-1"></i> <?= !empty($po->doc_cro_bukti_bayar) ? 'Update Bukti Pembayaran' : 'Upload Bukti Pembayaran' ?>
                                </button>
                            <?php endif; ?>
                            <?php if ($can_upload_doc): ?>
                                <button type="button" class="btn btn-xs btn-outline-primary btn-block" data-toggle="modal" data-target="#modalDocCro">
                                    <i class="fas fa-edit mr-1"></i> Update Dokumen Digital
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARD 5: LOG AKTIVITAS -->
        <div class="card-modern">
            <div class="card-header-modern">
                <h6><i class="fas fa-history"></i> 5. Riwayat Aktivitas & Log Kroscek</h6>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($logs)): ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($logs as $lg): ?>
                            <li class="mb-2 pb-2 border-bottom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="font-weight-bold text-dark"><?= htmlspecialchars($lg->user_nama ?? 'Sistem') ?></span>
                                    <small class="text-muted"><?= date('d/m/Y H:i', strtotime($lg->created_at)) ?></small>
                                </div>
                                <div class="text-muted" style="font-size: 0.85rem;"><?= htmlspecialchars($lg->catatan) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted mb-0">Belum ada riwayat aktivitas tercatat.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<!-- ==================== MODAL APPROVAL CRO ==================== -->
<div class="modal fade" id="modalCro" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/verifikasi_cro') ?>" method="post" id="formModalCro">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-check-circle text-primary mr-2"></i>Verifikasi Tahap 1: Approval CRO</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">1. Cek Data Marketing</label>
                        <select name="cro_cek_data" id="cro_cek_data" class="form-control" required>
                            <option value="SUDAH LENGKAP" <?= ($po->cro_cek_data === 'SUDAH LENGKAP') ? 'selected' : '' ?>>SUDAH LENGKAP</option>
                            <option value="TIDAK LENGKAP" <?= ($po->cro_cek_data === 'TIDAK LENGKAP') ? 'selected' : '' ?>>TIDAK LENGKAP (Hold Pending &amp; Jeda Timer CRO)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">2. Cek Piutang (Manual)</label>
                        <div class="d-flex">
                            <label class="mr-3"><input type="radio" name="cro_cek_piutang" value="TIDAK" <?= ($po->cro_cek_piutang !== 'YA') ? 'checked' : '' ?> onclick="document.getElementById('boxLinkPiutang').style.display='none'"> <b>Tidak Ada Piutang (Lanjut)</b></label>
                            <label><input type="radio" name="cro_cek_piutang" value="YA" <?= ($po->cro_cek_piutang === 'YA') ? 'checked' : '' ?> onclick="document.getElementById('boxLinkPiutang').style.display='block'"> <b>Ada Piutang</b></label>
                        </div>
                        <div id="boxLinkPiutang" style="<?= ($po->cro_cek_piutang === 'YA') ? '' : 'display:none;' ?>" class="mt-2">
                            <input type="url" name="cro_link_approval_po" class="form-control" placeholder="Link Approval PO (Wajib jika ada piutang)" value="<?= htmlspecialchars($po->cro_link_approval_po ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold">3. Cek Stok Gudang</label>
                        <select name="cro_cek_stok" id="cro_cek_stok" class="form-control" required>
                            <option value="STOK READY WAREHOUSE" <?= ($po->cro_cek_stok === 'STOK READY WAREHOUSE') ? 'selected' : '' ?>>STOK READY WAREHOUSE (Proses Seluruhnya ➔ Lanjut Accounting)</option>
                            <option value="PROSES SEBAGIAN" <?= ($po->cro_cek_stok === 'PROSES SEBAGIAN') ? 'selected' : '' ?>>PROSES SEBAGIAN (Stok Ready Sebagian ➔ Lanjut Accounting)</option>
                            <option value="STOK TIDAK READY" <?= ($po->cro_cek_stok === 'STOK TIDAK READY') ? 'selected' : '' ?>>STOK TIDAK READY (HOLD / INDENT ➔ Notif Grup Gudang)</option>
                        </select>
                    </div>

                    <!-- Detail Pemilihan Barang Ready vs Inden Saat PROSES SEBAGIAN -->
                    <div id="boxPartialItems" class="p-3 mb-3 border rounded bg-light" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="font-weight-bold text-dark mb-0">
                                <i class="fas fa-boxes mr-1 text-primary"></i> Pembagian Barang (Ready vs Inden)
                            </label>
                            <small class="text-muted">Tentukan barang yang siap dikirim & yang inden</small>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white mb-1" style="font-size: 0.85rem;">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 30%;">Nama Barang &amp; Qty</th>
                                        <th style="width: 22%;">Status</th>
                                        <th style="width: 16%;">Qty Ready</th>
                                        <th style="width: 16%;">Tgl (Ready / Est)</th>
                                        <th style="width: 16%;">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($items)): ?>
                                        <?php foreach ($items as $it):
                                            $qCro = Md_po_system::resolveItemQty($it);
                                        ?>
                                            <tr class="cro-partial-row" data-qty-total="<?= (float)$qCro['qty_total'] ?>" data-satuan="<?= htmlspecialchars($it->satuan ?: 'Unit') ?>">
                                                <td class="align-middle">
                                                    <b><?= htmlspecialchars($it->nama_barang) ?></b><br>
                                                    <span class="badge badge-light border">Total: <?= (float)$qCro['qty_total'] ?> <?= htmlspecialchars($it->satuan ?: 'Unit') ?></span>
                                                </td>
                                                <td class="align-middle">
                                                    <select name="item_status[<?= $it->id_item ?>]" class="form-control form-control-sm select-item-status">
                                                        <option value="ready" <?= ($qCro['state'] === 'ready') ? 'selected' : '' ?>>Ready Semua</option>
                                                        <option value="partial" <?= ($qCro['state'] === 'partial') ? 'selected' : '' ?>>Sebagian (Ready + Inden)</option>
                                                        <option value="indent" <?= ($qCro['state'] === 'indent') ? 'selected' : '' ?>>Inden Semua</option>
                                                    </select>
                                                </td>
                                                <td class="align-middle">
                                                    <input type="number" step="any" min="0" max="<?= (float)$qCro['qty_total'] ?>" name="item_qty_ready[<?= $it->id_item ?>]" class="form-control form-control-sm inp-cro-qty-ready" value="<?= (float)$qCro['qty_ready'] ?>" <?= ($qCro['state'] !== 'partial') ? 'readonly' : '' ?>>
                                                    <small class="d-block mt-1 cro-qty-sisa text-muted">
                                                        <?= $qCro['qty_indent'] > 0 ? ('Inden: ' . (float)$qCro['qty_indent']) : 'Ready Penuh' ?>
                                                    </small>
                                                </td>
                                                <td class="align-middle">
                                                    <input type="date" name="item_tanggal[<?= $it->id_item ?>]" class="form-control form-control-sm" value="<?= !empty($it->tanggal_ready) ? $it->tanggal_ready : date('Y-m-d') ?>">
                                                </td>
                                                <td class="align-middle">
                                                    <input type="text" name="item_catatan[<?= $it->id_item ?>]" class="form-control form-control-sm" placeholder="Catatan..." value="<?= htmlspecialchars($it->catatan_item ?? '') ?>">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">Tidak ada rincian item dalam PO ini.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <small class="text-muted d-block mt-1">
                            <i class="fas fa-info-circle mr-1 text-primary"></i> <b>Ready Semua:</b> seluruh unit siap kirim. <b>Sebagian:</b> isi jumlah Qty Ready (sisa otomatis jadi Inden yang bisa diupdate kapan saja). <b>Inden Semua:</b> seluruh unit menunggu stok.
                        </small>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Link PJB (Jika ada)</label>
                        <input type="url" name="cro_link_pjb" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->cro_link_pjb ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Link Approval Dokumen PO</label>
                        <input type="url" name="cro_link_approval_po_doc" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->cro_link_approval_po_doc ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Catatan CRO <span id="lblCroCatatanReq" class="text-danger" style="display:none;">* (Wajib untuk Hold Pending)</span></label>
                        <textarea name="cro_catatan" id="cro_catatan" class="form-control" rows="2" placeholder="Catatan evaluasi CRO (misal: DP belum dibayar, perjanjian belum diterima, dokumen belum lengkap, atau unit masih indent)..."><?= htmlspecialchars($po->cro_catatan ?? '') ?></textarea>
                    </div>

                    <?php
                    $is_cro_after_revisi = ($po->status === 'revisi' && ($po->cro_status ?? '') === 'revisi');
                    $cro_wait_h = isset($cro_active_wait_hours) ? (float)$cro_active_wait_hours : (function_exists('getApprovalWaitWorkingHours') ? getApprovalWaitWorkingHours($po->created_at ?? $po->tanggal_po) : 0.0);
                    $cro_is_late = (!$is_cro_after_revisi && $cro_wait_h > 2.0);
                    ?>
                    <?php if (!empty($is_cro_paused)): ?>
                        <div class="alert alert-info py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #0891b2; background: #ecfeff; color: #155e75;">
                            <i class="fas fa-pause-circle mr-1"></i> <b>TIMER SLA CRO SEDANG DIJEDA (<?= ($po->cro_status === 'hold_indent') ? 'HOLD / INDENT' : (($po->cro_status === 'revisi') ? 'REVISI' : 'HOLD PENDING') ?>):</b> Durasi aktif terpakai sebelum dijeda: <u><?= number_format($cro_wait_h, 2) ?> jam kerja</u>. Masa tunggu DP / perjanjian / dokumen / unit indent tidak dihitung sebagai keterlambatan SLA.
                        </div>
                    <?php elseif (!empty($po->cro_timer_elapsed_sec) && (int)$po->cro_timer_elapsed_sec > 0): ?>
                        <div class="alert alert-light border py-2 px-3 small mb-3" style="border-left: 4px solid #2563eb !important; color: #1e3a8a;">
                            <i class="fas fa-stopwatch mr-1"></i> <b>Timer CRO Dilanjutkan:</b> Akumulasi durasi kerja aktif CRO saat ini <u><?= number_format($cro_wait_h, 2) ?> jam kerja</u> (waktu tunggu Marketing saat Hold Pending tidak dihitung).
                        </div>
                    <?php endif; ?>
                    <?php if ($is_cro_after_revisi): ?>
                        <div class="alert alert-info py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #0284c7; background: #f0f9ff; color: #0369a1;">
                            <i class="fas fa-info-circle mr-1"></i> <b>VERIFIKASI TAHAP REVISI:</b> Verifikasi lanjutan setelah data direvisi oleh pihak pengaju/marketing. Peringatan keterlambatan SLA dinonaktifkan karena waktu tunggu berada di pihak pengaju revisi.
                        </div>
                    <?php elseif ($cro_is_late): ?>
                        <div class="alert alert-danger py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #dc2626; background: #fef2f2; color: #991b1b;">
                            <i class="fas fa-exclamation-triangle mr-1"></i> <b>PERINGATAN SLA APPROVAL (>2 JAM KERJA):</b> Waktu respon approval aktif CRO telah berjalan <u><?= number_format($cro_wait_h, 2) ?> jam kerja</u> (maksimal 2 jam). Anda wajib mengisi alasan keterlambatan di bawah ini.
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold text-danger">Alasan Keterlambatan Approval (>2 Jam Kerja) <span class="text-danger">*</span></label>
                            <textarea name="cro_alasan_terlambat" class="form-control border-danger" rows="2" required placeholder="Contoh: Sedang visit instalasi alat di RS / konfirmasi fisik barang ke gudang..."><?= htmlspecialchars($po->cro_alasan_terlambat ?? '') ?></textarea>
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Alasan wajib diisi untuk transparansi SLA dan audit pimpinan.</small>
                        </div>
                    <?php endif; ?>

                    <div class="form-group p-2 px-3 rounded border" style="background: #f5f3ff; border-color: #ddd6fe !important;">
                        <input type="hidden" name="is_proses_visilab" value="0">
                        <?php $croModalVisChecked = $is_visilab_flow || (!empty($has_visilab_item_hint) && ($po->cro_status ?? '') !== 'sesuai'); ?>
                        <label class="mb-0 d-flex align-items-center font-weight-bold" style="cursor: pointer; color: #5b21b6; font-size: 0.88rem;">
                            <input type="checkbox" name="is_proses_visilab" id="chkModalCroProsesVisilab" value="1" class="mr-2" style="transform: scale(1.15);" <?= $croModalVisChecked ? 'checked' : '' ?>>
                            <i class="fas fa-flask mr-1"></i> PO Diproses Visilab (Kirim Pemberitahuan ke Grup Visilab &amp; Alihkan ke Admin Visilab ➔ Pak Azhari ➔ Bu Mega)
                        </label>
                        <div class="row mt-2">
                            <div class="col-md-4 mb-1">
                                <label class="small font-weight-bold mb-1">Jenis PO Visilab</label>
                                <?php $curVJenis = $po->visilab_jenis ?? ($visilab_jenis_effective ?? 'barang'); ?>
                                <select name="visilab_jenis" class="form-control form-control-sm">
                                    <option value="jasa" <?= ($curVJenis === 'jasa') ? 'selected' : '' ?>>Jasa (Kalibrasi / UKES / UPAR)</option>
                                    <option value="barang" <?= ($curVJenis === 'barang') ? 'selected' : '' ?>>Barang Pure Visilab</option>
                                    <option value="tld" <?= ($curVJenis === 'tld') ? 'selected' : '' ?>>Barang — TLD (Wajib Cash Swasta)</option>
                                    <option value="tld_soca" <?= ($curVJenis === 'tld_soca') ? 'selected' : '' ?>>Barang — TLD Soca Mata</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-1">
                                <label class="small font-weight-bold mb-1">Kategori Customer <span id="lblCroCustTipeReq" class="text-danger" style="<?= $croModalVisChecked ? '' : 'display:none;' ?>">*</span></label>
                                <select name="customer_tipe" id="cro_customer_tipe" class="form-control form-control-sm">
                                    <option value="">-- Pilih --</option>
                                    <option value="swasta" <?= (($visilab_ops['customer_tipe'] ?? '') === 'swasta') ? 'selected' : '' ?>>Swasta (Cash / PI Dulu)</option>
                                    <option value="rsud" <?= (($visilab_ops['customer_tipe'] ?? '') === 'rsud') ? 'selected' : '' ?>>RSUD / Pemerintah (Bisa Tempo + SP)</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-1">
                                <label class="small font-weight-bold mb-1">Kelengkapan SP (RSUD)</label>
                                <select name="sp_status" class="form-control form-control-sm">
                                    <option value="belum" <?= (($visilab_ops['sp_status'] ?? '') === 'belum') ? 'selected' : '' ?>>Belum / Tidak Ada</option>
                                    <option value="ecatalog" <?= (($visilab_ops['sp_status'] ?? '') === 'ecatalog') ? 'selected' : '' ?>>SP e-Catalog Lengkap</option>
                                    <option value="manual_ttd" <?= (($visilab_ops['sp_status'] ?? '') === 'manual_ttd') ? 'selected' : '' ?>>SP Manual Cap TTD Direktur</option>
                                </select>
                            </div>
                        </div>
                        <small class="d-block text-muted mt-1">
                            <?= !empty($has_visilab_item_hint) ? '<b style="color:#6d28d9;">Info: Terdeteksi item terkait Visilab.</b> ' : '' ?>Centang jika dialihkan ke Visilab; biarkan tidak dicentang jika barang campuran (package bundling VYM) tetap di alur reguler. <b>Penguncian SOP Visilab:</b> Kategori Customer wajib dipilih, Swasta wajib <b>Cash</b> (tidak boleh Tempo), RSUD Tempo wajib <b>SP</b>, dan RSUD TLD wajib <b>KTP User</b> lengkap.
                        </small>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Keputusan Approval CRO</label>
                        <select name="cro_status" id="cro_status" class="form-control" required>
                            <option value="sesuai" id="opt_cro_sesuai" <?= (($po->cro_status ?? '') === 'sesuai') ? 'selected' : '' ?>>Disetujui / Sesuai (Lanjut ke <?= $is_visilab_flow ? 'Admin Visilab' : 'Accounting / Admin Visilab' ?>)</option>
                            <option value="hold_pending" id="opt_cro_hold_pending" <?= (($po->cro_status ?? '') === 'hold_pending') ? 'selected' : '' ?>>HOLD PENDING (DP Belum Bayar / Perjanjian / Dokumen Belum Lengkap — Timer Dijeda)</option>
                            <option value="revisi" <?= (($po->cro_status ?? '') === 'revisi') ? 'selected' : '' ?>>Perlu Revisi (Kembalikan ke Marketing — Timer Dijeda)</option>
                            <option value="hold_indent" id="opt_cro_hold" <?= (($po->cro_status ?? '') === 'hold_indent') ? 'selected' : '' ?>>HOLD / INDENT (Stok Belum Tersedia / Unit Indent — Timer Dijeda)</option>
                            <option value="ditolak" <?= (($po->cro_status ?? '') === 'ditolak') ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                        <div id="alertCroStok" class="alert alert-warning py-2 px-3 small mt-2" style="display: none; border-left: 4px solid #f59e0b; background: #fffbeb; color: #92400e;">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <span id="alertCroStokText"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Simpan Verifikasi CRO</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL INPUT BUKTI PEMBAYARAN (CRO) ==================== -->
<div class="modal fade" id="modalBuktiBayar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/input_bukti_bayar') ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header" style="background: #fffbeb; border-bottom: 1px solid #fde68a;">
                    <h5 class="modal-title font-weight-bold text-dark">
                        <i class="fas fa-receipt text-warning mr-2"></i>Input Bukti Pembayaran (CRO)
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 px-3 small mb-3" style="border-left: 4px solid #0284c7;">
                        <i class="fas fa-info-circle mr-1"></i>
                        Sistem Pembayaran PO: <b><?= htmlspecialchars($po->sistem_pembayaran ?: 'Cash / DP') ?></b>.<br>
                        Setelah Bukti Pembayaran diupload, notifikasi otomatis dikirim ke <b>Pak Dirangga (Senior Finance)</b> untuk verifikasi &amp; approval bahwa pembayaran sudah masuk ke perusahaan.
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Upload File Bukti Pembayaran (PDF / JPG / PNG, maks 10MB)</label>
                        <input type="file" name="file_bukti_bayar" class="form-control-file border rounded p-2" accept=".pdf,.jpg,.jpeg,.png,.webp">
                        <small class="text-muted">Pilih file bukti transfer / kwitansi DP/Cash, atau isi tautan Google Drive di bawah.</small>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Atau Link Google Drive Bukti Pembayaran</label>
                        <input type="url" name="doc_cro_bukti_bayar" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_cro_bukti_bayar ?? '') ?>">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Catatan Pembayaran (Opsional)</label>
                        <textarea name="cro_bukti_bayar_catatan" class="form-control" rows="2" placeholder="Contoh: DP 50% diterima via BCA tgl... / Pelunasan Cash diterima"><?= htmlspecialchars($po->cro_bukti_bayar_catatan ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success font-weight-bold">
                        <i class="fas fa-check-circle mr-1"></i> Simpan Bukti Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL PEMBERITAHUAN PROSES KE GRUP VISILAB (CRO) ==================== -->
<?php
    $cro_vis_after_revisi = ($po->status === 'revisi' && ($po->cro_status ?? '') === 'revisi');
    $cro_vis_wait_h       = isset($cro_active_wait_hours) ? (float)$cro_active_wait_hours : (function_exists('getApprovalWaitWorkingHours') ? getApprovalWaitWorkingHours($po->created_at ?? $po->tanggal_po) : 0.0);
    $cro_vis_need_late    = (($po->cro_status ?? '') !== 'sesuai' && !$cro_vis_after_revisi && $cro_vis_wait_h > 2.0);
?>
<div class="modal fade" id="modalKirimVisilab" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/alihkan_ke_visilab') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <input type="hidden" name="aksi" value="aktifkan">
                <div class="modal-header" style="background: #f5f3ff; border-bottom: 1px solid #ddd6fe;">
                    <h5 class="modal-title font-weight-bold" style="color: #5b21b6;">
                        <i class="fas fa-bell mr-2"></i>Pemberitahuan Proses PO ke Grup Visilab
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert py-2 px-3 small mb-3" style="background: #f5f3ff; border-left: 4px solid #7c3aed; color: #4c1d95;">
                        <b>Alur Proses PO Visilab yang akan aktif:</b><br>
                        1. <b>CRO</b> kirim pemberitahuan ke <b>Grup Visilab &amp; Marketing</b><br>
                        2. <b>Admin Visilab</b>: Terbitkan <b>PI</b> (untuk Swasta/Cash) ➔ setelah dana di-approve <b>Pak Dirangga (Finance)</b>, update <b>Invoice Final</b><br>
                        3. <b>Pak Azhari</b>: Verifikasi &amp; penerbitan <b>Faktur Pajak</b><br>
                        4. <b>Manager Visilab (Bu Mega)</b>: Approval Akhir ➔ jika Barang/TLD siap diproses masuk ke <b>Grup Gudang</b>
                    </div>

                    <?php $curVJenisModal = $po->visilab_jenis ?? ($visilab_jenis_effective ?? 'barang'); ?>
                    <div class="form-group">
                        <label class="font-weight-bold">Jenis PO Unit Visilab <span class="text-danger">*</span></label>
                        <select name="visilab_jenis" class="form-control" required>
                            <option value="jasa" <?= ($curVJenisModal === 'jasa') ? 'selected' : '' ?>>Jasa (Kalibrasi / UKES / UPAR — Form &amp; Jadwal Teknis)</option>
                            <option value="barang" <?= ($curVJenisModal === 'barang') ? 'selected' : '' ?>>Barang Pure Visilab (Masuk Grup Gudang saat Siap Diproses)</option>
                            <option value="tld" <?= ($curVJenisModal === 'tld') ? 'selected' : '' ?>>Barang — TLD (KTP User, Pindah Stok WH, Surat Zero Check)</option>
                            <option value="tld_soca" <?= ($curVJenisModal === 'tld_soca') ? 'selected' : '' ?>>Barang — TLD Soca Mata (+ PO TLD WH ➔ Finance ➔ Nuklindo)</option>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Kategori Customer <span class="text-danger">*</span></label>
                            <select name="customer_tipe" class="form-control form-control-sm" required>
                                <option value="">-- Wajib Pilih --</option>
                                <option value="swasta" <?= (($visilab_ops['customer_tipe'] ?? '') === 'swasta') ? 'selected' : '' ?>>Swasta (Wajib Cash via PI)</option>
                                <option value="rsud" <?= (($visilab_ops['customer_tipe'] ?? '') === 'rsud') ? 'selected' : '' ?>>RSUD / Pemerintah (Bisa Tempo + SP)</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Kelengkapan SP (Wajib jika RSUD Tempo)</label>
                            <select name="sp_status" class="form-control form-control-sm">
                                <option value="belum" <?= (($visilab_ops['sp_status'] ?? '') === 'belum') ? 'selected' : '' ?>>Belum / Tidak Ada</option>
                                <option value="ecatalog" <?= (($visilab_ops['sp_status'] ?? '') === 'ecatalog') ? 'selected' : '' ?>>SP e-Catalog Lengkap</option>
                                <option value="manual_ttd" <?= (($visilab_ops['sp_status'] ?? '') === 'manual_ttd') ? 'selected' : '' ?>>SP Manual Cap TTD Direktur</option>
                            </select>
                        </div>
                    </div>
                    <div class="small text-muted mb-2">
                        <i class="fas fa-shield-alt text-primary mr-1"></i>
                        <b>Validasi SOP:</b> Sistem Pembayaran PO saat ini <b><?= htmlspecialchars($po->sistem_pembayaran ?: 'Cash') ?></b>. Customer Swasta wajib <b>Cash</b>, RSUD Tempo wajib dilengkapi <b>SP</b>, dan RSUD TLD wajib sudah melampirkan <b>KTP User</b> (status saat ini: <b><?= !empty($is_tld_ktp_complete) ? 'Lengkap' : 'Belum Lengkap' ?></b>).
                    </div>

                    <?php if (($po->cro_status ?? '') !== 'sesuai'): ?>
                        <div class="form-group">
                            <label class="font-weight-bold">Status Stok Barang (Cek CRO)</label>
                            <select name="cro_cek_stok" class="form-control">
                                <option value="STOK READY WAREHOUSE" <?= ($po->cro_cek_stok !== 'PROSES SEBAGIAN') ? 'selected' : '' ?>>STOK READY WAREHOUSE (Proses Seluruhnya)</option>
                                <option value="PROSES SEBAGIAN" <?= ($po->cro_cek_stok === 'PROSES SEBAGIAN') ? 'selected' : '' ?>>PROSES SEBAGIAN (Ada Barang Indent)</option>
                            </select>
                            <small class="text-muted">Tahap CRO otomatis ditandai <b>Sesuai</b> agar Admin Visilab bisa langsung memproses administrasi &amp; Invoice.</small>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="font-weight-bold">Catatan CRO untuk Grup Visilab (Opsional)</label>
                        <textarea name="cro_catatan" class="form-control" rows="2" placeholder="Contoh: Barang unit Visilab sudah dicek, mohon Admin Visilab proses administrasi & invoice..."><?= htmlspecialchars($po->cro_catatan ?? '') ?></textarea>
                    </div>

                    <?php if ($cro_vis_need_late): ?>
                        <div class="alert alert-danger py-2 px-3 small font-weight-bold mb-2">
                            <i class="fas fa-exclamation-triangle mr-1"></i> Waktu respon CRO telah berjalan <u><?= number_format($cro_vis_wait_h, 2) ?> jam kerja</u> (&gt;2 jam). Wajib isi alasan keterlambatan.
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-weight-bold text-danger">Alasan Keterlambatan CRO <span class="text-danger">*</span></label>
                            <textarea name="cro_alasan_terlambat" class="form-control border-danger" rows="2" required placeholder="Alasan keterlambatan respon CRO..."><?= htmlspecialchars($po->cro_alasan_terlambat ?? '') ?></textarea>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn text-white font-weight-bold shadow-sm" style="background: #7c3aed;">
                        <i class="fas fa-paper-plane mr-1"></i> Kirim Pemberitahuan ke Grup Visilab
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL TERBITKAN PROFORMA INVOICE (PI) ==================== -->
<div class="modal fade" id="modalPi" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/simpan_pi') ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header" style="background: #f0f9ff; border-bottom: 1px solid #bae6fd;">
                    <h5 class="modal-title font-weight-bold text-primary">
                        <i class="fas fa-file-alt mr-2"></i>Terbitkan Proforma Invoice (PI)
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="fas fa-info-circle mr-1"></i>
                        Upload / masukkan link <b>Proforma Invoice (PI)</b> untuk dikirim ke customer (khusus pembayaran Cash / DP). Notifikasi WA akan otomatis dikirim ke grup terkait.
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Upload File PI (PDF / Gambar / Excel, maks 10MB)</label>
                        <input type="file" name="file_pi" class="form-control-file border rounded p-2" accept=".pdf,.jpg,.jpeg,.png,.webp,.xls,.xlsx,.doc,.docx">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Atau Link Google Drive Proforma Invoice (PI)</label>
                        <input type="url" name="doc_visilab_pi" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_visilab_pi ?? '') ?>">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Catatan PI (Opsional)</label>
                        <textarea name="pi_catatan" class="form-control" rows="2" placeholder="Contoh: PI No. 012/PI-VISILAB/XII/2026 sudah siap dikirim ke customer..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">
                        <i class="fas fa-paper-plane mr-1"></i> Simpan PI &amp; Kirim Notifikasi Grup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL APPROVAL PEMBAYARAN LUNAS / DP (TEAM ACCOUNTING / SENIOR FINANCE) ==================== -->
<?php
    $curFinStatusModal = strtolower(trim((string)($po->finance_bayar_status ?? '')));
    $curFinJenisModal  = strtolower(trim((string)($po->finance_bayar_jenis ?? '')));
    $defaultOptModal   = ($curFinStatusModal === 'ditolak') ? 'ditolak' : (($curFinJenisModal === 'dp') ? 'dp' : 'lunas');
    $poTotalModal      = (float)($po->nominal_total_akhir ?: ($po->nominal_po ?: 0));
    $poDpModal         = !empty($po->cicilan_dp_nominal) ? (float)$po->cicilan_dp_nominal : 0.0;
    $curNomModal       = !empty($po->finance_bayar_nominal) ? (float)$po->finance_bayar_nominal : ($defaultOptModal === 'dp' && $poDpModal > 0 ? $poDpModal : $poTotalModal);
?>
<div class="modal fade" id="modalFinanceBayar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="formFinanceBayar" action="<?= base_url('po_system/verifikasi_bukti_bayar_finance') ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header" style="background: #f0fdf4; border-bottom: 1px solid #bbf7d0;">
                    <h5 class="modal-title font-weight-bold text-success">
                        <i class="fas fa-check-double mr-2"></i>Approval Pembayaran Lunas / DP (Team Accounting)
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="p-3 mb-3 rounded border bg-light small">
                        <div><b>No. PO:</b> <?= htmlspecialchars($po->no_po) ?> &bull; <b>Total PO:</b> <?= $fmtRp($poTotalModal) ?></div>
                        <div><b>Sistem Pembayaran:</b> <?= htmlspecialchars($po->sistem_pembayaran ?: '-') ?><?= $poDpModal > 0 ? ' (Rencana DP: ' . $fmtRp($poDpModal) . ')' : '' ?></div>
                        <?php if (!empty($po->doc_cro_bukti_bayar)): ?>
                            <div class="mt-2">
                                <a href="<?= htmlspecialchars($po->doc_cro_bukti_bayar) ?>" target="_blank" class="btn btn-sm btn-outline-primary font-weight-bold">
                                    <i class="fas fa-external-link-alt mr-1"></i> Buka &amp; Periksa Bukti Pembayaran
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="mt-1 text-muted"><i class="fas fa-info-circle mr-1"></i>Bukti bayar belum diupload CRO/Marketing — Accounting dapat langsung approve berdasarkan mutasi rekening perusahaan.</div>
                        <?php endif; ?>
                        <?php if (!empty($po->cro_bukti_bayar_catatan)): ?>
                            <div class="mt-2 text-muted font-italic">Catatan pengupload: "<?= htmlspecialchars($po->cro_bukti_bayar_catatan) ?>"</div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Status Approval Pembayaran (Team Accounting) <span class="text-danger">*</span></label>
                        <select name="finance_bayar_status" id="selectFinanceBayarStatus" class="form-control font-weight-bold" required
                                data-total-po="<?= number_format($poTotalModal, 0, ',', '.') ?>"
                                data-dp-po="<?= $poDpModal > 0 ? number_format($poDpModal, 0, ',', '.') : '' ?>">
                            <option value="lunas" <?= ($defaultOptModal === 'lunas') ? 'selected' : '' ?>>LUNAS — Pembayaran Penuh Sudah Masuk ke Rekening Perusahaan</option>
                            <option value="dp" <?= ($defaultOptModal === 'dp') ? 'selected' : '' ?>>DP (Uang Muka) — Pembayaran DP Sudah Masuk ke Rekening Perusahaan</option>
                            <option value="ditolak" <?= ($defaultOptModal === 'ditolak') ? 'selected' : '' ?>>DITOLAK — Dana Belum Masuk / Nominal Tidak Sesuai</option>
                        </select>
                    </div>
                    <div class="form-group" id="groupFinanceBayarNominal" style="<?= $defaultOptModal === 'ditolak' ? 'display:none;' : '' ?>">
                        <label class="font-weight-bold">Nominal Dana Masuk (Rp)</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text font-weight-bold">Rp</span></div>
                            <input type="text" name="finance_bayar_nominal" id="inputFinanceBayarNominal" class="form-control"
                                   placeholder="Contoh: 7.853.603"
                                   value="<?= $curNomModal > 0 ? number_format($curNomModal, 0, ',', '.') : '' ?>">
                        </div>
                        <small class="text-muted">Otomatis terisi total PO untuk <b>LUNAS</b>. Untuk <b>DP</b>, isi nominal DP yang diterima agar sisa pelunasan terlihat di sistem.</small>
                    </div>
                    <div class="form-group" id="groupFinanceBuktiMutasi" style="<?= $defaultOptModal === 'ditolak' ? 'display:none;' : '' ?>">
                        <label class="font-weight-bold">Upload Bukti Screenshot Mutasi Bank / Rekening Koran <span class="text-danger">*</span></label>
                        <?php if (!empty($po->doc_finance_bukti_mutasi)): ?>
                            <div class="mb-2">
                                <a href="<?= htmlspecialchars($po->doc_finance_bukti_mutasi) ?>" target="_blank" class="btn btn-xs btn-outline-success font-weight-bold">
                                    <i class="fas fa-university mr-1"></i> Lihat Bukti Mutasi Terupload Saat Ini
                                </a>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="file_bukti_mutasi" id="inputFileBuktiMutasi" class="form-control-file border rounded p-2" accept=".jpg,.jpeg,.png,.webp,.pdf">
                        <small class="text-muted d-block mt-1">Wajib lampirkan screenshot mutasi rekening koran perusahaan (JPG / PNG / WEBP / PDF, maks 10MB), bukan bukti transfer dari customer.</small>
                        <input type="url" name="doc_finance_bukti_mutasi" id="inputUrlBuktiMutasi" class="form-control form-control-sm mt-2"
                               placeholder="Atau tempel link Google Drive bukti mutasi bank (opsional)..."
                               value="<?= htmlspecialchars($po->doc_finance_bukti_mutasi ?? '') ?>">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Catatan Accounting / Finance (Wajib jika Ditolak)</label>
                        <textarea name="finance_bayar_catatan" class="form-control" rows="2" placeholder="Contoh: Masuk BCA tgl ... (Lunas / DP 50%)"><?= htmlspecialchars($po->finance_bayar_catatan ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success font-weight-bold">
                        <i class="fas fa-check-circle mr-1"></i> Simpan Approval Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function(){
    var form = document.getElementById('formFinanceBayar');
    var sel  = document.getElementById('selectFinanceBayarStatus');
    var grp  = document.getElementById('groupFinanceBayarNominal');
    var grpM = document.getElementById('groupFinanceBuktiMutasi');
    var inp  = document.getElementById('inputFinanceBayarNominal');
    var fMut = document.getElementById('inputFileBuktiMutasi');
    var uMut = document.getElementById('inputUrlBuktiMutasi');
    if (!sel || !grp || !inp) return;
    sel.addEventListener('change', function(){
        if (this.value === 'ditolak') {
            grp.style.display = 'none';
            if (grpM) grpM.style.display = 'none';
        } else {
            grp.style.display = '';
            if (grpM) grpM.style.display = '';
            if (this.value === 'lunas' && this.dataset.totalPo) {
                inp.value = this.dataset.totalPo;
            } else if (this.value === 'dp' && this.dataset.dpPo) {
                inp.value = this.dataset.dpPo;
            }
        }
    });
    if (form && fMut && uMut) {
        form.addEventListener('submit', function(e){
            if (sel.value !== 'ditolak') {
                var hasFile = fMut.files && fMut.files.length > 0;
                var hasUrl  = uMut.value.trim() !== '';
                if (!hasFile && !hasUrl) {
                    e.preventDefault();
                    alert('Bukti Screenshot Mutasi Bank / Rekening Koran wajib diupload sebelum menyimpan approval dana masuk.');
                    fMut.focus();
                }
            }
        });
    }
})();
</script>

<!-- ==================== MODAL APPROVAL ACCOUNTING / ADMIN VISILAB ==================== -->
<div class="modal fade" id="modalAcc" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/verifikasi_acc') ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header" <?= $is_visilab_flow ? 'style="background:#f5f3ff; border-bottom:1px solid #ddd6fe;"' : '' ?>>
                    <h5 class="modal-title font-weight-bold" <?= $is_visilab_flow ? 'style="color:#5b21b6;"' : '' ?>>
                        <i class="fas <?= $is_visilab_flow ? 'fa-flask' : 'fa-calculator text-primary' ?> mr-2"></i>
                        <?= $is_visilab_flow ? ($is_visilab_tempo ? 'Tahap 2: Admin Visilab (Cek Administrasi & Approval)' : 'Tahap 2: Admin Visilab (Cek Administrasi & Invoice)') : 'Verifikasi Tahap 2: Approval Accounting' ?>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <?php if ($hasSyaratFaktur): ?>
                        <div class="alert alert-warning py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #f59e0b; background: #fffbeb; color: #92400e;">
                            <i class="fas fa-exclamation-triangle mr-1"></i> <b>PERHATIAN <?= $is_visilab_flow ? 'ADMIN VISILAB' : 'ACCOUNTING' ?>:</b> Customer mensyaratkan <u>Faktur Pajak sebagai Syarat Pembayaran</u>! Pastikan dokumen penagihan menyertakan faktur pajak.
                        </div>
                    <?php endif; ?>
                    <?php if ($is_visilab_flow && !empty($is_tld_po) && empty($is_tld_ktp_complete)): ?>
                        <?php if (!empty($requires_payment) && empty($is_payment_approved)): ?>
                            <div class="alert alert-info py-2 px-3 small mb-3" style="border-left: 4px solid #0284c7; background: #f0f9ff; color: #075985;">
                                <i class="fas fa-id-card mr-1"></i> <b>Info KTP User TLD:</b> KTP User TLD belum dilengkapi (dapat disusulkan setelah customer melakukan pembayaran, dan wajib lengkap sebelum <b>Release ke Warehouse</b>).
                            </div>
                        <?php else: ?>
                            <div class="alert alert-danger py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #dc2626; background: #fef2f2; color: #991b1b;">
                                <i class="fas fa-lock mr-1"></i> <b>KTP USER TLD BELUM LENGKAP:</b> Pembayaran sudah disetujui — mohon lengkapi KTP User TLD di Card 3A sebelum menyelesaikan tahap Admin Visilab.
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($is_visilab_flow && !empty($requires_payment) && empty($is_payment_approved)): ?>
                        <div class="alert alert-warning py-2 px-3 small mb-3" style="border-left: 4px solid #f59e0b; background: #fffbeb; color: #92400e;">
                            <i class="fas fa-info-circle mr-1"></i> <b>Pengingat Pembayaran Cash/DP:</b> Bukti bayar belum di-approve <b>Pak Dirangga (Senior Finance)</b>. Jika customer belum bayar, terbitkan <b>Proforma Invoice (PI)</b> terlebih dahulu sebelum menerbitkan Invoice Final.
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label class="font-weight-bold">1. <?= $is_visilab_flow ? 'Cek Kelengkapan Administrasi & Kesesuaian Harga' : 'Cek Kesesuaian Harga' ?></label>
                        <select name="acc_cek_harga" class="form-control" required>
                            <option value="SUDAH SESUAI" <?= ($po->acc_cek_harga === 'SUDAH SESUAI') ? 'selected' : '' ?>>SUDAH SESUAI</option>
                            <option value="TIDAK" <?= ($po->acc_cek_harga === 'TIDAK') ? 'selected' : '' ?>>TIDAK SESUAI</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">2. Sistem Harga</label>
                        <select name="acc_sistem_harga" class="form-control" required>
                            <option value="SUDAH SESUAI" <?= ($po->acc_sistem_harga === 'SUDAH SESUAI') ? 'selected' : '' ?>>SUDAH SESUAI</option>
                            <option value="TIDAK" <?= ($po->acc_sistem_harga === 'TIDAK') ? 'selected' : '' ?>>TIDAK SESUAI</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">3. Sistem Pembayaran (TOP/Cash/COD/Cicilan)</label>
                        <select name="acc_sistem_pembayaran" class="form-control" required>
                            <option value="SUDAH SESUAI" <?= ($po->acc_sistem_pembayaran === 'SUDAH SESUAI') ? 'selected' : '' ?>>SUDAH SESUAI</option>
                            <option value="TIDAK" <?= ($po->acc_sistem_pembayaran === 'TIDAK') ? 'selected' : '' ?>>TIDAK SESUAI</option>
                        </select>
                    </div>
                    <?php if ($is_visilab_tempo): ?>
                        <?php $vCustTipeModal = strtolower(trim((string)($visilab_ops['customer_tipe'] ?? ''))); ?>
                        <div class="alert alert-info py-2 px-3 small mb-3" style="border-left: 4px solid #0284c7; background: #f0f9ff; color: #0369a1;">
                            <i class="fas fa-info-circle mr-1"></i>
                            <b>PO <?= htmlspecialchars($po->sistem_pembayaran ?: 'Tempo') ?><?= $vCustTipeModal === 'rsud' ? ' (RSUD / Pemerintah)' : '' ?>:</b>
                            Belum perlu input PI/Invoice untuk melakukan approval. Invoice dapat dilengkapi nanti di panel <b>4. Dokumen Kelengkapan PO</b>.
                        </div>
                    <?php elseif ($is_visilab_flow): ?>
                        <div class="p-3 mb-3 rounded border" style="background: #f5f3ff; border-color: #ddd6fe !important;">
                            <div class="font-weight-bold small mb-2" style="color: #5b21b6;"><i class="fas fa-file-invoice mr-1"></i> Dokumen Invoice (Admin Visilab)</div>
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold mb-1">Upload File Invoice (PDF / Gambar / Excel, maks 10MB)</label>
                                <input type="file" name="file_invoice_visilab" class="form-control-file border rounded p-1 bg-white" accept=".pdf,.jpg,.jpeg,.png,.webp,.xls,.xlsx,.doc,.docx">
                            </div>
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold mb-1">Atau Link Google Drive Invoice</label>
                                <input type="url" name="doc_acc_invoice" class="form-control form-control-sm" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_acc_invoice ?? '') ?>">
                            </div>
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold mb-1">Link Kwitansi (Opsional)</label>
                                <input type="url" name="doc_acc_kwitansi" class="form-control form-control-sm" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_acc_kwitansi ?? '') ?>">
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label class="font-weight-bold"><?= $is_visilab_flow ? 'Catatan Admin Visilab' : 'Catatan Accounting' ?></label>
                        <textarea name="acc_catatan" class="form-control" rows="2" placeholder="<?= $is_visilab_flow ? 'Catatan administrasi / nomor invoice...' : 'Catatan harga/termin...' ?>"><?= htmlspecialchars($po->acc_catatan ?? '') ?></textarea>
                    </div>

                    <?php
                    $is_acc_after_revisi = ($po->status === 'revisi' || (!empty($po->acc_status) && $po->acc_status === 'revisi'));
                    $acc_prev_t = $po->cro_date ?: ($po->created_at ?? $po->tanggal_po);
                    $acc_wait_h = function_exists('getApprovalWaitWorkingHours') ? getApprovalWaitWorkingHours($acc_prev_t) : 0.0;
                    $acc_is_late = (!$is_acc_after_revisi && $acc_wait_h > 2.0);
                    ?>
                    <?php if ($is_acc_after_revisi): ?>
                        <div class="alert alert-info py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #0284c7; background: #f0f9ff; color: #0369a1;">
                            <i class="fas fa-info-circle mr-1"></i> <b>VERIFIKASI TAHAP REVISI:</b> Verifikasi lanjutan setelah data direvisi oleh pihak pengaju/marketing. Peringatan keterlambatan SLA dinonaktifkan karena waktu tunggu berada di pihak pengaju revisi.
                        </div>
                    <?php elseif ($acc_is_late): ?>
                        <div class="alert alert-danger py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #dc2626; background: #fef2f2; color: #991b1b;">
                            <i class="fas fa-exclamation-triangle mr-1"></i> <b>PERINGATAN SLA APPROVAL (>2 JAM KERJA):</b> Waktu respon approval telah berjalan <u><?= $acc_wait_h ?> jam kerja</u> (maksimal 2 jam). Anda wajib mengisi alasan keterlambatan di bawah ini.
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold text-danger">Alasan Keterlambatan Approval (>2 Jam Kerja) <span class="text-danger">*</span></label>
                            <textarea name="acc_alasan_terlambat" class="form-control border-danger" rows="2" required placeholder="Contoh: Menunggu konfirmasi administrasi / penerbitan invoice..."><?= htmlspecialchars($po->acc_alasan_terlambat ?? '') ?></textarea>
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Alasan wajib diisi untuk transparansi SLA dan audit pimpinan.</small>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="font-weight-bold">Keputusan <?= $is_visilab_flow ? 'Admin Visilab' : 'Accounting' ?></label>
                        <select name="acc_status" class="form-control" required>
                            <option value="sesuai" <?= (($po->acc_status ?? '') === 'sesuai') ? 'selected' : '' ?>>Disetujui / Sesuai (Lanjut ke Pajak<?= $is_visilab_flow ? ' — Pak Azhari' : '' ?>)</option>
                            <option value="revisi" <?= (($po->acc_status ?? '') === 'revisi') ? 'selected' : '' ?>>Perlu Revisi</option>
                            <option value="ditolak" <?= (($po->acc_status ?? '') === 'ditolak') ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn <?= $is_visilab_flow ? 'text-white' : 'btn-primary' ?> font-weight-bold" <?= $is_visilab_flow ? 'style="background:#7c3aed;"' : '' ?>>
                        <?= $is_visilab_flow ? ($is_visilab_tempo ? 'Simpan Cek Adm & Approval Visilab' : 'Simpan Cek Adm & Invoice Visilab') : 'Simpan Verifikasi Accounting' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL APPROVAL PAJAK ==================== -->
<div class="modal fade" id="modalPajak" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/verifikasi_pajak') ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-receipt text-primary mr-2"></i><?= $is_visilab_flow ? 'Tahap 3: Faktur Pajak — Pak Azhari' : 'Verifikasi Tahap 3: Approval Pajak (Tax)' ?></h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <?php if ($hasSyaratFaktur): ?>
                        <div class="alert alert-warning py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #ef4444; background: #fef2f2; color: #991b1b;">
                            <i class="fas fa-exclamation-circle mr-1"></i> <b>PERHATIAN DIVISI PAJAK:</b> Customer mensyaratkan <u>Faktur Pajak sebagai Syarat Pembayaran</u>! Penerbitan Faktur Pajak wajib diprioritaskan sebelum penagihan customer.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-light border py-2 px-3 small text-muted mb-3">
                            <i class="fas fa-info-circle mr-1"></i> Catatan: Faktur Pajak BUKAN sebagai syarat pembayaran customer.
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label class="font-weight-bold">1. Cek Pajak</label>
                        <select name="pajak_cek_pajak" class="form-control" required>
                            <option value="SUDAH SESUAI" <?= ($po->pajak_cek_pajak === 'SUDAH SESUAI') ? 'selected' : '' ?>>SUDAH SESUAI</option>
                            <option value="TIDAK" <?= ($po->pajak_cek_pajak === 'TIDAK') ? 'selected' : '' ?>>TIDAK SESUAI</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">2. Sistem Perpajakan (PPN/Non PPN/Endorsement)</label>
                        <select name="pajak_sistem_perpajakan" class="form-control" required>
                            <option value="SUDAH SESUAI" <?= ($po->pajak_sistem_perpajakan === 'SUDAH SESUAI') ? 'selected' : '' ?>>SUDAH SESUAI</option>
                            <option value="TIDAK" <?= ($po->pajak_sistem_perpajakan === 'TIDAK') ? 'selected' : '' ?>>TIDAK SESUAI</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Upload File Faktur Pajak (Opsional — PDF / Gambar)</label>
                        <input type="file" name="file_faktur_pajak" class="form-control-file border rounded p-1" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Atau Link Approval Faktur Pajak</label>
                        <input type="url" name="pajak_link_approval_faktur" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->pajak_link_approval_faktur ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Catatan Pajak</label>
                        <textarea name="pajak_catatan" class="form-control" rows="2" placeholder="Catatan pajak..."><?= htmlspecialchars($po->pajak_catatan ?? '') ?></textarea>
                    </div>

                    <?php
                    $is_pjk_after_revisi = ($po->status === 'revisi' || (!empty($po->pajak_status) && $po->pajak_status === 'revisi'));
                    $pjk_prev_t = $po->acc_date ?: ($po->cro_date ?: ($po->created_at ?? $po->tanggal_po));
                    $pjk_wait_h = function_exists('getApprovalWaitWorkingHours') ? getApprovalWaitWorkingHours($pjk_prev_t) : 0.0;
                    $pjk_is_late = (!$is_pjk_after_revisi && $pjk_wait_h > 2.0);
                    ?>
                    <?php if ($is_pjk_after_revisi): ?>
                        <div class="alert alert-info py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #0284c7; background: #f0f9ff; color: #0369a1;">
                            <i class="fas fa-info-circle mr-1"></i> <b>VERIFIKASI TAHAP REVISI:</b> Verifikasi lanjutan setelah data direvisi oleh pihak pengaju/marketing. Peringatan keterlambatan SLA dinonaktifkan karena waktu tunggu berada di pihak pengaju revisi.
                        </div>
                    <?php elseif ($pjk_is_late): ?>
                        <div class="alert alert-danger py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #dc2626; background: #fef2f2; color: #991b1b;">
                            <i class="fas fa-exclamation-triangle mr-1"></i> <b>PERINGATAN SLA APPROVAL (>2 JAM KERJA):</b> Waktu respon approval telah berjalan <u><?= $pjk_wait_h ?> jam kerja</u> (maksimal 2 jam). Anda wajib mengisi alasan keterlambatan di bawah ini.
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold text-danger">Alasan Keterlambatan Approval (>2 Jam Kerja) <span class="text-danger">*</span></label>
                            <textarea name="pajak_alasan_terlambat" class="form-control border-danger" rows="2" required placeholder="Contoh: Sedang rekonsiliasi data faktur pajak keluaran e-faktur..."><?= htmlspecialchars($po->pajak_alasan_terlambat ?? '') ?></textarea>
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Alasan wajib diisi untuk transparansi SLA dan audit pimpinan.</small>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="font-weight-bold">Keputusan Pajak</label>
                        <select name="pajak_status" class="form-control" required>
                            <option value="sesuai" <?= (($po->pajak_status ?? '') === 'sesuai') ? 'selected' : '' ?>>Disetujui / Sesuai (Lanjut ke <?= $is_visilab_flow ? 'Manager Visilab Bu Mega' : 'General Manager' ?>)</option>
                            <option value="revisi" <?= (($po->pajak_status ?? '') === 'revisi') ? 'selected' : '' ?>>Perlu Revisi</option>
                            <option value="ditolak" <?= (($po->pajak_status ?? '') === 'ditolak') ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Simpan Verifikasi Pajak</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL APPROVAL FINAL (GM / MANAGER VISILAB BU MEGA) ==================== -->
<div class="modal fade" id="modalGm" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/verifikasi_gm') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header" <?= $is_visilab_flow ? 'style="background:#f5f3ff; border-bottom:1px solid #ddd6fe;"' : '' ?>>
                    <h5 class="modal-title font-weight-bold" <?= $is_visilab_flow ? 'style="color:#5b21b6;"' : '' ?>>
                        <i class="fas fa-signature text-success mr-2"></i>
                        <?= $is_visilab_flow ? 'Tahap 4: Approval Akhir Manager Visilab (Bu Mega)' : 'Tahap 4: Persetujuan Final General Manager (GM)' ?>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle mr-1"></i> Saat disetujui, sistem akan otomatis mengubah status PO menjadi <b>SIAP DIPROSES</b> dan mengirim notifikasi WhatsApp ke <b>Grup Visilab, Grup Marketing, &amp; Grup Gudang</b> untuk diproses pengirimannya.
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Persetujuan PO Diproses</label>
                        <select name="gm_status" class="form-control" required>
                            <option value="disetujui">DISETUJUI (PO Resmi Siap Diproses ➔ Masuk Grup Gudang)</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Catatan <?= htmlspecialchars($finalApproverLabel) ?></label>
                        <textarea name="gm_catatan" class="form-control" rows="2" placeholder="Instruksi / catatan pelaksanaan..."><?= htmlspecialchars($po->gm_catatan ?? '') ?></textarea>
                    </div>

                    <?php
                    $is_gm_after_revisi = ($po->status === 'revisi' || (!empty($po->gm_status) && in_array($po->gm_status, ['revisi', 'ditolak'], true)));
                    $gm_prev_t = $po->pajak_date ?: ($po->acc_date ?: ($po->cro_date ?: ($po->created_at ?? $po->tanggal_po)));
                    $gm_wait_h = function_exists('getApprovalWaitWorkingHours') ? getApprovalWaitWorkingHours($gm_prev_t) : 0.0;
                    $gm_is_late = (!$is_gm_after_revisi && $gm_wait_h > 2.0);
                    ?>
                    <?php if ($is_gm_after_revisi): ?>
                        <div class="alert alert-info py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #0284c7; background: #f0f9ff; color: #0369a1;">
                            <i class="fas fa-info-circle mr-1"></i> <b>VERIFIKASI TAHAP REVISI:</b> Verifikasi lanjutan setelah data direvisi oleh pihak pengaju/marketing. Peringatan keterlambatan SLA dinonaktifkan karena waktu tunggu berada di pihak pengaju revisi.
                        </div>
                    <?php elseif ($gm_is_late): ?>
                        <div class="alert alert-danger py-2 px-3 small font-weight-bold mb-3" style="border-left: 4px solid #dc2626; background: #fef2f2; color: #991b1b;">
                            <i class="fas fa-exclamation-triangle mr-1"></i> <b>PERINGATAN SLA APPROVAL (>2 JAM KERJA):</b> Waktu respon persetujuan <?= htmlspecialchars($finalApproverShort) ?> telah berjalan <u><?= $gm_wait_h ?> jam kerja</u> (maksimal 2 jam). Anda wajib mengisi alasan keterlambatan di bawah ini.
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold text-danger">Alasan Keterlambatan Approval (>2 Jam Kerja) <span class="text-danger">*</span></label>
                            <textarea name="gm_alasan_terlambat" class="form-control border-danger" rows="2" required placeholder="Contoh: Sedang memimpin rapat evaluasi / perjalanan dinas luar kota..."><?= htmlspecialchars($po->gm_alasan_terlambat ?? '') ?></textarea>
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Alasan wajib diisi untuk transparansi SLA dan audit pimpinan.</small>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-success font-weight-bold">Simpan Persetujuan <?= htmlspecialchars($finalApproverShort) ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL TOLAK PO KHUSUS APPROVER FINAL (POST-APPROVAL) ==================== -->
<div class="modal fade" id="modalGmReject" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-danger">
            <form action="<?= base_url('po_system/tolak_po_gm') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold text-white"><i class="fas fa-exclamation-triangle mr-2"></i>Penolakan PO (Revisi Keputusan <?= htmlspecialchars($finalApproverShort) ?>)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning" style="background: #fffbeb; border-color: #fde68a; color: #92400e;">
                        <i class="fas fa-info-circle mr-1"></i> Tindakan ini akan <b>membatalkan status ACC</b> yang sebelumnya diberikan oleh <?= htmlspecialchars($finalApproverLabel) ?>, dan mengubah status PO menjadi <b>DITOLAK</b>.
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold text-danger">Alasan Penolakan PO <span class="text-danger">*</span></label>
                        <textarea name="gm_catatan" class="form-control" rows="3" required placeholder="Tuliskan alasan lengkap penolakan / pembatalan ACC PO ini..."></textarea>
                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Alasan penolakan akan dicatat dalam riwayat log PO dan dikirimkan sebagai notifikasi ke tim terkait.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger font-weight-bold" onclick="return confirm('Apakah Anda yakin ingin MENOLAK PO ini dan membatalkan persetujuan sebelumnya?')">
                        <i class="fas fa-times-circle mr-1"></i> Ya, Tolak PO Ini
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL REVISI PO PASCA-APPROVAL FINAL ==================== -->
<div class="modal fade" id="modalRevisiPostGm" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-warning">
            <form action="<?= base_url('po_system/revisi_po_gm') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title font-weight-bold text-dark"><i class="fas fa-undo-alt mr-2"></i>Revisi PO (Pasca-Approval <?= htmlspecialchars($finalApproverShort) ?>)</h5>
                    <button type="button" class="close text-dark" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning" style="background: #fffbeb; border-color: #fde68a; color: #92400e;">
                        <i class="fas fa-info-circle mr-1"></i> Tindakan ini akan <b>membuka kunci PO</b> yang sudah disetujui oleh <?= htmlspecialchars($finalApproverLabel) ?>, mengubah status PO menjadi <b>PERLU REVISI</b>, dan <b>me-reset approval</b> agar diverifikasi ulang mulai dari tahap CRO setelah data PO diperbaiki.
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark">Alasan Revisi PO <span class="text-danger">*</span></label>
                        <textarea name="alasan_revisi" class="form-control" rows="3" required placeholder="Tuliskan alasan lengkap kenapa PO yang sudah disetujui <?= htmlspecialchars($finalApproverShort) ?> ini perlu direvisi..."></textarea>
                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Wajib diisi. Alasan revisi akan ditampilkan pada catatan status PO, dicatat dalam riwayat log, dan dikirim ke notifikasi tim terkait.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-dark font-weight-bold" onclick="return confirm('Yakin ingin membuka revisi PO ini? Persetujuan <?= htmlspecialchars($finalApproverShort, ENT_QUOTES) ?> akan di-reset dan PO harus melalui approval ulang dari tahap CRO.')">
                        <i class="fas fa-undo-alt mr-1"></i> Ya, Buka Revisi PO
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL UPDATE DOKUMEN ACC / ADMIN VISILAB ==================== -->
<div class="modal fade" id="modalDocAcc" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/simpan_dokumen') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <input type="hidden" name="divisi" value="acc">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold"><?= $is_visilab_flow ? 'Input Link Dokumen Admin Visilab (Invoice)' : 'Input Link Dokumen Accounting (ACC)' ?></h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Link Invoice</label>
                        <input type="url" name="doc_acc_invoice" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_acc_invoice ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Link Kwitansi</label>
                        <input type="url" name="doc_acc_kwitansi" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_acc_kwitansi ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Link Berkas Pembayaran Lainnya</label>
                        <input type="url" name="doc_acc_lainnya" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_acc_lainnya ?? '') ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Simpan Dokumen ACC</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL UPDATE DOKUMEN GUDANG ==================== -->
<div class="modal fade" id="modalDocGudang" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/simpan_dokumen') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <input type="hidden" name="divisi" value="gudang">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Input Link Dokumen Gudang / Logistik</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Link Surat Jalan (SJ)</label>
                        <input type="url" name="doc_gudang_sj" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_gudang_sj ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Link Bukti Resi Pengiriman</label>
                        <input type="url" name="doc_gudang_resi" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_gudang_resi ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Link Packing List</label>
                        <input type="url" name="doc_gudang_packing_list" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_gudang_packing_list ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Link SSTB / BAST</label>
                        <input type="url" name="doc_gudang_sstb" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_gudang_sstb ?? '') ?>">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Link Dokumentasi Pengiriman Barang</label>
                        <input type="url" name="doc_gudang_dokumentasi" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_gudang_dokumentasi ?? '') ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Simpan Dokumen Gudang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL UPDATE DOKUMEN PAJAK ==================== -->
<div class="modal fade" id="modalDocPajak" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/simpan_dokumen') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <input type="hidden" name="divisi" value="pajak">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Input Link Dokumen Pajak (Tax)</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="font-weight-bold mb-0">Link Faktur Pajak</label>
                            <button type="button" class="btn btn-xs btn-outline-primary shadow-sm" id="btn-add-faktur" style="font-size: 0.75rem; padding: 2px 8px; border-radius: 4px;">
                                <i class="fas fa-plus mr-1"></i> Tambah Link
                            </button>
                        </div>
                        <div id="container-faktur-links">
                            <?php if (!empty($fakturItems)): ?>
                                <?php foreach ($fakturItems as $item): ?>
                                    <div class="input-group mb-2 faktur-link-row">
                                        <input type="text" name="doc_pajak_faktur_ket[]" class="form-control" style="max-width: 38%;" placeholder="Ket (mis: Termin 1)" value="<?= htmlspecialchars($item['ket'] ?? '') ?>">
                                        <input type="url" name="doc_pajak_faktur_url[]" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($item['url'] ?? '') ?>">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-danger btn-remove-faktur" title="Hapus Baris Ini">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="input-group mb-2 faktur-link-row">
                                    <input type="text" name="doc_pajak_faktur_ket[]" class="form-control" style="max-width: 38%;" placeholder="Ket (mis: Termin 1)" value="">
                                    <input type="url" name="doc_pajak_faktur_url[]" class="form-control" placeholder="https://drive.google.com/..." value="">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-danger btn-remove-faktur" title="Hapus Baris Ini">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> Isi <b>Keterangan</b> (opsional, misal: Termin 1 / No. Faktur) dan tempelkan link Google Drive.</small>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Link Bukti Potong</label>
                        <input type="url" name="doc_pajak_bukti_potong" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_pajak_bukti_potong ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Link PPBJ / Endorsement (Jika ada)</label>
                        <input type="url" name="doc_pajak_ppbj_endorsement" class="form-control" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_pajak_ppbj_endorsement ?? '') ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Simpan Dokumen Pajak</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL UPDATE DOKUMEN CRO ==================== -->
<div class="modal fade" id="modalDocCro" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/simpan_dokumen') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <input type="hidden" name="divisi" value="cro">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Input Bukti Pengiriman Digital (CRO)</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Bukti Link Pengiriman Dokumen Digital ke Customer</label>
                        <input type="url" name="doc_cro_digital_delivery" class="form-control" placeholder="Link bukti chat / email pengiriman dokumen..." value="<?= htmlspecialchars($po->doc_cro_digital_delivery ?? '') ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Simpan Dokumen CRO</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL UPDATE PEMENUHAN BARANG INDEN ==================== -->
<div class="modal fade" id="modalUpdateBarangInden" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/update_barang_inden') ?>" method="post" id="formUpdateInden">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title font-weight-bold text-dark"><i class="fas fa-boxes mr-2"></i>Update Pemenuhan Barang (Qty Ready / Inden)</h5>
                    <button type="button" class="close text-dark" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="fas fa-info-circle mr-1"></i> Centang barang yang ingin diperbarui, lalu atur <b>Total Qty Ready</b> (misal dari 4 unit: awalnya 2 ready &amp; 2 inden, jika 2 unit inden sudah ready ubah menjadi <b>4</b>, atau jika baru datang sebagian ubah bertahap).
                    </div>

                    <div class="form-group mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="font-weight-bold mb-0">Daftar Barang pada PO ini:</label>
                            <button type="button" class="btn btn-xs btn-outline-success font-weight-bold py-0 px-2" id="btnReadyAllInden">
                                <i class="fas fa-check-double mr-1"></i> Tandai Semua Inden Jadi Ready Penuh
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm bg-white mb-0" style="font-size: 0.87rem;">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 5%; text-align: center;">
                                            <input type="checkbox" id="checkAllInden" title="Pilih Semua">
                                        </th>
                                        <th style="width: 28%;">Nama Barang</th>
                                        <th style="width: 20%; text-align: center;">Status Saat Ini</th>
                                        <th style="width: 25%;">Total Qty Ready Baru</th>
                                        <th style="width: 22%;">Catatan Item</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if (!empty($items)):
                                        // Urutkan item yang masih inden/parsial di atas agar langsung terlihat
                                        $sortedItems = $items;
                                        usort($sortedItems, function ($a, $b) {
                                            $qa = Md_po_system::resolveItemQty($a);
                                            $qb = Md_po_system::resolveItemQty($b);
                                            return ($qb['qty_indent'] > 0 ? 1 : 0) <=> ($qa['qty_indent'] > 0 ? 1 : 0);
                                        });
                                        foreach ($sortedItems as $it):
                                            $qM = Md_po_system::resolveItemQty($it);
                                            $isHasIndent = ($qM['qty_indent'] > 0.0);
                                            $satM = $it->satuan ?: 'Unit';
                                            // Untuk barang yang masih inden, default isiannya langsung ke qty penuh (siap klik simpan);
                                            // untuk barang yang sudah ready penuh, default isiannya tetap qty_ready saat ini (bisa diedit manual jika perlu penyesuaian).
                                            $defaultInputQty = $isHasIndent ? $qM['qty_total'] : $qM['qty_ready'];
                                    ?>
                                        <tr class="upd-inden-row <?= $isHasIndent ? 'table-warning' : '' ?>"
                                            data-qty-total="<?= (float)$qM['qty_total'] ?>"
                                            data-satuan="<?= htmlspecialchars($satM) ?>"
                                            data-has-indent="<?= $isHasIndent ? '1' : '0' ?>">
                                            <td class="text-center align-middle">
                                                <input type="checkbox" name="items_ready[]" value="<?= $it->id_item ?>" class="check-inden-item" <?= $isHasIndent ? 'checked' : '' ?>>
                                            </td>
                                            <td class="align-middle">
                                                <span class="font-weight-bold text-dark"><?= htmlspecialchars($it->nama_barang) ?></span>
                                                <div class="small text-muted">Total PO: <b><?= (float)$qM['qty_total'] ?> <?= htmlspecialchars($satM) ?></b></div>
                                            </td>
                                            <td class="text-center align-middle">
                                                <?php if ($qM['state'] === 'partial'): ?>
                                                    <span class="badge badge-info">Ready <?= (float)$qM['qty_ready'] ?> / <?= (float)$qM['qty_total'] ?></span>
                                                    <span class="badge badge-warning text-dark d-block mt-1">Inden: <?= (float)$qM['qty_indent'] ?> <?= htmlspecialchars($satM) ?></span>
                                                <?php elseif ($qM['state'] === 'indent'): ?>
                                                    <span class="badge badge-warning text-dark">Inden (0 / <?= (float)$qM['qty_total'] ?>)</span>
                                                <?php else: ?>
                                                    <span class="badge badge-success">Ready (<?= (float)$qM['qty_ready'] ?> / <?= (float)$qM['qty_total'] ?>)</span>
                                                <?php endif; ?>
                                                <?php if (!empty($it->tanggal_ready)): ?>
                                                    <small class="d-block text-muted mt-1"><?= date('d/m/Y', strtotime($it->tanggal_ready)) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle">
                                                <div class="input-group input-group-sm">
                                                    <input type="number" step="any" min="0" max="<?= (float)$qM['qty_total'] ?>"
                                                        name="item_qty_ready[<?= $it->id_item ?>]"
                                                        class="form-control inp-upd-qty-ready font-weight-bold"
                                                        value="<?= (float)$defaultInputQty ?>">
                                                    <div class="input-group-append">
                                                        <button type="button" class="btn btn-outline-success btn-fill-full-qty" title="Set Ready Penuh (<?= (float)$qM['qty_total'] ?>)">
                                                            Full
                                                        </button>
                                                    </div>
                                                </div>
                                                <small class="d-block mt-1 upd-qty-preview"></small>
                                            </td>
                                            <td class="align-middle">
                                                <input type="text" name="item_catatan[<?= $it->id_item ?>]" class="form-control form-control-sm inp-upd-catatan" placeholder="Catatan item..." value="<?= htmlspecialchars($it->catatan_item ?? '') ?>">
                                            </td>
                                        </tr>
                                    <?php
                                        endforeach;
                                    else:
                                    ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-2">Tidak ada rincian barang dalam PO ini.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Tanggal Pemenuhan / Update <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_ready" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            <small class="text-muted">Tanggal fisik barang siap diproses/dikirim atau tanggal penyesuaian.</small>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Catatan Pemenuhan Umum (Opsional)</label>
                            <input type="text" name="catatan_inden" class="form-control" placeholder="Contoh: 2 unit inden sudah tiba &amp; siap kirim...">
                        </div>
                    </div>

                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="fas fa-check-double mr-1 text-success"></i> Jika seluruh qty semua barang sudah terpenuhi (Ready Penuh), status proses PO otomatis menjadi <b>SUDAH DI PROSES</b>. Jika masih ada sisa qty inden, status PO tercatat <b>PROSES SEBAGIAN</b>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-dark font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Update Pemenuhan Barang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL RELEASE PO: WAREHOUSE / SISTEM TICKETING / SISTEM INSTALASI ==================== -->
<?php
    $defRelTarget = $curStepIdx > 0 ? $relTarget : ((!empty($is_visilab_jasa) || !empty($is_payment_blocking_wh)) ? 'ticketing' : 'warehouse');
    $defRelSub    = !empty($po->release_sub_target) ? $po->release_sub_target : ($is_visilab_flow ? 'visilab' : 'teknisi');
    $defRelMode   = !empty($po->release_mode) ? $po->release_mode : (!empty($is_payment_blocking_wh) ? 'arsip' : 'baru');
?>
<div class="modal fade" id="modalReleaseWarehouse" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/release_to_warehouse') ?>" method="post" id="formReleasePo">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header text-white" style="background: #4f46e5;">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-paper-plane mr-2"></i>Release PO oleh CRO (Warehouse / Ticketing / Instalasi)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="p-3 rounded bg-light border mb-3 small">
                        <div><b>No. PO / Kode:</b> <?= htmlspecialchars($po->no_po) ?> (<?= htmlspecialchars($po->kode_masuk) ?>)</div>
                        <div><b>Customer:</b> <?= htmlspecialchars($po->nama_customer ?: ($po->master_nama_customer ?? '-')) ?></div>
                        <div><b>Alamat / Lokasi:</b> <?= htmlspecialchars($po->alamat_pengiriman ?: ($po->alamat_customer ?: '-')) ?></div>
                        <div><b>PIC Penerima:</b> <?= htmlspecialchars($po->pic_penerima_nama ?: '-') ?><?= !empty($po->pic_penerima_nohp) ? ' (' . htmlspecialchars($po->pic_penerima_nohp) . ')' : '' ?></div>
                    </div>

                    <?php if (!empty($is_payment_blocking_wh)): ?>
                        <div class="alert alert-warning py-2 px-3 small mb-3">
                            <i class="fas fa-lock mr-1"></i> <b>Pembayaran DP/Cash belum di-approve Finance:</b> Release Baru (Warehouse / Ticketing / Instalasi) terkunci. Hanya <b>Mode Perapian Administrasi (Tautkan Tiket / Jadwal Existing)</b> untuk PO Jasa lama yang sudah selesai yang diperbolehkan.
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="font-weight-bold">1. Pilih Tujuan Release <span class="text-danger">*</span></label>
                        <select name="release_target" id="selReleaseTarget" class="form-control font-weight-bold" required>
                            <option value="warehouse" <?= $defRelTarget === 'warehouse' ? 'selected' : '' ?> <?= (!empty($is_visilab_jasa) || !empty($is_payment_blocking_wh)) ? 'disabled' : '' ?>>
                                Warehouse (PO Barang — Pengiriman Gudang)<?= !empty($is_visilab_jasa) ? ' [Tidak berlaku untuk PO Visilab Jasa]' : (!empty($is_payment_blocking_wh) ? ' [Terkunci sebelum DP Approved]' : '') ?>
                            </option>
                            <option value="ticketing" <?= $defRelTarget === 'ticketing' ? 'selected' : '' ?>>
                                Sistem Ticketing (PO Jasa — Masuk Approval Teknisi untuk Support Ticketing)
                            </option>
                            <option value="instalasi" <?= $defRelTarget === 'instalasi' ? 'selected' : '' ?>>
                                Sistem Instalasi (PO Jasa — Masuk Grup Teknisi / Visilab untuk Open Sistem Instalasi)
                            </option>
                        </select>
                    </div>

                    <!-- OPSI KHUSUS PO JASA (TICKETING / INSTALASI) -->
                    <div id="boxReleaseJasaOptions" class="p-3 rounded border mb-3" style="background: #f8fafc; display: none;">
                        <div class="row">
                            <div class="col-md-6 form-group mb-2">
                                <label class="small font-weight-bold mb-1">2. PIC / Grup Tujuan</label>
                                <select name="release_sub_target" id="selReleaseSubTarget" class="form-control form-control-sm">
                                    <option value="teknisi" <?= $defRelSub === 'teknisi' ? 'selected' : '' ?>>Teknisi (Head of Technician / Grup Teknisi)</option>
                                    <option value="visilab" <?= $defRelSub === 'visilab' ? 'selected' : '' ?>>Visilab (Admin Visilab / Grup Visilab)</option>
                                    <option value="teknisi_visilab" id="optSubTeknisiVisilab" <?= $defRelSub === 'teknisi_visilab' ? 'selected' : '' ?>>Grup Teknisi &amp; Grup Visilab</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group mb-2">
                                <label class="small font-weight-bold mb-1">3. Mode Release</label>
                                <select name="release_mode" id="selReleaseMode" class="form-control form-control-sm font-weight-bold">
                                    <option value="baru" <?= $defRelMode === 'baru' ? 'selected' : '' ?> <?= !empty($is_payment_blocking_wh) ? 'disabled' : '' ?>>
                                        Release Baru (Kirim Approval / Notif ke Teknisi &amp; Grup)<?= !empty($is_payment_blocking_wh) ? ' [Terkunci: DP Belum Approved]' : '' ?>
                                    </option>
                                    <option value="arsip" <?= $defRelMode === 'arsip' ? 'selected' : '' ?>>
                                        Perapian Administrasi — Sudah Selesai (Tautkan Tiket / Jadwal Existing)
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div id="alertReleaseArsip" class="alert alert-success py-2 px-3 small mt-2 mb-2" style="display: none;">
                            <i class="fas fa-shield-alt mr-1"></i> <b>Aman untuk Data Tiket Lama:</b> Mode Perapian hanya menautkan referensi nomor tiket/jadwal yang sudah ada ke PO ini dengan status <b>Selesai</b> — <u>tidak membuat tiket baru</u>, <u>tidak mengubah tiket lama</u>, dan <u>tidak mengirim notifikasi/approval ulang</u> ke teknisi.
                        </div>

                        <!-- PENCARIAN & TAUTAN TIKET EXISTING -->
                        <div id="boxPickerTiket" class="mt-2 pt-2 border-top">
                            <label class="small font-weight-bold mb-1">
                                Tautkan ke Tiket Existing (Read-Only) <span class="text-danger lbl-ref-req" style="display:none;">*</span>
                            </label>
                            <div class="input-group input-group-sm mb-2">
                                <input type="text" id="inpCariTiket" class="form-control" placeholder="Cari nomor tiket, customer, atau subject tiket lama..." value="<?= htmlspecialchars($po->nama_customer ?? '') ?>">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-primary font-weight-bold" id="btnCariTiket">
                                        <i class="fas fa-search mr-1"></i> Cari Tiket
                                    </button>
                                </div>
                            </div>
                            <div id="listHasilTiket" class="list-group mb-2" style="max-height: 170px; overflow-y: auto; display: none;"></div>
                            <input type="hidden" name="release_tiket_id" id="inpReleaseTiketId" value="<?= !empty($po->release_tiket_id) ? (int)$po->release_tiket_id : '' ?>">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend"><span class="input-group-text">No. Tiket Terpilih</span></div>
                                <input type="text" name="release_tiket_kode" id="inpReleaseTiketKode" class="form-control font-weight-bold" placeholder="Pilih dari hasil cari di atas atau ketik kode tiket (mis: 123/TKN/XI/2026)" value="<?= htmlspecialchars($po->release_tiket_kode ?? '') ?>">
                            </div>
                        </div>

                        <!-- PENCARIAN & TAUTAN JADWAL INSTALASI EXISTING -->
                        <div id="boxPickerJadwal" class="mt-2 pt-2 border-top" style="display: none;">
                            <label class="small font-weight-bold mb-1">
                                Tautkan ke Jadwal Instalasi Existing (Opsional / Wajib di Mode Perapian jika tanpa tiket)
                            </label>
                            <div class="input-group input-group-sm mb-2">
                                <input type="text" id="inpCariJadwal" class="form-control" placeholder="Cari kode jadwal, no PO, customer, atau unit instalasi..." value="<?= htmlspecialchars($po->no_po ?: ($po->nama_customer ?? '')) ?>">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-primary font-weight-bold" id="btnCariJadwal">
                                        <i class="fas fa-search mr-1"></i> Cari Jadwal
                                    </button>
                                </div>
                            </div>
                            <div id="listHasilJadwal" class="list-group mb-2" style="max-height: 170px; overflow-y: auto; display: none;"></div>
                            <input type="hidden" name="release_jadwal_id" id="inpReleaseJadwalId" value="<?= !empty($po->release_jadwal_id) ? (int)$po->release_jadwal_id : '' ?>">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend"><span class="input-group-text">Kode Jadwal</span></div>
                                <input type="text" name="release_jadwal_kode" id="inpReleaseJadwalKode" class="form-control font-weight-bold" placeholder="Pilih dari hasil cari di atas atau ketik kode jadwal instalasi" value="<?= htmlspecialchars($po->release_jadwal_kode ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Catatan / Instruksi Release CRO</label>
                        <textarea name="release_wh_catatan" class="form-control" rows="2" placeholder="Misal: Mohon proses support ticketing / open jadwal instalasi / pengiriman barang..."><?= htmlspecialchars($po->release_wh_catatan ?? '') ?></textarea>
                    </div>

                    <div id="infoNotifRelease" class="alert alert-info py-2 px-3 small mb-0">
                        <i class="fas fa-bell mr-1"></i> Setelah disimpan, <b>notice otomatis</b> akan dikirim ke tim tujuan dan <b>Marketing pemilik PO</b> melalui Notifikasi Office &amp; WhatsApp.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitReleasePo" class="btn font-weight-bold text-white" style="background: #4f46e5;">
                        <i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Release PO
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL APPROVAL TEKNISI / UPDATE PROGRES PO JASA (TICKETING / INSTALASI) ==================== -->
<div class="modal fade" id="modalUpdateReleaseJasa" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/update_release_jasa') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas <?= $relTarget === 'ticketing' ? 'fa-user-check' : 'fa-tools' ?> mr-2"></i>
                        <?= $relTarget === 'ticketing' ? 'Approval Teknisi &amp; Tindak Lanjut Ticketing' : 'Update Progres Sistem Instalasi' ?>
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Status / Keputusan <span class="text-danger">*</span></label>
                        <select name="keputusan_jasa" class="form-control font-weight-bold" required>
                            <?php if ($relTarget === 'ticketing'): ?>
                                <?php if (!empty($can_teknisi_approver) || isAdmin()): ?>
                                    <option value="disetujui" <?= ($po->release_teknisi_status ?? '') === 'disetujui' ? 'selected' : '' ?>>Disetujui Teknisi — Support Kebutuhan Ticketing</option>
                                    <option value="selesai" <?= ($po->release_teknisi_status ?? '') === 'selesai' ? 'selected' : '' ?>>Selesai — Tiket Sudah Ditangani / Closed</option>
                                    <option value="ditolak" <?= ($po->release_teknisi_status ?? '') === 'ditolak' ? 'selected' : '' ?>>Ditolak / Perlu Koordinasi Ulang dengan CRO</option>
                                <?php else: ?>
                                    <option value="selesai" selected>Selesai — Perbarui Tautan Nomor Tiket</option>
                                <?php endif; ?>
                            <?php else: ?>
                                <option value="disetujui" <?= ($po->release_teknisi_status ?? '') === 'disetujui' ? 'selected' : '' ?>>Open Sistem Instalasi — Jadwal Sudah Dibuat</option>
                                <option value="selesai" <?= ($po->release_teknisi_status ?? '') === 'selesai' ? 'selected' : '' ?>>Selesai — Pekerjaan Instalasi Selesai</option>
                                <option value="ditolak" <?= ($po->release_teknisi_status ?? '') === 'ditolak' ? 'selected' : '' ?>>Perlu Koordinasi Ulang dengan CRO</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <?php if ($relTarget === 'ticketing'): ?>
                        <div class="form-group">
                            <label class="font-weight-bold small">Tautkan Nomor Tiket (Opsional — Read-Only, Tidak Mengubah Tiket)</label>
                            <div class="input-group input-group-sm mb-2">
                                <input type="text" id="inpCariTiketUpd" class="form-control" placeholder="Cari nomor tiket / customer..." value="<?= htmlspecialchars($po->nama_customer ?? '') ?>">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-primary" id="btnCariTiketUpd"><i class="fas fa-search"></i> Cari</button>
                                </div>
                            </div>
                            <div id="listHasilTiketUpd" class="list-group mb-2" style="max-height: 150px; overflow-y: auto; display: none;"></div>
                            <input type="hidden" name="release_tiket_id" id="inpUpdTiketId" value="<?= !empty($po->release_tiket_id) ? (int)$po->release_tiket_id : '' ?>">
                            <input type="text" name="release_tiket_kode" id="inpUpdTiketKode" class="form-control form-control-sm" placeholder="No. Tiket (mis: 123/TKN/XII/2026)" value="<?= htmlspecialchars($po->release_tiket_kode ?? '') ?>">
                        </div>
                    <?php else: ?>
                        <div class="form-group">
                            <label class="font-weight-bold small">Tautkan Kode Jadwal Instalasi (Opsional)</label>
                            <div class="input-group input-group-sm mb-2">
                                <input type="text" id="inpCariJadwalUpd" class="form-control" placeholder="Cari kode jadwal / no PO / customer..." value="<?= htmlspecialchars($po->no_po ?: ($po->nama_customer ?? '')) ?>">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-primary" id="btnCariJadwalUpd"><i class="fas fa-search"></i> Cari</button>
                                </div>
                            </div>
                            <div id="listHasilJadwalUpd" class="list-group mb-2" style="max-height: 150px; overflow-y: auto; display: none;"></div>
                            <input type="hidden" name="release_jadwal_id" id="inpUpdJadwalId" value="<?= !empty($po->release_jadwal_id) ? (int)$po->release_jadwal_id : '' ?>">
                            <input type="text" name="release_jadwal_kode" id="inpUpdJadwalKode" class="form-control form-control-sm" placeholder="Kode Jadwal Instalasi" value="<?= htmlspecialchars($po->release_jadwal_kode ?? '') ?>">
                        </div>
                    <?php endif; ?>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Catatan Teknisi / Visilab (Wajib jika Ditolak)</label>
                        <textarea name="release_teknisi_catatan" class="form-control" rows="2" placeholder="Catatan approval, jadwal teknisi, atau keterangan penyelesaian..."><?= htmlspecialchars($po->release_teknisi_catatan ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Simpan Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL BATALKAN PO (DP / PEMBAYARAN BELUM DITERIMA PASCA-VERIF GM) ==================== -->
<div class="modal fade" id="modalBatalPoBelumDp" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-danger">
            <form action="<?= base_url('po_system/batalkan_po_belum_dp') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold text-white"><i class="fas fa-ban mr-2"></i>Batalkan PO (DP / Pembayaran Belum Diterima)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="p-3 rounded bg-light border mb-3 small">
                        <div><b>No. PO:</b> <?= htmlspecialchars($po->no_po) ?> (<?= htmlspecialchars($po->kode_masuk) ?>)</div>
                        <div><b>Customer:</b> <?= htmlspecialchars($po->nama_customer ?: ($po->master_nama_customer ?? '-')) ?></div>
                        <div><b>Sistem Pembayaran:</b> <?= htmlspecialchars($po->sistem_pembayaran ?: 'DP / Cash') ?> &bull; <b>Total PO:</b> <?= $fmtRp($po->nominal_total_akhir ?: $po->nominal_po) ?></div>
                    </div>
                    <div class="alert alert-warning py-2 px-3 small" style="background: #fffbeb; border-color: #fde68a; color: #92400e;">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        PO ini akan diubah menjadi <b>DIBATALKAN</b> (otomatis tidak terhitung di Omset Marketing, Dashboard Accounting, &amp; PO Indent) serta mengirim notifikasi pembatalan ke <b><?= htmlspecialchars($finalApproverLabel) ?></b>, <b>Marketing</b>, dan <b>Accounting</b>.
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-danger">Alasan Pembatalan PO <span class="text-danger">*</span></label>
                        <textarea name="alasan_batal" class="form-control border-danger" rows="3" required placeholder="Contoh: Customer membatalkan pesanan / DP belum dibayarkan melewati batas waktu..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger font-weight-bold" onclick="return confirm('Yakin ingin MEMBATALKAN PO ini karena DP / pembayaran belum diterima?')">
                        <i class="fas fa-ban mr-1"></i> Ya, Batalkan PO Ini
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL UPDATE PROGRES PENGIRIMAN WAREHOUSE ==================== -->
<div class="modal fade" id="modalUpdatePengiriman" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('po_system/update_pengiriman_warehouse') ?>" method="post">
                <input type="hidden" name="id_po" value="<?= $id_encrypt ?>">
                <input type="hidden" name="include_doc_links" value="1">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-truck-loading mr-2"></i>Update Progres Pengiriman Warehouse</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Status Pengiriman Terkini <span class="text-danger">*</span></label>
                        <select name="release_wh_status" id="wh_status_select" class="form-control font-weight-bold" required>
                            <option value="released" <?= $relStatus === 'released' ? 'selected' : '' ?>>1. Released ke Warehouse (Diterima Gudang / Antrean)</option>
                            <option value="diproses_gudang" <?= $relStatus === 'diproses_gudang' ? 'selected' : '' ?>>2. Diproses / Packing Gudang</option>
                            <option value="dalam_pengiriman" <?= $relStatus === 'dalam_pengiriman' ? 'selected' : '' ?>>3. Dalam Pengiriman ke Customer</option>
                            <option value="terkirim" <?= $relStatus === 'terkirim' ? 'selected' : '' ?>>4. Terkirim / Sudah Diterima Customer</option>
                        </select>
                        <small class="text-muted">Setiap perubahan status akan memberi notifikasi ke Team Marketing &amp; CRO; khusus status <b>2. Diproses / Packing Gudang</b> juga mengirim notifikasi WA ke Pak Moko &amp; Pak Budi.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold">Ekspedisi / Kurir</label>
                            <input type="text" name="wh_ekspedisi" id="wh_ekspedisi_input" class="form-control" placeholder="Misal: JNE Cargo / Kurir Internal" value="<?= htmlspecialchars($po->wh_ekspedisi ?? '') ?>">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold">No. Resi / No. Surat Jalan</label>
                            <input type="text" name="wh_no_resi" id="wh_no_resi_input" class="form-control" placeholder="Nomor Resi atau No. SJ" value="<?= htmlspecialchars($po->wh_no_resi ?? '') ?>">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold">Tanggal &amp; Jam Kirim</label>
                            <input type="datetime-local" name="wh_kirim_date" class="form-control" value="<?= htmlspecialchars($toDtLocal($po->wh_kirim_date ?? '')) ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Nama Penerima di Customer</label>
                            <input type="text" name="wh_penerima_nama" id="wh_penerima_input" class="form-control" placeholder="Diisi jika sudah diterima customer (misal: Ibu Siti - Logistik RS)" value="<?= htmlspecialchars($po->wh_penerima_nama ?? '') ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Tanggal &amp; Jam Diterima Customer</label>
                            <input type="datetime-local" name="wh_terkirim_date" class="form-control" value="<?= htmlspecialchars($toDtLocal($po->wh_terkirim_date ?? '')) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Catatan Progres Warehouse</label>
                        <textarea name="wh_catatan" class="form-control" rows="2" placeholder="Keterangan kondisi barang, estimasi tiba, atau info tambahan untuk Team Marketing..."><?= htmlspecialchars($po->wh_catatan ?? '') ?></textarea>
                    </div>

                    <div class="p-3 bg-light rounded border">
                        <div class="small font-weight-bold text-dark mb-2"><i class="fas fa-link mr-1 text-primary"></i> Link Dokumen Gudang (Opsional — Sekaligus Sinkron ke Card 4)</div>
                        <div class="row">
                            <div class="col-md-6 form-group mb-2">
                                <label class="small text-muted mb-1">Link Surat Jalan (SJ)</label>
                                <input type="url" name="doc_gudang_sj" class="form-control form-control-sm" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_gudang_sj ?? '') ?>">
                            </div>
                            <div class="col-md-6 form-group mb-2">
                                <label class="small text-muted mb-1">Link Bukti Resi</label>
                                <input type="url" name="doc_gudang_resi" class="form-control form-control-sm" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_gudang_resi ?? '') ?>">
                            </div>
                            <div class="col-md-6 form-group mb-2">
                                <label class="small text-muted mb-1">Link Packing List</label>
                                <input type="url" name="doc_gudang_packing_list" class="form-control form-control-sm" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_gudang_packing_list ?? '') ?>">
                            </div>
                            <div class="col-md-6 form-group mb-2">
                                <label class="small text-muted mb-1">Link SSTB / BAST</label>
                                <input type="url" name="doc_gudang_sstb" class="form-control form-control-sm" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_gudang_sstb ?? '') ?>">
                            </div>
                            <div class="col-12 form-group mb-0">
                                <label class="small text-muted mb-1">Link Dokumentasi Pengiriman Barang</label>
                                <input type="url" name="doc_gudang_dokumentasi" class="form-control form-control-sm" placeholder="https://drive.google.com/..." value="<?= htmlspecialchars($po->doc_gudang_dokumentasi ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold"><i class="fas fa-paper-plane mr-1"></i> Simpan &amp; Kabari Marketing</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var chkCroVisilab      = document.getElementById('chkCroProsesVisilab');
    var wrapBtnVis         = document.getElementById('wrapBtnNotifVisilab');
    var chkModalCroVisilab = document.getElementById('chkModalCroProsesVisilab');
    var selCroCustTipe     = document.getElementById('cro_customer_tipe');
    var lblCroCustTipeReq  = document.getElementById('lblCroCustTipeReq');

    function syncCroVisilabUI() {
        var needCustTipe = !!(
            chkModalCroVisilab && chkModalCroVisilab.checked &&
            selStatus && selStatus.value === 'sesuai' &&
            (!selCekStok || selCekStok.value !== 'STOK TIDAK READY')
        );
        if (selCroCustTipe) selCroCustTipe.required = needCustTipe;
        if (lblCroCustTipeReq) lblCroCustTipeReq.style.display = needCustTipe ? 'inline' : 'none';
    }

    if (chkCroVisilab && wrapBtnVis) {
        chkCroVisilab.addEventListener('change', function() {
            wrapBtnVis.style.display = this.checked ? '' : 'none';
            if (chkModalCroVisilab) {
                chkModalCroVisilab.checked = this.checked;
                syncCroVisilabUI();
            }
        });
    }
    if (chkModalCroVisilab) {
        chkModalCroVisilab.addEventListener('change', syncCroVisilabUI);
    }

    var selCekData = document.getElementById('cro_cek_data');
    var selCekStok = document.getElementById('cro_cek_stok');
    var selStatus  = document.getElementById('cro_status');
    var inpCatatan = document.getElementById('cro_catatan');
    var lblCatReq  = document.getElementById('lblCroCatatanReq');
    var optSesuai  = document.getElementById('opt_cro_sesuai');
    var optHold    = document.getElementById('opt_cro_hold');
    var alertBox   = document.getElementById('alertCroStok');
    var alertText  = document.getElementById('alertCroStokText');
    var formCro    = document.getElementById('formModalCro');
    var boxPartial = document.getElementById('boxPartialItems');
    var checkAllInden = document.getElementById('checkAllInden');

    function syncCroHoldPendingUI() {
        var isHoldPending = (selStatus && selStatus.value === 'hold_pending');
        if (lblCatReq) lblCatReq.style.display = isHoldPending ? 'inline' : 'none';
        if (inpCatatan) inpCatatan.required = isHoldPending;
        if (isHoldPending && alertBox && alertText) {
            alertText.innerHTML = '<strong>HOLD PENDING (DP Belum Bayar / Perjanjian / Dokumen Belum Lengkap):</strong> Timer SLA CRO akan <u>dijeda</u> sehingga tidak mempengaruhi SLA, dan notifikasi dikirim ke Marketing.';
            alertBox.style.display = 'block';
        }
    }

    function syncCroStok() {
        if (!selCekStok || !selStatus) return;

        var valStok = selCekStok.value;

        if (boxPartial) {
            boxPartial.style.display = (valStok === 'PROSES SEBAGIAN') ? 'block' : 'none';
        }

        if (selStatus.value === 'hold_pending') {
            if (optSesuai) optSesuai.disabled = (valStok === 'STOK TIDAK READY');
            if (optHold) optHold.disabled = (valStok === 'STOK READY WAREHOUSE');
            syncCroHoldPendingUI();
            syncCroVisilabUI();
            return;
        }

        if (valStok === 'STOK TIDAK READY') {
            // Stok Kosong -> Wajib HOLD / INDENT, kunci opsi Disetujui
            if (optSesuai) optSesuai.disabled = true;
            if (optHold) optHold.disabled = false;
            selStatus.value = 'hold_indent';

            if (alertBox && alertText) {
                alertText.innerHTML = '<strong>Perhatian:</strong> Karena stok barang di gudang berstatus <u>STOK TIDAK READY</u>, keputusan otomatis dialihkan ke <strong>HOLD / INDENT</strong> (Timer SLA CRO <u>dijeda</u>) dan tidak dapat disetujui ke tahap Accounting.';
                alertBox.style.display = 'block';
            }
        } else if (valStok === 'STOK READY WAREHOUSE') {
            // Stok Ready -> Tidak boleh hold_indent, aktifkan Disetujui
            if (optSesuai) optSesuai.disabled = false;
            if (optHold) optHold.disabled = true;

            if (selStatus.value === 'hold_indent') {
                selStatus.value = 'sesuai';
            }

            if (alertBox) {
                alertBox.style.display = 'none';
            }
        } else if (valStok === 'PROSES SEBAGIAN') {
            // Stok Sebagian -> Boleh Disetujui (sebagian) atau HOLD
            if (optSesuai) optSesuai.disabled = false;
            if (optHold) optHold.disabled = false;

            if (alertBox && alertText) {
                alertText.innerHTML = '<strong>Catatan:</strong> Stok barang ready sebagian. Barang bertanda <strong>Ready</strong> akan langsung diproses hari ini, dan barang bertanda <strong>Inden</strong> dapat diperbarui saat barang tiba.';
                alertBox.style.display = 'block';
            }
        }
        syncCroHoldPendingUI();
        syncCroVisilabUI();
    }

    if (selCekData) {
        selCekData.addEventListener('change', function() {
            if (this.value === 'TIDAK LENGKAP' && selStatus) {
                selStatus.value = 'hold_pending';
            } else if (this.value === 'SUDAH LENGKAP' && selStatus && selStatus.value === 'hold_pending') {
                selStatus.value = (selCekStok && selCekStok.value === 'STOK TIDAK READY') ? 'hold_indent' : 'sesuai';
            }
            syncCroStok();
        });
    }

    if (checkAllInden) {
        checkAllInden.addEventListener('change', function() {
            var checkboxes = document.querySelectorAll('.check-inden-item');
            for (var i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = checkAllInden.checked;
            }
        });
    }

    if (selCekStok) {
        selCekStok.addEventListener('change', syncCroStok);
        syncCroStok();
        $('#modalCro').on('shown.bs.modal', function() {
            syncCroStok();
        });
    }

    if (selStatus) {
        selStatus.addEventListener('change', function() {
            if (this.value === 'hold_pending' && selCekData) {
                selCekData.value = 'TIDAK LENGKAP';
                syncCroStok();
                return;
            }
            if (selCekStok && selCekStok.value === 'STOK TIDAK READY' && this.value === 'sesuai') {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Kontradiksi Approval!',
                        text: 'Stok gudang berstatus STOK TIDAK READY. PO ini tidak dapat disetujui ke tahap Accounting. Status dialihkan ke HOLD / INDENT.'
                    });
                } else {
                    alert('Stok gudang berstatus STOK TIDAK READY. PO ini tidak dapat disetujui ke tahap Accounting!');
                }
                this.value = 'hold_indent';
            }
            syncCroStok();
        });
    }

    if (formCro) {
        formCro.addEventListener('submit', function(e) {
            if (selStatus && selStatus.value === 'hold_pending' && inpCatatan && inpCatatan.value.trim() === '') {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Catatan CRO Wajib Diisi!',
                        text: 'Untuk HOLD PENDING, tuliskan dokumen apa saja yang perlu dilengkapi Marketing.'
                    });
                } else {
                    alert('Catatan CRO wajib diisi untuk status HOLD PENDING.');
                }
                inpCatatan.focus();
                return false;
            }
            if (selCekStok && selStatus && selCekStok.value === 'STOK TIDAK READY' && selStatus.value === 'sesuai') {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Tidak Dapat Disimpan!',
                        text: 'Terdapat kontradiksi: Stok gudang TIDAK READY, sehingga keputusan approval tidak boleh Disetujui/Lanjut ke Accounting. Silakan pilih HOLD / INDENT.'
                    });
                } else {
                    alert('Kontradiksi: Stok tidak ready tidak dapat disetujui ke Accounting.');
                }
                return false;
            }
        });
    }

    // Dynamic Multi-Link Faktur Pajak
    $('#btn-add-faktur').on('click', function(e) {
        e.preventDefault();
        var rowHtml = `
            <div class="input-group mb-2 faktur-link-row">
                <input type="text" name="doc_pajak_faktur_ket[]" class="form-control" style="max-width: 38%;" placeholder="Ket (mis: Termin 1)" value="">
                <input type="url" name="doc_pajak_faktur_url[]" class="form-control" placeholder="https://drive.google.com/..." value="">
                <div class="input-group-append">
                    <button type="button" class="btn btn-outline-danger btn-remove-faktur" title="Hapus Baris Ini">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        `;
        $('#container-faktur-links').append(rowHtml);
    });

    $(document).on('click', '.btn-remove-faktur', function(e) {
        e.preventDefault();
        var rows = $('#container-faktur-links .faktur-link-row');
        if (rows.length > 1) {
            $(this).closest('.faktur-link-row').remove();
        } else {
            $(this).closest('.faktur-link-row').find('input').val('');
        }
    });

    // Sorot field relevan pada modal Update Progres Pengiriman Warehouse
    var whStatusSel = document.getElementById('wh_status_select');
    function syncWhShippingHighlight() {
        if (!whStatusSel) return;
        var v = whStatusSel.value;
        var eksp = document.getElementById('wh_ekspedisi_input');
        var resi = document.getElementById('wh_no_resi_input');
        var recv = document.getElementById('wh_penerima_input');
        if (eksp) eksp.style.borderColor = (v === 'dalam_pengiriman' || v === 'terkirim') ? '#0284c7' : '';
        if (resi) resi.style.borderColor = (v === 'dalam_pengiriman' || v === 'terkirim') ? '#0284c7' : '';
        if (recv) recv.style.borderColor = (v === 'terkirim') ? '#16a34a' : '';
    }
    if (whStatusSel) {
        whStatusSel.addEventListener('change', syncWhShippingHighlight);
        syncWhShippingHighlight();
    }

    // Sinkronisasi Qty Ready vs Inden di Modal Verifikasi CRO (PROSES SEBAGIAN)
    function refreshCroPartialRow(row) {
        var qtyTot = parseFloat(row.getAttribute('data-qty-total')) || 0;
        var sat = row.getAttribute('data-satuan') || 'Unit';
        var sel = row.querySelector('.select-item-status');
        var inp = row.querySelector('.inp-cro-qty-ready');
        var sisaEl = row.querySelector('.cro-qty-sisa');
        if (!sel || !inp || !sisaEl) return;

        var st = sel.value;
        if (st === 'ready') {
            inp.value = qtyTot;
            inp.readOnly = true;
            sisaEl.className = 'd-block mt-1 cro-qty-sisa text-success font-weight-bold';
            sisaEl.textContent = 'Ready Penuh (' + qtyTot + ' ' + sat + ')';
        } else if (st === 'indent') {
            inp.value = 0;
            inp.readOnly = true;
            sisaEl.className = 'd-block mt-1 cro-qty-sisa text-warning font-weight-bold';
            sisaEl.textContent = 'Inden Penuh (' + qtyTot + ' ' + sat + ')';
        } else {
            inp.readOnly = false;
            var cur = parseFloat(inp.value);
            if (isNaN(cur) || cur < 0) cur = 0;
            if (cur > qtyTot) { cur = qtyTot; inp.value = qtyTot; }
            var sisa = Math.max(0, Math.round((qtyTot - cur) * 100) / 100);
            if (sisa <= 0) {
                sisaEl.className = 'd-block mt-1 cro-qty-sisa text-success font-weight-bold';
                sisaEl.textContent = 'Ready Penuh';
            } else {
                sisaEl.className = 'd-block mt-1 cro-qty-sisa text-info font-weight-bold';
                sisaEl.textContent = 'Ready ' + cur + ' | Inden ' + sisa + ' ' + sat;
            }
        }
    }

    document.querySelectorAll('.cro-partial-row').forEach(function(row) {
        refreshCroPartialRow(row);
        var sel = row.querySelector('.select-item-status');
        var inp = row.querySelector('.inp-cro-qty-ready');
        if (sel) {
            sel.addEventListener('change', function() {
                if (sel.value === 'partial' && inp) {
                    var qtyTot = parseFloat(row.getAttribute('data-qty-total')) || 0;
                    var cur = parseFloat(inp.value);
                    if (isNaN(cur) || cur <= 0 || cur >= qtyTot) {
                        inp.value = Math.max(0, Math.floor(qtyTot / 2));
                    }
                    inp.readOnly = false;
                    inp.focus();
                }
                refreshCroPartialRow(row);
            });
        }
        if (inp) {
            inp.addEventListener('input', function() { refreshCroPartialRow(row); });
        }
    });

    // Live preview & auto-check pada Modal Update Pemenuhan Barang (Qty Ready / Inden)
    function refreshUpdIndenRow(row) {
        var qtyTot = parseFloat(row.getAttribute('data-qty-total')) || 0;
        var sat = row.getAttribute('data-satuan') || 'Unit';
        var inp = row.querySelector('.inp-upd-qty-ready');
        var prev = row.querySelector('.upd-qty-preview');
        if (!inp || !prev) return;
        var val = parseFloat(inp.value);
        if (isNaN(val) || val < 0) val = 0;
        if (val > qtyTot) { val = qtyTot; inp.value = qtyTot; }
        var sisa = Math.max(0, Math.round((qtyTot - val) * 100) / 100);
        if (sisa <= 0) {
            prev.className = 'd-block mt-1 upd-qty-preview text-success font-weight-bold';
            prev.textContent = '✓ Ready Penuh (' + val + '/' + qtyTot + ' ' + sat + ')';
        } else if (val > 0) {
            prev.className = 'd-block mt-1 upd-qty-preview text-info font-weight-bold';
            prev.textContent = 'Sebagian: Ready ' + val + ' | Sisa Inden ' + sisa + ' ' + sat;
        } else {
            prev.className = 'd-block mt-1 upd-qty-preview text-warning font-weight-bold';
            prev.textContent = 'Inden Penuh (0/' + qtyTot + ' ' + sat + ')';
        }
    }

    document.querySelectorAll('.upd-inden-row').forEach(function(row) {
        refreshUpdIndenRow(row);
        var cb = row.querySelector('.check-inden-item');
        var inp = row.querySelector('.inp-upd-qty-ready');
        var cat = row.querySelector('.inp-upd-catatan');
        var btnFull = row.querySelector('.btn-fill-full-qty');
        var qtyTot = parseFloat(row.getAttribute('data-qty-total')) || 0;

        if (inp) {
            inp.addEventListener('input', function() {
                if (cb) cb.checked = true;
                refreshUpdIndenRow(row);
            });
        }
        if (cat) {
            cat.addEventListener('input', function() {
                if (cb) cb.checked = true;
            });
        }
        if (btnFull) {
            btnFull.addEventListener('click', function() {
                if (inp) inp.value = qtyTot;
                if (cb) cb.checked = true;
                refreshUpdIndenRow(row);
            });
        }
    });

    var btnReadyAll = document.getElementById('btnReadyAllInden');
    if (btnReadyAll) {
        btnReadyAll.addEventListener('click', function() {
            document.querySelectorAll('.upd-inden-row').forEach(function(row) {
                if (row.getAttribute('data-has-indent') === '1') {
                    var qtyTot = parseFloat(row.getAttribute('data-qty-total')) || 0;
                    var inp = row.querySelector('.inp-upd-qty-ready');
                    var cb = row.querySelector('.check-inden-item');
                    if (inp) inp.value = qtyTot;
                    if (cb) cb.checked = true;
                    refreshUpdIndenRow(row);
                }
            });
        });
    }

    // Dinamika Modal Release PO (Warehouse / Sistem Ticketing / Sistem Instalasi + Mode Perapian Arsip)
    var selRelTarget = document.getElementById('selReleaseTarget');
    var selRelSub    = document.getElementById('selReleaseSubTarget');
    var optSubBoth   = document.getElementById('optSubTeknisiVisilab');
    var selRelMode   = document.getElementById('selReleaseMode');
    var boxJasaOpts  = document.getElementById('boxReleaseJasaOptions');
    var alertArsip   = document.getElementById('alertReleaseArsip');
    var boxPickTiket = document.getElementById('boxPickerTiket');
    var boxPickJadwal= document.getElementById('boxPickerJadwal');
    var infoNotifRel = document.getElementById('infoNotifRelease');
    var btnSubRel    = document.getElementById('btnSubmitReleasePo');

    function syncReleaseModalUI() {
        if (!selRelTarget) return;
        var tgt  = selRelTarget.value;
        var mode = selRelMode ? selRelMode.value : 'baru';
        var isJasa = (tgt === 'ticketing' || tgt === 'instalasi');
        if (boxJasaOpts) boxJasaOpts.style.display = isJasa ? '' : 'none';
        if (optSubBoth) {
            optSubBoth.style.display = (tgt === 'instalasi') ? '' : 'none';
            if (tgt === 'ticketing' && selRelSub && selRelSub.value === 'teknisi_visilab') {
                selRelSub.value = 'teknisi';
            }
        }
        if (boxPickTiket) boxPickTiket.style.display = isJasa ? '' : 'none';
        if (boxPickJadwal) boxPickJadwal.style.display = (tgt === 'instalasi') ? '' : 'none';
        if (alertArsip) alertArsip.style.display = (isJasa && mode === 'arsip') ? '' : 'none';
        document.querySelectorAll('.lbl-ref-req').forEach(function(el) {
            el.style.display = (isJasa && mode === 'arsip' && tgt === 'ticketing') ? 'inline' : 'none';
        });
        if (infoNotifRel) {
            if (!isJasa) {
                infoNotifRel.innerHTML = '<i class="fas fa-bell mr-1"></i> Notice otomatis akan dikirim ke <b>Tim Warehouse</b> dan <b>Marketing pemilik PO</b> melalui Notifikasi Office &amp; WhatsApp.';
            } else if (mode === 'arsip') {
                infoNotifRel.innerHTML = '<i class="fas fa-check-circle mr-1 text-success"></i> <b>Mode Perapian (Silent):</b> Tidak mengirim WA/notifikasi ulang dan tidak mengubah data tiket/jadwal lama.';
            } else if (tgt === 'ticketing') {
                infoNotifRel.innerHTML = '<i class="fas fa-ticket-alt mr-1"></i> Permintaan <b>Approval Support Ticketing</b> akan dikirim ke <b>PIC Teknisi / Visilab</b> (Office &amp; WA).';
            } else {
                infoNotifRel.innerHTML = '<i class="fas fa-tools mr-1"></i> Notifikasi <b>Open Sistem Instalasi</b> akan dikirim ke <b>Grup Teknisi / Visilab</b> &amp; Marketing.';
            }
        }
        if (btnSubRel) {
            if (isJasa && mode === 'arsip') {
                btnSubRel.innerHTML = '<i class="fas fa-link mr-1"></i> Simpan Tautan Arsip (Selesai)';
            } else if (tgt === 'ticketing') {
                btnSubRel.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Release ke Sistem Ticketing';
            } else if (tgt === 'instalasi') {
                btnSubRel.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Release ke Sistem Instalasi';
            } else {
                btnSubRel.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Release ke Warehouse';
            }
        }
    }

    if (selRelTarget) {
        selRelTarget.addEventListener('change', syncReleaseModalUI);
        if (selRelMode) selRelMode.addEventListener('change', syncReleaseModalUI);
        syncReleaseModalUI();
        $('#modalReleaseWarehouse').on('shown.bs.modal', syncReleaseModalUI);
    }

    function bindAjaxRefSearch(btnId, inpId, listId, url, type, hiddenIdElId, kodeElId) {
        var btn = document.getElementById(btnId);
        var inp = document.getElementById(inpId);
        var list = document.getElementById(listId);
        if (!btn || !inp || !list) return;
        function doSearch() {
            var q = inp.value.trim();
            list.style.display = 'block';
            list.innerHTML = '<div class="list-group-item small text-muted py-2"><i class="fas fa-spinner fa-spin mr-1"></i>Mencari data existing...</div>';
            $.getJSON(url, { q: q }).done(function(res) {
                var items = (res && res.items) ? res.items : [];
                if (!items.length) {
                    list.innerHTML = '<div class="list-group-item small text-muted py-2">Tidak ditemukan data yang cocok. Anda tetap bisa mengetik kode manual di bawah.</div>';
                    return;
                }
                var html = '';
                items.forEach(function(it) {
                    if (type === 'tiket') {
                        html += '<button type="button" class="list-group-item list-group-item-action py-2 px-3 small text-left" ' +
                            'data-id="' + it.id_tiket + '" data-kode="' + $('<div/>').text(it.kode_tiket).html() + '">' +
                            '<b>' + $('<div/>').text(it.kode_tiket).html() + '</b> ' +
                            '<span class="badge badge-light border ml-1">' + $('<div/>').text(it.status).html() + '</span> ' +
                            '<span class="text-muted ml-1">' + $('<div/>').text(it.tanggal).html() + '</span>' +
                            '<div class="text-dark">' + $('<div/>').text(it.pelanggan + ' — ' + it.subject).html() + '</div>' +
                            '</button>';
                    } else {
                        html += '<button type="button" class="list-group-item list-group-item-action py-2 px-3 small text-left" ' +
                            'data-id="' + it.id + '" data-kode="' + $('<div/>').text(it.kode_jadwal).html() + '">' +
                            '<b>' + $('<div/>').text(it.kode_jadwal).html() + '</b> ' +
                            '<span class="badge badge-light border ml-1">' + $('<div/>').text(it.jenis_po + ' · ' + it.status).html() + '</span> ' +
                            (it.no_po ? '<span class="text-primary ml-1">PO: ' + $('<div/>').text(it.no_po).html() + '</span>' : '') +
                            '<div class="text-dark">' + $('<div/>').text(it.nama_customer + ' — ' + it.unit_instalasi).html() + '</div>' +
                            '</button>';
                    }
                });
                list.innerHTML = html;
                list.querySelectorAll('button[data-id]').forEach(function(b) {
                    b.addEventListener('click', function() {
                        var hEl = document.getElementById(hiddenIdElId);
                        var kEl = document.getElementById(kodeElId);
                        if (hEl) hEl.value = this.getAttribute('data-id');
                        if (kEl) kEl.value = this.getAttribute('data-kode');
                        list.style.display = 'none';
                    });
                });
            }).fail(function() {
                list.innerHTML = '<div class="list-group-item small text-danger py-2">Gagal memuat daftar. Silakan ketik kode manual di bawah.</div>';
            });
        }
        btn.addEventListener('click', doSearch);
        inp.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); doSearch(); }
        });
    }

    bindAjaxRefSearch('btnCariTiket', 'inpCariTiket', 'listHasilTiket', '<?= base_url('po_system/cari_tiket_existing') ?>', 'tiket', 'inpReleaseTiketId', 'inpReleaseTiketKode');
    bindAjaxRefSearch('btnCariJadwal', 'inpCariJadwal', 'listHasilJadwal', '<?= base_url('po_system/cari_jadwal_instalasi_existing') ?>', 'jadwal', 'inpReleaseJadwalId', 'inpReleaseJadwalKode');
    bindAjaxRefSearch('btnCariTiketUpd', 'inpCariTiketUpd', 'listHasilTiketUpd', '<?= base_url('po_system/cari_tiket_existing') ?>', 'tiket', 'inpUpdTiketId', 'inpUpdTiketKode');
    bindAjaxRefSearch('btnCariJadwalUpd', 'inpCariJadwalUpd', 'listHasilJadwalUpd', '<?= base_url('po_system/cari_jadwal_instalasi_existing') ?>', 'jadwal', 'inpUpdJadwalId', 'inpUpdJadwalKode');

    // Reset hidden ID saat kode tiket/jadwal diketik manual agar tidak tertimpa ID lama
    [['inpReleaseTiketKode', 'inpReleaseTiketId'], ['inpReleaseJadwalKode', 'inpReleaseJadwalId'], ['inpUpdTiketKode', 'inpUpdTiketId'], ['inpUpdJadwalKode', 'inpUpdJadwalId']].forEach(function(pair) {
        var kEl = document.getElementById(pair[0]);
        var hEl = document.getElementById(pair[1]);
        if (kEl && hEl) {
            kEl.addEventListener('input', function() { hEl.value = ''; });
        }
    });
});
</script>
