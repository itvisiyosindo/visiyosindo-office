<?php include __DIR__ . '/_acc_header_assets.php'; ?>

<header class="page-header">
    <h2><i class="fas fa-calendar-check"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
</header>

<div class="acc-page-wrap">
    <div class="acc-topbar">
        <div class="acc-topbar-title-group">
            <div class="acc-topbar-icon"><i class="fas fa-calendar-check"></i></div>
            <div>
                <h3 class="acc-topbar-title">Periode Akuntansi & Kunci Tutup Buku</h3>
                <div class="acc-topbar-sub">Perusahaan &raquo; Periode Akuntansi &bull; Periode berstatus CLOSED/LOCKED otomatis menolak posting jurnal baru atau void</div>
            </div>
        </div>
        <div class="acc-topbar-actions">
            <select id="selectTahunPeriode" class="form-control form-control-sm" style="width: 110px; height: 34px; font-weight:700;">
                <?php foreach ($years as $y): ?>
                    <option value="<?= (int) $y ?>" <?= (int) $y === (int) $tahun ? 'selected' : '' ?>>Tahun <?= (int) $y ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="btn-acc-primary" id="btnGenerateYear">
                <i class="fas fa-calendar-plus"></i> Buat Periode Tahun Baru
            </button>
        </div>
    </div>

    <div class="acc-card">
        <div class="acc-card-header">
            <h6 class="acc-card-title"><i class="fas fa-lock"></i> Status Periode Tahun Buku <?= (int) $tahun ?></h6>
            <div style="font-size:12px;" class="text-muted">
                <span class="acc-badge acc-badge-open mr-1">OPEN</span> Bebas Posting &nbsp;
                <span class="acc-badge acc-badge-closed mr-1">CLOSED</span> Tutup Buku Bulanan &nbsp;
                <span class="acc-badge acc-badge-locked">LOCKED</span> Terkunci Permanen (Admin Only)
            </div>
        </div>
        <div class="acc-table-wrap">
            <table class="acc-table">
                <thead>
                    <tr>
                        <th style="width:60px;" class="text-center">Bulan</th>
                        <th>Nama Periode</th>
                        <th>Rentang Tanggal</th>
                        <th class="text-center">Jurnal Posted</th>
                        <th class="text-right">Total Debit (IDR)</th>
                        <th class="text-right">Total Kredit (IDR)</th>
                        <th class="text-center">Status</th>
                        <th>Info Penutupan</th>
                        <th class="text-center" style="width:220px;">Aksi Tutup Buku</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($periods as $p): ?>
                        <?php
                        $badgeClass = $p->status === 'OPEN' ? 'acc-badge-open' : ($p->status === 'CLOSED' ? 'acc-badge-closed' : 'acc-badge-locked');
                        ?>
                        <tr>
                            <td class="text-center font-weight-bold"><?= sprintf('%02d', (int) $p->bulan) ?></td>
                            <td class="font-weight-bold"><?= htmlspecialchars($p->nama_periode) ?></td>
                            <td><?= date('d/m/Y', strtotime($p->tgl_mulai)) ?> &ndash; <?= date('d/m/Y', strtotime($p->tgl_selesai)) ?></td>
                            <td class="text-center font-weight-semibold"><?= (int) $p->cnt_jurnal ?></td>
                            <td class="acc-num">Rp <?= number_format(round((float) $p->sum_debit), 0, ',', '.') ?></td>
                            <td class="acc-num">Rp <?= number_format(round((float) $p->sum_kredit), 0, ',', '.') ?></td>
                            <td class="text-center"><span class="acc-badge <?= $badgeClass ?>"><?= htmlspecialchars($p->status) ?></span></td>
                            <td style="font-size:11.5px;">
                                <?php if ($p->closed_at): ?>
                                    <div>Oleh: <strong><?= htmlspecialchars($p->closed_by_name ?: 'System') ?></strong></div>
                                    <div class="text-muted"><?= date('d/m/Y H:i', strtotime($p->closed_at)) ?></div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <?php if ($p->status === 'OPEN'): ?>
                                        <button type="button" class="btn btn-primary btn-proses-eom" data-id="<?= (int) $p->id ?>" data-nama="<?= htmlspecialchars($p->nama_periode) ?>" title="Jalankan Penyusutan Aset &amp; Tutup Bulan">
                                            <i class="fas fa-cogs"></i> Proses Akhir Bulan
                                        </button>
                                        <button type="button" class="btn btn-warning btn-status-periode" data-id="<?= (int) $p->id ?>" data-nama="<?= htmlspecialchars($p->nama_periode) ?>" data-target="CLOSED">
                                            <i class="fas fa-archive"></i> Tutup
                                        </button>
                                        <button type="button" class="btn btn-danger btn-status-periode" data-id="<?= (int) $p->id ?>" data-nama="<?= htmlspecialchars($p->nama_periode) ?>" data-target="LOCKED">
                                            <i class="fas fa-lock"></i> Lock
                                        </button>
                                    <?php elseif ($p->status === 'CLOSED'): ?>
                                        <button type="button" class="btn btn-success btn-status-periode" data-id="<?= (int) $p->id ?>" data-nama="<?= htmlspecialchars($p->nama_periode) ?>" data-target="OPEN">
                                            <i class="fas fa-lock-open"></i> Buka Lagi
                                        </button>
                                        <button type="button" class="btn btn-danger btn-status-periode" data-id="<?= (int) $p->id ?>" data-nama="<?= htmlspecialchars($p->nama_periode) ?>" data-target="LOCKED">
                                            <i class="fas fa-lock"></i> Lock Permanen
                                        </button>
                                    <?php else: ?>
                                        <?php if (isAdmin()): ?>
                                            <button type="button" class="btn btn-outline-secondary btn-status-periode" data-id="<?= (int) $p->id ?>" data-nama="<?= htmlspecialchars($p->nama_periode) ?>" data-target="OPEN">
                                                <i class="fas fa-unlock-alt"></i> Buka (Admin)
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:11px;">Terkunci Permanen</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?= base_url() ?>';

    $('#selectTahunPeriode').on('change', function() {
        window.location.href = baseUrl + 'acc_periode?tahun=' + $(this).val();
    });

    $('#btnGenerateYear').on('click', function() {
        Swal.fire({
            title: 'Buat Periode Tahun Buku',
            input: 'number',
            inputLabel: 'Masukkan Tahun (contoh: 2028)',
            inputValue: <?= (int) $tahun + 1 ?>,
            showCancelButton: true,
            confirmButtonColor: '#c62828',
            confirmButtonText: 'Generate 12 Bulan',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if ((r.isConfirmed || r.value) && r.value) {
                $.post(baseUrl + 'acc_periode/ajax_generate_year', { tahun: r.value }, function(res) {
                    if (res.status === 'success') {
                        window.location.href = baseUrl + 'acc_periode?tahun=' + res.data.tahun;
                    } else {
                        Swal.fire('Gagal', res.msg, 'error');
                    }
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-proses-eom', function() {
        var id = $(this).data('id');
        var nama = $(this).data('nama');
        Swal.fire({
            title: 'Proses Akhir Bulan: ' + nama,
            html: 'Sistem akan otomatis menjalankan <strong>Penyusutan Aset Tetap Bulanan</strong> untuk periode ini.<br><label class="mt-2"><input type="checkbox" id="chkEomClose" checked> Sekaligus tutup periode (status CLOSED)</label>',
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#1e3a5f',
            confirmButtonText: 'Jalankan Sekarang',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (r.isConfirmed || r.value) {
                var closeFlag = $('#chkEomClose').is(':checked') ? '1' : '0';
                $.post(baseUrl + 'acc_periode/ajax_proses_akhir_bulan', { id: id, close_period: closeFlag }, function(res) {
                    if (res.status === 'success') {
                        Swal.fire({ icon: 'success', title: 'Proses Akhir Bulan Selesai', text: res.msg }).then(function() { location.reload(); });
                    } else {
                        Swal.fire('Gagal', res.msg || 'Terjadi kesalahan.', 'error');
                    }
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-status-periode', function() {
        var id = $(this).data('id');
        var nama = $(this).data('nama');
        var target = $(this).data('target');
        Swal.fire({
            title: 'Ubah Status Periode ' + nama + '?',
            text: 'Status akan diubah menjadi ' + target + '.',
            icon: 'question',
            input: 'text',
            inputPlaceholder: 'Catatan penutupan / pembukaan (opsional)',
            showCancelButton: true,
            confirmButtonColor: '#c62828',
            confirmButtonText: 'Ya, Ubah ke ' + target,
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (r.isConfirmed || r.value !== undefined) {
                if (r.dismiss) return;
                $.post(baseUrl + 'acc_periode/ajax_update_status', {
                    id: id,
                    status: target,
                    catatan: r.value || ''
                }, function(res) {
                    if (res.status === 'success') {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: res.msg, timer: 1300, showConfirmButton: false }).then(function() { location.reload(); });
                    } else {
                        Swal.fire('Gagal', res.msg, 'error');
                    }
                }, 'json');
            }
        });
    });
});
</script>
