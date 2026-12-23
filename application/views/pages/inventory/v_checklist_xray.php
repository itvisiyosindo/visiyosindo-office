<?php
$existingItemsByNo = [];
if (!empty($today_record) && !empty($today_record->items)) {
    foreach ($today_record->items as $it) {
        $existingItemsByNo[(int) $it['no']] = $it;
    }
}
$currentKesimpulan = !empty($today_record) ? $today_record->kesimpulan : '';
$currentCatatan    = !empty($today_record) ? (string) $today_record->catatan : '';
?>

<style>
    .xray-check-table th, .xray-check-table td {
        vertical-align: middle !important;
    }
    .xray-radio-cell {
        text-align: center;
        width: 72px;
    }
    .xray-radio-cell input[type="radio"] {
        width: 18px;
        height: 18px;
        cursor: pointer;
    }
    .xray-status-banner {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
</style>

<header class="page-header">
    <h2><i class="fas fa-clipboard-check mr-2"></i><?= html_escape($page_title) ?></h2>
    <div class="right-wrapper text-right">
        <ol class="breadcrumbs">
            <li><a href="<?= base_url('dashboard_inventory') ?>"><i class="fas fa-boxes"></i></a></li>
            <li><span>Inventory</span></li>
            <li><span>Checklist Kebersihan X-Ray</span></li>
        </ol>
    </div>
</header>

<div class="row">
    <div class="col-12">
        <div class="tabs">
            <ul class="nav nav-tabs">
                <li class="nav-item <?= $active_tab === 'harian' ? 'active' : '' ?>">
                    <a class="nav-link <?= $active_tab === 'harian' ? 'active' : '' ?>" href="<?= base_url('checklist_xray?ruangan=' . rawurlencode($selected_room)) ?>">
                        <i class="fas fa-tasks mr-1"></i> Checklist Hari Ini
                        <?php if (!empty($today_record)): ?>
                            <span class="badge badge-success ml-1">Selesai</span>
                        <?php else: ?>
                            <span class="badge badge-warning ml-1">Belum</span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item <?= $active_tab === 'histori' ? 'active' : '' ?>">
                    <a class="nav-link <?= $active_tab === 'histori' ? 'active' : '' ?>" href="<?= base_url('checklist_xray?tab=histori&bulan=' . rawurlencode($filter_bulan)) ?>">
                        <i class="fas fa-history mr-1"></i> Histori Pemeriksaan
                        <span class="badge badge-info ml-1"><?= count($history) ?></span>
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <?php if ($active_tab === 'harian'): ?>
                    <div class="tab-pane active">
                        <?php if (!empty($today_record)): ?>
                            <div class="alert alert-success xray-status-banner">
                                <div>
                                    <i class="fas fa-check-circle mr-1"></i>
                                    <strong>Sudah diisi hari ini</strong> (<?= html_escape($today_label) ?>)
                                    oleh <strong><?= html_escape($today_record->petugas_nama ?: '-') ?></strong>
                                    pada <?= date('H:i', strtotime($today_record->updated_at)) ?> WIB.
                                    <div class="small mt-1">Form akan otomatis di-refresh kosong pada hari berikutnya. Anda masih bisa memperbarui isian hari ini jika diperlukan.</div>
                                </div>
                                <a href="<?= base_url('checklist_xray/print_form/' . (int) $today_record->id) ?>" target="_blank" class="btn btn-sm btn-light">
                                    <i class="fas fa-print mr-1"></i> Cetak Form
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-3">
                                <i class="fas fa-calendar-day mr-1"></i>
                                <strong>Rutinitas Harian &mdash; <?= html_escape($today_label) ?></strong>.
                                Form otomatis di-refresh setiap hari. Silakan lengkapi pemeriksaan kebersihan ruangan X-Ray di bawah ini.
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?= base_url('checklist_xray/save') ?>" id="formChecklistXray">
                            <div class="row mb-3">
                                <div class="col-md-5 mb-2">
                                    <label class="font-weight-bold mb-1">Nama Ruangan <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_ruangan" id="inputNamaRuangan" class="form-control"
                                           list="xrayRoomList" required maxlength="120"
                                           value="<?= html_escape($selected_room) ?>"
                                           placeholder="Contoh: Ruangan X-Ray">
                                    <datalist id="xrayRoomList">
                                        <?php foreach ($known_rooms as $rm): ?>
                                            <option value="<?= html_escape($rm) ?>"></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                <div class="col-md-4 mb-2">
                                    <label class="font-weight-bold mb-1">Tanggal Pemeriksaan</label>
                                    <input type="text" class="form-control bg-light" value="<?= html_escape($today_label) ?>" readonly>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="font-weight-bold mb-1">Bulan / Tahun</label>
                                    <input type="text" class="form-control bg-light" value="<?= html_escape($bulan_tahun) ?>" readonly>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                                <h5 class="mb-1 font-weight-bold">Daftar Pemeriksaan Kebersihan</h5>
                                <button type="button" class="btn btn-sm btn-outline-success" id="btnCheckAllYa">
                                    <i class="fas fa-check-double mr-1"></i> Centang Semua "Ya"
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover xray-check-table mb-3">
                                    <thead class="thead-light">
                                        <tr>
                                            <th class="text-center" style="width: 55px;">No.</th>
                                            <th>Uraian Pemeriksaan</th>
                                            <th class="xray-radio-cell text-success">Ya</th>
                                            <th class="xray-radio-cell text-danger">Tidak</th>
                                            <th style="width: 28%;">Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($default_items as $no => $uraian):
                                            $savedStatus = isset($existingItemsByNo[$no]['status']) ? $existingItemsByNo[$no]['status'] : '';
                                            $savedKet    = isset($existingItemsByNo[$no]['keterangan']) ? $existingItemsByNo[$no]['keterangan'] : '';
                                        ?>
                                            <tr>
                                                <td class="text-center font-weight-bold"><?= (int) $no ?></td>
                                                <td><?= html_escape($uraian) ?></td>
                                                <td class="xray-radio-cell">
                                                    <input type="radio" class="xray-radio-ya"
                                                           name="status[<?= (int) $no ?>]" value="ya" required
                                                           <?= $savedStatus === 'ya' ? 'checked' : '' ?>
                                                           aria-label="Ya untuk item <?= (int) $no ?>">
                                                </td>
                                                <td class="xray-radio-cell">
                                                    <input type="radio" class="xray-radio-tidak"
                                                           name="status[<?= (int) $no ?>]" value="tidak" required
                                                           <?= $savedStatus === 'tidak' ? 'checked' : '' ?>
                                                           aria-label="Tidak untuk item <?= (int) $no ?>">
                                                </td>
                                                <td>
                                                    <input type="text" name="keterangan[<?= (int) $no ?>]"
                                                           class="form-control form-control-sm"
                                                           maxlength="255"
                                                           value="<?= html_escape($savedKet) ?>"
                                                           placeholder="Opsional">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="row">
                                <div class="col-md-5 mb-3">
                                    <label class="font-weight-bold d-block mb-2">Kesimpulan Pemeriksaan <span class="text-danger">*</span></label>
                                    <div class="custom-control custom-radio mb-2">
                                        <input type="radio" id="kesimpulanBersih" name="kesimpulan" value="bersih"
                                               class="custom-control-input" required
                                               <?= $currentKesimpulan === 'bersih' ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="kesimpulanBersih">
                                            Bersih dan sesuai
                                        </label>
                                    </div>
                                    <div class="custom-control custom-radio">
                                        <input type="radio" id="kesimpulanUlang" name="kesimpulan" value="perlu_ulang"
                                               class="custom-control-input" required
                                               <?= $currentKesimpulan === 'perlu_ulang' ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="kesimpulanUlang">
                                            Perlu dilakukan pembersihan ulang
                                        </label>
                                    </div>
                                </div>

                                <div class="col-md-7 mb-3">
                                    <label class="font-weight-bold mb-1" for="catatanXray">Catatan</label>
                                    <textarea name="catatan" id="catatanXray" rows="3" class="form-control"
                                              placeholder="Tambahkan catatan tambahan jika ada..."><?= html_escape($currentCatatan) ?></textarea>
                                </div>
                            </div>

                            <div class="text-right border-top pt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save mr-1"></i>
                                    <?= !empty($today_record) ? 'Perbarui Checklist Hari Ini' : 'Simpan Checklist Hari Ini' ?>
                                </button>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="tab-pane active">
                        <form method="get" action="<?= base_url('checklist_xray') ?>" class="form-inline flex-wrap mb-3" style="gap: 8px;">
                            <input type="hidden" name="tab" value="histori">
                            <label class="font-weight-bold mr-1">Bulan:</label>
                            <input type="month" name="bulan" class="form-control form-control-sm"
                                   value="<?= $filter_bulan !== 'all' ? html_escape($filter_bulan) : '' ?>">

                            <?php if (count($known_rooms) > 1): ?>
                                <label class="font-weight-bold ml-2 mr-1">Ruangan:</label>
                                <select name="filter_ruangan" class="form-control form-control-sm">
                                    <option value="">Semua Ruangan</option>
                                    <?php foreach ($known_rooms as $rm): ?>
                                        <option value="<?= html_escape($rm) ?>" <?= $filter_ruangan === $rm ? 'selected' : '' ?>>
                                            <?= html_escape($rm) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>

                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="fas fa-filter mr-1"></i> Filter
                            </button>
                            <a href="<?= base_url('checklist_xray?tab=histori&bulan=all') ?>"
                               class="btn btn-sm <?= $filter_bulan === 'all' ? 'btn-secondary' : 'btn-outline-secondary' ?>">
                                Semua Waktu
                            </a>
                        </form>

                        <?php if (empty($history)): ?>
                            <div class="alert alert-light border text-center text-muted py-4">
                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                Belum ada histori checklist pada periode ini.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 50px;" class="text-center">No.</th>
                                            <th>Tanggal</th>
                                            <th>Nama Ruangan</th>
                                            <th class="text-center">Hasil Checklist</th>
                                            <th>Kesimpulan</th>
                                            <th>Petugas</th>
                                            <th class="text-center" style="width: 170px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($history as $idx => $row):
                                            $detailPayload = [
                                                'tanggal'      => Checklist_xray::formatTanggalIndo($row->tanggal),
                                                'bulan_tahun'  => Checklist_xray::formatBulanTahunIndo($row->tanggal),
                                                'nama_ruangan' => $row->nama_ruangan,
                                                'kesimpulan'   => $row->kesimpulan,
                                                'catatan'      => (string) $row->catatan,
                                                'petugas'      => $row->petugas_nama ?: '-',
                                                'waktu'        => date('d/m/Y H:i', strtotime($row->updated_at)) . ' WIB',
                                                'items'        => $row->items,
                                                'print_url'    => base_url('checklist_xray/print_form/' . (int) $row->id),
                                            ];
                                        ?>
                                            <tr>
                                                <td class="text-center"><?= $idx + 1 ?></td>
                                                <td>
                                                    <strong><?= html_escape(Checklist_xray::formatTanggalIndo($row->tanggal)) ?></strong>
                                                    <?php if ($row->tanggal === $today): ?>
                                                        <span class="badge badge-primary ml-1">Hari Ini</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= html_escape($row->nama_ruangan) ?></td>
                                                <td class="text-center">
                                                    <span class="badge badge-success"><?= (int) $row->total_ya ?> Ya</span>
                                                    <?php if ((int) $row->total_tidak > 0): ?>
                                                        <span class="badge badge-danger ml-1"><?= (int) $row->total_tidak ?> Tidak</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($row->kesimpulan === 'bersih'): ?>
                                                        <span class="badge badge-success">Bersih dan sesuai</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-warning">Perlu pembersihan ulang</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div><?= html_escape($row->petugas_nama ?: '-') ?></div>
                                                    <small class="text-muted"><?= date('H:i', strtotime($row->updated_at)) ?> WIB</small>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-xs btn-info btn-detail-xray"
                                                            data-record="<?= html_escape(json_encode($detailPayload)) ?>"
                                                            title="Lihat Detail">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <a href="<?= base_url('checklist_xray/print_form/' . (int) $row->id) ?>"
                                                       target="_blank" class="btn btn-xs btn-default" title="Cetak Form">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                    <?php if ($is_admin): ?>
                                                        <form method="post" action="<?= base_url('checklist_xray/delete/' . (int) $row->id) ?>"
                                                              class="d-inline"
                                                              onsubmit="return confirm('Hapus histori checklist tanggal <?= html_escape($row->tanggal) ?>?');">
                                                            <button type="submit" class="btn btn-xs btn-danger" title="Hapus">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Histori -->
<div class="modal fade" id="modalDetailXray" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-clipboard-check mr-1"></i> Detail Checklist Kebersihan X-Ray</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modalDetailXrayBody"></div>
            <div class="modal-footer">
                <a href="#" id="modalDetailXrayPrint" target="_blank" class="btn btn-primary btn-sm">
                    <i class="fas fa-print mr-1"></i> Cetak Form
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var btnAllYa = document.getElementById('btnCheckAllYa');
    if (btnAllYa) {
        btnAllYa.addEventListener('click', function() {
            document.querySelectorAll('.xray-radio-ya').forEach(function(el) {
                el.checked = true;
            });
            var bersih = document.getElementById('kesimpulanBersih');
            if (bersih) bersih.checked = true;
        });
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    document.querySelectorAll('.btn-detail-xray').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var rec = JSON.parse(this.getAttribute('data-record') || '{}');
            var kesimpulanBadge = rec.kesimpulan === 'bersih'
                ? '<span class="badge badge-success">Bersih dan sesuai</span>'
                : '<span class="badge badge-warning">Perlu dilakukan pembersihan ulang</span>';

            var rows = (rec.items || []).map(function(it) {
                var yaMark = it.status === 'ya' ? '<i class="fas fa-check text-success"></i>' : '';
                var tidakMark = it.status === 'tidak' ? '<i class="fas fa-times text-danger"></i>' : '';
                return '<tr>' +
                    '<td class="text-center">' + escapeHtml(it.no) + '</td>' +
                    '<td>' + escapeHtml(it.uraian) + '</td>' +
                    '<td class="text-center">' + yaMark + '</td>' +
                    '<td class="text-center">' + tidakMark + '</td>' +
                    '<td>' + escapeHtml(it.keterangan || '-') + '</td>' +
                '</tr>';
            }).join('');

            var html = '<div class="row mb-3">' +
                '<div class="col-md-6"><strong>Nama Ruangan:</strong> ' + escapeHtml(rec.nama_ruangan) + '</div>' +
                '<div class="col-md-6"><strong>Tanggal:</strong> ' + escapeHtml(rec.tanggal) + '</div>' +
                '<div class="col-md-6 mt-1"><strong>Petugas:</strong> ' + escapeHtml(rec.petugas) + '</div>' +
                '<div class="col-md-6 mt-1"><strong>Waktu Simpan:</strong> ' + escapeHtml(rec.waktu) + '</div>' +
                '</div>' +
                '<div class="table-responsive">' +
                '<table class="table table-bordered table-sm">' +
                '<thead class="thead-light"><tr><th class="text-center" style="width:45px;">No.</th><th>Uraian Pemeriksaan</th><th class="text-center" style="width:55px;">Ya</th><th class="text-center" style="width:60px;">Tidak</th><th>Keterangan</th></tr></thead>' +
                '<tbody>' + rows + '</tbody>' +
                '</table></div>' +
                '<div class="mt-2"><strong>Kesimpulan Pemeriksaan:</strong> ' + kesimpulanBadge + '</div>' +
                '<div class="mt-2"><strong>Catatan:</strong> ' + (rec.catatan ? escapeHtml(rec.catatan) : '<span class="text-muted">-</span>') + '</div>';

            document.getElementById('modalDetailXrayBody').innerHTML = html;
            document.getElementById('modalDetailXrayPrint').setAttribute('href', rec.print_url || '#');
            if (window.jQuery) {
                window.jQuery('#modalDetailXray').modal('show');
            }
        });
    });
});
</script>
