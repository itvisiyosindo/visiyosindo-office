<style>
    .btn-detail-stok-gudang {
        transition: transform 0.12s ease, box-shadow 0.12s ease, filter 0.12s ease;
    }
    .btn-detail-stok-gudang:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(40, 167, 69, 0.35);
        filter: brightness(0.95);
    }
    .stock-detail-summary-bar {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 14px;
    }
    .stock-drive-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        justify-content: center;
    }
    .stock-drive-card {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        text-decoration: none !important;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 4px 8px;
        background: #ffffff;
        color: #1e293b !important;
        font-size: 11px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.12s ease;
        max-width: 115px;
    }
    .stock-drive-card:hover {
        border-color: #2563eb;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.18);
        transform: translateY(-1px);
    }
    .stock-drive-thumb {
        width: 64px;
        height: 48px;
        object-fit: cover;
        border-radius: 4px;
        margin-bottom: 3px;
        background: #f1f5f9;
    }
    .stock-drive-label {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-weight: 600;
        color: #2563eb;
        white-space: nowrap;
    }
    .stock-foto-empty {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 8px;
        border-radius: 6px;
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        color: #94a3b8;
        font-size: 11px;
    }
    #modal-edit-detail-stok-gudang {
        z-index: 1060;
    }
</style>

<!-- Modal Detail Stok per Gudang (klik jumlah stok) -->
<div id="modal-detail-stok-gudang" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="modalDetailStokLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-light py-2 px-3">
                <h5 class="modal-title mb-0" id="modalDetailStokLabel">
                    <i class="fas fa-boxes mr-2"></i>Detail Informasi Produk Stok Gudang
                </h5>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="stock-detail-summary-bar d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                    <div>
                        <div class="text-muted small">Nama Produk</div>
                        <div class="font-weight-bold text-dark" style="font-size: 15px;" id="sdm_nama_barang">-</div>
                        <div class="small text-muted mt-1">
                            Gudang: <strong class="text-dark" id="sdm_nama_gudang">-</strong>
                            <span class="badge badge-info ml-1" id="sdm_jenis_gudang">-</span>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-muted small">Total Stok Ready</div>
                        <div class="font-weight-bold text-success" style="font-size: 20px;" id="sdm_total_stock">0</div>
                    </div>
                </div>

                <div id="sdm_loading" class="text-center py-4" style="display:none;">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small text-muted mt-2">Memuat detail stok...</div>
                </div>

                <div id="sdm_error" class="alert alert-danger" style="display:none;"></div>

                <div id="sdm_content" style="display:none;">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover mb-0" id="tbl_detail_stok_gudang">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 40px;" class="text-center">No</th>
                                    <th style="min-width: 170px;">Batch / Serial Number</th>
                                    <th style="width: 75px;" class="text-center">Stok</th>
                                    <th style="min-width: 130px;">1. Tgl Manufaktur</th>
                                    <th style="min-width: 210px;">2. Kondisi Produk</th>
                                    <th style="min-width: 170px;" class="text-center">3. Foto Produk (Drive)</th>
                                    <th style="width: 85px;" class="text-center sdm-col-aksi">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="sdm_tbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Informasi Produk (Tgl Manufaktur, Kondisi, Multi Link Drive Foto) -->
<div id="modal-edit-detail-stok-gudang" class="modal fade" data-backdrop="static" tabindex="-1" role="dialog" aria-labelledby="modalEditDetailStokLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-light py-2 px-3">
                <h5 class="modal-title mb-0" id="modalEditDetailStokLabel">
                    <i class="fas fa-edit mr-2"></i>Update Informasi Produk Stok
                </h5>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="form-edit-detail-stok-gudang" autocomplete="off">
                <div class="modal-body">
                    <input type="hidden" name="id_detail_barang" id="eds_id_detail_barang">
                    <div class="alert alert-light border py-2 px-3 mb-3 small">
                        <div><strong>Produk:</strong> <span id="eds_label_barang">-</span></div>
                        <div><strong>Gudang:</strong> <span id="eds_label_gudang">-</span> | <strong>Batch/SN:</strong> <span id="eds_label_batch">-</span></div>
                    </div>

                    <div class="form-group mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="font-weight-semibold mb-0" for="eds_tgl_manufaktur">1. Tanggal Manufaktur Produk</label>
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input" name="tanpa_manufaktur" id="eds_tanpa_manufaktur" value="1">
                                <label class="form-check-label small text-muted" for="eds_tanpa_manufaktur">Tidak ada Manufaktur (-)</label>
                            </div>
                        </div>
                        <input type="date" class="form-control" name="tgl_manufaktur" id="eds_tgl_manufaktur">
                        <small class="form-text text-muted">Kosongkan atau centang "Tidak ada Manufaktur (-)" jika produk tidak memiliki tanggal manufaktur.</small>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-semibold mb-1" for="eds_fisik">2. Status Kondisi Fisik</label>
                        <select class="form-control" name="fisik" id="eds_fisik">
                            <option value="">- Belum dipilih -</option>
                            <option value="1">Baik</option>
                            <option value="2">Tidak Baik / Rusak</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-semibold mb-1" for="eds_kondisi_produk">Catatan / Detail Kondisi Produk</label>
                        <textarea class="form-control" name="kondisi_produk" id="eds_kondisi_produk" rows="3" maxlength="2000" placeholder="Contoh: Baru segel pabrik / Unit demo 2x pakai, fungsi normal, lecet ringan di bodi..."></textarea>
                    </div>

                    <div class="form-group mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="font-weight-semibold mb-0">3. Link Foto Produk (Google Drive)</label>
                            <button type="button" class="btn btn-xs btn-outline-primary" id="btn-add-eds-foto-link">
                                <i class="fas fa-plus mr-1"></i>Tambah Link
                            </button>
                        </div>
                        <div id="eds_foto_links_container"></div>
                        <small class="form-text text-muted">Tempel link file atau folder Google Drive (bisa lebih dari 1 link).</small>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-submit-edit-detail-stok">
                        <i class="fas fa-save mr-1"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Pindahkan modal ke body agar tidak terjebak stacking context / z-index theme
        $('#modal-detail-stok-gudang, #modal-edit-detail-stok-gudang').appendTo('body');

        var currentContext = {
            id_barang: '',
            id_gudang: '',
            nama_barang: '',
            nama_gudang: '',
            reloadPageOnSave: false,
            reopenDetailOnEditClose: false
        };
        var cachedDetailItems = {};

        function escHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatNl2Br(str) {
            return escHtml(str).replace(/\r?\n/g, '<br>');
        }

        function renderFisikBadge(fisik, label) {
            if (String(fisik) === '1') {
                return '<span class="badge badge-success">Baik</span>';
            }
            if (String(fisik) === '2') {
                return '<span class="badge badge-danger">Tidak Baik / Rusak</span>';
            }
            return '<span class="badge badge-secondary">' + escHtml(label || 'Belum diisi') + '</span>';
        }

        function renderFotoItemsHtml(items) {
            if (!items || !items.length) {
                return '<div class="stock-foto-empty"><i class="far fa-image"></i><span>Belum ada</span></div>';
            }
            var html = '<div class="stock-drive-list">';
            for (var j = 0; j < items.length; j++) {
                var f = items[j];
                var url = escHtml(f.url || '');
                var lbl = escHtml(f.label || ('Foto ' + (j + 1)));
                var icon = f.is_folder ? 'fas fa-folder-open text-warning' : (f.is_drive ? 'fab fa-google-drive text-primary' : 'fas fa-external-link-alt text-primary');
                html += '<a href="' + url + '" target="_blank" rel="noopener noreferrer" class="stock-drive-card" title="Buka di tab baru">';
                if (f.preview_url) {
                    html += '<img src="' + escHtml(f.preview_url) + '" alt="' + lbl + '" class="stock-drive-thumb" loading="lazy" onerror="this.style.display=\'none\'">';
                }
                html += '<span class="stock-drive-label"><i class="' + icon + '"></i><span>' + lbl + '</span></span>';
                html += '</a>';
            }
            html += '</div>';
            return html;
        }

        function appendEdsFotoLinkRow(val) {
            var $row = $(
                '<div class="input-group input-group-sm mb-2 eds-foto-link-row">' +
                    '<div class="input-group-prepend"><span class="input-group-text"><i class="fab fa-google-drive text-primary"></i></span></div>' +
                    '<input type="url" class="form-control" name="foto_produk_links[]" placeholder="https://drive.google.com/file/d/...">' +
                    '<div class="input-group-append">' +
                        '<button type="button" class="btn btn-outline-danger btn-remove-eds-foto-link" title="Hapus Link"><i class="fas fa-times"></i></button>' +
                    '</div>' +
                '</div>'
            );
            $row.find('input').val(val || '');
            $('#eds_foto_links_container').append($row);
        }

        function populateEdsFotoLinks(links) {
            var $wrap = $('#eds_foto_links_container');
            $wrap.empty();
            if (Array.isArray(links) && links.length > 0) {
                for (var i = 0; i < links.length; i++) {
                    appendEdsFotoLinkRow(links[i]);
                }
            } else {
                appendEdsFotoLinkRow('');
            }
        }

        $('#btn-add-eds-foto-link').on('click', function() {
            appendEdsFotoLinkRow('');
            $('#eds_foto_links_container input:last').focus();
        });

        $(document).on('click', '.btn-remove-eds-foto-link', function() {
            var $rows = $('#eds_foto_links_container .eds-foto-link-row');
            if ($rows.length <= 1) {
                $rows.find('input').val('');
            } else {
                $(this).closest('.eds-foto-link-row').remove();
            }
        });

        function loadStockDetailModal(idBarang, idGudang, fallbackNamaBarang, fallbackNamaGudang) {
            currentContext.id_barang = idBarang;
            currentContext.id_gudang = idGudang;
            currentContext.nama_barang = fallbackNamaBarang || '-';
            currentContext.nama_gudang = fallbackNamaGudang || '-';
            currentContext.reloadPageOnSave = false;

            $('#sdm_nama_barang').text(currentContext.nama_barang);
            $('#sdm_nama_gudang').text(currentContext.nama_gudang);
            $('#sdm_jenis_gudang').text('...');
            $('#sdm_total_stock').text('...');
            $('#sdm_error').hide().text('');
            $('#sdm_content').hide();
            $('#sdm_loading').show();
            $('#modal-detail-stok-gudang').modal('show');

            $.ajax({
                url: 'stock_gudang/get_detail_stock',
                type: 'POST',
                dataType: 'json',
                data: {
                    id_barang: idBarang,
                    id_gudang: idGudang,
                    csrf_token: typeof token !== 'undefined' ? token : ''
                },
                success: function(resp) {
                    $('#sdm_loading').hide();
                    if (!resp || resp.status !== 'success') {
                        $('#sdm_error').text((resp && resp.msg) ? resp.msg : 'Gagal memuat detail stok.').show();
                        return;
                    }

                    currentContext.nama_barang = (resp.barang && resp.barang.nama_barang) ? resp.barang.nama_barang : currentContext.nama_barang;
                    currentContext.nama_gudang = (resp.gudang && resp.gudang.nama_gudang) ? resp.gudang.nama_gudang : currentContext.nama_gudang;
                    var satuan = (resp.barang && resp.barang.nama_satuan) ? resp.barang.nama_satuan : 'Unit';

                    $('#sdm_nama_barang').text(currentContext.nama_barang);
                    $('#sdm_nama_gudang').text(currentContext.nama_gudang);
                    $('#sdm_jenis_gudang').text((resp.gudang && resp.gudang.jenis_label) ? resp.gudang.jenis_label : '-');
                    $('#sdm_total_stock').text((resp.total_stock || 0) + ' ' + satuan);

                    var canEdit = !!resp.can_edit;
                    $('.sdm-col-aksi').toggle(canEdit);

                    cachedDetailItems = {};
                    var items = resp.items || [];
                    var html = '';

                    if (!items.length) {
                        var colSpan = canEdit ? 7 : 6;
                        html = '<tr><td colspan="' + colSpan + '" class="text-center text-muted py-4">Tidak ada batch/unit dengan stok aktif (&gt; 0) di gudang ini.</td></tr>';
                    } else {
                        for (var i = 0; i < items.length; i++) {
                            var it = items[i];
                            cachedDetailItems[it.id_detail_barang] = it;

                            var batchMeta = '<div class="font-weight-bold text-dark">' + escHtml(it.no_batch || '-') + '</div>';
                            var noTerimaHtml = escHtml(it.no_terima || '-');
                            if (canEdit && it.id_penerimaan_barang) {
                                noTerimaHtml = '<a href="penerimaan_barang/edit/' + encodeURIComponent(it.id_penerimaan_barang) + '" target="_blank" title="Buka Penerimaan Barang">' + noTerimaHtml + '</a>';
                            }
                            batchMeta += '<div class="small text-muted">No Terima: ' + noTerimaHtml + '</div>';
                            if (it.tgl_masuk_label && it.tgl_masuk_label !== '-') {
                                batchMeta += '<div class="small text-muted">Masuk: ' + escHtml(it.tgl_masuk_label) + '</div>';
                            }
                            if (it.exp_date_label && it.exp_date_label !== '-') {
                                batchMeta += '<div class="small text-muted">Exp: ' + escHtml(it.exp_date_label) + '</div>';
                            }

                            var mfgHtml;
                            if (String(it.tanpa_manufaktur) === '1') {
                                mfgHtml = '<span class="badge badge-secondary">Tidak ada</span>';
                            } else if (it.tgl_manufaktur_label && it.tgl_manufaktur_label !== '-') {
                                mfgHtml = '<span class="font-weight-semibold text-dark">' + escHtml(it.tgl_manufaktur_label) + '</span>';
                            } else {
                                mfgHtml = '<span class="badge badge-light border text-muted">Belum diisi</span>';
                            }

                            var kondisiHtml = '<div>' + renderFisikBadge(it.fisik, it.fisik_label) + '</div>';
                            if (it.kondisi_produk && it.kondisi_produk.trim() !== '') {
                                kondisiHtml += '<div class="small text-dark mt-1" style="white-space:normal; word-break:break-word;">' + formatNl2Br(it.kondisi_produk) + '</div>';
                            } else {
                                kondisiHtml += '<div class="small text-muted font-italic mt-1">Belum ada catatan kondisi</div>';
                            }

                            var fotoHtml = renderFotoItemsHtml(it.foto_produk_items || []);

                            html += '<tr>';
                            html += '<td class="text-center align-middle">' + (i + 1) + '</td>';
                            html += '<td class="align-middle">' + batchMeta + '</td>';
                            html += '<td class="text-center align-middle"><span class="badge badge-success px-2 py-1" style="font-size:12px;">' + escHtml(it.current_stock) + '</span></td>';
                            html += '<td class="align-middle">' + mfgHtml + '</td>';
                            html += '<td class="align-middle">' + kondisiHtml + '</td>';
                            html += '<td class="text-center align-middle">' + fotoHtml + '</td>';
                            if (canEdit) {
                                html += '<td class="text-center align-middle">'
                                    + '<button type="button" class="btn btn-xs btn-primary btn-open-edit-detail-stok" data-id="' + escHtml(it.id_detail_barang) + '" title="Lengkapi / Ubah Info Produk">'
                                    + '<i class="fas fa-edit mr-1"></i>Edit'
                                    + '</button></td>';
                            }
                            html += '</tr>';
                        }
                    }

                    $('#sdm_tbody').html(html);
                    $('#sdm_content').show();
                },
                error: function() {
                    $('#sdm_loading').hide();
                    $('#sdm_error').text('Gagal menghubungi server saat memuat detail stok.').show();
                }
            });
        }

        function syncEdsTanpaManufaktur() {
            var checked = $('#eds_tanpa_manufaktur').is(':checked');
            if (checked) {
                $('#eds_tgl_manufaktur').val('').prop('disabled', true);
            } else {
                $('#eds_tgl_manufaktur').prop('disabled', false);
            }
        }

        $('#eds_tanpa_manufaktur').on('change', syncEdsTanpaManufaktur);

        function openEditModal(item, namaBarang, namaGudang, reloadPageOnSave) {
            currentContext.reloadPageOnSave = !!reloadPageOnSave;
            $('#form-edit-detail-stok-gudang')[0].reset();
            $('#eds_id_detail_barang').val(item.id_detail_barang || '');
            $('#eds_label_barang').text(namaBarang || '-');
            $('#eds_label_gudang').text(namaGudang || '-');
            $('#eds_label_batch').text(item.no_batch || '-');
            $('#eds_tgl_manufaktur').val(item.tgl_manufaktur || '');
            $('#eds_tanpa_manufaktur').prop('checked', String(item.tanpa_manufaktur) === '1');
            syncEdsTanpaManufaktur();
            $('#eds_fisik').val(item.fisik || '');
            $('#eds_kondisi_produk').val(item.kondisi_produk || '');
            populateEdsFotoLinks(item.foto_produk_links || []);
            $('#modal-edit-detail-stok-gudang').modal('show');
        }

        // Klik badge jumlah stok di tabel Stock Gudang
        $(document).on('click', '.btn-detail-stok-gudang', function() {
            var $btn = $(this);
            loadStockDetailModal(
                $btn.attr('data-barang'),
                $btn.attr('data-gudang'),
                $btn.attr('data-nama-barang'),
                $btn.attr('data-nama-gudang')
            );
        });

        // Klik tombol Edit di dalam modal detail stok: tutup dulu modal detail agar tidak bertumpuk
        $(document).on('click', '.btn-open-edit-detail-stok', function() {
            var id = $(this).attr('data-id');
            var item = cachedDetailItems[id];
            if (!item) return;
            currentContext.reopenDetailOnEditClose = true;
            var $detailModal = $('#modal-detail-stok-gudang');
            if ($detailModal.hasClass('show')) {
                $detailModal.one('hidden.bs.modal', function() {
                    openEditModal(item, currentContext.nama_barang, currentContext.nama_gudang, false);
                });
                $detailModal.modal('hide');
            } else {
                openEditModal(item, currentContext.nama_barang, currentContext.nama_gudang, false);
            }
        });

        // Klik tombol Edit langsung dari halaman Stock Barang (stock/v_stock)
        $(document).on('click', '.btn-edit-detail-stok-inline', function() {
            var $btn = $(this);
            currentContext.reopenDetailOnEditClose = false;
            var links = [];
            try {
                links = JSON.parse($btn.attr('data-foto-links') || '[]');
            } catch (e) {
                links = [];
            }
            openEditModal({
                id_detail_barang: $btn.attr('data-id'),
                no_batch: $btn.attr('data-batch'),
                tgl_manufaktur: $btn.attr('data-tgl-manufaktur'),
                tanpa_manufaktur: $btn.attr('data-tanpa-manufaktur') || '0',
                fisik: $btn.attr('data-fisik'),
                kondisi_produk: $btn.attr('data-kondisi'),
                foto_produk_links: links
            }, $btn.attr('data-nama-barang'), $btn.attr('data-nama-gudang'), true);
        });

        // Simpan perubahan info detail produk stok
        $('#btn-submit-edit-detail-stok').on('click', function() {
            var $btn = $(this);
            var formEl = document.getElementById('form-edit-detail-stok-gudang');
            var fd = new FormData(formEl);
            if (typeof token !== 'undefined' && token) {
                fd.append('csrf_token', token);
            }

            $btn.prop('disabled', true);
            $.ajax({
                url: 'stock_gudang/update_detail_stock',
                type: 'POST',
                data: fd,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(resp) {
                    $btn.prop('disabled', false);
                    if (!resp || resp.status !== 'success') {
                        Swal.fire({
                            title: 'Gagal!',
                            text: (resp && resp.msg) ? resp.msg : 'Gagal menyimpan perubahan.',
                            icon: 'error',
                            confirmButtonColor: '#ef4444'
                        });
                        return;
                    }

                    currentContext.reopenDetailOnEditClose = false;
                    $('#modal-edit-detail-stok-gudang').modal('hide');
                    Swal.fire({
                        title: 'Berhasil!',
                        text: resp.msg || 'Informasi detail produk berhasil disimpan.',
                        icon: 'success',
                        timer: 1400,
                        showConfirmButton: false
                    }).then(function() {
                        if (currentContext.reloadPageOnSave) {
                            location.reload();
                        } else if (currentContext.id_barang && currentContext.id_gudang) {
                            loadStockDetailModal(
                                currentContext.id_barang,
                                currentContext.id_gudang,
                                currentContext.nama_barang,
                                currentContext.nama_gudang
                            );
                        }
                    });
                },
                error: function(xhr) {
                    $btn.prop('disabled', false);
                    var errMsg = 'Gagal menghubungi server.';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.msg) {
                        errMsg = xhr.responseJSON.msg;
                    }
                    Swal.fire({
                        title: 'Gagal!',
                        text: errMsg,
                        icon: 'error',
                        confirmButtonColor: '#ef4444'
                    });
                }
            });
        });

        // Jika modal edit ditutup lewat Batal / X, buka kembali modal detail stok
        $('#modal-edit-detail-stok-gudang').on('hidden.bs.modal', function() {
            if (currentContext.reopenDetailOnEditClose) {
                currentContext.reopenDetailOnEditClose = false;
                $('#modal-detail-stok-gudang').modal('show');
            }
        });
    });
</script>
