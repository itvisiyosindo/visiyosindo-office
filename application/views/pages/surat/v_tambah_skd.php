<header class="page-header">
    <script src="<?php echo base_url('assets/ckeditor/ckeditor.js'); ?>"></script>
    <link rel="stylesheet" type="text/css" href="<?php echo base_url('assets/ckeditor/contents.css'); ?>">
    <h2><i class="icons fas fa-user"></i>&nbsp;
        <?= $page_title ?>
    </h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span>
                    <?= $page_desc ?>
                </span></li>
        </ol>
    </div>

    <style>
        hr {
            display: block;
            margin-top: 0em;
            margin-bottom: 0em;
            margin-left: auto;
            margin-right: auto;
            border-top: 1px solid black;
        }

        input {
            width: 97%;
            height: auto;
            border: 0px dotted #f30;
            border-radius: 4px;
            -moz-border-radius: 8px;
            margin-right: 0px;
            //font-family:Garamond;
            //background:#363;
        }

        .myinput {
            width: 100%;
            height: 200px;
            border: 0px solid #000;
            border-radius: 0px;
            -moz-border-radius: 8px;
            margin-left: 0px;
            text-align: center;
            height: 100px;
            line-height: 100px;
            font-weight: bold;
        }

        .myselect {
            width: 97%;
            height: auto;
            border: 0px solid #000;
            border-radius: 4px;
            -moz-border-radius: 8px;
            margin: 0px;
            //background:#b7d5ac;
        }

        .mydiv br {
            display: none;
        }

        .mydiv p {
            padding: 0;
            margin: 0;
        }

        *::placeholder {
            /* Chrome, Firefox, Opera, Safari 10.1+ */
            color: red;
            opacity: 1;
            /* Firefox */
        }
    </style>

</header>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
<div class="col-xl-10 mb-8 mb-xl-0;" style=" margin: auto;">
    <div class="card-body" style="background-color:#FFFFFF; padding:5%;">
        <div class="table-responsive">
            <font color='#000000'>
                <div class="form-group">
                    <?= form_open('#', array('id' => 'a-pb-form', 'autocomplete' => 'off')); ?>
                </div>

                <!-- TABEL SURAT PENGAJUAN -->
                <table id="myTable1" style="font-family:Times New Roman; font-color:black; font-size:15px" border="0"
                    width="100%">
                    <tbody>
                        <tr>
                            <td colspan="4" style="text-align:center; font-size:20px; font-weight:bold;">
                                SURAT KEPUTUSAN DIREKSI
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" style="text-align:center; font-size:12px; font-weight:bold;">
                </td>
                        </tr>
                        <tr>
                            <td colspan="4">
                                <font color="white">i</font>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2">
                                Kategori / Template
                            </td>
                            <td colspan="2">
                                <select name="kategori_skd" id="kategori_skd" class="myselect" style="border:1px solid #ccc; padding:4px 8px;">
                                    <option value="Umum">Umum / Custom (Kosong)</option>
                                    <option value="Cuti Bersama">Cuti Bersama / Libur Nasional</option>
                                    <option value="Tunjangan">Tunjangan / Fasilitas</option>
                                    <option value="Kenaikan Gaji">Kenaikan Gaji / Penyesuaian Upah</option>
                                    <option value="Mutasi / Promosi">Mutasi / Promosi / Pengangkatan</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2">
                                Perihal
                            </td>
                            <td colspan="2">&nbsp;<input type="text" name="perihal" id="perihal" placeholder=" &nbsp;Ketik Perihal"
                                    required></td>
                        </tr>
                        <tr>
                            <td colspan="4">
                             Berdasarkan <input type="text" name="isi1" id="isi1" placeholder=" &nbsp;Ketik Disini"
                                    required></td>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4">
                                <font color="black">maka dengan ini diputuskan bahwa :</font>
                            </td>
                        </tr>
                         <tr>
                            <td colspan="4"><textarea class="texteditor" rows="2" id="isi2" name="isi2"
                                    placeholder="Ketik Disini" id="editor"></textarea></td>
                        </tr>
                        <tr>
                            <td colspan="4">
                                <font color="white">i </font>
                            </td>
                        </tr>
                       
                        <tr>
                            <td colspan="4">Demikian surat keputusan ini dibuat, apabila kemudian hari terdapat kekeliruan dan/atau kesalahan dengan penerbitan surat keputusan ini, maka perusahaan akan melakukan penyesuaian ulang sebagaimana mestinya.</td>
                        </tr>
                        <tr>
                            <td colspan="4">
                                <font color="white">i </font>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4">
                                <div class="d-flex justify-content-between align-items-center" style="margin-bottom:4px;">
                                    <strong>Link Lampiran Pendukung (Google Drive):</strong>
                                    <button type="button" id="btn_add_link" class="btn btn-xs btn-info">+ Tambah Link</button>
                                </div>
                                <div id="lampiran_container">
                                    <div class="input-group mb-1 lampiran-row">
                                        <input type="url" class="form-control input-link-lampiran" placeholder="https://drive.google.com/..." style="border:1px solid #ccc; padding:5px 8px;">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-danger btn-remove-link" title="Hapus Link">&times;</button>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4">
                                <font color="white">i </font>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3" width="70%"></td>
                            <td style="text-align:left; ">Ditetapkan di : <input type="text" name="kota" id="kota" value="Pekanbaru" style="width:55%; border-bottom:1px solid #ccc;"><br>Pada Tanggal :<input type="text" data-plugin-datepicker
                                    data-plugin-options='{"orientation":"bottom", "format":"dd-mm-yyyy"}'
                                    id="tgl_pengajuan" Style="width:40%; text-align:Left" placeholder="Isi Tanggal">
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3"></td>
                            <td style="text-align:left; ">PT. Visi Yosindo Medkal</td>
                        </tr>
                        <tr style="height:60px;">
                            <?php
                            $img_path = "uploads/file_karyawan/ttd/";
                            $ttd3 = $img_path . "ttd_blank.png";
                            ?>
                            <td colspan="3"></td>
                            <td style="text-align:center; ">
                                <?php echo '<img src="' . $ttd3 . '" height="70">'; ?>
                            </td>

                        </tr>
                        <tr>
                            <td colspan="3"></td>
                            <td style="text-align:LEFT; ">
                                <select name="id_penandatangan" id="id_penandatangan" class="myselect" style="border:1px solid #ccc; padding:4px 8px; font-weight:bold;">
                                    <?php if (!empty($list_penandatangan)): foreach ($list_penandatangan as $pg): ?>
                                        <option value="<?= $pg->pengguna_id ?>" <?= ($pg->pengguna_id == 54 || $pg->pengguna_id == 23 || stripos($pg->nama, 'Bob Ariyos') !== false) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($pg->nama) ?><?= !empty($pg->jabatan) ? ' (' . htmlspecialchars($pg->jabatan) . ')' : '' ?>
                                        </option>
                                    <?php endforeach; else: ?>
                                        <option value="54">Bob Ariyos (Director)</option>
                                    <?php endif; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4">
                                <font color="white">i </font>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4"><i>Tembusan (opsional, 1 baris per tujuan):</i></td>
                        </tr>
                        <tr>
                            <td colspan="4">
                                <textarea name="tembusan" id="tembusan" rows="3" placeholder="Contoh:&#10;Direksi&#10;HRD & GA&#10;Arsip" style="width:60%; border:1px solid #ccc; padding:5px 8px;"></textarea>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4">
                                <font color="white">i </font>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <br>
                <!-- PENUTUP SURAT PENGANTAR DINAS -->
                <br><br>
                </table>
        </div>
        <?= form_close(); ?>
        <br><br>
        <div role="document">
            <button type="button" class="btn btn-success btn-save float-right btn-ajukan" style="margin-left:12px;"> <i
                    class="fas fa-check"></i> Ajukan </button>
            <button type="button" onclick="goBack()"
                class="btn btn-secondary btn-clear-form float-left">Kembali</button>
        </div>
        <br><br>
    </div>

</div>
</div>
<!-- panggil jquery -->
<script type="text/javascript" src="assets/jquery/jquery-3.1.1.min.js"></script>
<!-- panggil ckeditor.js -->
<script type="text/javascript" src="assets/ckeditor/ckeditor.js"></script>
<!-- panggil adapter jquery ckeditor -->
<script type="text/javascript" src="assets/ckeditor/adapters/jquery.js"></script>
<!-- setup selector -->
<script type="text/javascript">
    $('textarea.texteditor').ckeditor();
</script>
<script>

    // PENUTP FUNGSI TAMBAH BUTTON
    document.addEventListener('DOMContentLoaded', function () {

        var skdTemplates = {
            'Cuti Bersama': {
                perihal: 'Penetapan Cuti Bersama Tahun ' + new Date().getFullYear(),
                isi1: 'Keputusan bersama pemerintah dan kebijakan operasional perusahaan mengenai jadwal hari libur nasional dan cuti bersama,',
                isi2: '<ol><li>Menetapkan tanggal cuti bersama karyawan pada tanggal ... s/d ...</li><li>Karyawan masuk bekerja kembali seperti biasa pada tanggal ...</li><li>Pelaksanaan cuti bersama mengacu pada ketentuan HRD/Perusahaan.</li></ol>'
            },
            'Tunjangan': {
                perihal: 'Penetapan / Penyesuaian Tunjangan Karyawan',
                isi1: 'Hasil evaluasi manajemen dan kebijakan kesejahteraan karyawan PT. Visi Yosindo Medkal,',
                isi2: '<ol><li>Memberikan/menyesuaikan tunjangan berupa ... kepada karyawan yang memenuhi kriteria.</li><li>Ketentuan rincian nominal terlampir pada dokumen pendukung.</li><li>Keputusan ini berlaku efektif mulai tanggal ...</li></ol>'
            },
            'Kenaikan Gaji': {
                perihal: 'Penyesuaian / Kenaikan Gaji Karyawan',
                isi1: 'Hasil penilaian kinerja tahunan dan pertimbangan manajemen perusahaan,',
                isi2: '<ol><li>Menetapkan penyesuaian/kenaikan gaji kepada karyawan sebagaimana tercantum pada lampiran pendukung.</li><li>Penyesuaian gaji berlaku efektif mulai periode penggajian bulan ...</li></ol>'
            },
            'Mutasi / Promosi': {
                perihal: 'Mutasi / Promosi / Pengangkatan Jabatan Karyawan',
                isi1: 'Kebutuhan organisasi dan hasil evaluasi kinerja karyawan,',
                isi2: '<ol><li>Menetapkan mutasi/promosi/pengangkatan karyawan atas nama ... dari jabatan ... menjadi ...</li><li>Keputusan ini berlaku efektif mulai tanggal ...</li></ol>'
            }
        };

        $('#kategori_skd').on('change', function () {
            var tpl = skdTemplates[$(this).val()];
            if (tpl) {
                $('#perihal').val(tpl.perihal);
                $('#isi1').val(tpl.isi1);
                if (CKEDITOR.instances['isi2']) {
                    CKEDITOR.instances['isi2'].setData(tpl.isi2);
                }
            }
        });

        $(document).on('click', '#btn_add_link', function () {
            var rowHtml = '<div class="input-group mb-1 lampiran-row">'
                + '<input type="url" class="form-control input-link-lampiran" placeholder="https://drive.google.com/..." style="border:1px solid #ccc; padding:5px 8px;">'
                + '<div class="input-group-append">'
                + '<button type="button" class="btn btn-danger btn-remove-link" title="Hapus Link">&times;</button>'
                + '</div></div>';
            $('#lampiran_container').append(rowHtml);
        });

        $(document).on('click', '.btn-remove-link', function () {
            if ($('.lampiran-row').length > 1) {
                $(this).closest('.lampiran-row').remove();
            } else {
                $(this).closest('.lampiran-row').find('.input-link-lampiran').val('');
            }
        });

        $(document).on('click', '.btn-ajukan', function () {
            var kategori_skd = $('#kategori_skd').val();
            var perihal = $('#perihal').val();
            var isi1 = $('#isi1').val();
            var isi2 = CKEDITOR.instances['isi2'].getData();
            var links = [];
            $('.input-link-lampiran').each(function () {
                var v = $.trim($(this).val());
                if (v !== '') links.push(v);
            });
            var link_lampiran = links.length > 1 ? JSON.stringify(links) : (links.length === 1 ? links[0] : '');
            var kota = $('#kota').val();
            var id_penandatangan = $('#id_penandatangan').val();
            var tembusan = $('#tembusan').val();
            var tgl_pengajuan = $('#tgl_pengajuan').val();

            Swal.fire({
                //title: approval + ' absensi?',
                title: 'Ajukan Surat Keputusan Direksi?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
            }).then(function (result) {
                if (result.value) {
                    $.ajax({
                        method: 'POST',
                        url: 'surat/add/skd',
                        dataType: 'JSON',
                        data: {
                            kategori_skd: kategori_skd,
                            perihal: perihal,
                            isi1: isi1,
                            isi2: isi2,
                            link_lampiran: link_lampiran,
                            kota: kota,
                            id_penandatangan: id_penandatangan,
                            tembusan: tembusan,
                            tgl_pengajuan: tgl_pengajuan
                        },
                        success: function (resp) {
                            handleResponse(resp)
                        }
                    })
                }
            })
        })

        $(document).on('click', '.btn-denial', function () {
            const id = $(this).attr("id-pd")
            Swal.fire({
                title: 'Tolak Pengantar Dinas?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
            }).then(function (result) {
                if (result.value) {
                    $.ajax({
                        method: 'POST',
                        url: 'surat/ttd_update/kg/2/ttd_1',
                        dataType: 'JSON',
                        data: {
                            id: id,
                            csrf_token: token
                        },
                        success: function (resp) {
                            handleResponse(resp)
                        }
                    })
                }
            })
        })
    })

    function goBack() {
        window.history.back();
    }
</script>