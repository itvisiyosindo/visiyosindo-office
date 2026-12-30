<header class="page-header">
    <h2><i class="icons icon-doc"></i>&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><a href="<?= base_url('skd_sgm/pengajuan') ?>"><span>Daftar Pengajuan</span></a></li>
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
</header>

<div class="col-xl-10 mx-auto">
    <div class="card-body bg-white">
        <div class="text-center mb-4">
            <h3 class="font-weight-bold text-dark mb-1">SURAT KEPUTUSAN DIREKSI</h3>
            <div class="text-dark">PT. Sumpah Gajah Mada</div>
        </div>

        <form id="form_skd_sgm" autocomplete="off">
            <div class="form-group">
                <label for="kategori">Kategori / Template</label>
                <select name="kategori" id="kategori" class="form-control">
                    <option value="Umum">Umum / Custom (Kosong)</option>
                    <option value="Cuti Bersama">Cuti Bersama / Libur Nasional</option>
                    <option value="Tunjangan">Tunjangan / Fasilitas</option>
                    <option value="Kenaikan Gaji">Kenaikan Gaji / Penyesuaian Upah</option>
                    <option value="Mutasi / Promosi">Mutasi / Promosi / Pengangkatan</option>
                </select>
            </div>
            <div class="form-group">
                <label for="perihal">Perihal <span class="text-danger">*</span></label>
                <input type="text" name="perihal" id="perihal" class="form-control" maxlength="255" required>
            </div>
            <div class="form-group">
                <label for="isi1">Berdasarkan</label>
                <input type="text" name="isi1" id="isi1" class="form-control" placeholder="Dasar keputusan (opsional)">
            </div>
            <div class="form-group">
                <label for="isi2">Maka dengan ini diputuskan bahwa <span class="text-danger">*</span></label>
                <textarea name="isi2" id="isi2" rows="6" class="form-control"></textarea>
            </div>
            <div class="form-group">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="mb-0">Link Lampiran Pendukung (Google Drive)</label>
                    <button type="button" id="btn_add_link" class="btn btn-xs btn-info">+ Tambah Link</button>
                </div>
                <div id="lampiran_container">
                    <input type="url" name="link_lampiran[]" class="form-control mb-1" placeholder="https://drive.google.com/...">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="kota">Ditetapkan di</label>
                    <input type="text" name="kota" id="kota" class="form-control" value="Yogyakarta" maxlength="100">
                </div>
                <div class="form-group col-md-3">
                    <label for="tgl_surat">Pada Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="tgl_surat" id="tgl_surat" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group col-md-5">
                    <label for="id_penandatangan">Penandatangan</label>
                    <select name="id_penandatangan" id="id_penandatangan" class="form-control">
                        <?php foreach ($list_penandatangan as $pg): ?>
                            <option value="<?= $pg->pengguna_id ?>" <?= (int) $pg->pengguna_id === Md_skd_sgm::DIREKTUR_USER_ID ? 'selected' : '' ?>>
                                <?= html_escape($pg->nama . (!empty($pg->jabatan) ? ' (' . $pg->jabatan . ')' : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="tembusan">Tembusan (opsional, 1 baris per tujuan)</label>
                <textarea name="tembusan" id="tembusan" rows="3" class="form-control" placeholder="Contoh:&#10;HRD & GA&#10;Arsip"></textarea>
            </div>

            <a href="<?= base_url('skd_sgm/pengajuan') ?>" class="btn btn-secondary">Kembali</a>
            <button type="submit" class="btn btn-success float-right"><i class="fas fa-check"></i> Ajukan</button>
        </form>
    </div>
</div>

<script src="<?= base_url('assets/ckeditor/ckeditor.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var editor = CKEDITOR.replace('isi2');
    var templates = {
        'Cuti Bersama': {
            perihal: 'Penetapan Cuti Bersama Tahun ' + new Date().getFullYear(),
            isi1: 'Keputusan bersama pemerintah dan kebijakan operasional perusahaan mengenai jadwal hari libur nasional dan cuti bersama',
            isi2: '<ol><li>Menetapkan tanggal cuti bersama karyawan pada tanggal ... s/d ...</li><li>Karyawan masuk bekerja kembali seperti biasa pada tanggal ...</li><li>Pelaksanaan cuti bersama mengacu pada ketentuan HRD/Perusahaan.</li></ol>'
        },
        'Tunjangan': {
            perihal: 'Penetapan / Penyesuaian Tunjangan Karyawan',
            isi1: 'Hasil evaluasi manajemen dan kebijakan kesejahteraan karyawan PT. Sumpah Gajah Mada',
            isi2: '<ol><li>Memberikan/menyesuaikan tunjangan berupa ... kepada karyawan yang memenuhi kriteria.</li><li>Ketentuan rincian nominal terlampir pada dokumen pendukung.</li><li>Keputusan ini berlaku efektif mulai tanggal ...</li></ol>'
        },
        'Kenaikan Gaji': {
            perihal: 'Penyesuaian / Kenaikan Gaji Karyawan',
            isi1: 'Hasil penilaian kinerja tahunan dan pertimbangan manajemen perusahaan',
            isi2: '<ol><li>Menetapkan penyesuaian/kenaikan gaji kepada karyawan sebagaimana tercantum pada lampiran pendukung.</li><li>Penyesuaian gaji berlaku efektif mulai periode penggajian bulan ...</li></ol>'
        },
        'Mutasi / Promosi': {
            perihal: 'Mutasi / Promosi / Pengangkatan Jabatan Karyawan',
            isi1: 'Kebutuhan organisasi dan hasil evaluasi kinerja karyawan',
            isi2: '<ol><li>Menetapkan mutasi/promosi/pengangkatan karyawan atas nama ... dari jabatan ... menjadi ...</li><li>Keputusan ini berlaku efektif mulai tanggal ...</li></ol>'
        }
    };

    $('#kategori').on('change', function () {
        var tpl = templates[this.value];
        if (!tpl) return;
        $('#perihal').val(tpl.perihal);
        $('#isi1').val(tpl.isi1);
        editor.setData(tpl.isi2);
    });

    $('#btn_add_link').on('click', function () {
        $('#lampiran_container input:first').clone().val('').appendTo('#lampiran_container');
    });

    $('#form_skd_sgm').on('submit', function (e) {
        e.preventDefault();
        editor.updateElement();
        var $btn = $(this).find('[type=submit]');
        var data = $(this).serialize() + '&csrf_token=' + encodeURIComponent(token);
        Swal.fire({
            title: 'Ajukan Surat Keputusan Direksi SGM?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya',
            cancelButtonText: 'Tidak'
        }).then(function (result) {
            if (!result.value) return;
            $btn.prop('disabled', true);
            $.post('<?= base_url('skd_sgm/store') ?>', data, function (resp) {
                if (resp.status === 'error') $btn.prop('disabled', false);
                handleResponse(resp);
            }, 'json').fail(function () {
                $btn.prop('disabled', false);
                Swal.fire('Error', 'Gagal mengajukan surat.', 'error');
            });
        });
    });
});
</script>
