<script src="<?= base_url('assets/ckeditor/ckeditor.js') ?>"></script>

<header class="page-header">
    <h2><i class="fas fa-file-contract"></i>&nbsp;&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
</header>

<div class="row">
    <div class="col-12">
        <form id="form_pkwt">
            <input type="hidden" name="id" value="<?= $pkwt ? $pkwt->id : 0 ?>">

            <section class="card mb-3">
                <header class="card-header">
                    <h2 class="card-title mb-0">1. Informasi Surat & Pihak Pertama</h2>
                </header>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Nomor Surat <span class="text-danger">*</span></label>
                            <input type="text" name="nomor_surat" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->nomor_surat : $default_nomor) ?>" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Hari Surat</label>
                            <input type="text" name="hari_surat" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->hari_surat : 'Jumat') ?>">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Tanggal Surat</label>
                            <input type="date" name="tanggal_surat" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->tanggal_surat : date('Y-m-d')) ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Pilih Pihak Pertama (Dari Database)</label>
                            <select name="pihak1_id" id="select_pihak1" class="form-control">
                                <option value="">-- Pilih Pejabat / Manual --</option>
                                <?php foreach ($karyawan_list as $k): ?>
                                    <option value="<?= $k->pengguna_id ?>"
                                        data-nama="<?= htmlspecialchars($k->nama) ?>"
                                        data-jabatan="<?= htmlspecialchars((string)$k->jabatan) ?>"
                                        <?= (($pkwt && $pkwt->pihak1_id == $k->pengguna_id) || (!$pkwt && $k->pengguna_id == 54)) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k->nama) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Nama Pihak Pertama</label>
                            <input type="text" name="pihak1_nama" id="pihak1_nama" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->pihak1_nama : 'Bob Ariyos') ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Jabatan Pihak Pertama</label>
                            <input type="text" name="pihak1_jabatan" id="pihak1_jabatan" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->pihak1_jabatan : 'Direktur') ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Perusahaan</label>
                            <input type="text" name="pihak1_perusahaan" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->pihak1_perusahaan : 'PT. Visi Yosindo Medikal') ?>">
                        </div>
                        <div class="col-md-12 form-group">
                            <label>Alamat Perusahaan</label>
                            <input type="text" name="pihak1_alamat" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->pihak1_alamat : 'Jl. Inpres No. 268D, Pekanbaru - Riau') ?>">
                        </div>
                    </div>
                </div>
            </section>

            <section class="card mb-3">
                <header class="card-header">
                    <h2 class="card-title mb-0">2. Data Pegawai (Pihak Kedua) & Kontrak</h2>
                </header>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Pilih dari Data Karyawan (Opsional - Auto Fill)</label>
                            <select name="pengguna_id" id="select_karyawan" class="form-control">
                                <option value="">-- Isi Manual / Pilih Karyawan --</option>
                                <?php foreach ($karyawan_list as $k): ?>
                                    <option value="<?= $k->pengguna_id ?>"
                                        data-nama="<?= htmlspecialchars($k->nama) ?>"
                                        data-nik="<?= htmlspecialchars((string)$k->nik) ?>"
                                        data-ttl="<?= htmlspecialchars((string)$k->tgl_lahir) ?>"
                                        data-pendidikan="<?= htmlspecialchars((string)$k->pendidikan) ?>"
                                        data-alamat="<?= htmlspecialchars((string)$k->alamat) ?>"
                                        data-jabatan="<?= htmlspecialchars((string)$k->jabatan) ?>"
                                        <?= ($pkwt && $pkwt->pengguna_id == $k->pengguna_id) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k->nama) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Nama Lengkap (Pihak Kedua) <span class="text-danger">*</span></label>
                            <input type="text" name="pihak2_nama" id="pihak2_nama" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->pihak2_nama : '') ?>" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>NIK (KTP)</label>
                            <input type="text" name="pihak2_nik" id="pihak2_nik" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->pihak2_nik : '') ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Tanggal Lahir</label>
                            <input type="text" name="pihak2_ttl" id="pihak2_ttl" class="form-control" placeholder="05-07-2002" value="<?= htmlspecialchars($pkwt ? $pkwt->pihak2_ttl : '') ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Jenis Kelamin</label>
                            <select name="pihak2_jk" class="form-control">
                                <option value="Perempuan" <?= ($pkwt && $pkwt->pihak2_jk == 'Perempuan') ? 'selected' : '' ?>>Perempuan</option>
                                <option value="Laki-laki" <?= ($pkwt && $pkwt->pihak2_jk == 'Laki-laki') ? 'selected' : '' ?>>Laki-laki</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Pendidikan Terakhir</label>
                            <input type="text" name="pihak2_pendidikan" id="pihak2_pendidikan" class="form-control" placeholder="S1 - Sarjana Sains" value="<?= htmlspecialchars($pkwt ? $pkwt->pihak2_pendidikan : '') ?>">
                        </div>
                        <div class="col-md-12 form-group">
                            <label>Alamat Lengkap (Pihak Kedua)</label>
                            <input type="text" name="pihak2_alamat" id="pihak2_alamat" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->pihak2_alamat : '') ?>">
                        </div>

                        <div class="col-md-4 form-group">
                            <label>Posisi / Jabatan</label>
                            <input type="text" name="posisi" id="posisi" class="form-control" placeholder="Staff Teknis Visilab" value="<?= htmlspecialchars($pkwt ? $pkwt->posisi : '') ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Durasi Kontrak</label>
                            <input type="text" name="durasi_teks" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->durasi_teks : '1 (Satu) tahun') ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Tanggal Mulai</label>
                            <input type="date" name="tgl_mulai" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->tgl_mulai : date('Y-m-d')) ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Tanggal Berakhir</label>
                            <input type="date" name="tgl_selesai" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->tgl_selesai : date('Y-m-d', strtotime('+1 year -1 day'))) ?>">
                        </div>

                        <div class="col-md-3 form-group">
                            <label>Upah Pokok (Rp)</label>
                            <input type="number" name="upah_pokok" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->upah_pokok : 3998179) ?>">
                        </div>
                        <div class="col-md-5 form-group">
                            <label>Terbilang Upah</label>
                            <input type="text" name="upah_terbilang" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->upah_terbilang : 'tiga juta sembilan ratus sembilan puluh delapan ribu seratus tujuh puluh sembilan rupiah') ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Tanggal Gajian</label>
                            <input type="text" name="tgl_gajian" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->tgl_gajian : '25 (dua puluh lima)') ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Bank Pembayaran</label>
                            <input type="text" name="bank_pembayaran" class="form-control" value="<?= htmlspecialchars($pkwt ? $pkwt->bank_pembayaran : 'Bank BNI (Bank Negara Indonesia)') ?>">
                        </div>
                    </div>
                </div>
            </section>

            <section class="card mb-3">
                <header class="card-header">
                    <h2 class="card-title mb-0">3. Isi Ketentuan PKWT (Pasal 1 s/d Pasal 16 - Dapat Diedit)</h2>
                </header>
                <div class="card-body">
                    <textarea name="isi_ketentuan" id="isi_ketentuan" rows="18"><?= htmlspecialchars($default_ketentuan) ?></textarea>
                </div>
                <footer class="card-footer d-flex justify-content-between">
                    <a href="<?= base_url('pkwt') ?>" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan PKWT</button>
                </footer>
            </section>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    CKEDITOR.replace('isi_ketentuan', { height: 420 });

    $('#select_pihak1').on('change', function() {
        var opt = $(this).find('option:selected');
        if (!opt.val()) return;
        $('#pihak1_nama').val(opt.data('nama') || '');
        $('#pihak1_jabatan').val(opt.data('jabatan') || '');
    });

    $('#select_karyawan').on('change', function() {
        var opt = $(this).find('option:selected');
        if (!opt.val()) return;
        $('#pihak2_nama').val(opt.data('nama') || '');
        $('#pihak2_nik').val(opt.data('nik') || '');
        $('#pihak2_ttl').val(opt.data('ttl') || '');
        $('#pihak2_pendidikan').val(opt.data('pendidikan') || '');
        $('#pihak2_alamat').val(opt.data('alamat') || '');
        $('#posisi').val(opt.data('jabatan') || '');
    });

    $('#form_pkwt').on('submit', function(e) {
        e.preventDefault();
        for (var inst in CKEDITOR.instances) {
            CKEDITOR.instances[inst].updateElement();
        }
        var formData = $(this).serializeArray();
        formData.push({ name: 'csrf_token', value: token });

        $.post('<?= base_url('pkwt/save') ?>', formData, function(res) {
            if (res && res.status === 'success') {
                Swal.fire('Berhasil', res.message, 'success').then(function() {
                    window.location.href = '<?= base_url('pkwt') ?>';
                });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan PKWT.', 'error');
            }
        }, 'json');
    });
});
</script>
