<?php
defined('BASEPATH') or exit('No direct script access allowed');

$activeJenisObj = null;
foreach ($jenis_list as $j) {
    if ((int) $j->id === (int) $selected_jenis) {
        $activeJenisObj = $j;
        break;
    }
}
?>

<header class="page-header">
    <h2><i class="fas fa-database"></i>&nbsp;<?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= htmlspecialchars($page_desc, ENT_QUOTES, 'UTF-8') ?></span></li>
        </ol>
    </div>
</header>

<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center" style="gap:8px;">
    <a href="<?= base_url('tracking_perizinan/instansi/kemenkes') ?>" class="btn btn-secondary btn-sm">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Tracking Perizinan
    </a>
    <?php if ($can_manage): ?>
        <div class="d-flex flex-wrap" style="gap:6px;">
            <button type="button" class="btn btn-outline-primary btn-sm" data-toggle="modal" data-target="#modalTambahInstansi">
                <i class="fas fa-landmark mr-1"></i> + Instansi
            </button>
            <button type="button" class="btn btn-outline-info btn-sm" data-toggle="modal" data-target="#modalTambahJenis">
                <i class="fas fa-tags mr-1"></i> + Jenis Perizinan
            </button>
        </div>
    <?php endif; ?>
</div>

<div class="row">
    <!-- KOLOM KIRI: DAFTAR JENIS PERIZINAN -->
    <div class="col-lg-4 mb-3">
        <div class="card">
            <div class="card-header py-2 font-weight-bold bg-light">
                <i class="fas fa-tags mr-1"></i> Jenis Perizinan per Instansi
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($jenis_list)): ?>
                    <div class="list-group-item text-muted small">Belum ada jenis perizinan.</div>
                <?php else: ?>
                    <?php foreach ($jenis_list as $j):
                        $isSel = ((int) $j->id === (int) $selected_jenis);
                    ?>
                        <a href="<?= base_url('tracking_perizinan/master?jenis=' . (int) $j->id) ?>"
                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $isSel ? 'active' : '' ?>">
                            <div>
                                <div class="font-weight-bold"><?= htmlspecialchars($j->nama, ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="<?= $isSel ? 'text-light' : 'text-muted' ?>"><?= htmlspecialchars($j->nama_instansi, ENT_QUOTES, 'UTF-8') ?></small>
                            </div>
                            <span class="badge <?= $isSel ? 'badge-light text-primary' : 'badge-secondary' ?>"><?= (int) $j->total_master_dok ?> dok</span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- KOLOM KANAN: DAFTAR DOKUMEN STANDAR UNTUK JENIS TERPILIH -->
    <div class="col-lg-8 mb-3">
        <div class="card">
            <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center bg-light" style="gap:8px;">
                <div class="font-weight-bold">
                    <i class="fas fa-file-alt mr-1"></i>
                    Daftar Dokumen Standar:
                    <?php if ($activeJenisObj): ?>
                        <span class="text-primary"><?= htmlspecialchars($activeJenisObj->nama_instansi . ' — ' . $activeJenisObj->nama, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </div>
                <?php if ($can_manage && $activeJenisObj): ?>
                    <div class="d-flex" style="gap:6px;">
                        <button type="button" class="btn btn-xs btn-outline-success font-weight-bold" data-toggle="modal" data-target="#modalBulkDok">
                            <i class="fas fa-paste mr-1"></i> Tambah Banyak (Paste)
                        </button>
                        <button type="button" class="btn btn-xs btn-primary font-weight-bold" id="btnTambahMasterDok">
                            <i class="fas fa-plus mr-1"></i> Tambah 1 Dokumen
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:45px;" class="text-center">No</th>
                                <th>Nama Dokumen Standar</th>
                                <th style="width:200px;">Keterangan Default</th>
                                <th style="width:80px;" class="text-center">Wajib</th>
                                <?php if ($can_manage): ?>
                                    <th style="width:95px;" class="text-center">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($master_docs)): ?>
                                <tr>
                                    <td colspan="<?= $can_manage ? 5 : 4 ?>" class="text-center text-muted py-4">
                                        Belum ada dokumen standar untuk jenis perizinan ini. Klik <strong>Tambah Banyak (Paste)</strong> atau <strong>Tambah 1 Dokumen</strong> untuk mengisi daftar dari Pak Afil.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($master_docs as $idx => $md): ?>
                                    <tr>
                                        <td class="text-center"><?= $idx + 1 ?></td>
                                        <td class="font-weight-bold"><?= htmlspecialchars($md->nama_dokumen, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars((string) ($md->keterangan_default ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-center">
                                            <?= !empty($md->wajib) ? '<span class="badge badge-success">Wajib</span>' : '<span class="badge badge-light border">Opsional</span>' ?>
                                        </td>
                                        <?php if ($can_manage): ?>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-outline-primary btn-edit-mdok"
                                                    data-json='<?= htmlspecialchars(json_encode($md), ENT_QUOTES, 'UTF-8') ?>'><i class="fas fa-edit"></i></button>
                                                <button type="button" class="btn btn-xs btn-outline-danger btn-del-mdok" data-id="<?= (int) $md->id ?>"><i class="fas fa-trash"></i></button>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($can_manage): ?>
<!-- MODAL TAMBAH INSTANSI -->
<div class="modal fade" id="modalTambahInstansi" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formInstansi" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Instansi Perizinan</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="font-weight-bold">Nama Singkat Instansi <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" placeholder="Contoh: BPOM / Kemenperin / Bea Cukai" required>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold">Nama Lengkap Instansi</label>
                    <input type="text" name="nama_lengkap" class="form-control" placeholder="Contoh: Badan Pengawas Obat dan Makanan">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH JENIS PERIZINAN -->
<div class="modal fade" id="modalTambahJenis" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formJenis" class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Tambah Jenis Perizinan</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="font-weight-bold">Instansi <span class="text-danger">*</span></label>
                    <select name="id_instansi" class="form-control" required>
                        <?php foreach ($instansi_list as $ins): ?>
                            <option value="<?= (int) $ins->id ?>"><?= htmlspecialchars($ins->nama, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Nama Jenis Perizinan <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" placeholder="Contoh: AKL Perubahan / IDAK / CDAKB" required>
                </div>
                <div class="form-group mb-0">
                    <label>Deskripsi Singkat</label>
                    <input type="text" name="deskripsi" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info text-white">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 1 MASTER DOKUMEN -->
<div class="modal fade" id="modalMasterDok" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formMasterDok" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="titleModalMDok">Tambah Dokumen Standar</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="md_id" value="0">
                <input type="hidden" name="id_jenis" value="<?= (int) $selected_jenis ?>">
                <div class="form-group">
                    <label class="font-weight-bold">Nama Dokumen <span class="text-danger">*</span></label>
                    <input type="text" name="nama_dokumen" id="md_nama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Keterangan Default (Opsional)</label>
                    <input type="text" name="keterangan_default" id="md_ket" class="form-control" placeholder="Catatan panduan singkat">
                </div>
                <div class="form-row">
                    <div class="form-group col-6 mb-0">
                        <label>Urutan</label>
                        <input type="number" name="urutan" id="md_urutan" class="form-control" min="0" value="0">
                    </div>
                    <div class="form-group col-6 mb-0">
                        <label>Sifat</label>
                        <select name="wajib" id="md_wajib" class="form-control">
                            <option value="1">Wajib</option>
                            <option value="0">Opsional</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL BULK PASTE DOKUMEN -->
<div class="modal fade" id="modalBulkDok" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formBulkDok" class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-paste mr-1"></i> Tambah Banyak Dokumen Standar Sekaligus</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_jenis" value="<?= (int) $selected_jenis ?>">
                <div class="form-group mb-0">
                    <label class="font-weight-bold">Tempel Daftar Nama Dokumen (1 baris = 1 dokumen)</label>
                    <textarea name="daftar_dokumen" class="form-control" rows="10" placeholder="1. Data Administrasi&#10;2. Salinan IPAK / IDAK&#10;3. Certificate of Free Sale&#10;..." required></textarea>
                    <small class="form-text text-muted">Penomoran di awal baris seperti "1. " atau "2) " otomatis dibersihkan.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success font-weight-bold">Import Semua Baris</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function bindAjaxForm(selector, url) {
        $(selector).on('submit', function (e) {
            e.preventDefault();
            $.post(url, $(this).serialize(), function (res) {
                if (res.status === 'success') window.location.reload();
                else Swal.fire('Gagal', res.message || 'Gagal menyimpan.', 'error');
            }, 'json');
        });
    }

    bindAjaxForm('#formInstansi', '<?= base_url("tracking_perizinan/save_instansi") ?>');
    bindAjaxForm('#formJenis', '<?= base_url("tracking_perizinan/save_jenis") ?>');
    bindAjaxForm('#formMasterDok', '<?= base_url("tracking_perizinan/save_master_dokumen") ?>');
    bindAjaxForm('#formBulkDok', '<?= base_url("tracking_perizinan/bulk_master_dokumen") ?>');

    $('#btnTambahMasterDok').on('click', function () {
        $('#titleModalMDok').text('Tambah Dokumen Standar');
        $('#md_id').val(0);
        $('#md_nama, #md_ket').val('');
        $('#md_urutan').val(0);
        $('#md_wajib').val('1');
        $('#modalMasterDok').modal('show');
    });

    $(document).on('click', '.btn-edit-mdok', function () {
        var d = $(this).data('json');
        $('#titleModalMDok').text('Edit Dokumen Standar');
        $('#md_id').val(d.id || 0);
        $('#md_nama').val(d.nama_dokumen || '');
        $('#md_ket').val(d.keterangan_default || '');
        $('#md_urutan').val(d.urutan || 0);
        $('#md_wajib').val(d.wajib ? '1' : '0');
        $('#modalMasterDok').modal('show');
    });

    $(document).on('click', '.btn-del-mdok', function () {
        var id = $(this).data('id');
        Swal.fire({ title: 'Hapus dokumen standar ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
            .then(function (r) {
                if (!r.isConfirmed) return;
                $.post('<?= base_url("tracking_perizinan/delete_master_dokumen") ?>', { id: id }, function (res) {
                    if (res.status === 'success') window.location.reload();
                    else Swal.fire('Gagal', res.message, 'error');
                }, 'json');
            });
    });
});
</script>
