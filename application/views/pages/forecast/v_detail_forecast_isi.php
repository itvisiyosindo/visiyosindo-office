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

        <?php
				$ttd = "ttd_1";
					if((sessPenggunaId() == '756')){
						$ttd = 'ttd_1';
					}else if((sessPenggunaId() == '23')){
						$ttd = 'ttd_2';
					}else if((sessPenggunaId() == '54')){
						$ttd = 'ttd_3';
					}
			?>
		<input type="hidden" id="level_ttd" value="<?= $ttd ?>"> 
		<input type="hidden" name="id" id="id" value="<?= $forecast->id ?>">

        <!-- Judul dan kode di tengah -->
        <div class="text-center mb-4">
            <h3 style="color:black;"><b>PENGAJUAN FORECAST</b></h3>
            <h4 style="color:black;">Kode : <span id="kode_forecast"><?= $forecast->kode ?? '-' ?></span><h4>
        </div>

        <!-- Isi pengajuan di kiri -->
        <div class="text-left">
            <h5 style="margin:0; color:black;">Dengan ini saya mengajukan Forecast :</h5>
            <h5 style="margin:0; color:black;">&nbsp;&nbsp;&nbsp;&nbsp;Nama &nbsp;&nbsp;&nbsp;&nbsp;: <?= $forecast->nama ?></h5>
            <h5 style="margin:0; color:black;">&nbsp;&nbsp;&nbsp;&nbsp;Jabatan : <?= $forecast->jabatan ?></h5>
            <?php
                $linkLampiran = trim((string)($forecast->link_lampiran ?? ''));
                $isValidLink = $linkLampiran !== '' && preg_match('#^https?://#i', $linkLampiran);
            ?>
            <?php if ($forecast->status == 0 && sessPenggunaId() == $forecast->id_pengaju) { ?>
                <div class="mt-3" style="max-width: 650px;">
                    <label for="link_lampiran" class="font-weight-bold mb-1" style="color:black;">
                        <i class="fas fa-link"></i> Link Lampiran <small class="text-muted font-weight-normal">(opsional)</small>
                    </label>
                    <div class="input-group">
                        <input type="url" id="link_lampiran" name="link_lampiran" class="form-control"
                               placeholder="https://drive.google.com/..."
                               value="<?= htmlspecialchars($linkLampiran, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($isValidLink) { ?>
                            <div class="input-group-append">
                                <a href="<?= htmlspecialchars($linkLampiran, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-info">
                                    <i class="fas fa-external-link-alt"></i> Buka Link
                                </a>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            <?php } else { ?>
                <h5 style="margin:4px 0 0 0; color:black;">
                    &nbsp;&nbsp;&nbsp;&nbsp;Lampiran :
                    <?php if ($isValidLink) { ?>
                        <a href="<?= htmlspecialchars($linkLampiran, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-info ml-1">
                            <i class="fas fa-link"></i> Buka Lampiran
                        </a>
                    <?php } else { ?>
                        -
                    <?php } ?>
                </h5>
            <?php } ?>
        </div>


	<br>
    <?php if (!empty($linked_indents)): ?>
        <div class="alert alert-info py-2 px-3 mb-3" style="border-left:4px solid #2563eb; font-size:13px;">
            <div class="font-weight-bold mb-1">
                <i class="fas fa-layer-group mr-1"></i> Referensi PO Indent Terhubung (<?= count($linked_indents) ?> PO Indent — sudah masuk dalam rincian Forecast ini):
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered bg-white mb-0" style="font-size:12px;">
                    <thead class="thead-light">
                        <tr>
                            <th>Kode Indent</th>
                            <th>Customer &amp; PO Cust</th>
                            <th>Nama Barang</th>
                            <th class="text-center">Qty</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($linked_indents as $li): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($li->kode_indent) ?></strong></td>
                                <td>
                                    <?= htmlspecialchars($li->nama_customer) ?>
                                    <?= !empty($li->no_po_customer) ? '<small class="text-muted"> (' . htmlspecialchars($li->no_po_customer) . ')</small>' : '' ?>
                                </td>
                                <td><?= htmlspecialchars($li->nama_barang) ?></td>
                                <td class="text-center"><span class="badge badge-dark"><?= (int) $li->qty ?></span></td>
                                <td class="text-center">
                                    <?php if (!empty($li->kode_po_supplier)): ?>
                                        <span class="badge badge-primary">PO Supplier: <?= htmlspecialchars($li->kode_po_supplier) ?></span>
                                    <?php elseif (($li->forecast_status ?? '') === 'disetujui_forecast'): ?>
                                        <span class="badge badge-success">Sudah Masuk PO Forecast (Siap PO Supplier)</span>
                                    <?php else: ?>
                                        <span class="badge badge-info">Proses TTD Forecast</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
	<br>
        
       <div class="table-responsive">
             <div class="d-flex justify-content-between align-items-center mb-2">
                <h4 class="mb-0">
                    Detail Barang Forecast <strong>(Kategori <?= $nama_kategori ?>)</strong>
                </h4>
                <input type="hidden" class="id_kategori" value="<?= $id_kategori ?>">

                <!-- Input pencarian di kanan -->
                <div class="input-group" style="width: 250px;">
                <span class="input-group-text">
                        <i class="fa fa-search"></i>
                    </span>
                    <input type="text" id="searchNamaBarang" class="form-control" placeholder="Cari Nama Barang...">
                    
                </div>
            </div>

            <table class="table table-bordered table-striped text-center" id="tabel-forecast">
                <thead class="table-dark">
                    <tr>
                        <th>No</th>
                        <th hidden>ID Barang</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th>Terjual <?= $forecast->tahun_a  ?></th>
                        <th>Terjual <?= $forecast->tahun_b  ?></th>
                        <th>Total Stok</th>
                        <th>Demo</th>
                        <th>Barang Customer</th>
                        <th>Permintaan PO</th>
                        <th>Keterangan PO</th>
                        <th style="min-width:270px;">Permintaan Marketing / Stok</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    $total_permintaan_po = 0;
                    $total_permintaan_mkt = 0;
                    $total_permintaan = 0;
                    if (!empty($data_forecast)) {
                        foreach ($data_forecast as $row) {
                            $poQty  = isset($row->permintaan_po) ? (int) $row->permintaan_po : (int) $row->permintaan;
                            $mItems = !empty($row->marketing_items) && is_array($row->marketing_items) ? $row->marketing_items : [];
                            $mktQty = isset($row->permintaan_marketing) ? (int) $row->permintaan_marketing : 0;
                            $rowTot = (int) $row->permintaan;
                            $total_permintaan_po  += $poQty;
                            $total_permintaan_mkt += $mktQty;
                            $total_permintaan     += $rowTot;
                            ?>
                            <tr data-detail-id="<?= (int) ($row->id ?? 0) ?>">
                                <td class="align-middle"><?= $no++ ?></td>
                                <td hidden>
                                    <input type="hidden" class="id_barang" value="<?= (int) $row->id_barang ?>">
                                </td>
                                <td class="nama_barang align-middle text-left" data-raw-name="<?= htmlspecialchars((string) $row->nama_barang, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $row->nama_barang) ?></td>
                                <td class="satuan align-middle"><?= htmlspecialchars((string) $row->nama_satuan) ?></td>
                                <td class="terjual_lalu align-middle"><?= $row->terjual_tahun_lalu ?></td>
                                <td class="terjual_ini align-middle"><?= $row->terjual_tahun_ini ?></td>
                                <td class="stok align-middle"><?= $row->total_stok ?></td>
                                <td class="demo align-middle"><?= $row->demo_stok ?></td>
                                <td class="customer align-middle"><?= $row->barang_customer_stok ?></td>
                                <?php if($forecast->status == 0){ ?>   
                                <td class="align-middle">
                                    <input type="number" min="0" class="form-control form-control-sm permintaan-po text-center" style="min-width:75px;" placeholder="0" value="<?= $poQty ?>">
                                </td>
                                <td class="align-middle">
                                    <input type="text" class="form-control form-control-sm keterangan" style="min-width:150px;" placeholder="Keterangan PO" value="<?= htmlspecialchars((string) $row->keterangan, ENT_QUOTES, 'UTF-8') ?>">
                                </td>
                                <td class="align-middle text-left">
                                    <div class="marketing-list">
                                        <?php foreach ($mItems as $mi): ?>
                                            <div class="d-flex align-items-center mb-1 mkt-item-row" style="gap:4px;">
                                                <input type="number" min="1" class="form-control form-control-sm mkt-qty text-center" style="width:68px; flex-shrink:0;" placeholder="Qty" value="<?= (int) $mi['qty'] ?>">
                                                <input type="text" class="form-control form-control-sm mkt-ket" placeholder="Ket. stok / marketing..." value="<?= htmlspecialchars((string) ($mi['keterangan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="button" class="btn btn-xs btn-outline-danger btn-del-mkt" title="Hapus baris"><i class="fas fa-times"></i></button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-add-mkt mt-1" title="Tambah baris permintaan marketing / stok untuk barang ini">
                                        <i class="fas fa-plus mr-1"></i> Tambah
                                    </button>
                                </td>
                                <td class="align-middle">
                                    <span class="badge badge-dark row-total-qty" style="font-size:12.5px;"><?= $rowTot ?></span>
                                </td>
                                <td class="text-center align-middle">
                                    <button type="button" class="btn btn-sm btn-danger btn-hapus">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                                <?php }else{ ?>
                                <td class="align-middle"><?= $poQty ?></td>
                                <td class="text-left align-middle"><?= htmlspecialchars((string) $row->keterangan) ?></td>
                                <td class="text-left align-middle">
                                    <?php if (!empty($mItems)): ?>
                                        <ul class="mb-0 pl-3" style="font-size:12.5px;">
                                            <?php foreach ($mItems as $mi): ?>
                                                <li>
                                                    <strong>+<?= (int) $mi['qty'] ?></strong>
                                                    <?= !empty($mi['keterangan']) ? ' — ' . htmlspecialchars((string) $mi['keterangan']) : '' ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle"><strong><?= $rowTot ?></strong></td>
                                <td class="align-middle">-</td>
                                <?php } ?>
                            </tr>
                    <?php }
                    } else { ?>
                        <tr>
                            <td colspan="14" class="text-center">Tidak ada data ditemukan</td>
                        </tr>
                    <?php } ?>
                </tbody>
                <?php if (!empty($data_forecast)): ?>
                <tfoot>
                    <tr class="table-secondary fw-bold">
                        <td colspan="8" class="text-right"><strong>Total :</strong></td>
                        <td><strong id="grand-total-po"><?= $total_permintaan_po ?></strong></td>
                        <td></td>
                        <td class="text-left small">Total Marketing: <strong id="grand-total-mkt"><?= $total_permintaan_mkt ?></strong></td>
                        <td><strong id="grand-total-all"><?= $total_permintaan ?></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
            <br><br><br>

        <?php if($forecast->status != 0){ ?>  
            <table border="0" style="width:100%; font-family:'Times New Roman', serif; color:black; font-size:15px;">
				<tbody>
					<tr style="height: 35px;">
						<td style="width:100%; height:35px; text-align:right; vertical-align:top;" colspan="7">
							Pekanbaru, <?= $forecast->created_at ?>
						</td>
					</tr>
					<tr style="height: 18px;">
						<td style="text-align:center; width:25.5%;" colspan="2">Diajukan Oleh,</td>
						<td style="text-align:center; width:49%;" colspan="3">Diverifikasi Oleh,</td>
						<td style="text-align:center; width:25.5%;" colspan="2">Disetujui Oleh,</td>
					</tr>
					<tr style="height:60px;">
						<?php
							$img_path 	= "uploads/file_karyawan/ttd/";
							$ttdaju		= $img_path."ttd_".$forecast->id_pengaju.".png";
							$ttd1 		= $img_path."ttd_notyet2.png";
							$ttd2 		= $img_path."ttd_notyet2.png";
							$ttd3 		= $img_path."ttd_notyet2.png";
							
							if($forecast->ttd_1 == '1'){
								$ttd1 = $img_path."ttd_766.png";
							}else if($forecast->ttd_1 == '2'){
								$ttd1 = $img_path."ttd_not.png";
							}
							if($forecast->ttd_2 == '1'){
								$ttd2 = $img_path."ttd_23.png";
							}else if($forecast->ttd_2 == '2'){
								$ttd2 = $img_path."ttd_not.png";
							}
							if($forecast->ttd_3 == '1'){
								$ttd3 = $img_path."ttd_54.png";
							}else if($forecast->ttd_3 == '2'){
								$ttd3 = $img_path."ttd_not.png";
							}
						?>
						<td style="text-align:center; width:23%;"> <?php echo'<img src="'.$ttdaju.'" height="70">';?> </td>
						<td style="text-align:center; width:2.5%;"></td>
						<td style="text-align:center; width:23%;"><?php echo'<img src="'.$ttd1.'" height="70">';?></td>
						<td style="text-align:center; width:2%;"></td>
						<td style="text-align:center; width:24%;"><?php echo'<img src="'.$ttd2.'" height="70">';?></td>
						<td style="text-align:center; width:2.5%;"></td>
						<td style="text-align:center; width:23%;"><?php echo'<img src="'.$ttd3.'" height="70">';?></td>
					</tr>
                    <tr>
                        <td style="text-align:center; padding:0;">
                            <?= $forecast->nama ?>
                            <hr style="margin:1px 0; border:1px solid black;">
                        </td>
                        <td></td>
                        <td style="text-align:center; padding:0;">
                            Afylmardopila
                            <hr style="margin:1px 0; border:1px solid black;">
                        </td>
                        <td></td>
                        <td style="text-align:center; padding:0;">
                            Meilina Safitri
                            <hr style="margin:1px 0; border:1px solid black;">
                        </td>
                        <td></td>
                        <td style="text-align:center; padding:0;">
                            Bob Ariyos
                            <hr style="margin:1px 0; border:1px solid black;">
                        </td>
                    </tr>
                    <tr>
                        <td style="text-align:center; vertical-align:top; padding-top:2px;">
                            <i><?= $forecast->jabatan ?></i>
                        </td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top; padding-top:2px;">
                            <i>Regulatory</i>
                        </td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top; padding-top:2px;">
                            <i>Director of Corporate Planning & Business Management</i>
                        </td>
                        <td></td>
                        <td style="text-align:center; vertical-align:top; padding-top:2px;">
                            <i>Director</i>
                        </td>
                    </tr>

					<!--<tr>
						<td style="text-align:center; "><?= $forecast->nama ?><hr></hr></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; ">Siti Safrida<hr></hr></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; ">Meilina Safitri<hr></hr></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; ">Bob Ariyos<hr></hr></td>
					</tr>
					<tr>
						<td style="text-align:center; vertical-align:top;"><i><?= $forecast->jabatan ?></i></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><i>Regulatory</i></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><i>Director of Corporate Planning & Business Management</i></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><i>Director</i></td>
					</tr>-->
				</tbody>
			</table>
			<br><br>
        <?php } ?>


        </div>

        <div class="mt-3 d-flex justify-content-between align-items-center">
    <!-- Tombol kembali di kiri -->
    <button type="button" onclick="goBack()" class="btn btn-secondary btn-clear-form">
        <i class="fa fa-arrow-left"></i> Kembali
    </button>

    <!-- Tombol di kanan -->
    <div class="d-flex gap-2">
        <?php if ($forecast->status == 4): ?>
            <?php if (!empty($forecast->id_po_supplier) && !empty($forecast->kode_po_supplier)): ?>
                <a href="<?= base_url('purchase_order/show/detail/purchase_order/' . (int) $forecast->id_po_supplier) ?>" class="btn btn-primary">
                    <i class="fas fa-external-link-alt"></i> Lihat PO Supplier (<?= htmlspecialchars($forecast->kode_po_supplier) ?>)
                </a>
                &nbsp;&nbsp;
            <?php else: ?>
                <a href="<?= base_url('purchase_order/show/pengajuan/purchase_order?from_forecast=' . (int) $forecast->id) ?>" class="btn btn-success font-weight-bold">
                    <i class="fas fa-shopping-cart"></i> Ajukan PO Supplier
                </a>
                &nbsp;&nbsp;
            <?php endif; ?>
        <?php endif; ?>
        <a href="<?= base_url('forecast/print_page/'.$forecast->id) ?>" target="_blank" 
            class="btn btn-warning">
            <i class="fa fa-print"></i> Cetak
        </a>

        &nbsp;&nbsp;
        <?php if($forecast->status == 0){ 
            if(sessPenggunaId() == $forecast->id_pengaju){ ?>                    
            <button type="button" id="btn-update" class="btn btn-warning">
                <i class="fa fa-sync"></i> Update Draft
            </button>
            &nbsp;&nbsp;
            <button type="button" class="btn btn-success btn-ajukan" id-po="<?=encrypt($forecast->id)?>"> 
                <i class="fas fa-paper-plane"></i> Ajukan
            </button> 
            &nbsp;&nbsp;
        <?php 
            }
        }else{ ?>
            <?php if (sessPenggunaId() == '766' || sessPenggunaId() == '23' || sessPenggunaId() == '54') { ?>
                <button type="button" class="btn btn-secondary btn-denial" id-po="<?=encrypt($forecast->id)?>"> 
                    <i class="fas fa-times"></i> Tolak
                </button>  
                &nbsp;&nbsp;    
                <button type="button" class="btn btn-success btn-approval" id-po="<?=encrypt($forecast->id)?>"> 
                    <i class="fas fa-check"></i> Setujui
                </button>          
            <?php } ?>
        <?php } ?>
    </div>
</div>




    </div>

	<br>





            </div>
        </div>

    </div>
</div>



<script>
 
document.addEventListener('DOMContentLoaded', function() {

		// Hapus baris
        //$(document).on('click', '.btn-hapus', function() {
        //    $(this).closest('tr').remove();
        //});

        function buildMarketingRowHtml() {
            return '<div class="d-flex align-items-center mb-1 mkt-item-row" style="gap:4px;">' +
                '<input type="number" min="1" class="form-control form-control-sm mkt-qty text-center" style="width:68px; flex-shrink:0;" placeholder="Qty">' +
                '<input type="text" class="form-control form-control-sm mkt-ket" placeholder="Ket. stok / marketing...">' +
                '<button type="button" class="btn btn-xs btn-outline-danger btn-del-mkt" title="Hapus baris"><i class="fas fa-times"></i></button>' +
                '</div>';
        }

        function recalcForecastTotals() {
            if ($('#tabel-forecast tbody tr .permintaan-po').length === 0) return;
            var grandPo = 0, grandMkt = 0;
            $('#tabel-forecast tbody tr').each(function () {
                var row = $(this);
                if (row.find('.id_barang').length === 0) return;
                var poQty = Math.max(0, parseInt(row.find('.permintaan-po').val(), 10) || 0);
                var mktQty = 0;
                row.find('.mkt-qty').each(function () {
                    mktQty += Math.max(0, parseInt($(this).val(), 10) || 0);
                });
                row.find('.row-total-qty').text(poQty + mktQty);
                grandPo += poQty;
                grandMkt += mktQty;
            });
            $('#grand-total-po').text(grandPo);
            $('#grand-total-mkt').text(grandMkt);
            $('#grand-total-all').text(grandPo + grandMkt);
        }

        $(document).on('click', '.btn-add-mkt', function() {
            var list = $(this).closest('td').find('.marketing-list');
            var $added = $(buildMarketingRowHtml());
            list.append($added);
            $added.find('.mkt-qty').focus();
        });

        $(document).on('click', '.btn-del-mkt', function() {
            $(this).closest('.mkt-item-row').remove();
            recalcForecastTotals();
        });

        $(document).on('input', '.permintaan-po, .mkt-qty', recalcForecastTotals);

        // Hapus baris + update ke server
        $(document).on('click', '.btn-hapus', function() {
            var row = $(this).closest('tr');
            var id_forecast = $('#id').val();
            var id_detail = row.attr('data-detail-id') || 0;
            var id_barang = row.find('.id_barang').val();
            var nama_barang = row.find('.nama_barang').attr('data-raw-name') || row.find('.nama_barang').text().trim();

            Swal.fire({
                title: 'Yakin hapus item ini?',
                text: "Data akan ditandai status=0",
                type: 'warning',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed || result.value) {
                    // Hapus di tampilan
                    row.remove();
                    recalcForecastTotals();

                    // AJAX update status ke 0
                    $.ajax({
                        method: 'POST',
                        url: "<?= base_url('forecast/hapus_detail') ?>",
                        dataType: 'JSON',
                        data: {id_forecast: id_forecast, id_detail: id_detail, id_barang: id_barang, nama_barang: nama_barang, csrf_token: token},
                        success: function(res) {
                            if(res.status === 'success'){
                                Swal.fire('Berhasil', res.message, 'success');
                            } else {
                                Swal.fire('Gagal', res.message || 'Terjadi kesalahan.', 'error');
                            }
                        },
                        error: function() {
                            Swal.fire('Error', 'Tidak dapat menghubungi server.', 'error');
                        }
                    });
                }
            });
        });


        // Filter pencarian berdasarkan nama barang
        $('#searchNamaBarang').on('keyup', function() {
            var value = $(this).val().toLowerCase();
            $('#tabel-forecast tbody tr').filter(function() {
                $(this).toggle($(this).find('.nama_barang').text().toLowerCase().indexOf(value) > -1)
            });
        });

        // UPDATE DRAFT
        $('#btn-update').click(function () {
            var id_forecast = $('#id').val();
            var details = [];
            var invalidMktMsg = '';

            $('#tabel-forecast tbody tr').each(function () {
                var row = $(this);
                if (row.find('.id_barang').length > 0) {
                    var namaRaw = row.find('.nama_barang').attr('data-raw-name') || row.find('.nama_barang').text().trim();
                    var poQty = Math.max(0, parseInt(row.find('.permintaan-po').val(), 10) || 0);
                    var mktItems = [];
                    row.find('.mkt-item-row').each(function () {
                        var q = Math.max(0, parseInt($(this).find('.mkt-qty').val(), 10) || 0);
                        var k = ($(this).find('.mkt-ket').val() || '').trim();
                        if (k !== '' && q <= 0 && !invalidMktMsg) {
                            invalidMktMsg = 'Qty tambahan marketing pada "' + namaRaw + '" harus diisi (> 0) atau hapus baris tersebut.';
                        }
                        if (q > 0) {
                            mktItems.push({ qty: q, keterangan: k });
                        }
                    });
                    details.push({
                        id_detail: parseInt(row.attr('data-detail-id'), 10) || 0,
                        id_barang: row.find('.id_barang').val(),
                        nama_barang: namaRaw,
                        permintaan_po: poQty,
                        keterangan: row.find('.keterangan').val(),
                        marketing_items: mktItems
                    });
                }
            });

            if (invalidMktMsg) {
                Swal.fire('Perhatian', invalidMktMsg, 'warning');
                return;
            }

            if (details.length === 0) {
                Swal.fire('Oops', 'Tidak ada data untuk diperbarui!', 'warning');
                return;
            }

            Swal.fire({
                title: 'Update Draft Pengajuan Forecast?',
                text: "Data forecast akan diperbarui",
                type: 'question',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Update',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed || result.value) {
                    $.ajax({
                        method: 'POST',
                        url: "<?= base_url('forecast/update_detail') ?>",
                        dataType: 'JSON',
                        data: {
                            id_forecast: id_forecast,
                            link_lampiran: $('#link_lampiran').length ? $('#link_lampiran').val().trim() : '',
                            csrf_token: token,
                            details_json: JSON.stringify(details)
                        },
                        success: function (res) {
                            if(res.status === 'success'){
                                Swal.fire('Berhasil', res.message, 'success').then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire('Gagal', res.message || 'Terjadi kesalahan saat update.', 'error');
                            }
                        },
                        error: function () {
                            Swal.fire('Error', 'Tidak dapat menghubungi server.', 'error');
                        }
                    });
                }
            });
        });


        //Approval
        var level_ttd = $('#level_ttd').val();	

        $(document).on('click', '.btn-ajukan', function() {
        	var id = $('#id').val();
			
            Swal.fire({
                //title: approval + ' absensi?',
				title: 'Ajukan Permintaan Forecast?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        method: 'POST',
                        url: 'forecast/ajukan',
                        dataType: 'JSON',
                        data: {
                            id : id,
                            link_lampiran: $('#link_lampiran').length ? $('#link_lampiran').val().trim() : '',
							csrf_token: token
                        },
                        success: function(resp) {
                            handleResponse(resp)
                        }
                    })
					
                }
				
            })
        })
        
		$(document).on('click', '.btn-approval', function() {
        	var id = $('#id').val();
			
            Swal.fire({
                //title: approval + ' absensi?',
				title: 'Setujui permintaan Forecast?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        method: 'POST',
                        url: 'forecast/ttd_setujui/'+level_ttd,
                        dataType: 'JSON',
                        data: {
                            id : id,
							csrf_token: token
                        },
                        success: function(resp) {
                            handleResponse(resp)
                        }
                    })
					
                }
				
            })
        })


        $(document).on('click', '.btn-denial', function() {
			var id = $('#id').val();
			
            Swal.fire({
                //title: approval + ' absensi?',
				title: 'Tolak permintaan Forecast?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        method: 'POST',
                        url: 'forecast/ttd_tolak/'+level_ttd,
                        dataType: 'JSON',
                        data: {
                            id : id,
							csrf_token: token
                        },
                        success: function(resp) {
                            handleResponse(resp)
                        }
                    })
					
                }
				
            })
        })


	

		
})


    var BASE_URL = '<?= base_url(); ?>';

    function goBack() {
        window.location.href = BASE_URL + 'forecast/show/list';
    }

	
</script>