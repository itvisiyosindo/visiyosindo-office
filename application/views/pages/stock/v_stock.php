<header class="page-header">
	<h2><i class="icons icon-layers"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>
</header>

<div class="row">
	<div class="col">
		<div class="card-body">
            <a href="javascript:;" id="btn-cetaklaporan-form" class="btn btn-sm btn-success"><i class="fas fa-box"></i>&nbsp;&nbsp;&nbsp; Cek Stock Barang</a>
            <?php if (!empty($data_barang)) { ?>
                <a href="<?= base_url('stock') ?>" class="btn btn-sm btn-outline-secondary ml-2"><i class="fas fa-list mr-1"></i> Tampilkan Semua Barang</a>
            <?php } ?>
		</div>
		<br>
		<?php if(!empty($data_barang)) { ?>
		<div class="card-body">
            <table style="border-collapse: collapse;">
                <tr>
                    <td><b>Nama Barang</b></td>
                    <td><b>&nbsp;:&nbsp;&nbsp;</b></td>
                    <td><b><?= $data_barang[0]->nama_barang ?></b></td>
                </tr>
                <tr>
                    <td><b>Stock yang bisa Dijual</b></td>
                    <td><b>&nbsp;:&nbsp;&nbsp;</b></td>
                    <td><b><?= $totalSTOCKjual ?></b> &nbsp;&nbsp;(Berdasarkan data dari <b>Gudang Stock Jual</b>)</td>
                </tr>
                <tr>
                    <td><b>Total Stock Barang</b></td>
                    <td><b>&nbsp;:&nbsp;&nbsp;</b></td>
                    <td><b><?= $totalSTOCK ?></b></td>
                </tr>
            </table>

            
    <?php if(!empty($list_data)) { ?>




        <?php $canEditInfo = canEditStockDetailInfo(); ?>
        <div class="table-responsive">
            <table id="stokTable" class="table table-striped table-sm table-bordered table-hover">
                <thead>
                    <tr>
                        <th style="text-align:center;">No</th>
                        <th style="text-align:center;">Serial Number</th>
                        <th style="text-align:center;">Gudang</th>
                        <th style="text-align:center;">No Penerimaan Barang</th>
                        <th style="text-align:center;">Tgl Manufaktur</th>
                        <th style="text-align:center;">Kondisi Produk</th>
                        <th style="text-align:center;">Foto Produk</th>
                        <th style="text-align:center;">Stock</th>
                        <?php if ($canEditInfo) { ?>
                            <th style="text-align:center;">Aksi</th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($list_data)) { ?>
                        <?php $no = 1; foreach ($list_data as $row) {
                            $tglMfgDb = Md_detail_barang::parseDateInput($row->tgl_manufaktur ?? '');
                            $tanpaMfg = !empty($row->tanpa_manufaktur) && empty($tglMfgDb);
                            $tglMfgLbl = Md_detail_barang::formatDateDisplay($tglMfgDb);
                            $ownFotoItems = Md_detail_barang::extractFotoItems($row->foto_produk ?? '');
                            $fotoLinks = array_map(function ($it) { return $it['raw']; }, $ownFotoItems);
                            $auditFotoRaw = isset($audit_foto_map[(int)($row->id_gudang ?? 0)]) ? $audit_foto_map[(int)$row->id_gudang] : '';
                            $fotoItems = Md_detail_barang::mergeFotoItems($row->foto_produk ?? '', $auditFotoRaw);
                            $fisikVal = isset($row->fisik) && in_array((string)$row->fisik, ['1', '2'], true) ? (string)$row->fisik : '';
                            $kondisiText = (string)($row->kondisi_produk ?? '');
                        ?>
                            <tr>
                                <td style="text-align:center; vertical-align:middle;"><?= $no++; ?></td>
                                <td style="text-align:center; vertical-align:middle;"><?= htmlspecialchars((string)$row->no_batch, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td style="text-align:center; vertical-align:middle;"><?= htmlspecialchars((string)$row->nama_gudang, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td style="text-align:center; vertical-align:middle;">
                                    <a href="<?= site_url('penerimaan_barang/edit/' . encrypt($row->id_penerimaan_barang)); ?>">
                                        <?= htmlspecialchars((string)$row->no_terima, ENT_QUOTES, 'UTF-8'); ?>
                                    </a>
                                </td>
                                <td style="text-align:center; vertical-align:middle;">
                                    <?php if ($tanpaMfg) { ?>
                                        <span class="badge badge-secondary">Tidak ada</span>
                                    <?php } elseif ($tglMfgLbl !== '-') { ?>
                                        <?= htmlspecialchars($tglMfgLbl, ENT_QUOTES, 'UTF-8'); ?>
                                    <?php } else { ?>
                                        <span class="badge badge-light border text-muted">Belum diisi</span>
                                    <?php } ?>
                                </td>
                                <td style="vertical-align:middle;">
                                    <?php if ($fisikVal === '1') { ?>
                                        <span class="badge badge-success">Baik</span>
                                    <?php } elseif ($fisikVal === '2') { ?>
                                        <span class="badge badge-danger">Tidak Baik / Rusak</span>
                                    <?php } else { ?>
                                        <span class="badge badge-secondary">Belum diisi</span>
                                    <?php } ?>
                                    <?php if (trim($kondisiText) !== '') { ?>
                                        <div class="small mt-1"><?= nl2br(htmlspecialchars($kondisiText, ENT_QUOTES, 'UTF-8')); ?></div>
                                    <?php } ?>
                                </td>
                                <td style="text-align:center; vertical-align:middle;">
                                    <?php if (!empty($fotoItems)) { ?>
                                        <div class="stock-drive-list">
                                            <?php foreach ($fotoItems as $fi) { ?>
                                                <a href="<?= htmlspecialchars($fi['url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="stock-drive-card" title="Buka di tab baru">
                                                    <?php if (!empty($fi['preview_url'])) { ?>
                                                        <img src="<?= htmlspecialchars($fi['preview_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($fi['label'], ENT_QUOTES, 'UTF-8'); ?>" class="stock-drive-thumb" loading="lazy" onerror="this.style.display='none'">
                                                    <?php } ?>
                                                    <span class="stock-drive-label">
                                                        <i class="<?= !empty($fi['is_folder']) ? 'fas fa-folder-open text-warning' : (!empty($fi['is_drive']) ? 'fab fa-google-drive text-primary' : 'fas fa-external-link-alt text-primary'); ?>"></i>
                                                        <span><?= htmlspecialchars($fi['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                    </span>
                                                </a>
                                            <?php } ?>
                                        </div>
                                    <?php } else { ?>
                                        <span class="text-muted small">-</span>
                                    <?php } ?>
                                </td>
                                <td style="text-align:center; vertical-align:middle;"><?= htmlspecialchars((string)$row->current_stock, ENT_QUOTES, 'UTF-8'); ?></td>
                                <?php if ($canEditInfo) { ?>
                                    <td style="text-align:center; vertical-align:middle;">
                                        <button type="button"
                                                class="btn btn-xs btn-primary btn-edit-detail-stok-inline"
                                                data-id="<?= htmlspecialchars(encrypt($row->id_detail_barang), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-batch="<?= htmlspecialchars((string)$row->no_batch, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-nama-barang="<?= htmlspecialchars((string)($row->nama_barang ?? '-'), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-nama-gudang="<?= htmlspecialchars((string)($row->nama_gudang ?? '-'), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-tgl-manufaktur="<?= htmlspecialchars((string)($tglMfgDb ?: ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                data-tanpa-manufaktur="<?= $tanpaMfg ? '1' : '0'; ?>"
                                                data-fisik="<?= htmlspecialchars($fisikVal, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-kondisi="<?= htmlspecialchars($kondisiText, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-foto-links="<?= htmlspecialchars(json_encode($fotoLinks), ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </button>
                                    </td>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="<?= $canEditInfo ? 9 : 8; ?>" style="text-align:center;">Tidak ada data stok tersedia</td>
                        </tr>
                    <?php } ?>
                </tbody>
                <?php if (!empty($list_data)) { ?>
                <tfoot>
                    <tr>
                        <td colspan="7" style="text-align:right;"><b>Total:</b></td>
                        <td style="text-align:center;"><b><?= $totalSTOCK ?></b></td>
                        <?php if ($canEditInfo) { ?><td></td><?php } ?>
                    </tr>
                </tfoot>
                <?php } ?>
            </table>
        </div>
            <?php } else { ?>
                <br> <br> <p>Belum ada data untuk ditampilkan.</p>
            <?php } ?>
        </div>
            <?php } else { ?>
                <?php $canEditInfo = canEditStockDetailInfo(); ?>
                <div class="card-body">
                    <?php if (!empty($stock_summary)) { ?>
                    <div class="row mb-3">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <div class="p-3 bg-light border rounded d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small font-weight-semibold">Total SKU Ready</div>
                                    <div class="h4 mb-0 font-weight-bold text-primary"><?= number_format($stock_summary['total_sku']) ?> SKU</div>
                                </div>
                                <i class="fas fa-cubes fa-lg text-primary"></i>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2 mb-md-0">
                            <div class="p-3 bg-light border rounded d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small font-weight-semibold">Total Stock Semua Gudang</div>
                                    <div class="h4 mb-0 font-weight-bold text-success"><?= number_format($stock_summary['total_stok']) ?> Unit</div>
                                </div>
                                <i class="fas fa-boxes fa-lg text-success"></i>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light border rounded d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small font-weight-semibold">Stock Siap Jual (Gudang Jual)</div>
                                    <div class="h4 mb-0 font-weight-bold text-info"><?= number_format($stock_summary['total_stok_jual']) ?> Unit</div>
                                </div>
                                <i class="fas fa-shopping-cart fa-lg text-info"></i>
                            </div>
                        </div>
                    </div>
                    <?php } ?>

                    <div class="row mb-3">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <small>Filter Gudang:</small>
                            <select class="form-control" id="filter_stock_gudang">
                                <option value="">Semua Gudang</option>
                                <?php if (!empty($gudang_list)) { foreach ($gudang_list as $gRow) { ?>
                                    <option value="<?= encrypt($gRow->id_gudang) ?>"><?= htmlspecialchars((string)$gRow->nama_gudang, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php } } ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <small>Filter Kategori:</small>
                            <select class="form-control" id="filter_stock_kategori">
                                <option value="">Semua Kategori</option>
                                <?php if (!empty($kategori_list)) { foreach ($kategori_list as $kRow) { ?>
                                    <option value="<?= encrypt($kRow->id_kategori) ?>"><?= htmlspecialchars((string)$kRow->nama_kategori, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php } } ?>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="allStockTable" class="table table-striped table-sm table-bordered table-hover" style="width:100%;">
                            <thead>
                                <tr>
                                    <th style="text-align:center; width:40px;">No</th>
                                    <th>Nama Barang</th>
                                    <th style="text-align:center;">Serial Number</th>
                                    <th style="text-align:center;">Gudang</th>
                                    <th style="text-align:center;">No Penerimaan Barang</th>
                                    <th style="text-align:center;">Tgl Manufaktur</th>
                                    <th style="text-align:center;">Kondisi Produk</th>
                                    <th style="text-align:center;">Foto Produk</th>
                                    <th style="text-align:center;">Stock</th>
                                    <?php if ($canEditInfo) { ?>
                                        <th style="text-align:center;">Aksi</th>
                                    <?php } ?>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            <?php } ?>

	</div>
</div>



<div id="main-modal-marketing" class="modal fade" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" style="display: none;" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content ">
			<div class="modal-header bg-dark text-light">
				<h5 id="modal-label"><i class="flaticon2-avatar icon-2x text-grey-light"></i> Cek Stock Barang</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close"></button>
			</div>
			<?= form_open('#', array('id' => 'modal-form-marketing', 'autocomplete' => 'off')); ?> 
			<div class="modal-body">
				<div class="dt-marketing-form">
						
					<div class="form-group mb-2 pt-1">
            <div class="col-form-label">
            <label>Pilih Barang</label>
                <select data-plugin-selectTwo="search_barang" class="form-control search_barang_diform filter-grup" name="id_barang[]" id="id_barang"></select>
            </div>
          </div>	
					<label>Harap isi dengan Huruf Kecil</label>
				</div>
			</div>
			<div class="modal-footer">
				<!-- <div class="is_aktif"></div>
				<input type="hidden" id="ID" name="ID"> -->
				<button type="button" class="btn btn-secondary btn-clear-form" data-dismiss="modal">Tutup</button>
				<button type="button" id="btn-tampilkan" class="btn btn-success btn-clear-form" >Tampilkan</button>
			</div>
			<?= form_close(); ?>
		</div>
	</div>
</div>
<script>
 

	document.addEventListener('DOMContentLoaded', function() {
		$(".search_barang_diform").themePluginSelect2({
            placeholder: "--- Ketik Nama Barang ---",
            allowClear: true,
            minimumInputLength: 1,
            width: '100%',
            ajax: {
                method: 'POST',
                url: "barang/get/by_search",
                dataType: 'json',
                delay: 250,
                data:

                    function(params) {
                        return {
                            q: params.term, // search term
                            csrf_token: token
                        };
                    },
                processResults: function(data, params) {
                    return {

                        results: $.map(data.items, function(obj) {
                            return {
                                id: obj.id_barang,
                                text: `${obj.nama_barang}`
                            };
                        })
                    }
                },
                cache: true
            },
        });


        $(document).ready(function() {
            if ($('#stokTable').length) {
                $('#stokTable').DataTable({
                    paging: false,        // semua data ditampilkan
                    info: false,          // hilangkan teks info
                    lengthChange: false,  // hilangkan dropdown "Tampilkan per halaman"
                    ordering: false,      // nonaktifkan sorting
                    language: {
                        search: "Cari Serial Number :",
                        zeroRecords: "Tidak ditemukan data"
                    }
                });
            }

            if ($('#allStockTable').length) {
                var allStockTable = $('#allStockTable').DataTable({
                    responsive: false,
                    processing: true,
                    serverSide: true,
                    pageLength: 25,
                    order: [[1, 'asc']],
                    ajax: {
                        url: 'stock/pagination',
                        type: 'POST',
                        data: function(d) {
                            d.filter_gudang = $('#filter_stock_gudang').val();
                            d.filter_kategori = $('#filter_stock_kategori').val();
                            d.csrf_token = token;
                        }
                    },
                    columnDefs: [
                        { targets: [0, 6, 7<?= canEditStockDetailInfo() ? ', 9' : '' ?>], orderable: false },
                        { targets: [1, 6], className: 'text-left align-middle' },
                        { targets: '_all', className: 'text-center align-middle' }
                    ],
                    language: {
                        search: "Cari Barang / SN / Gudang :",
                        zeroRecords: "Tidak ditemukan data stok"
                    }
                });

                $('#filter_stock_gudang, #filter_stock_kategori').on('change', function() {
                    allStockTable.ajax.reload();
                });
            }
        });


/** 

		table = $('#kt_table_1').DataTable({
			responsive: false,
			processing: true,
			serverSide: true,
			
			// order: [
			// 	[0, 'ASC']
			// ],
			ajax: {
				url: 'history_barang/pagination',
				type: 'POST',
				data: function(e) {
					e.tahun = $('#tahun').val()
					e.csrf_token = token
				}
			},
			columnDefs: [{
				// targets: [0, 1, 2],
				// className: 'text-center'
			}]
		})
		function updateDatatable() {
		table.ajax.reload(null, false)
	}
		
		*/


		$('#btn-cetaklaporan-form').click(function() {
		     $('#main-modal-marketing').modal()	
		     
    			
		})



		$("#btn-tampilkan").click(function(){
				id_barang = $("#id_barang").val();
				
				// Ganti window.open dengan window.location.href untuk reload halaman yang sama
				window.location.href = "<?php echo base_url(); ?>stock/index/search?id_barang=" + encodeURIComponent(id_barang);
				
				// Menyembunyikan modal setelah klik
				$('#main-modal-marketing').modal('hide');
		});


	

		
	})

	
</script>