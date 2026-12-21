<?php
defined('BASEPATH') or exit('No direct script access allowed');

$activeJenisObj = null;
foreach ($jenis_list as $j) {
    if ((int) $j->id === (int) $selected_jenis) {
        $activeJenisObj = $j;
        break;
    }
}

$formOptions = ['Form A', 'Form B', 'Form C', 'Form D', 'Form E'];
$formCounts  = ['__ALL__' => count($master_docs), '__NONE__' => 0];
foreach ($formOptions as $fo) {
    $formCounts[$fo] = 0;
}
foreach ($master_docs as $md) {
    $kf = trim((string) ($md->kelompok_form ?? ''));
    if ($kf === '') {
        $formCounts['__NONE__']++;
    } else {
        if (!isset($formCounts[$kf])) {
            $formCounts[$kf] = 0;
        }
        $formCounts[$kf]++;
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
    <a href="<?= base_url('tracking_perizinan/instansi/semua') ?>" class="btn btn-secondary btn-sm">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Tracking Perizinan
    </a>
    <?php if ($can_manage): ?>
        <div class="d-flex flex-wrap" style="gap:6px;">
            <button type="button" class="btn btn-outline-primary btn-sm" id="btnTambahInstansi">
                <i class="fas fa-landmark mr-1"></i> + Instansi
            </button>
            <button type="button" class="btn btn-outline-info btn-sm" id="btnTambahJenis">
                <i class="fas fa-tags mr-1"></i> + Jenis Perizinan
            </button>
        </div>
    <?php endif; ?>
</div>

<div class="row">
    <!-- KOLOM KIRI: DAFTAR INSTANSI & JENIS PERIZINAN -->
    <div class="col-lg-4 mb-3">
        <div class="card mb-3">
            <div class="card-header py-2 font-weight-bold bg-light">
                <i class="fas fa-landmark mr-1"></i> Daftar Instansi (<?= count($instansi_list) ?>)
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($instansi_list)): ?>
                    <div class="list-group-item text-muted small">Belum ada instansi.</div>
                <?php else: ?>
                    <?php foreach ($instansi_list as $ins): ?>
                        <div class="list-group-item py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="font-weight-bold text-dark"><?= htmlspecialchars($ins->nama, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if (!empty($ins->nama_lengkap) && $ins->nama_lengkap !== $ins->nama): ?>
                                    <small class="text-muted"><?= htmlspecialchars($ins->nama_lengkap, ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </div>
                            <?php if ($can_manage): ?>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-edit-instansi"
                                        data-json='<?= htmlspecialchars(json_encode($ins), ENT_QUOTES, 'UTF-8') ?>' title="Edit Instansi">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-danger btn-del-instansi"
                                        data-id="<?= (int) $ins->id ?>" data-nama="<?= htmlspecialchars($ins->nama, ENT_QUOTES, 'UTF-8') ?>" title="Hapus Instansi">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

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
                        <div class="list-group-item py-2 d-flex justify-content-between align-items-center <?= $isSel ? 'active' : '' ?>">
                            <a href="<?= base_url('tracking_perizinan/master?jenis=' . (int) $j->id) ?>"
                               class="flex-grow-1 text-decoration-none <?= $isSel ? 'text-white' : 'text-dark' ?>">
                                <div class="font-weight-bold"><?= htmlspecialchars($j->nama, ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="<?= $isSel ? 'text-light' : 'text-muted' ?>"><?= htmlspecialchars($j->nama_instansi, ENT_QUOTES, 'UTF-8') ?></small>
                            </a>
                            <div class="d-flex align-items-center" style="gap:4px;">
                                <span class="badge <?= $isSel ? 'badge-light text-primary' : 'badge-secondary' ?>"><?= (int) $j->total_master_dok ?> dok</span>
                                <?php if ($can_manage): ?>
                                    <button type="button" class="btn btn-xs <?= $isSel ? 'btn-light text-primary' : 'btn-outline-primary' ?> btn-edit-jenis"
                                        data-json='<?= htmlspecialchars(json_encode($j), ENT_QUOTES, 'UTF-8') ?>' title="Edit Jenis">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs <?= $isSel ? 'btn-light text-danger' : 'btn-outline-danger' ?> btn-del-jenis"
                                        data-id="<?= (int) $j->id ?>" data-nama="<?= htmlspecialchars($j->nama, ENT_QUOTES, 'UTF-8') ?>" title="Hapus Jenis">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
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
                <?php if ($activeJenisObj): ?>
                    <div class="px-3 pt-2 pb-2 bg-white border-bottom d-flex flex-wrap align-items-center" id="mdFormFilterBar" style="gap:6px;">
                        <button type="button" class="btn btn-xs btn-primary font-weight-bold btn-filter-md-form" data-form="__ALL__">
                            Semua <span class="badge badge-light ml-1"><?= (int) $formCounts['__ALL__'] ?></span>
                        </button>
                        <?php foreach ($formOptions as $fo): ?>
                            <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold btn-filter-md-form" data-form="<?= htmlspecialchars($fo, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($fo, ENT_QUOTES, 'UTF-8') ?> <span class="badge badge-light border ml-1"><?= (int) $formCounts[$fo] ?></span>
                            </button>
                        <?php endforeach; ?>
                        <?php if ($formCounts['__NONE__'] > 0): ?>
                            <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold btn-filter-md-form" data-form="__NONE__">
                                Belum Dikelompokkan <span class="badge badge-light border ml-1"><?= (int) $formCounts['__NONE__'] ?></span>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm mb-0" id="tblMasterDok">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:45px;" class="text-center">No</th>
                                <th>Nama Dokumen Standar</th>
                                <th style="width:170px;">Keterangan Default</th>
                                <th style="min-width:210px;">Petunjuk / Pedoman Dokumen</th>
                                <th style="width:75px;" class="text-center">Wajib</th>
                                <?php if ($can_manage): ?>
                                    <th style="width:95px;" class="text-center">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($master_docs)): ?>
                                <tr>
                                    <td colspan="<?= $can_manage ? 6 : 5 ?>" class="text-center text-muted py-4">
                                        Belum ada dokumen standar untuk jenis perizinan ini. Klik <strong>Tambah Banyak (Paste)</strong> atau <strong>Tambah 1 Dokumen</strong> untuk mengisi daftar dari Pak Afil.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php
                                $lastFormKey = null;
                                $noInGroup = 0;
                                foreach ($master_docs as $idx => $md):
                                    $petText = trim((string) ($md->petunjuk ?? ''));
                                    $kf = trim((string) ($md->kelompok_form ?? ''));
                                    $formKey = $kf !== '' ? $kf : '__NONE__';
                                    $formLabel = $kf !== '' ? $kf : 'Umum / Belum Dikelompokkan';
                                    if ($lastFormKey !== $formKey):
                                        $lastFormKey = $formKey;
                                        $noInGroup = 0;
                                ?>
                                    <tr class="table-primary md-form-group-row" data-form="<?= htmlspecialchars($formKey, ENT_QUOTES, 'UTF-8') ?>">
                                        <td colspan="<?= $can_manage ? 6 : 5 ?>" class="font-weight-bold text-primary py-1 px-2">
                                            <i class="fas fa-folder-open mr-1"></i> <?= htmlspecialchars($formLabel, ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                    </tr>
                                <?php
                                    endif;
                                    $noInGroup++;
                                ?>
                                    <tr class="md-doc-row" data-form="<?= htmlspecialchars($formKey, ENT_QUOTES, 'UTF-8') ?>">
                                        <td class="text-center"><?= $noInGroup ?></td>
                                        <td class="font-weight-bold">
                                            <?php if ($kf !== ''): ?>
                                                <span class="badge badge-info mr-1"><?= htmlspecialchars($kf, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                            <?= htmlspecialchars($md->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                        <td class="small text-muted"><?= htmlspecialchars((string) ($md->keterangan_default ?: '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="small">
                                            <?php if ($petText !== ''): ?>
                                                <div class="text-dark mb-1"><?= nl2br(htmlspecialchars(mb_strimwidth($petText, 0, 140, '...'), ENT_QUOTES, 'UTF-8')) ?></div>
                                                <button type="button" class="btn btn-xs btn-outline-info btn-view-petunjuk"
                                                    data-id="<?= (int) $md->id ?>"
                                                    data-nama="<?= htmlspecialchars($md->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-petunjuk="<?= htmlspecialchars($petText, ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="fas fa-book-open"></i> <?= $can_manage ? 'Lihat / Edit Petunjuk' : 'Lihat Lengkap' ?>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">Belum ada petunjuk</span>
                                                <?php if ($can_manage): ?>
                                                    <div class="mt-1">
                                                        <button type="button" class="btn btn-xs btn-outline-secondary btn-view-petunjuk"
                                                            data-id="<?= (int) $md->id ?>"
                                                            data-nama="<?= htmlspecialchars($md->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>"
                                                            data-petunjuk="">
                                                            <i class="fas fa-plus"></i> Isi Petunjuk
                                                        </button>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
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
<!-- MODAL TAMBAH / EDIT INSTANSI -->
<div class="modal fade" id="modalTambahInstansi" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formInstansi" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="titleModalInstansi">Tambah Instansi Perizinan</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="ins_id" value="0">
                <div class="form-group">
                    <label class="font-weight-bold">Nama Singkat Instansi <span class="text-danger">*</span></label>
                    <input type="text" name="nama" id="ins_nama" class="form-control" placeholder="Contoh: BPOM / Kemenperin / Bea Cukai" required>
                </div>
                <div class="form-group mb-0">
                    <label class="font-weight-bold">Nama Lengkap Instansi</label>
                    <input type="text" name="nama_lengkap" id="ins_nama_lengkap" class="form-control" placeholder="Contoh: Badan Pengawas Obat dan Makanan">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH / EDIT JENIS PERIZINAN -->
<div class="modal fade" id="modalTambahJenis" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formJenis" class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="titleModalJenis">Tambah Jenis Perizinan</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="jns_id" value="0">
                <div class="form-group">
                    <label class="font-weight-bold">Instansi <span class="text-danger">*</span></label>
                    <select name="id_instansi" id="jns_instansi" class="form-control" required>
                        <?php foreach ($instansi_list as $ins): ?>
                            <option value="<?= (int) $ins->id ?>"><?= htmlspecialchars($ins->nama, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Nama Jenis Perizinan <span class="text-danger">*</span></label>
                    <input type="text" name="nama" id="jns_nama" class="form-control" placeholder="Contoh: AKL Perubahan / IDAK / CDAKB" required>
                </div>
                <div class="form-group mb-0">
                    <label>Deskripsi Singkat</label>
                    <input type="text" name="deskripsi" id="jns_deskripsi" class="form-control">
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
    <div class="modal-dialog modal-lg" role="document">
        <form id="formMasterDok" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="titleModalMDok">Tambah Dokumen Standar</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="md_id" value="0">
                <input type="hidden" name="id_jenis" value="<?= (int) $selected_jenis ?>">
                <div class="form-group">
                    <label class="font-weight-bold">Kelompok Form</label>
                    <select name="kelompok_form" id="md_form" class="form-control">
                        <option value="">-- Umum / Tanpa Form --</option>
                        <?php foreach ($formOptions as $fo): ?>
                            <option value="<?= htmlspecialchars($fo, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($fo, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Nama Dokumen <span class="text-danger">*</span></label>
                    <select name="nama_dokumen" id="md_nama" class="form-control" style="width:100%;" required>
                        <option value=""></option>
                        <?php foreach ($nama_dokumen_list as $nd): ?>
                            <option value="<?= htmlspecialchars($nd->nama_dokumen, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nd->nama_dokumen, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">Pilih dari dropdown Master Dokumen atau ketik manual jika belum tersedia.</small>
                </div>
                <div class="form-group">
                    <label>Keterangan Default (Opsional)</label>
                    <input type="text" name="keterangan_default" id="md_ket" class="form-control" placeholder="Catatan panduan singkat">
                </div>
                <div class="form-group">
                    <label class="font-weight-bold"><i class="fas fa-book-open text-info mr-1"></i> Petunjuk / Pedoman Detail Dokumen (Acuan)</label>
                    <textarea name="petunjuk" id="md_petunjuk" class="form-control" rows="5" placeholder="Tuliskan petunjuk / pedoman detail apa saja yang harus ada dalam dokumen ini sebagai acuan Regulatory maupun pihak internal (misal: komponen isi Dokumen Proteksi, format wajib, tanda tangan, dll)..."></textarea>
                    <small class="form-text text-muted">Petunjuk ini akan tampil otomatis sebagai acuan di Checklist Tracking dan di Permintaan Dokumen Internal.</small>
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
                <div class="form-group">
                    <label class="font-weight-bold">Masukkan ke Kelompok Form</label>
                    <select name="kelompok_form" id="bulk_md_form" class="form-control">
                        <option value="">-- Umum / Tanpa Form --</option>
                        <?php foreach ($formOptions as $fo): ?>
                            <option value="<?= htmlspecialchars($fo, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($fo, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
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

<!-- MODAL LIHAT / EDIT PETUNJUK DOKUMEN -->
<div class="modal fade" id="modalPetunjukDok" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPetunjukDok" class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-book-open mr-1"></i> Petunjuk / Pedoman Dokumen</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="pet_md_id" value="0">
                <div class="mb-2">
                    <div class="small text-muted">Nama Dokumen Perizinan:</div>
                    <h6 class="font-weight-bold text-dark mb-0" id="pet_md_nama">-</h6>
                </div>
                <hr class="my-2">
                <?php if ($can_manage): ?>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Petunjuk / Pedoman Detail (Acuan Isi Dokumen)</label>
                        <textarea name="petunjuk" id="pet_md_text" class="form-control" rows="8" placeholder="Tuliskan detail isi, kelengkapan, format, atau ketentuan yang harus ada pada dokumen ini..."></textarea>
                        <small class="form-text text-muted">Dapat diupdate kapan saja oleh Tim Regulatory sebagai acuan bersama.</small>
                    </div>
                <?php else: ?>
                    <div class="p-3 rounded bg-light border" style="white-space:pre-line;" id="pet_md_readonly"></div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                <?php if ($can_manage): ?>
                    <button type="submit" class="btn btn-info text-white font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Petunjuk</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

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
    bindAjaxForm('#formPetunjukDok', '<?= base_url("tracking_perizinan/save_master_petunjuk") ?>');

    $(document).on('click', '.btn-view-petunjuk', function () {
        var id = $(this).data('id');
        var nama = $(this).data('nama') || '';
        var petunjuk = $(this).data('petunjuk') || '';
        $('#pet_md_id').val(id || 0);
        $('#pet_md_nama').text(nama);
        if ($('#pet_md_text').length) {
            $('#pet_md_text').val(petunjuk);
        } else {
            $('#pet_md_readonly').text(petunjuk || 'Belum ada petunjuk/pedoman untuk dokumen ini.');
        }
        $('#modalPetunjukDok').modal('show');
    });

    $('#btnTambahInstansi').on('click', function () {
        $('#titleModalInstansi').text('Tambah Instansi Perizinan');
        $('#ins_id').val(0);
        $('#ins_nama, #ins_nama_lengkap').val('');
        $('#modalTambahInstansi').modal('show');
    });

    $(document).on('click', '.btn-edit-instansi', function () {
        var d = $(this).data('json');
        $('#titleModalInstansi').text('Edit Instansi Perizinan');
        $('#ins_id').val(d.id || 0);
        $('#ins_nama').val(d.nama || '');
        $('#ins_nama_lengkap').val(d.nama_lengkap || '');
        $('#modalTambahInstansi').modal('show');
    });

    $(document).on('click', '.btn-del-instansi', function () {
        var id = $(this).data('id');
        var nama = $(this).data('nama');
        Swal.fire({
            title: 'Hapus instansi "' + nama + '"?',
            text: 'Instansi akan disembunyikan dari menu & daftar aktif (riwayat tracking lama tetap aman).',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('<?= base_url("tracking_perizinan/delete_instansi") ?>', { id: id }, function (res) {
                if (res.status === 'success') window.location.reload();
                else Swal.fire('Gagal', res.message || 'Gagal menghapus instansi.', 'error');
            }, 'json');
        });
    });

    $('#btnTambahJenis').on('click', function () {
        $('#titleModalJenis').text('Tambah Jenis Perizinan');
        $('#jns_id').val(0);
        $('#jns_nama, #jns_deskripsi').val('');
        $('#modalTambahJenis').modal('show');
    });

    $(document).on('click', '.btn-edit-jenis', function () {
        var d = $(this).data('json');
        $('#titleModalJenis').text('Edit Jenis Perizinan');
        $('#jns_id').val(d.id || 0);
        $('#jns_instansi').val(d.id_instansi || '');
        $('#jns_nama').val(d.nama || '');
        $('#jns_deskripsi').val(d.deskripsi || '');
        $('#modalTambahJenis').modal('show');
    });

    $(document).on('click', '.btn-del-jenis', function () {
        var id = $(this).data('id');
        var nama = $(this).data('nama');
        Swal.fire({
            title: 'Hapus jenis "' + nama + '"?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post('<?= base_url("tracking_perizinan/delete_jenis") ?>', { id: id }, function (res) {
                if (res.status === 'success') window.location.reload();
                else Swal.fire('Gagal', res.message || 'Gagal menghapus jenis.', 'error');
            }, 'json');
        });
    });

    if ($.fn.select2 && $('#md_nama').length) {
        $('#md_nama').select2({
            theme: 'bootstrap',
            tags: true,
            allowClear: true,
            width: '100%',
            dropdownParent: $('#modalMasterDok'),
            placeholder: '-- Pilih Nama Dokumen atau Ketik Manual --'
        });
    }

    var activeMdFormFilter = '__ALL__';
    $(document).on('click', '.btn-filter-md-form', function () {
        activeMdFormFilter = $(this).data('form') || '__ALL__';
        $('.btn-filter-md-form').each(function () {
            var isAct = ($(this).data('form') === activeMdFormFilter);
            var isNone = ($(this).data('form') === '__NONE__');
            $(this)
                .toggleClass('btn-primary', isAct && !isNone)
                .toggleClass('btn-outline-primary', !isAct && !isNone)
                .toggleClass('btn-secondary', isAct && isNone)
                .toggleClass('btn-outline-secondary', !isAct && isNone);
        });
        if (activeMdFormFilter === '__ALL__') {
            $('#tblMasterDok tr.md-form-group-row, #tblMasterDok tr.md-doc-row').show();
        } else {
            $('#tblMasterDok tr.md-form-group-row, #tblMasterDok tr.md-doc-row').hide();
            $('#tblMasterDok tr.md-form-group-row[data-form="' + activeMdFormFilter + '"], #tblMasterDok tr.md-doc-row[data-form="' + activeMdFormFilter + '"]').show();
        }
        // Sinkronkan default form di modal Paste Banyak
        if ($('#bulk_md_form').length) {
            $('#bulk_md_form').val(activeMdFormFilter === '__ALL__' || activeMdFormFilter === '__NONE__' ? '' : activeMdFormFilter);
        }
    });

    $('#btnTambahMasterDok').on('click', function () {
        $('#titleModalMDok').text('Tambah Dokumen Standar');
        $('#md_id').val(0);
        $('#md_form').val(activeMdFormFilter === '__ALL__' || activeMdFormFilter === '__NONE__' ? '' : activeMdFormFilter);
        $('#md_nama').val('').trigger('change');
        $('#md_ket').val('');
        $('#md_petunjuk').val('');
        $('#md_urutan').val(0);
        $('#md_wajib').val('1');
        $('#modalMasterDok').modal('show');
    });

    $(document).on('click', '.btn-edit-mdok', function () {
        var d = $(this).data('json');
        $('#titleModalMDok').text('Edit Dokumen Standar');
        $('#md_id').val(d.id || 0);
        $('#md_form').val(d.kelompok_form || '');
        var val = d.nama_dokumen || '';
        if (val && $('#md_nama option').filter(function () { return $(this).val() === val; }).length === 0) {
            $('#md_nama').append(new Option(val, val, true, true));
        }
        $('#md_nama').val(val).trigger('change');
        $('#md_ket').val(d.keterangan_default || '');
        $('#md_petunjuk').val(d.petunjuk || '');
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
