<header class="page-header">
    <h2><i class="icons fas fa-user"></i>&nbsp;<?= $page_title ?></h2>
    <div class="right-wrapper text-left">
        <ol class="breadcrumbs">
            <li><span><?= $page_desc ?></span></li>
        </ol>
    </div>
	
	<style>
		hr{
		   display: block;
		   margin-top: 0em;
		   margin-bottom: 0em;
		   margin-left: auto;
		   margin-right: auto;
		   border-top: 1px solid black;
		}
		
		input{
			width:97%;
			height:auto;
			border:0px dotted #f30; 
			border-radius:4px; 
			-moz-border-radius:8px;			
			margin-right:0px;
		}
		
		.myinput{
			width:97%;
			height:auto;
			border:0px solid #000;
			border-radius:0px; 
			-moz-border-radius:8px;
			margin-left:0px;
			background:#b7d5ac;
		}
		
		.myselect{
			width:97%;
			height:auto;
			border:0px solid #000; 
			border-radius:4px; 
			-moz-border-radius:8px;
			margin:0px;
		}
		
		.mydiv br {
			display: none;
		}
		
		.mydiv p {
			padding: 0;
			margin: 0;
		}
	</style>
</header>
<div class="col-xl-12 mb-8 mb-xl-0;" style=" margin: auto;">
	<?php if (!empty($data_po[0])):
		$icwPo = $data_po[0];
		$icwPoCode = !empty($icwPo->no_po) ? $icwPo->no_po : (!empty($icwPo->kode_po) ? $icwPo->kode_po : ('PO #' . $icwPo->id_po));
		$icwPoRef = json_encode([
			'ref_type'          => 'purchase_order',
			'ref_id'            => (string) $icwPo->id_po,
			'title'             => 'PO ' . $icwPoCode,
			'ref_label'         => $icwPoCode . (!empty($icwPo->jenis_po) ? (' [' . $icwPo->jenis_po . ']') : ''),
			'ref_url'           => 'purchase_order/show/detail/purchase_order/' . $icwPo->id_po,
			'suggested_members' => array_values(array_filter([(int) ($icwPo->idPengaju ?? 0)])),
		], JSON_UNESCAPED_UNICODE);
	?>
	<div class="d-flex justify-content-end mb-2">
		<button type="button" class="btn btn-primary btn-sm font-weight-bold" onclick="window.openInternalChatForRef && window.openInternalChatForRef(<?= htmlspecialchars($icwPoRef, ENT_QUOTES, 'UTF-8') ?>)">
			<i class="fas fa-comments mr-1"></i> Diskusikan PO ini di Chat
		</button>
	</div>
	<?php endif; ?>
	<?php
	if (function_exists('renderApprovalTimelineBar') && !empty($data_po[0])) {
		$poRow = $data_po[0];
		$baseStart = (!empty($poRow->created_at) && strpos((string)$poRow->created_at, '0000-00-00') === false)
			? $poRow->created_at
			: ($poRow->tgl_Pengajuan ?? $poRow->tanggal);
		$stGm  = ($poRow->ttd_gm == '1') ? 'approved' : (($poRow->ttd_gm == '2') ? 'rejected' : 'pending');
		$stPjt = ($poRow->ttd_1 == '1') ? 'approved' : (($poRow->ttd_1 == '2') ? 'rejected' : (($poRow->ttd_gm == '1') ? 'pending' : 'waiting_prev'));
		$stAcc = ($poRow->ttd_2 == '1') ? 'approved' : (($poRow->ttd_2 == '2') ? 'rejected' : (($poRow->ttd_1 == '1') ? 'pending' : 'waiting_prev'));
		$stCor = ($poRow->ttd_3 == '1') ? 'approved' : (($poRow->ttd_3 == '2') ? 'rejected' : (($poRow->ttd_2 == '1') ? 'pending' : 'waiting_prev'));
		$stDir = ($poRow->ttd_4 == '1') ? 'approved' : (($poRow->ttd_4 == '2') ? 'rejected' : (($poRow->ttd_3 == '1') ? 'pending' : 'waiting_prev'));

		$poRejections = function_exists('getApprovalRejections') ? getApprovalRejections('purchase_order', $poRow->id_po) : array();
		$rejectByLevel = array();
		foreach ($poRejections as $rejRow) {
			if (!empty($rejRow->level_ttd) && !isset($rejectByLevel[$rejRow->level_ttd])) {
				$rejectByLevel[$rejRow->level_ttd] = $rejRow->alasan_penolakan;
			}
		}
		$fallbackAlasan = !empty($poRow->alasan_penolakan) ? $poRow->alasan_penolakan : (!empty($poRejections[0]->alasan_penolakan) ? $poRejections[0]->alasan_penolakan : null);

		$stagesPurchaseOrder = [
			[
				'label'            => '1. TTD General Manager',
				'approver'         => 'Yolanda Pratiwi',
				'role'             => 'General Manager',
				'status'           => $stGm,
				'timestamp'        => $poRow->ttd_gm_at ?? null,
				'prev_timestamp'   => $baseStart,
				'alasan_penolakan' => ($stGm === 'rejected') ? (isset($rejectByLevel['ttd_gm']) ? $rejectByLevel['ttd_gm'] : $fallbackAlasan) : null
			],
			[
				'label'            => '2. TTD PJT & Warehouse',
				'approver'         => 'Fitri Andriani',
				'role'             => 'Penanggung Jawab Teknis',
				'status'           => $stPjt,
				'timestamp'        => $poRow->ttd_1_at ?? null,
				'prev_timestamp'   => $poRow->ttd_gm_at ?: $baseStart,
				'alasan_penolakan' => ($stPjt === 'rejected') ? (isset($rejectByLevel['ttd_1']) ? $rejectByLevel['ttd_1'] : $fallbackAlasan) : null
			],
			[
				'label'            => '3. TTD Head Accounting & Tax',
				'approver'         => 'Dirangga Madali',
				'role'             => 'Head of Accounting and Tax',
				'status'           => $stAcc,
				'timestamp'        => $poRow->ttd_2_at ?? null,
				'prev_timestamp'   => $poRow->ttd_1_at ?: ($poRow->ttd_gm_at ?: $baseStart),
				'alasan_penolakan' => ($stAcc === 'rejected') ? (isset($rejectByLevel['ttd_2']) ? $rejectByLevel['ttd_2'] : $fallbackAlasan) : null
			],
			[
				'label'            => '4. TTD Director Corp. Planning',
				'approver'         => 'Meilina Safitri, S.E',
				'role'             => 'Director of Corporate Planning & Business Management',
				'status'           => $stCor,
				'timestamp'        => $poRow->ttd_3_at ?? null,
				'prev_timestamp'   => $poRow->ttd_2_at ?: ($poRow->ttd_1_at ?: ($poRow->ttd_gm_at ?: $baseStart)),
				'alasan_penolakan' => ($stCor === 'rejected') ? (isset($rejectByLevel['ttd_3']) ? $rejectByLevel['ttd_3'] : $fallbackAlasan) : null
			],
			[
				'label'            => '5. TTD Director',
				'approver'         => 'Bob Ariyos',
				'role'             => 'Director',
				'status'           => $stDir,
				'timestamp'        => $poRow->ttd_4_at ?? null,
				'prev_timestamp'   => $poRow->ttd_3_at ?: ($poRow->ttd_2_at ?: ($poRow->ttd_1_at ?: ($poRow->ttd_gm_at ?: $baseStart))),
				'alasan_penolakan' => ($stDir === 'rejected') ? (isset($rejectByLevel['ttd_4']) ? $rejectByLevel['ttd_4'] : $fallbackAlasan) : null
			]
		];

		echo renderApprovalTimelineBar(
			'Tracking Waktu & Kecepatan Approval TTD Purchase Order (' . ($poRow->kode_po ?? '-') . ')',
			$stagesPurchaseOrder,
			$baseStart,
			$poRow->pengaju ?? 'Pengaju'
		);

		$isPoRejected = ($poRow->status == '6' || $stGm === 'rejected' || $stPjt === 'rejected' || $stAcc === 'rejected' || $stCor === 'rejected' || $stDir === 'rejected');
		if ($isPoRejected && function_exists('renderApprovalRejectionBanner')) {
			if (!empty($poRejections)) {
				echo renderApprovalRejectionBanner($poRejections, 'Pengajuan PO Supplier Ditolak');
			} elseif (!empty($poRow->alasan_penolakan)) {
				echo renderApprovalRejectionBanner((object) array('alasan_penolakan' => $poRow->alasan_penolakan), 'Pengajuan PO Supplier Ditolak');
			}
		}
	}
	?>
	<div class="card-body" style="background-color:#FFFFFF; padding:5%;">
	    <?php if (!empty($linked_forecast) || !empty($linked_indents)): ?>
	    <div class="alert alert-info py-2 px-3 mb-3" style="border-left:4px solid #2563eb; font-size:13px;">
	        <div class="font-weight-bold mb-1"><i class="fas fa-project-diagram mr-1"></i> Referensi Integrasi Pengadaan (SOP PO Indent &rarr; PO Forecast &rarr; PO Supplier)</div>
	        <?php if (!empty($linked_forecast)): ?>
	            <div class="mb-1">
	                <strong>Acuan PO Forecast:</strong>
	                <a href="<?= base_url('forecast/show/detail_data/' . (int) $linked_forecast->id_kategori . '/' . (int) $linked_forecast->id) ?>" target="_blank" class="badge badge-primary ml-1">
	                    <i class="fas fa-external-link-alt mr-1"></i><?= htmlspecialchars($linked_forecast->kode) ?>
	                </a>
	                <span class="text-muted ml-1">(Kategori: <?= htmlspecialchars($linked_forecast->nama_kategori ?: '-') ?>)</span>
	            </div>
	        <?php elseif (($data_po[0]->sumber_pengajuan ?? '') === 'indent_tanpa_forecast'): ?>
	            <div class="mb-1"><span class="badge badge-success">Konfirmasi PIC Forecast: Tidak Ada Forecast (Pengajuan Langsung dari PO Indent)</span></div>
	        <?php endif; ?>
	        <?php if (!empty($linked_indents)): ?>
	            <div>
	                <strong>PO Indent Terhubung (<?= count($linked_indents) ?>):</strong>
	                <?php foreach ($linked_indents as $li): ?>
	                    <span class="badge badge-light border mr-1"><?= htmlspecialchars($li->kode_indent) ?> — <?= htmlspecialchars($li->nama_customer) ?>: <?= htmlspecialchars($li->nama_barang) ?> (x<?= (int) $li->qty ?>)</span>
	                <?php endforeach; ?>
	            </div>
	        <?php endif; ?>
	    </div>
	    <?php endif; ?>
	    <div class="table-responsive">
        <div class="text-center mt-0">
            <h2><font color='#000000' face='Times New Roman'><u>No : <?= $data_po[0]->kode_po ?></u></font></h2>
        </div>
			<?php
				$ttd = "ttd_1";
					if((sessPenggunaId() == '769')){
						$ttd = 'ttd_1';
					}else if((sessPenggunaId() == '107')){
						$ttd = 'ttd_2';
					}else if((sessPenggunaId() == '23')){
						$ttd = 'ttd_3';
					}else if((sessPenggunaId() == '54')){
						$ttd = 'ttd_4';
					}else if((sessPenggunaId() == '33')){
						$ttd = 'ttd_gm';
					}
			?>
		<input type="hidden" id="level_ttd" value="<?= $ttd ?>"> 
		<input type="hidden" name="id" id="id" value="<?= $data_po[0]->id_po ?>">
			<?php
				$dt_pengajuan	= strtotime($data_po[0]->tgl_Pengajuan);
				$tgl_pengajuan 	= date("d", $dt_pengajuan)." - ".date("m", $dt_pengajuan)." - ".date("Y", $dt_pengajuan);
			?>
		<font color='#000000'>
			<table id="tbl_1" style="font-family:Times New Roman; font-size:15px" border="0" width="100%" color="red">
				<tr>
					<td colspan="3" style="text-align:left">
						<font color='#000000'><br>Dengan ini saya mengajukan Purchase Order :</font>
					</td>
				</tr>
				<tr>											
		</font>
					<?php
						$canEditPoTrackingMeta = in_array((string)sessPenggunaId(), ['1', '7', '23', '33', '54', '107', '737', '749', '764', '769', '777', (string)$data_po[0]->idPengaju], true);
					?>
					<td rowspan="8" width="7%"></td>
					<tr>
						<td width="10%">Nama </td>
						<td>:&nbsp;&nbsp; <?= $data_po[0]->pengaju ?>  </td>
					</tr>
					<tr>
						<td>Jabatan </td>
						<td>:&nbsp;&nbsp;  <?= $data_po[0]->jabatan ?></td>
					</tr>
					<tr>
						<td>Jenis PO </td>
						<td>:&nbsp;&nbsp;
							<?php if (!empty($data_po[0]->jenis_po)): ?>
								<span class="badge <?= $data_po[0]->jenis_po === 'PO Supplier Impor' ? 'badge-primary' : 'badge-success' ?>">
									<?= htmlspecialchars($data_po[0]->jenis_po) ?>
								</span>
							<?php else: ?>
								<span class="badge badge-warning text-dark">Belum Diatur</span>
							<?php endif; ?>
							<?php if ($canEditPoTrackingMeta): ?>
								<button type="button" class="btn btn-xs btn-outline-secondary ml-2" id="btnTogglePoMetaEdit" style="font-size:11px; padding:1px 7px;">
									<i class="fas fa-edit"></i> Atur Jenis PO &amp; Gudang
								</button>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td>Gudang Tujuan </td>
						<td>:&nbsp;&nbsp;  <?= htmlspecialchars(!empty($data_po[0]->nama_gudang_tujuan) ? $data_po[0]->nama_gudang_tujuan : '-') ?></td>
					</tr>
					<?php if ($canEditPoTrackingMeta): ?>
					<tr id="rowPoMetaEdit" style="display:none;">
						<td></td>
						<td style="padding:6px 0;">
							<div class="d-flex flex-wrap align-items-center" style="gap:6px; font-family:sans-serif; font-size:12px;">
								<select id="edit_jenis_po_meta" class="form-control form-control-sm" style="width:auto; min-width:185px;">
									<option value="">-- Pilih Jenis PO --</option>
									<option value="PO Supplier Domestik" <?= ($data_po[0]->jenis_po ?? '') === 'PO Supplier Domestik' ? 'selected' : '' ?>>PO Supplier Domestik</option>
									<option value="PO Supplier Impor" <?= ($data_po[0]->jenis_po ?? '') === 'PO Supplier Impor' ? 'selected' : '' ?>>PO Supplier Impor</option>
								</select>
								<select id="edit_gudang_tujuan_meta" class="form-control form-control-sm" style="width:auto; min-width:155px;">
									<option value="">-- Gudang Tujuan --</option>
									<?php foreach (['Gudang Pusat', 'Gudang Jakarta', 'Gudang Jogja'] as $gOpt): ?>
										<option value="<?= $gOpt ?>" <?= ($data_po[0]->nama_gudang_tujuan ?? '') === $gOpt ? 'selected' : '' ?>><?= $gOpt ?></option>
									<?php endforeach; ?>
								</select>
								<button type="button" id="btnSavePoMeta" class="btn btn-sm btn-primary">
									<i class="fas fa-sync-alt mr-1"></i> Simpan &amp; Sinkron Tracking
								</button>
							</div>
						</td>
					</tr>
					<?php endif; ?>
					<tr>
						<td>Tracking PO </td>
						<td style="font-family:sans-serif; font-size:13px;">:&nbsp;&nbsp;
							<?php if (!empty($tracking_info)): ?>
								<?php if (!empty($tracking_info['is_batal'])): ?>
									<span class="badge badge-danger"><?= htmlspecialchars($tracking_info['kode']) ?> (PO Batal)</span>
								<?php elseif (!empty($tracking_info['is_all_done'])): ?>
									<span class="badge badge-success"><?= htmlspecialchars($tracking_info['kode']) ?> • Selesai (<?= $tracking_info['completed_cnt'] ?>/<?= $tracking_info['total_stages'] ?>)</span>
								<?php else: ?>
									<span class="badge <?= $tracking_info['type'] === 'domestik' ? 'badge-primary' : 'badge-dark' ?>">
										<?= htmlspecialchars($tracking_info['kode']) ?> • <?= $tracking_info['completed_cnt'] ?>/<?= $tracking_info['total_stages'] ?> Tahap (<?= $tracking_info['progress_pct'] ?>%) — <?= htmlspecialchars($tracking_info['active_label']) ?>
									</span>
								<?php endif; ?>
								<a href="<?= htmlspecialchars($tracking_info['url']) ?>" class="btn btn-xs btn-info ml-2" style="font-size:11px; padding:2px 8px;">
									<i class="fas fa-external-link-alt mr-1"></i> Buka <?= htmlspecialchars($tracking_info['type_label']) ?>
								</a>
							<?php elseif (in_array((int)$data_po[0]->status, [4, 7, 8, 9], true)): ?>
								<span class="text-warning font-weight-bold">Belum terhubung ke Tracking (atur Jenis PO di atas untuk sinkron otomatis)</span>
							<?php else: ?>
								<span class="text-muted">Otomatis masuk Sistem Tracking setelah disetujui Director (TTD 4)</span>
							<?php endif; ?>
						</td>
					</tr>
					
					<tr>
						<td><font color="white">i </font></td>
					</tr>
				</tr>
			</table>
		
			<table id="kt_table_1" style="font-family:Times New Roman; font-color:black; font-size:15px" border="1" width="100%">
                        <thead>
                            <tr>
                                <th style="text-align:center" width="3%"> No </th>
                                <th style="text-align:center"> Nama Barang/Jasa </th>
                                <th style="text-align:center" width="11%"> Kode Barang/Jasa </th>
                                <th colspan="3" style="text-align:center"  width="21%"> Stock Keluar </th>
                                <th style="text-align:center" width="8%"> Stock Gudang Keluruhan Saat Ini </th>
                                <th style="text-align:center" width="5%"> Stock yang Sudah di PO </th>
                                <th style="text-align:center" width="5%"> Kebutuhan PO Pending </th>
                                <th style="text-align:center" bgcolor="#ffc000" width="5%"> Rencana PO Baru (Dari Gudang) </th>
                                <th style="text-align:center" bgcolor="#ffc000" width="7%"> Supplier </th>
                                <th style="text-align:center" bgcolor="#ffff01" width="10%"> Detail </th>
                                <th style="text-align:center" bgcolor="#ffff01" width="10%"> Catatan <br> <span style="font-size:small;">Director of Corporate Planning & Business Management</span> </th>
                                <?php if(sessPenggunaId() == '1' || sessPenggunaId() == $data_po[0]->idPengaju){ ?> 
																<th style="text-align:center" bgcolor="#ffff01" width="5%"> Aksi </th>
																<?php } ?>
                            </tr>
														<tr>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
                                <th style="text-align:center" bgcolor="#b7d5ac"> <?= $data_po[0]->bulan_1 ?> </th>
                                <th style="text-align:center" bgcolor="#b7d5ac"> <?= $data_po[0]->bulan_2 ?> </th>
                                <th style="text-align:center" bgcolor="#b7d5ac"> <?= $data_po[0]->bulan_3 ?> </th>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
																<?php if(sessPenggunaId() == '1' || sessPenggunaId() == $data_po[0]->idPengaju){ ?>
                                <th style="text-align:center" bgcolor="#b7d5ac">  </th>
																<?php } ?>

														</tr>
                        </thead>
                        <tbody>
							<?php 
								$x=1;
								$xy=0;
								foreach ($data_detail as $row) {
									$x = $x+1;
									$xy = $xy+1;

									$id = encrypt($row->id_pod);
							?>
																<tr>
																		<td style="text-align:center"> <?= $xy ?> </td>
                                   	<td class="nama" >&nbsp;<?= $row->nama_barang ?>&nbsp;</td>
                                   	<td class="nama" >&nbsp;<?= $row->kode_barang ?>&nbsp;</td>
                                   	<td class="bulan1" style="text-align:center">&nbsp;<?= $row->isibulan_1 ?>&nbsp;</td>
                                   	<td class="bulan2" style="text-align:center">&nbsp;<?= $row->isibulan_2 ?>&nbsp;</td>
                                   	<td class="bulan3" style="text-align:center">&nbsp;<?= $row->isibulan_3 ?>&nbsp;</td>
                                    <td class="stok_gudang" style="text-align:center">&nbsp;<?= $row->stok_gudang ?>&nbsp;</td>
                                    <td class="stok_po" style="text-align:center">&nbsp;<?= $row->stok_po ?>&nbsp;</td>
                                    <td class="kebutuhan_po" style="text-align:center">&nbsp;<?= $row->kebutuhan_po ?>&nbsp;</td>
                                    <td class="rencana_po" style="text-align:center">&nbsp;<?= $row->rencana_po ?>&nbsp;</td>
                                    <td class="supplier" style="text-align:center">&nbsp;<?= $row->supplier ?>&nbsp;</td>
                                    <td class="detail" style="text-align:center">&nbsp;<?= $row->detail ?>&nbsp;</td>

																		<?php if (sessPenggunaId() == '23' && $data_po[0]->ttd_4 != '1') { ?> 
                                    	<td class="keterangan2" style="text-align:center">&nbsp;<?= $row->keterangan2 ?>&nbsp;<button type="button" class="btn btn-sm btn-primary btn-edit" data-id="<?= $id ?>"><i class="bx bx-pencil"></i></button>&nbsp;</td>
																		<?php } else { ?>
																			<td class="keterangan2" style="text-align:center">&nbsp;<?= $row->keterangan2 ?>&nbsp;</td>
																		<?php } ?>
																		
																		<?php if(sessPenggunaId() == '1' || sessPenggunaId() == $data_po[0]->idPengaju){ ?>
																			<td class="aksi" style="text-align:center">&nbsp;<?php if ($data_po[0]->ttd_4 != '1') { ?><button type="button" class="btn btn-sm btn-primary btn-edit" data-id="<?= $id ?>"><i class="bx bx-pencil"></i></button><?php } ?>&nbsp;</td>
																		<?php } ?>
                                </tr>
                            <?php } ?>
							<?php for($kosong=$x;$kosong<=12;$kosong++){ ?>
								<tr>
                                    <td> <font color="white">i </font> </td>
                                    <td> </td>
                                    <td> </td>
                                    <td> </td>
                                    <td> </td>
                                    <td> </td>
                                    <td> </td>
																		<td> </td>
                                    <td> </td>
                                    <td> </td>
                                    <td> </td>
                                    <td> </td>
                                    <td> </td>
																		<?php if(sessPenggunaId() == '1' || sessPenggunaId() == $data_po[0]->idPengaju){ ?>
                                    <td> </td>
																		<?php } ?>
                                </tr>
							<?php } ?>							
                        </tbody>
                        
			</table>
			<br>
			<table id="tbl_1" style="font-family:Times New Roman; font-size:15px" border="0" width="100%" color="red">
				<tr>	
					<td rowspan="5"></td>
					
						<?php if(sessPenggunaId() == '737' || sessPenggunaId() == '107' || sessPenggunaId() == '764' || sessPenggunaId() == '777'){ ?>
							<?php if($data_po[0]->ttd_4 == '1') {?>
							<tr>
							<td width="10%">No PO</td>
							<td>:&nbsp;&nbsp;<input id='no_po' type="text" placeholder='Klik Untuk Memasukkan No PO (Diisi oleh Senior Accounting & Finance)' required></td>
							</tr>
							<tr>
							<td width="10%">Lampiran PO</td>
							<td>:&nbsp;&nbsp;<input id='lampiran_finance' type="text" placeholder='Klik Untuk Memasukkan Link Lampiran PO (Diisi oleh Senior Accounting & Finance)' required></td>
							</tr>
						<?php }
						} ?>
					
				</tr>	
			</table>

			<table id="tbl_7" style="font-family:Times New Roman; font-size:15px" border="0" width="100%" color="red">
				<tr>	
					<td rowspan="5"></td>
					
						<?php if(sessPenggunaId() == '1' || sessPenggunaId() == '7' || sessPenggunaId() == '749'){ ?>
							<?php if($data_po[0]->ttd_4 == '1') {?>
							<tr>
								<td>Status Barang </td>
								<td>
										<select class="select-transaction input-group-sm form-control" name="status_new" id="status_new" >
											<option value = "8">Barang Diterima Seluruh</option>
											<option value = "9">Barang Diterima Sebagian</option>
										</select>     
								</td>
							</tr>
							<tr>
							<td width="10%">Link Lampiran</td>
							<td>:&nbsp;&nbsp;<input id='lampiran_adm' type="text" placeholder='Klik Untuk Memasukkan Link Lampiran (Diisi oleh Adm Warehouse)' required></td>
							</tr>
							<tr>
							<td width="10%">Keterangan</td>
							<td>:&nbsp;&nbsp;<input id='ket_adm' type="text" placeholder='Klik Untuk Memasukkan keterangan (JIKA ADA)' required></td>
							</tr>
						<?php }
						} ?>
					
				</tr>	
			</table>



            <table border="0" style="width:100%; font-family:Times New Roman; font-color:black; font-size:15px;">
				<tbody>
					<tr style="height: 35px;">
						<td style="width:100%; height:35px; text-align:right; vertical-align:top;" colspan="12">
							<?= $data_po[0]->kota_pengajuan ?>, <?= $tgl_pengajuan ?>
						</td>
					</tr>
					<tr style="height: 18px;">
						<td style="text-align:center; width:25.5%;" colspan="2">Diajukan Oleh,</td>
						<td style="text-align:right; width:25.5%;" colspan="4">Diverifikasi Oleh,&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td>
						<td style="text-align:right; width:30%;" colspan="3">Disetujui Oleh,&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td>
					</tr>
					<tr style="height:60px;">
						<?php
							$img_path 	= "uploads/file_karyawan/ttd/";
							$ttdaju		= $img_path."ttd_".$data_po[0]->idPengaju.".png";
							$ttd1 		= $img_path."ttd_notyet2.png";
							$ttd2 		= $img_path."ttd_notyet2.png";
							$ttd3 		= $img_path."ttd_notyet2.png";
							$ttd4 		= $img_path."ttd_notyet2.png";
							$ttdgm 		= $img_path."ttd_notyet2.png";
							
							if($data_po[0]->ttd_1 == '1'){
								$ttd1 = $img_path."ttd_769.png";
							}else if($data_po[0]->ttd_1 == '2'){
								$ttd1 = $img_path."ttd_not.png";
							}
							if($data_po[0]->ttd_2 == '1'){
								$ttd2 = $img_path."ttd_107.png";
							}else if($data_po[0]->ttd_2 == '2'){
								$ttd2 = $img_path."ttd_not.png";
							}
							if($data_po[0]->ttd_3 == '1'){
								$ttd3 = $img_path."ttd_23.png";
							}else if($data_po[0]->ttd_3 == '2'){
								$ttd3 = $img_path."ttd_not.png";
							}
							if($data_po[0]->ttd_4 == '1'){
								$ttd4 = $img_path."ttd_54.png";
							}else if($data_po[0]->ttd_4 == '2'){
								$ttd4 = $img_path."ttd_not.png";
							}
							if($data_po[0]->ttd_gm == '1'){
								$ttdgm = $img_path."ttd_33.png";
							}else if($data_po[0]->ttd_gm == '2'){
								$ttdgm = $img_path."ttd_not.png";
							}
						?>
						<td style="text-align:center; width:15%;"><?php echo '<img src="'.$ttdaju.'" height="70">'; ?></td>
						<td style="width:2%;"></td>
						<td style="text-align:center; width:15%;"><?php echo '<img src="'.$ttdgm.'" height="70">'; ?></td>
						<td style="width:2%;"></td>
						<td style="text-align:center; width:15%;"><?php echo '<img src="'.$ttd1.'" height="70">'; ?></td>
						<td style="width:2%;"></td>
						<td style="text-align:center; width:15%;"><?php echo '<img src="'.$ttd2.'" height="70">'; ?></td>
						<td style="width:2%;"></td>
						<td style="text-align:center; width:15%;"><?php echo '<img src="'.$ttd3.'" height="70">'; ?></td>
						<td style="width:2%;"></td>
						<td style="text-align:center; width:15%;"><?php echo '<img src="'.$ttd4.'" height="70">'; ?></td>
					</tr>
					<tr>
						<td style="text-align:center; "><?= $data_po[0]->nama_ttd ?><hr></hr></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; ">Yolanda Pratiwi<hr></hr></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; ">Fitri Andriani<hr></hr></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; ">Dirangga Madali<hr></hr></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; ">Meilina Safitri<hr></hr></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; ">Bob Ariyos<hr></hr></td>
					</tr>
					<tr>
						<td style="text-align:center; vertical-align:top;"><i><?= $data_po[0]->jabatan ?></i></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><i>General Manager</i></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><i>Penanggung Jawab Teknis</i></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><i>Head of Accounting</i></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><i>Director of Corporate Planning & Business Management</i></td>
						<td style="text-align:center; "></td>
						<td style="text-align:center; vertical-align:top;"><i>Director</i></td>
					</tr>
				</tbody>
			</table>
			<br><br>
			</div>
			<br><br>
		<div role="document">
		<?php if (sessPenggunaId() == '107' || sessPenggunaId() == '764' || sessPenggunaId() == '777') { ?>
			<?php if($data_po[0]->ttd_4 == '1') {?>
				<button type="button" class="btn btn-success float-right btn-submit" style="margin-left:12px; margin-top:12px;" id-po="<?=encrypt($data_po[0]->id_po)?>"> <i class="fas fa-check"></i> Submit (PO) </button>				
            <?php } 
		}?>

		<?php if (sessPenggunaId() == '1' || sessPenggunaId() == '7' || sessPenggunaId() == '749') { ?>
			<?php if($data_po[0]->ttd_4 == '1') {?>
				<button type="button" class="btn btn-success float-right btn-submit2" style="margin-left:12px; margin-top:12px;" id-po="<?=encrypt($data_po[0]->id_po)?>"> <i class="fas fa-check"></i> Submit (Warehouse) </button>				
            <?php } 
		}?>
		<?php if (sessPenggunaId() == '1' || sessPenggunaId() == '769' || sessPenggunaId() == '23' || sessPenggunaId() == '107' || sessPenggunaId() == '54' || sessPenggunaId() == '33' || sessPenggunaId() == '764' || sessPenggunaId() == '777') { ?>
			
				<button type="button" class="btn btn-success float-right btn-approval" style="margin-left:12px; margin-top:12px;" id-po="<?=encrypt($data_po[0]->id_po)?>"> <i class="fas fa-check"></i> Setujui </button>
				<button type="button" class="btn btn-secondary float-right btn-denial" style="margin-left:12px; margin-top:12px;" id-po="<?=encrypt($data_po[0]->id_po)?>"> <i class="fas fa-times"></i> Tolak </button>				
            <?php  
			}?>
			<a href="purchase_order/print_page/purchase_order/<?=$data_po[0]->id_po?>" class="btn btn-warning float-right" style="margin-left:12px; margin-top:12px;"> <i class="fas fa-print"></i> Cetak </a>
            <?php if($data_po[0]->lampiran != "") { ?>
			    <a href="<?=$data_po[0]->lampiran?>" class="btn btn-primary float-right" style="margin-left:12px; margin-top:12px;"> <i class="fas fa-info"></i>&nbsp;&nbsp;Lampiran Warehouse</a>
			<?php } ?>
			<?php if($data_po[0]->lampiran_finance != "") { ?>
			    <a href="<?=$data_po[0]->lampiran_finance?>" class="btn btn-primary float-right" style="margin-left:12px; margin-top:12px;"> <i class="fas fa-info"></i>&nbsp;&nbsp;Lampiran Finance</a>
			<?php } ?>
			<?php if($data_po[0]->lampiran_adm != "") { ?>
			    <a href="<?=$data_po[0]->lampiran_adm?>" class="btn btn-primary float-right" style="margin-left:12px; margin-top:12px;"> <i class="fas fa-info"></i>&nbsp;&nbsp;Lampiran DO</a>
			<?php } ?>
			<button type="button" onclick="goBack()" class="btn btn-secondary btn-clear-form float-left" >Kembali</button>
            <br>
        </div>
		<br><br>
		</div>
		
    </div>	
</div>

<div id="main-modal-calonedit" class="modal fade" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" style="display: none;" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content ">
			<div class="modal-header bg-dark text-light">
				<h5 id="modal-label"><i class="flaticon2-avatar icon-2x text-grey-light"></i> Form Catatan </h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close"></button>
			</div>
			<?= form_open('#', array('id' => 'modal-form-calonedit', 'autocomplete' => 'off')); ?> 
				<div class="modal-body">
					<div class="dt-calonpelangganedit-form">
						<div class="form-group">
							<div hidden>
								<input type="text" class="form-control col-sm-5" id="idcalonedit" name="idcalonedit" readonly required/>
							</div>
						</div>
						<?php if(sessPenggunaId() == 23){ ?>
						<div class="form-group">
							<div>
								<label for="namabarang" class="form-control-label">Nama Barang :</label>
								<input type="text" class="form-control" id="namabarang" name="namabarang" readonly required/>
							</div>
						</div>
						<div class="form-group">
							<label for="keterangan2" class="form-control-label">Keterangan<span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="keterangan2" name="keterangan2" required>
						</div>
						
						<?php } else if(sessPenggunaId() == '1' || sessPenggunaId() == $data_po[0]->idPengaju){ ?>
						<div class="form-group">
							<div>
								<label for="namabarang" class="form-control-label">Nama Barang :</label>
								<input type="text" class="form-control" id="namabarang" name="namabarang" required/>
							</div>
						</div>
						<div class="form-group">
							<label for="kodebarang" class="form-control-label">Kode Barang<span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="kodebarang" name="kodebarang" required>
						</div>
						<div class="form-group">
							<label for="isibulan_1" class="form-control-label">Stok Bulan <?= $data_po[0]->bulan_1 ?><span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="isibulan_1" name="isibulan_1" required>
						</div>
						<div class="form-group">
							<label for="isibulan_2" class="form-control-label">Stok Bulan <?= $data_po[0]->bulan_2 ?><span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="isibulan_2" name="isibulan_2" required>
						</div>
						<div class="form-group">
							<label for="isibulan_3" class="form-control-label">Stok Bulan <?= $data_po[0]->bulan_3 ?><span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="isibulan_3" name="isibulan_3" required>
						</div>
						<div class="form-group">
							<label for="stok_gudang" class="form-control-label">Stok Gudang<span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="stok_gudang" name="stok_gudang" required>
						</div>
						<div class="form-group">
							<label for="stok_po" class="form-control-label">Stok Sudah PO<span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="stok_po" name="stok_po" required>
						</div>
						<div class="form-group">
							<label for="kebutuhan_po" class="form-control-label">Kebutuhan PO<span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="kebutuhan_po" name="kebutuhan_po" required>
						</div>
						<div class="form-group">
							<label for="rencana_po" class="form-control-label">Rencana PO<span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="rencana_po" name="rencana_po" required>
						</div>
						<div class="form-group">
							<label for="supplier" class="form-control-label">Supplier<span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="supplier" name="supplier" required>
						</div>
						<div class="form-group">
							<label for="detail" class="form-control-label">Detail<span class="text-danger">*</span> :</label>
							<input type="text" class="form-control" id="detail" name="detail" required>
						</div>
						<?php } ?>
						
							
					<div>		
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary btn-clear-form" data-dismiss="modal">Tutup</button>
						<button type="button" id="btn-edit-form-pelanggan" class="btn btn-success btn-edit" data-dismiss="modal">Update</button>
					</div>											
				</div>
			
			<?= form_close(); ?>
		</div>
	</div>
</div>





<script>
	

    document.addEventListener('DOMContentLoaded', function() {
        
        var level_ttd = $('#level_ttd').val();

        $(document).on('click', '#btnTogglePoMetaEdit', function() {
            $('#rowPoMetaEdit').toggle();
        });

        $(document).on('click', '#btnSavePoMeta', function() {
            var idPo = $('#id').val();
            var jenisPo = ($('#edit_jenis_po_meta').val() || '').trim();
            var gudangTujuan = ($('#edit_gudang_tujuan_meta').val() || '').trim();
            if (!jenisPo) {
                Swal.fire({ icon: 'warning', title: 'Pilih Jenis PO (Impor / Domestik) terlebih dahulu.' });
                return;
            }
            $.ajax({
                method: 'POST',
                url: 'purchase_order/update_tracking_meta/' + idPo,
                dataType: 'JSON',
                data: {
                    jenis_po: jenisPo,
                    nama_gudang_tujuan: gudangTujuan,
                    csrf_token: token
                },
                success: function(resp) {
                    handleResponse(resp);
                }
            });
        });
        
		$(document).on('click', '.btn-approval', function() {
        	var id = $('#id').val();
			
            Swal.fire({
                //title: approval + ' absensi?',
				title: 'Setujui permohonan Purchase Order?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        method: 'POST',
                        url: 'purchase_order/ttd_setujui/po/'+level_ttd,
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

		$(document).on('click', '.btn-submit', function() {
        	
        	var id = $('#id').val();
        	var no_po = $('#no_po').val();
        	var lampiran_finance = $('#lampiran_finance').val();

        	// var level_ttd = $('#level_ttd').val();
        	// console.log(approvall);
        	Swal.fire({
        		title: 'Submit No PO dan Link Lampiran?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
        	}).then(function(result) {
        		if (result.value) {	
        			// console.log('' + trf_komisi);
                    $.ajax({
                        method: 'POST',
                        url: 'purchase_order/updateFinance/'+id,
                        dataType: 'JSON',
                        data: {
							no_po : no_po,
							lampiran_finance : lampiran_finance,
							csrf_token	: token
                        },
                        success: function(resp) {
                            handleResponse(resp)
                        }
                    })					
                }
        	})
        })


				$(document).on('click', '.btn-submit2', function() {
        	
        	var id = $('#id').val();
        	var status_new = $('#status_new').val();
        	var lampiran_adm = $('#lampiran_adm').val();
        	var ket_adm = $('#ket_adm').val();

        	// var level_ttd = $('#level_ttd').val();
        	// console.log(approvall);
        	Swal.fire({
        		title: 'Submit Status dan Link Lampiran?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
        	}).then(function(result) {
        		if (result.value) {	
        			// console.log('' + trf_komisi);
                    $.ajax({
                        method: 'POST',
                        url: 'purchase_order/updateAdmwhs/'+id,
                        dataType: 'JSON',
                        data: {
							status_new : status_new,
							lampiran_adm : lampiran_adm,
							ket_adm : ket_adm,
							csrf_token	: token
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
				title: 'Tolak permohonan Purchase Order?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        method: 'POST',
                        url: 'purchase_order/ttd_tolak/po/'+level_ttd,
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


				//Tambah catatan director meli
				$(document).on('click', '.btn-edit', function() {
			
					var par = $(this).data("id"); 
					var url ="purchase_order/edit/"+par
					
					$.ajax({
							type: "GET",
							url: url,
							success: function(response) {     
								//console.log(response)  	
								if (response) {
									  result = JSON.parse(response);
										$('#main-modal-calonedit #idcalonedit').val(result['id_pod']);
										$('#main-modal-calonedit #namabarang').val(result['namabarang']);
										$('#main-modal-calonedit #keterangan2').val(result['keterangan2']);

										$('#main-modal-calonedit #kodebarang').val(result['kodebarang']);
										$('#main-modal-calonedit #isibulan_1').val(result['isibulan_1']);										
										$('#main-modal-calonedit #isibulan_2').val(result['isibulan_2']);									
										$('#main-modal-calonedit #isibulan_3').val(result['isibulan_3']);									
										$('#main-modal-calonedit #stok_gudang').val(result['stok_gudang']);									
										$('#main-modal-calonedit #stok_po').val(result['stok_po']);									
										$('#main-modal-calonedit #kebutuhan_po').val(result['kebutuhan_po']);									
										$('#main-modal-calonedit #rencana_po').val(result['rencana_po']);									
										$('#main-modal-calonedit #supplier').val(result['supplier']);									
										$('#main-modal-calonedit #detail').val(result['detail']);
										$('#main-modal-calonedit').modal();
								}
    					},
							error: function (request, status, error) {
									alert(request.responseText);
							}					
					});
					
					
				})

				$('#btn-edit-form-pelanggan').click(function() {
					$.ajax({
									type: "POST",
									url: "purchase_order/update",
									cache: false,
									data: {
											id: $('#main-modal-calonedit  #idcalonedit').val(),
											namabarang: $('#main-modal-calonedit #namabarang').val(),
											keterangan2: $('#main-modal-calonedit #keterangan2').val(),  
											
											kodebarang: $('#main-modal-calonedit #kodebarang').val(),
											isibulan_1: $('#main-modal-calonedit #isibulan_1').val(),
											isibulan_2: $('#main-modal-calonedit #isibulan_2').val(),
											isibulan_3: $('#main-modal-calonedit #isibulan_3').val(),
											stok_gudang: $('#main-modal-calonedit #stok_gudang').val(),
											stok_po: $('#main-modal-calonedit #stok_po').val(),
											kebutuhan_po: $('#main-modal-calonedit #kebutuhan_po').val(),
											rencana_po: $('#main-modal-calonedit #rencana_po').val(),
											supplier: $('#main-modal-calonedit #supplier').val(),
											detail: $('#main-modal-calonedit #detail').val(),   
											
									},
									success: function(result) { 
											var pesan = $.parseJSON(result)
											Swal.fire({
												type: 'success',
												icon: 'success',
												title: pesan.msg,
												showConfirmButton: false,
												timer: 2000
										});
									},						
						});
			//	window.location.reload();
	  	})


			

		
		
    })

	

    function goBack() {
        window.history.back();
    }
</script>