<header class="page-header">
	<h2><i class="fas fa-users-cog text-primary"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span>Kepegawaian</span></li>
			<li><span>Audit</span></li>
			<li><span>Audit Kinerja</span></li>
		</ol>
	</div>
</header>

<style>
	.table-audit th {
		background-color: #1e293b;
		color: #ffffff;
		font-size: 12px;
		font-weight: 600;
		vertical-align: middle !important;
		text-align: center;
		border: 1px solid #334155 !important;
	}
	.table-audit td {
		font-size: 12px;
		vertical-align: top !important;
		border: 1px solid #e2e8f0 !important;
		line-height: 1.5;
	}

	/* ===== PRINT STYLES (STANDAR DOKUMEN MUTU ISO / A4 LANDSCAPE) ===== */
	@media print {
		@page {
			size: A4 landscape;
			margin: 8mm 6mm 8mm 6mm;
		}
		/* Sembunyikan elemen web bawaan */
		.page-sidebar,
		.sidebar-left,
		.sidebar-right,
		.page-header,
		.header,
		.navbar,
		nav,
		.btn,
		.filter-card,
		.employee-select-card,
		.card-header .d-flex,
		.modal,
		#modalAuditKinerja,
		.stat-card-audit,
		.breadcrumbs,
		[class*="col-md"]:has(.btn),
		.no-print {
			display: none !important;
		}

		/* Reset layout wrapper agar full width tanpa margin sidebar */
		html, body, .body, .inner-wrapper, .page-content, .container-fluid, section.content-body {
			margin: 0 !important;
			padding: 0 !important;
			width: 100% !important;
			max-width: 100% !important;
			background: #ffffff !important;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
			color: #000000 !important;
		}
		.card {
			border: none !important;
			box-shadow: none !important;
			margin: 0 !important;
			padding: 0 !important;
		}
		.card-header {
			display: none !important;
		}
		.card-body {
			padding: 0 !important;
		}
		.table-responsive {
			max-height: none !important;
			overflow: visible !important;
		}

		/* Format Cetak Tabel ISO */
		.table-audit {
			width: 100% !important;
			border-collapse: collapse !important;
			border: 1.5px solid #000000 !important;
			font-size: 8pt !important;
			line-height: 1.25 !important;
		}
		.table-audit thead {
			display: table-header-group !important;
		}
		.table-audit th {
			background-color: #f1f5f9 !important;
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
			color: #000000 !important;
			font-size: 8pt !important;
			font-weight: 700 !important;
			text-align: center !important;
			vertical-align: middle !important;
			border: 1px solid #000000 !important;
			padding: 4px 4px !important;
		}
		.table-audit tr {
			page-break-inside: avoid !important;
			page-break-after: auto !important;
		}
		.table-audit td {
			font-size: 7.5pt !important;
			vertical-align: top !important;
			border: 1px solid #000000 !important;
			padding: 4px 5px !important;
			color: #000000 !important;
		}
		.table-audit td .badge {
			font-size: 7pt !important;
			border: 1px solid #333 !important;
			padding: 2px 4px !important;
			color: #000 !important;
			background: transparent !important;
		}
		.table-audit td .badge-success {
			border: 1.5px solid #16a34a !important;
			color: #166534 !important;
			background-color: #f0fdf4 !important;
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
		}
		.table-audit td .badge-danger {
			border: 1.5px solid #dc2626 !important;
			color: #991b1b !important;
			background-color: #fef2f2 !important;
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
		}
		.table-audit td .badge-warning {
			border: 1.5px solid #d97706 !important;
			color: #92400e !important;
			background-color: #fffbeb !important;
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
		}
		.table-audit td .badge-secondary {
			border: 1px solid #64748b !important;
			color: #334155 !important;
		}

		/* Link dokumen saat cetak: sembunyikan tombol web, tampilkan teks ringkas */
		.doc-link-btn {
			display: none !important;
		}
		.print-doc-text {
			display: block !important;
			font-size: 7pt !important;
			color: #1e3a8a !important;
			word-break: break-all !important;
		}

		/* Kolom Aksi disembunyikan saat cetak */
		.col-aksi-print {
			display: none !important;
		}
		/* Kolom Verifikasi / Checklist Selesai tampil saat cetak */
		.col-checklist-audit {
			display: table-cell !important;
			width: 65px !important;
			text-align: center !important;
			vertical-align: middle !important;
		}
		.checklist-box {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			gap: 3px;
			padding: 2px 5px;
			border-radius: 4px;
			font-size: 6.5pt;
			font-weight: 800;
			white-space: nowrap;
		}
		.checklist-box.selesai {
			border: 1.5px solid #16a34a !important;
			color: #166534 !important;
			background-color: #f0fdf4 !important;
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
		}
		.checklist-box.temuan {
			border: 1.5px solid #dc2626 !important;
			color: #991b1b !important;
			background-color: #fef2f2 !important;
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
		}
		.checklist-box.pending {
			border: 1.5px solid #d97706 !important;
			color: #92400e !important;
			background-color: #fffbeb !important;
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
		}
		.checklist-box.belum {
			border: 1px solid #94a3b8 !important;
			color: #64748b !important;
			background-color: #f8fafc !important;
		}

		/* Header & Footer cetak tampil */
		.print-header {
			display: block !important;
			margin-bottom: 6px !important;
		}
		.print-footer {
			display: block !important;
			margin-top: 8px !important;
			page-break-inside: avoid !important;
		}
		/* TTD Tempel Digital saat cetak */
		.ttd-stamp-img {
			display: block !important;
			max-height: 44px !important;
			max-width: 110px !important;
			object-fit: contain !important;
			margin: 0 auto !important;
			-webkit-print-color-adjust: exact !important;
			print-color-adjust: exact !important;
		}
		body.hide-ttd-digital .ttd-stamp-img {
			display: none !important;
		}
		body.hide-ttd-digital .ttd-manual-blank {
			display: block !important;
			height: 42px !important;
		}
	}
	/* Sembunyikan elemen khusus cetak saat tampil web */
	.print-header, .print-footer, .print-doc-text { display: none; }
	.ttd-stamp-img {
		max-height: 46px;
		max-width: 120px;
		object-fit: contain;
		margin: 0 auto;
		display: block;
	}
	body.hide-ttd-digital .ttd-stamp-img {
		display: none !important;
	}
	body.hide-ttd-digital .ttd-manual-blank {
		display: block !important;
		height: 42px !important;
	}
	.col-checklist-audit {
		text-align: center;
		vertical-align: middle !important;
		width: 85px;
	}
	.checklist-box {
		display: inline-flex;
		align-items: center;
		justify-content: center;
		gap: 4px;
		padding: 3px 8px;
		border-radius: 4px;
		font-size: 10px;
		font-weight: 700;
		white-space: nowrap;
	}
	.checklist-box.selesai {
		border: 1px solid #16a34a;
		color: #166534;
		background-color: #f0fdf4;
	}
	.checklist-box.temuan {
		border: 1px solid #dc2626;
		color: #991b1b;
		background-color: #fef2f2;
	}
	.checklist-box.pending {
		border: 1px solid #d97706;
		color: #92400e;
		background-color: #fffbeb;
	}
	.checklist-box.belum {
		border: 1px solid #cbd5e1;
		color: #64748b;
		background-color: #f8fafc;
	}
	.table-audit tr:hover {
		background-color: #f8fafc;
	}
	.multiline-text {
		white-space: pre-line;
	}
	.stat-card-audit {
		border-radius: 10px;
		padding: 16px;
		background: #ffffff;
		border: 1px solid #e2e8f0;
		box-shadow: 0 1px 3px rgba(0,0,0,0.05);
	}
	.filter-card {
		background: #ffffff;
		border-radius: 10px;
		border: 1px solid #e2e8f0;
		padding: 18px;
		margin-bottom: 20px;
	}
	.doc-link-btn {
		display: inline-flex;
		align-items: center;
		gap: 5px;
		background-color: #eff6ff;
		color: #1d4ed8;
		border: 1px solid #bfdbfe;
		padding: 4px 10px;
		border-radius: 6px;
		font-size: 11px;
		font-weight: 600;
		text-decoration: none;
		max-width: 100%;
		word-break: break-all;
	}
	.doc-link-btn:hover {
		background-color: #dbeafe;
		color: #1e40af;
		text-decoration: none;
	}
	.employee-select-card {
		background: #ffffff;
		border-radius: 12px;
		border: 1px solid #e2e8f0;
		padding: 24px;
		box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
		margin-bottom: 25px;
	}
	.employee-grid-item {
		background: #ffffff;
		border: 1px solid #e2e8f0;
		border-radius: 10px;
		padding: 14px 16px;
		cursor: pointer;
		transition: all 0.2s ease-in-out;
		height: 100%;
		display: flex;
		align-items: center;
		gap: 14px;
		text-decoration: none !important;
		color: inherit !important;
		box-shadow: 0 1px 2px rgba(0,0,0,0.02);
	}
	.employee-grid-item:hover {
		border-color: #3b82f6;
		transform: translateY(-2px);
		box-shadow: 0 8px 16px rgba(59, 130, 246, 0.12);
		background: #f8fafc;
	}
	.employee-grid-item.active {
		border-color: #2563eb;
		background: #eff6ff;
		box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
	}
	.employee-avatar-circle {
		width: 44px;
		height: 44px;
		border-radius: 50%;
		background: linear-gradient(135deg, #2563eb, #1d4ed8);
		color: #ffffff;
		display: flex;
		align-items: center;
		justify-content: center;
		font-weight: 700;
		font-size: 16px;
		flex-shrink: 0;
		box-shadow: 0 2px 4px rgba(37, 99, 235, 0.25);
	}
	.divisi-pill {
		display: inline-block;
		padding: 4px 12px;
		border-radius: 20px;
		font-size: 11px;
		font-weight: 600;
		cursor: pointer;
		border: 1px solid #e2e8f0;
		background: #f8fafc;
		color: #475569;
		transition: all 0.15s ease;
		margin-right: 6px;
		margin-bottom: 6px;
	}
	.divisi-pill:hover {
		border-color: #3b82f6;
		color: #2563eb;
		background: #eff6ff;
	}
	.divisi-pill.active {
		background: #2563eb;
		color: #ffffff;
		border-color: #2563eb;
		box-shadow: 0 2px 6px rgba(37, 99, 235, 0.3);
	}
	.status-pill {
		display: inline-block;
		padding: 4px 12px;
		border-radius: 20px;
		font-size: 11px;
		font-weight: 600;
		cursor: pointer;
		border: 1px solid #e2e8f0;
		background: #f8fafc;
		color: #475569;
		transition: all 0.15s ease;
		margin-right: 6px;
		margin-bottom: 6px;
	}
	.status-pill:hover {
		border-color: #059669;
		color: #059669;
		background: #f0fdf4;
	}
	.status-pill.active {
		background: #0f172a;
		color: #ffffff;
		border-color: #0f172a;
		box-shadow: 0 2px 6px rgba(15, 23, 42, 0.25);
	}
	.badge-divisi {
		font-size: 10px;
		font-weight: 600;
		border-radius: 6px;
		padding: 3px 8px;
		background-color: #eff6ff;
		color: #1d4ed8;
		border: 1px solid #bfdbfe;
		display: inline-block;
	}
	.badge-audit-status {
		font-size: 10px;
		font-weight: 600;
		border-radius: 6px;
		padding: 3px 8px;
		display: inline-block;
	}
	.selected-employee-banner {
		background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
		border-radius: 10px;
		color: #ffffff;
		padding: 16px 20px;
		margin-bottom: 20px;
		display: flex;
		align-items: center;
		justify-content: space-between;
		flex-wrap: wrap;
		gap: 12px;
	}
	/* ===== PERBAIKAN CETAK: pas di A4 landscape ===== */
	@media print {
		.selected-employee-banner, #icw-root, #visionLauncher, #visionMinimizedPill, #vymAiChatPanel {
			display: none !important;
		}
		#tableAuditKinerja { table-layout: fixed !important; width: 100% !important; }
		#tableAuditKinerja th, #tableAuditKinerja td {
			min-width: 0 !important;
			overflow-wrap: anywhere;
			padding: 3px 4px !important;
		}
		#tableAuditKinerja thead th:nth-child(1)  { width: 3% !important; }
		#tableAuditKinerja thead th:nth-child(2)  { width: 8% !important; }
		#tableAuditKinerja thead th:nth-child(3)  { width: 14% !important; }
		#tableAuditKinerja thead th:nth-child(4)  { width: 14% !important; }
		#tableAuditKinerja thead th:nth-child(5)  { width: 12% !important; }
		#tableAuditKinerja thead th:nth-child(6)  { width: 14% !important; }
		#tableAuditKinerja thead th:nth-child(7)  { width: 9% !important; }
		#tableAuditKinerja thead th:nth-child(8)  { width: 10% !important; }
		#tableAuditKinerja thead th:nth-child(9)  { width: 9% !important; }
		#tableAuditKinerja thead th:nth-child(11) { width: 7% !important; }
		#tableAuditKinerja .badge {
			white-space: normal !important;
			max-width: 100%;
			line-height: 1.2;
		}
		#tableAuditKinerja .badge { text-align: left; }
		#tableAuditKinerja .checklist-box { white-space: nowrap !important; padding: 2px 3px !important; font-size: 6pt !important; }
	}
	.lampiran-capa { margin-top: 16px; font-size: 8pt; color: #000; }
	.tabel-lampiran { width: 100%; table-layout: fixed; border-collapse: collapse; }
	.tabel-lampiran th, .tabel-lampiran td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; overflow-wrap: anywhere; }
	@media print { .lampiran-capa { page-break-before: always; break-before: page; margin-top: 0; } }
</style>

<div class="row">
	<div class="col-12">
		<!-- Selection & Banner Section -->
		<?php if (!empty($selected_pegawai)): ?>
			<div class="selected-employee-banner shadow-sm">
				<div class="d-flex align-items-center" style="gap: 15px;">
					<div class="employee-avatar-circle" style="background: #ffffff; color: #1e293b; font-size: 18px; width: 48px; height: 48px;">
						<?= strtoupper(substr($selected_pegawai['nama'], 0, 1)) ?>
					</div>
					<div>
						<div class="small text-uppercase text-light font-weight-bold" style="opacity: 0.85;">Audit Kinerja Pegawai Terpilih</div>
						<div class="h4 font-weight-bold mb-0 text-white"><?= htmlspecialchars($selected_pegawai['nama']) ?></div>
						<div class="small mt-1 text-light">
							<span class="badge badge-primary px-2 py-1 mr-1"><?= htmlspecialchars($selected_pegawai['divisi']) ?></span>
							<span class="badge badge-light text-dark px-2 py-1 mr-1"><?= htmlspecialchars($selected_pegawai['posisi']) ?></span>
							<?php if (!empty($selected_pegawai['status_audit_label'])): ?>
								<span class="badge <?= htmlspecialchars($selected_pegawai['status_audit_badge']) ?> px-2 py-1 font-weight-bold" style="font-size: 11px;">
									<i class="fas fa-clipboard-check mr-1"></i><?= htmlspecialchars($selected_pegawai['status_audit_label']) ?>
								</span>
							<?php endif; ?>
							<?php if (!empty($selected_pegawai['jabatan']) && $selected_pegawai['jabatan'] !== $selected_pegawai['posisi']): ?>
								<span class="text-white-50 ml-1">(<?= htmlspecialchars($selected_pegawai['jabatan']) ?>)</span>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<div class="d-flex align-items-center" style="gap: 8px;">
					<?php if ($can_edit): $jmlTemuan = $temuan_belum_validasi[strtolower(trim($selected_pegawai['posisi']))] ?? 0; ?>
					<button type="button" class="btn btn-sm btn-warning font-weight-bold" data-pegawai-id="<?= htmlspecialchars($selected_pegawai['pengguna_id']) ?>" data-nama="<?= htmlspecialchars($selected_pegawai['nama']) ?>" onclick="kirimNotifTemuan(this)" title="Kirim notifikasi ke akun Office karyawan untuk temuan yang belum divalidasi">
						<i class="fas fa-bell mr-1"></i> Kirim Notif Temuan<?php if ($jmlTemuan > 0): ?> <span class="badge badge-danger ml-1"><?= $jmlTemuan ?></span><?php endif; ?>
					</button>
					<?php endif; ?>
					<a href="<?= base_url('audit/kinerja?tahun=' . $selected_year) ?>" class="btn btn-sm btn-light font-weight-bold">
						<i class="fas fa-users mr-1"></i> Pilih Pegawai Lain
					</a>
				</div>
			</div>
		<?php elseif ($has_employee_selected): ?>
			<div class="selected-employee-banner shadow-sm" style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);">
				<div class="d-flex align-items-center" style="gap: 12px;">
					<div class="employee-avatar-circle" style="background: rgba(255,255,255,0.2); color: #fff; width: 44px; height: 44px;">
						<i class="fas fa-filter"></i>
					</div>
					<div>
						<div class="small text-uppercase text-light font-weight-bold" style="opacity: 0.85;">Filter Khusus Diterapkan</div>
						<div class="h5 font-weight-bold mb-0 text-white">
							<?= ($selected_pos !== 'all') ? htmlspecialchars($selected_pos) : (($selected_div !== 'all') ? htmlspecialchars($selected_div) : 'Pencarian: ' . htmlspecialchars($search_query)) ?>
						</div>
					</div>
				</div>
				<div>
					<a href="<?= base_url('audit/kinerja?tahun=' . $selected_year) ?>" class="btn btn-sm btn-light font-weight-bold">
						<i class="fas fa-users mr-1"></i> Kembali ke Daftar Pegawai
					</a>
				</div>
			</div>
		<?php endif; ?>

		<!-- Employee Selector Box (Tampil jika belum pilih pegawai atau ingin ganti) -->
		<?php if (!$has_employee_selected): ?>
			<?php if (!empty($lha_saya_belum_ttd)): ?>
			<div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap shadow-sm" style="border-radius: 10px; gap: 10px;">
				<span><i class="fas fa-file-signature mr-1"></i> <strong>Audit kinerja Anda tahun <?= $selected_year ?> sudah selesai.</strong> Periksa hasilnya, lalu setujui dan tandatangani.</span>
				<a href="<?= base_url('audit/kinerja?tahun=' . $selected_year . '&pegawai_id=' . $current_user_id) ?>" class="btn btn-sm btn-primary font-weight-bold">Buka Hasil Audit Saya</a>
			</div>
			<?php endif; ?>
			<div class="employee-select-card">
				<!-- Header Section & Search Bar -->
				<div class="d-flex align-items-center justify-content-between flex-wrap pb-3 mb-3 border-bottom" style="gap: 16px;">
					<div>
						<h4 class="font-weight-bold text-dark mb-1">
							<i class="fas fa-user-check text-primary mr-2"></i>Pilih Pegawai untuk Audit Kinerja
						</h4>
						<p class="text-muted small mb-0">Klik pada salah satu kartu karyawan atau gunakan pencarian untuk melihat rincian tabel audit kinerja.</p>
					</div>
					<div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
						<!-- Filter Tahun -->
						<div class="d-flex align-items-center" style="gap: 6px;">
							<span class="small font-weight-bold text-muted"><i class="far fa-calendar-alt"></i> Tahun:</span>
							<select class="form-control form-control-sm font-weight-bold" style="width: 100px;" onchange="window.location.href='<?= base_url('audit/kinerja?tahun=') ?>' + this.value;">
								<?php for ($y = 2026; $y <= 2030; $y++): ?>
									<option value="<?= $y ?>" <?= $selected_year == $y ? 'selected' : '' ?>><?= $y ?></option>
								<?php endfor; ?>
							</select>
						</div>

						<!-- Input Search -->
						<div class="input-group" style="width: 280px;">
							<input type="text" id="quickSearchPegawai" class="form-control form-control-sm" placeholder="Cari nama atau jabatan..." onkeyup="filterPegawaiGrid();">
							<div class="input-group-append">
								<span class="input-group-text bg-white py-1 px-2"><i class="fas fa-search text-muted"></i></span>
							</div>
						</div>
					</div>
				</div>

				<!-- Quick Dropdown & Tampilkan Semua Button -->
				<div class="row align-items-center mb-3">
					<div class="col-md-7 col-sm-12 mb-2 mb-md-0">
						<div class="d-flex align-items-center" style="gap: 10px;">
							<label class="font-weight-bold small text-muted text-nowrap mb-0"><i class="fas fa-list-ul"></i> Pilih Cepat:</label>
							<select id="selectQuickPegawai" class="form-control form-control-sm" onchange="if(this.value){ window.location.href='<?= base_url('audit/kinerja?tahun=' . $selected_year . '&pegawai_id=') ?>' + this.value; }">
								<option value="">-- Ketik / Pilih Nama Pegawai dari List --</option>
								<?php foreach ($pegawai_list as $peg): ?>
									<option value="<?= htmlspecialchars($peg['pengguna_id']) ?>">
										<?= htmlspecialchars($peg['nama']) ?> - <?= htmlspecialchars($peg['posisi']) ?> (<?= htmlspecialchars($peg['divisi']) ?>)
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
					<div class="col-md-5 col-sm-12 text-md-right">
						<a href="<?= base_url('audit/kinerja?tahun=' . $selected_year . '&divisi=all&posisi=all') ?>" class="btn btn-sm btn-outline-primary font-weight-bold">
							<i class="fas fa-table mr-1"></i> Tampilkan Seluruh Data Sekaligus
						</a>
					</div>
				</div>

				<!-- Division & Status Category Filter Pills -->
				<?php 
				$divSummary = [];
				$statusSummary = [
					'terverifikasi' => 0,
					'proses'        => 0,
					'belum'         => 0,
					'none'          => 0
				];
				foreach ($pegawai_list as $p) {
					$dName = $p['divisi'] ?: 'General';
					$divSummary[$dName] = ($divSummary[$dName] ?? 0) + 1;
					$sCode = $p['status_audit_code'] ?? 'belum';
					if (isset($statusSummary[$sCode])) {
						$statusSummary[$sCode]++;
					}
				}
				?>
				<div class="mb-2 pt-2 border-top d-flex align-items-center flex-wrap" style="gap: 4px;">
					<span class="small font-weight-bold text-muted mr-2"><i class="fas fa-filter"></i> Divisi:</span>
					<span class="divisi-pill active" onclick="filterByDivisiPill('all', this);">Semua (<?= count($pegawai_list) ?>)</span>
					<?php foreach ($divSummary as $dName => $dCount): ?>
						<span class="divisi-pill" onclick="filterByDivisiPill('<?= strtolower(htmlspecialchars($dName)) ?>', this);">
							<?= htmlspecialchars($dName) ?> (<?= $dCount ?>)
						</span>
					<?php endforeach; ?>
				</div>
				<div class="mb-3 d-flex align-items-center flex-wrap" style="gap: 4px;">
					<span class="small font-weight-bold text-muted mr-2"><i class="fas fa-clipboard-check"></i> Status Audit:</span>
					<span class="status-pill active" onclick="filterByStatusPill('all', this);">Semua Status</span>
					<span class="status-pill" onclick="filterByStatusPill('terverifikasi', this);">
						<span class="badge badge-success px-1 mr-1">✓</span> Terverifikasi (<?= $statusSummary['terverifikasi'] ?>)
					</span>
					<span class="status-pill" onclick="filterByStatusPill('proses', this);">
						<span class="badge badge-warning text-dark px-1 mr-1">⏳</span> Sedang Proses (<?= $statusSummary['proses'] ?>)
					</span>
					<span class="status-pill" onclick="filterByStatusPill('belum', this);">
						<span class="badge badge-secondary px-1 mr-1">○</span> Belum Diaudit (<?= $statusSummary['belum'] ?>)
					</span>
					<?php if ($statusSummary['none'] > 0): ?>
						<span class="status-pill" onclick="filterByStatusPill('none', this);">
							Non-Template (<?= $statusSummary['none'] ?>)
						</span>
					<?php endif; ?>
				</div>

				<!-- Grid Cards of Employees -->
				<div class="row" id="pegawaiGridContainer" style="max-height: 540px; overflow-y: auto; padding-right: 4px;">
					<?php foreach ($pegawai_list as $peg): ?>
						<div class="col-lg-3 col-md-4 col-sm-6 mb-3 pegawai-card-item" data-nama="<?= strtolower(htmlspecialchars($peg['nama'])) ?>" data-posisi="<?= strtolower(htmlspecialchars($peg['posisi'])) ?>" data-divisi="<?= strtolower(htmlspecialchars($peg['divisi'])) ?>" data-status="<?= htmlspecialchars($peg['status_audit_code']) ?>">
							<a href="<?= base_url('audit/kinerja?tahun=' . $selected_year . '&pegawai_id=' . $peg['pengguna_id']) ?>" class="employee-grid-item">
								<div class="employee-avatar-circle">
									<?= strtoupper(substr($peg['nama'], 0, 1)) ?>
								</div>
								<div style="overflow: hidden; flex: 1;">
									<div class="font-weight-bold text-dark text-truncate" title="<?= htmlspecialchars($peg['nama']) ?>">
										<?= htmlspecialchars($peg['nama']) ?>
									</div>
									<div class="small text-muted text-truncate mb-1" style="font-size: 11px;" title="<?= htmlspecialchars($peg['posisi']) ?>">
										<?= htmlspecialchars($peg['posisi']) ?>
									</div>
									<div class="d-flex align-items-center flex-wrap" style="gap: 4px;">
										<span class="badge-divisi">
											<?= htmlspecialchars($peg['divisi']) ?>
										</span>
										<span class="badge-audit-status <?= htmlspecialchars($peg['status_audit_badge']) ?>">
											<?= htmlspecialchars($peg['status_audit_label']) ?>
										</span>
									</div>
								</div>
							</a>
							<?php $jmlTemuan = $temuan_belum_validasi[strtolower(trim($peg['posisi']))] ?? 0; if ($jmlTemuan > 0): ?>
							<button type="button" class="btn btn-xs btn-warning font-weight-bold" style="position: absolute; top: 6px; right: 21px;" data-pegawai-id="<?= htmlspecialchars($peg['pengguna_id']) ?>" data-nama="<?= htmlspecialchars($peg['nama']) ?>" onclick="kirimNotifTemuan(this)" title="<?= $jmlTemuan ?> temuan belum divalidasi. Klik untuk kirim notifikasi ke akun Office karyawan">
								<i class="fas fa-bell"></i> <?= $jmlTemuan ?>
							</button>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<!-- Summary Cards & Filter Bar (Hanya tampil saat karyawan/filter terpilih) -->
		<?php if ($has_employee_selected): ?>
		<div class="row mb-3">
			<div class="col-md-3 col-sm-6 mb-2">
				<div class="stat-card-audit" style="border-left: 4px solid #3b82f6;">
					<div class="text-muted small font-weight-bold text-uppercase">Total Item Audit Kinerja</div>
					<div class="h3 font-weight-bold text-primary mb-0 mt-1"><?= $summary['total_items'] ?></div>
					<div class="small text-muted mt-1"><i class="fas fa-sitemap"></i> <?= !empty($selected_pegawai) ? htmlspecialchars($selected_pegawai['nama']) : 'Sesuai Filter' ?></div>
				</div>
			</div>
			<div class="col-md-3 col-sm-6 mb-2">
				<div class="stat-card-audit" style="border-left: 4px solid #10b981;">
					<div class="text-muted small font-weight-bold text-uppercase">Terverifikasi / Sesuai</div>
					<div class="h3 font-weight-bold text-success mb-0 mt-1"><?= $summary['verified_count'] ?></div>
					<div class="small text-muted mt-1"><i class="fas fa-check-double text-success"></i> Dokumen Bukti Valid</div>
				</div>
			</div>
			<div class="col-md-3 col-sm-6 mb-2">
				<div class="stat-card-audit" style="border-left: 4px solid #f59e0b;">
					<div class="text-muted small font-weight-bold text-uppercase">Perlu Bukti Tambahan</div>
					<div class="h3 font-weight-bold text-warning mb-0 mt-1"><?= $summary['need_evidence_count'] ?></div>
					<div class="small text-muted mt-1"><i class="fas fa-exclamation-triangle text-warning"></i> Menunggu Kelengkapan</div>
				</div>
			</div>
			<div class="col-md-3 col-sm-6 mb-2">
				<div class="stat-card-audit" style="border-left: 4px solid #64748b;">
					<div class="text-muted small font-weight-bold text-uppercase">Belum Diaudit / Pending</div>
					<div class="h3 font-weight-bold text-secondary mb-0 mt-1"><?= $summary['pending_count'] ?></div>
					<div class="small text-muted mt-1"><i class="far fa-clock"></i> Antrean Verifikasi</div>
				</div>
			</div>
		</div>

		<!-- Filter Bar -->
		<div class="filter-card">
			<form method="GET" action="<?= base_url('audit/kinerja') ?>" id="formFilterKinerja">
				<div class="row align-items-end">
					<div class="col-md-2 col-sm-6 mb-2">
						<label class="font-weight-bold small text-muted"><i class="far fa-calendar-alt"></i> Tahun</label>
						<select name="tahun" id="filterTahun" class="form-control form-control-sm font-weight-bold" onchange="document.getElementById('formFilterKinerja').submit();">
							<?php for ($y = 2026; $y <= 2030; $y++): ?>
								<option value="<?= $y ?>" <?= $selected_year == $y ? 'selected' : '' ?>><?= $y ?></option>
							<?php endfor; ?>
						</select>
					</div>

					<div class="col-md-3 col-sm-6 mb-2">
						<label class="font-weight-bold small text-muted"><i class="fas fa-user"></i> Nama Pegawai</label>
						<select name="pegawai_id" id="filterPegawaiId" class="form-control form-control-sm" onchange="onPegawaiFilterChange(this.value);">
							<option value="">-- Semua / Pilih Pegawai --</option>
							<?php foreach ($pegawai_list as $peg): ?>
								<option value="<?= htmlspecialchars($peg['pengguna_id']) ?>" <?= (!empty($selected_pegawai_id) && $selected_pegawai_id == $peg['pengguna_id']) ? 'selected' : '' ?>>
									<?= htmlspecialchars($peg['nama']) ?> (<?= htmlspecialchars($peg['posisi']) ?>)
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="col-md-2 col-sm-6 mb-2">
						<label class="font-weight-bold small text-muted"><i class="fas fa-sitemap"></i> Divisi</label>
						<select name="divisi" id="filterDivisi" class="form-control form-control-sm" onchange="updatePosisiDropdown(); document.getElementById('formFilterKinerja').submit();">
							<option value="all">-- Semua Divisi --</option>
							<?php foreach ($div_tree as $divName => $posList): ?>
								<option value="<?= $divName ?>" <?= $selected_div == $divName ? 'selected' : '' ?>><?= $divName ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="col-md-3 col-sm-6 mb-2">
						<label class="font-weight-bold small text-muted"><i class="fas fa-user-tag"></i> Posisi</label>
						<select name="posisi" id="filterPosisi" class="form-control form-control-sm" onchange="document.getElementById('formFilterKinerja').submit();">
							<option value="all">-- Semua Posisi --</option>
							<?php 
							foreach ($div_tree as $divName => $posList):
								if ($selected_div !== 'all' && $selected_div !== $divName) continue;
								foreach ($posList as $p):
							?>
								<option value="<?= htmlspecialchars($p) ?>" <?= $selected_pos == $p ? 'selected' : '' ?>><?= htmlspecialchars($p) ?><?= $selected_div === 'all' ? ' (' . $divName . ')' : '' ?></option>
							<?php 
								endforeach;
							endforeach; 
							?>
						</select>
					</div>

					<div class="col-md-2 col-sm-6 mb-2">
						<label class="font-weight-bold small text-muted"><i class="fas fa-clipboard-check"></i> Status Audit</label>
						<select name="status" id="filterStatus" class="form-control form-control-sm" onchange="document.getElementById('formFilterKinerja').submit();">
							<option value="all">-- Semua Status --</option>
							<option value="Terverifikasi / Sesuai" <?= (!empty($selected_status) && $selected_status === 'Terverifikasi / Sesuai') ? 'selected' : '' ?>>Terverifikasi / Sesuai</option>
							<option value="Perlu Bukti Tambahan" <?= (!empty($selected_status) && $selected_status === 'Perlu Bukti Tambahan') ? 'selected' : '' ?>>Perlu Bukti Tambahan</option>
							<option value="Temuan / Tidak Sesuai" <?= (!empty($selected_status) && $selected_status === 'Temuan / Tidak Sesuai') ? 'selected' : '' ?>>Temuan / Tidak Sesuai</option>
							<option value="Belum Diaudit" <?= (!empty($selected_status) && $selected_status === 'Belum Diaudit') ? 'selected' : '' ?>>Belum Diaudit / Pending</option>
						</select>
					</div>

					<div class="col-md-2 col-sm-6 mb-2">
						<label class="font-weight-bold small text-muted"><i class="fas fa-search"></i> Cari Rincian</label>
						<input type="text" name="q" id="filterKinerjaQuery" value="<?= htmlspecialchars($search_query) ?>" class="form-control form-control-sm" placeholder="Cari jobdesk/bukti...">
					</div>
				</div>

				<div class="row mt-2 pt-2 border-top">
					<div class="col-md-8 d-flex align-items-center flex-wrap" style="gap: 8px;">
						<button type="submit" class="btn btn-sm btn-primary font-weight-bold">
							<i class="fas fa-filter mr-1"></i> Terapkan Filter
						</button>
						<a href="<?= base_url('audit/kinerja?tahun=' . $selected_year) ?>" class="btn btn-sm btn-light border">
							<i class="fas fa-undo mr-1"></i> Reset / Pilih Ulang
						</a>
						<?php if (!empty($user_jabatan)): ?>
							<button type="button" class="btn btn-sm btn-info font-weight-bold" onclick="filterMyWorkKinerja('<?= htmlspecialchars($user_jabatan) ?>');" title="Filter jabatan: <?= htmlspecialchars($user_jabatan) ?>">
								<i class="fas fa-user-check mr-1"></i> Pekerjaan Saya (<?= htmlspecialchars($user_jabatan) ?>)
							</button>
						<?php endif; ?>
						<?php if ($can_edit): ?>
						<button type="button" class="btn btn-sm btn-success font-weight-bold shadow-sm" id="btnSyncAllActivities" onclick="triggerSyncAllActivities();" title="Otomatis kumpulkan realisasi kerja dari Task Proyek & Laporan Mingguan ke Audit">
							<i class="fas fa-sync-alt mr-1"></i> Tarik Sinkronisasi Task & Laporan
						</button>
						<?php endif; ?>
						<a href="<?= base_url('audit/export_excel?tahun=' . $selected_year . '&divisi=' . urlencode($selected_div) . '&posisi=' . urlencode($selected_pos) . '&status=' . urlencode($selected_status ?? 'all') . (!empty($selected_pegawai_id) ? '&pegawai_id=' . urlencode($selected_pegawai_id) : '')) ?>" class="btn btn-sm btn-outline-success font-weight-bold" title="Unduh data audit kinerja dalam format Excel resmi">
							<i class="fas fa-file-excel mr-1"></i> Export ke Excel (.xlsx)
						</a>
						<?php if (!empty($selected_pegawai)): ?>
						<a href="<?= base_url('audit/kinerja?' . http_build_query(array_merge((array)$this->input->get(), ['lampiran' => 1]))) ?>" target="_blank" class="btn btn-sm btn-dark" title="Cetak LHA beserta lampiran CAPA">
							<i class="fas fa-print mr-1"></i> Cetak LHA + Lampiran
						</a>
						<?php endif; ?>
						<a href="<?= base_url('audit/capa?tahun=' . $selected_year) ?>" class="btn btn-sm btn-outline-danger">
							<i class="fas fa-file-contract mr-1"></i> Lembar CAPA & NCR
						</a>
						<a href="<?= base_url('sasaran_mutu?tahun=' . $selected_year) ?>" class="btn btn-sm btn-outline-warning">
							<i class="fas fa-bullseye mr-1"></i> Buka Sasaran Mutu
						</a>
						<button type="button" class="btn btn-sm btn-secondary" onclick="window.print();">
							<i class="fas fa-print mr-1"></i> Cetak Halaman
						</button>
					</div>
					<div class="col-md-4 text-right">
						<?php if (!$can_edit): ?>
							<span class="badge badge-warning px-2 py-1 mr-2" style="font-size: 11px;">
								<i class="fas fa-eye mr-1"></i> Mode Lihat Saja (Read-Only)
							</span>
						<?php endif; ?>
						<span class="small text-muted font-italic">
							User: <strong><?= htmlspecialchars($current_user_name) ?></strong> (ID: <?= $current_user_id ?>)
						</span>
					</div>
				</div>
			</form>
		</div>
		<?php endif; ?>

		<!-- Table Card (Tampil jika sudah ada pegawai atau filter yang dipilih) -->
		<?php if ($has_employee_selected): ?>
		<!-- Print Header Standar Dokumen Mutu ISO (Hanya tampil saat dicetak) -->
		<div class="print-header">
			<table style="width: 100%; border: 1.5px solid #000; border-collapse: collapse; margin-bottom: 6px;">
				<tr>
					<td style="width: 28%; border: 1px solid #000; text-align: left; vertical-align: middle; padding: 4px 8px;">
						<div style="display: flex; align-items: center; justify-content: center; gap: 8px;">
							<img src="<?= base_url('assets/img/logo_vym.png') ?>" alt="Logo VYM" style="height: 46px; width: 46px; object-fit: contain; flex-shrink: 0;">
							<div>
								<div style="font-weight: 900; font-size: 9.5pt; letter-spacing: 0.2px; color: #002b49; line-height: 1.15;">PT VISI YOSINDO MEDIKAL</div>
								<div style="font-size: 6.5pt; color: #333; margin-top: 2px; font-weight: 600;">Medical &amp; Laboratory Supplier</div>
								<div style="font-size: 5.5pt; color: #666;">Distributor Resmi Alat Kesehatan</div>
							</div>
						</div>
					</td>
					<td style="width: 47%; border: 1px solid #000; text-align: center; vertical-align: middle; padding: 6px 10px;">
						<div style="font-weight: 800; font-size: 10.5pt; text-transform: uppercase; letter-spacing: 0.5px;">LEMBAR KERJA AUDIT KINERJA INTERNAL</div>
						<div style="font-size: 8.5pt; font-weight: bold; margin-top: 2px;">PERIODE AUDIT TAHUN <?= $selected_year ?></div>
						<div style="font-size: 7pt; color: #555; margin-top: 2px;">Sistem Manajemen Mutu &amp; Pengendalian Kinerja Karyawan</div>
					</td>
					<td style="width: 25%; border: 1px solid #000; vertical-align: middle; padding: 4px 8px; font-size: 7pt;">
						<table style="width: 100%; border-collapse: collapse; font-size: 7pt;">
							<tr><td style="padding: 1px; width: 42%;">No. Surat LHA</td><td style="padding: 1px;">: <strong><?= htmlspecialchars($no_surat_audit ?? 'FM-VYM-AUD-01') ?></strong></td></tr>
							<tr><td style="padding: 1px;">No. Formulir ISO</td><td style="padding: 1px;">: FM-VYM-AUD-01</td></tr>
							<tr><td style="padding: 1px;">Revisi</td><td style="padding: 1px;">: 00</td></tr>
							<tr><td style="padding: 1px;">Tgl. Efektif</td><td style="padding: 1px;">: 01/01/<?= $selected_year ?></td></tr>
							<tr><td style="padding: 1px;">Tgl. Cetak</td><td style="padding: 1px;">: <?= date('d/m/Y H:i') ?> WIB</td></tr>
						</table>
					</td>
				</tr>
			</table>

			<!-- Tabel Identitas Auditee & Auditor -->
			<table style="width: 100%; border: 1px solid #000; border-collapse: collapse; margin-bottom: 6px; font-size: 7.5pt;">
				<tr>
					<td style="width: 13%; background: #f8fafc; font-weight: bold; border: 1px solid #000; padding: 2px 6px;">Nama Auditee</td>
					<td style="width: 37%; border: 1px solid #000; padding: 2px 6px;">: <strong><?= !empty($selected_pegawai) ? htmlspecialchars($selected_pegawai['nama']) : 'Semua Karyawan (Filter Jabatan)' ?></strong></td>
					<td style="width: 13%; background: #f8fafc; font-weight: bold; border: 1px solid #000; padding: 2px 6px;">Divisi</td>
					<td style="width: 37%; border: 1px solid #000; padding: 2px 6px;">: <?= !empty($selected_pegawai) ? htmlspecialchars($selected_pegawai['divisi']) : htmlspecialchars($selected_div) ?></td>
				</tr>
				<tr>
					<td style="background: #f8fafc; font-weight: bold; border: 1px solid #000; padding: 2px 6px;">Posisi / Jabatan</td>
					<td style="border: 1px solid #000; padding: 2px 6px;">: <?= !empty($selected_pegawai) ? htmlspecialchars($selected_pegawai['posisi']) : htmlspecialchars($selected_pos) ?></td>
					<td style="background: #f8fafc; font-weight: bold; border: 1px solid #000; padding: 2px 6px;">Lead Auditor</td>
					<td style="border: 1px solid #000; padding: 2px 6px;">: <strong><?= htmlspecialchars($lead_auditor_name ?? 'Novemby Ardiansyah Putra Lingga') ?></strong></td>
				</tr>
				<tr>
					<td style="background: #f8fafc; font-weight: bold; border: 1px solid #000; padding: 2px 6px;">Lingkup Audit</td>
					<td style="border: 1px solid #000; padding: 2px 6px;">: Evaluasi Jobdesk, Sasaran Mutu, &amp; Bukti Sampling Pelaksanaan Kinerja</td>
					<td style="background: #f8fafc; font-weight: bold; border: 1px solid #000; padding: 2px 6px;">Total Pekerjaan</td>
					<td style="border: 1px solid #000; padding: 2px 6px;">: <strong><?= $summary['total_items'] ?> Item Jobdesk</strong></td>
				</tr>
			</table>
		</div>

		<?php if (!empty($selected_pegawai)):
			$is_lha_saya   = ((string)$selected_pegawai['pengguna_id'] === (string)$current_user_id);
			$audit_selesai = ($selected_pegawai['status_audit_code'] === 'terverifikasi');
		?>
		<!-- Banner Status Persetujuan & TTD Karyawan yang Diaudit -->
		<div class="card mb-3 no-print" id="cardTtdAuditee" style="border-radius: 10px; border: 1px <?= $is_auditee_signed ? 'solid #86efac; background: #f0fdf4;' : 'dashed #cbd5e1; background: #f8fafc;' ?>">
			<div class="card-body py-2 px-3 d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
				<div class="d-flex align-items-center">
					<div class="mr-3 <?= $is_auditee_signed ? 'text-success' : 'text-warning' ?>">
						<i class="fas <?= $is_auditee_signed ? 'fa-check-circle' : 'fa-file-signature' ?> fa-2x"></i>
					</div>
					<div>
						<div class="font-weight-bold <?= $is_auditee_signed ? 'text-success' : 'text-dark' ?>" style="font-size: 13px;">
							<?= $is_auditee_signed ? 'Hasil Audit Telah Disetujui Karyawan' : 'Persetujuan & Tanda Tangan Karyawan (Auditee)' ?>
						</div>
						<div class="small text-muted">
							<?php if ($is_auditee_signed): ?>
								Ditandatangani secara digital oleh <strong class="text-dark"><?= htmlspecialchars($selected_pegawai['nama']) ?></strong> pada <span class="text-dark"><?= date('d / m / Y H:i', strtotime($auditee_signed_at)) ?></span>
							<?php elseif (!$audit_selesai): ?>
								Bisa ditandatangani setelah semua item audit berstatus Terverifikasi / Sesuai.
							<?php elseif ($auditee_signed_at): ?>
								<span class="badge badge-warning px-2 py-1">Perlu TTD Ulang</span> Hasil audit berubah setelah ditandatangani pada <?= date('d / m / Y H:i', strtotime($auditee_signed_at)) ?>.
							<?php else: ?>
								Status: <span class="badge badge-warning px-2 py-1">Menunggu Tanda Tangan Karyawan</span> &bull; Ditandatangani sendiri oleh <strong><?= htmlspecialchars($selected_pegawai['nama']) ?></strong> dari akun Office-nya.
							<?php endif; ?>
						</div>
					</div>
				</div>
				<?php if ($is_lha_saya && $audit_selesai && !$is_auditee_signed): ?>
				<div>
					<?php if ($has_auditee_ttd): ?>
					<button type="button" class="btn btn-sm btn-primary font-weight-bold shadow-sm" id="btnTtdAuditee" onclick="ttdAuditee(this)">
						<i class="fas fa-signature mr-1"></i> Setujui &amp; Tanda Tangani Hasil Audit
					</button>
					<?php else: ?>
					<a href="<?= base_url('pengguna/show/detail_pengguna/' . encrypt($current_user_id)) ?>" class="btn btn-sm btn-warning font-weight-bold">
						<i class="fas fa-upload mr-1"></i> Upload Tanda Tangan Dulu (tab Tanda Tangan)
					</a>
					<?php endif; ?>
				</div>
				<?php endif; ?>
			</div>
		</div>

		<!-- Banner Status Persetujuan & TTD Head Divisi -->
		<div class="card mb-3 no-print" id="cardApprovalHeadStatus" style="border-radius: 10px; border: 1px <?= ($is_head_signed || $is_same_auditor_and_head) ? 'solid #86efac; background: #f0fdf4;' : 'dashed #cbd5e1; background: #f8fafc;' ?>;">
			<div class="card-body py-2 px-3 d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
				<div class="d-flex align-items-center">
					<div class="mr-3 <?= ($is_head_signed || $is_same_auditor_and_head) ? 'text-success' : 'text-warning' ?>" id="iconHeadApprovalStatus">
						<i class="fas <?= ($is_head_signed || $is_same_auditor_and_head) ? 'fa-check-circle fa-2x' : 'fa-file-signature fa-2x' ?>"></i>
					</div>
					<div>
						<div class="font-weight-bold <?= ($is_head_signed || $is_same_auditor_and_head) ? 'text-success' : 'text-dark' ?>" id="titleHeadApprovalStatus" style="font-size: 13px;">
							<?php if ($is_same_auditor_and_head): ?>
								Tanda Tangan Terpadu: Lead Auditor Internal &amp; Atasan Langsung (General Affair)
							<?php else: ?>
								<?= $is_head_signed ? 'Lembar Audit Kinerja Telah Disetujui Atasan / Head Divisi' : 'Persetujuan & Tanda Tangan Atasan / Head Divisi' ?>
							<?php endif; ?>
						</div>
						<div class="small text-muted" id="textHeadApprovalDesc">
							<?php if ($is_same_auditor_and_head): ?>
								Kolom tanda tangan otomatis disatukan: <strong><?= htmlspecialchars($lead_auditor_name) ?></strong> bertindak sekaligus sebagai Lead Auditor Internal dan Atasan Langsung (General Affair).
							<?php elseif ($is_head_signed): ?>
								Ditandatangani secara digital oleh <strong class="text-dark"><?= htmlspecialchars($head_name) ?></strong> (<?= htmlspecialchars($head_jabatan) ?>) pada <span class="text-dark"><?= $head_date ?></span>
								<?php if (!empty($approval_head['head_catatan'])): ?>
									&bull; <em>Catatan: <?= htmlspecialchars($approval_head['head_catatan']) ?></em>
								<?php endif; ?>
							<?php else: ?>
								Status: <span class="badge badge-warning px-2 py-1">Menunggu Persetujuan Atasan</span> &bull; Atasan Langsung terkait: <strong><?= htmlspecialchars($head_name !== '( ..................................................... )' ? $head_name . ' (' . $head_jabatan . ')' : $head_jabatan) ?></strong>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<div>
					<?php if ($can_sign_head): ?>
						<button type="button" class="btn btn-sm btn-primary font-weight-bold shadow-sm" id="btnOpenSignHead" onclick="openModalSignHead()" style="<?= ($is_head_signed && !$is_same_auditor_and_head) ? 'display: none;' : '' ?>">
							<i class="fas fa-signature mr-1"></i> <?= $is_same_auditor_and_head ? 'Catatan / Approval Tambahan' : 'Tanda Tangani Hasil Audit (Head Divisi)' ?>
						</button>
						<button type="button" class="btn btn-xs btn-outline-danger" id="btnBatalSignHead" onclick="batalSignHead(<?= $selected_pegawai['pengguna_id'] ?>)" style="<?= $is_head_signed ? '' : 'display: none;' ?>">
							<i class="fas fa-undo mr-1"></i> Batalkan TTD Head
						</button>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php endif; ?>

		<div class="card border-0 shadow-sm" style="border-radius: 10px;">
			<div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
				<div>
					<h5 class="mb-0 font-weight-bold text-dark d-flex align-items-center">
						<img src="<?= base_url('assets/img/logo_vym.png') ?>" alt="Logo" style="height: 22px; width: auto; margin-right: 8px;" class="d-none d-sm-inline">
						Data Audit Kinerja <?= !empty($selected_pegawai) ? htmlspecialchars($selected_pegawai['nama']) : 'Karyawan' ?> (Tahun <?= $selected_year ?>)
					</h5>
					<?php if (!empty($selected_pegawai)): ?>
						<span class="small text-muted"><i class="fas fa-briefcase"></i> Posisi: <strong><?= htmlspecialchars($selected_pegawai['posisi']) ?></strong> | Divisi: <strong><?= htmlspecialchars($selected_pegawai['divisi']) ?></strong> | No. Surat: <span class="badge badge-info px-2 py-1 font-weight-bold" style="font-size: 8pt;"><?= htmlspecialchars($no_surat_audit ?? '') ?></span></span>
					<?php endif; ?>
				</div>
				<div class="d-flex align-items-center" style="gap: 8px;">
					<div class="custom-control custom-switch d-inline-block mr-1 no-print" style="vertical-align: middle;">
						<input type="checkbox" class="custom-control-input" id="toggleTtdDigital" checked onchange="toggleDigitalSignature(this.checked)">
						<label class="custom-control-label small font-weight-bold text-dark cursor-pointer" for="toggleTtdDigital" title="Centang untuk menampilkan tanda tangan digital pihak yang sudah menyetujui, atau uncheck jika ingin mencetak lembar kosong untuk tanda tangan basah">
							<i class="fas fa-signature text-primary mr-1"></i> TTD Digital Tempel
						</label>
					</div>
					<a href="<?= base_url('audit/export_excel?tahun=' . $selected_year . '&divisi=' . urlencode($selected_div) . '&posisi=' . urlencode($selected_pos) . (!empty($selected_pegawai_id) ? '&pegawai_id=' . urlencode($selected_pegawai_id) : '')) ?>" class="btn btn-sm btn-success font-weight-bold shadow-sm">
						<i class="fas fa-file-excel mr-1"></i> Unduh Excel (.xlsx)
					</a>
					<a href="<?= base_url('sasaran_mutu?tahun=' . $selected_year) ?>" class="btn btn-sm btn-outline-warning">
						<i class="fas fa-bullseye mr-1"></i> Ke Halaman Sasaran Mutu
					</a>
					<button type="button" class="btn btn-sm btn-secondary" onclick="window.print();">
						<i class="fas fa-print mr-1"></i> Cetak
					</button>
				</div>
			</div>
			<div class="card-body p-0">
				<div class="table-responsive" style="max-height: 75vh; overflow-y: auto;">
					<table class="table table-bordered table-audit mb-0" id="tableAuditKinerja">
						<thead>
							<tr>
								<th style="width: 30px;">No</th>
								<th style="width: 120px;">Divisi &amp; Posisi</th>
								<th style="width: 180px;">Jobdesk &amp; Detail Proyek</th>
								<th style="width: 200px; background-color: #f0fdf4;"><i class="fas fa-bullseye text-success mr-1"></i> Sasaran Mutu 2026 &amp; Indikator</th>
								<th style="width: 120px; background-color: #f0fdf4;"><i class="fas fa-chart-line text-success mr-1"></i> Target Kuantitatif</th>
								<th style="width: 180px;">Realisasi Capaian Lapangan</th>
								<th style="width: 130px;">Link Bukti Dokumen</th>
								<th style="width: 110px;">Status Temuan</th>
								<th style="width: 140px;">Catatan Auditor</th>
								<th style="width: 70px;" class="col-aksi-print">Aksi</th>
								<th class="col-checklist-audit" style="width: 80px; background-color: #f1f5f9; color: #000;">Verifikasi<br>Checklist</th>
							</tr>
						</thead>
						<tbody>
							<?php if (empty($items)): ?>
								<tr>
									<td colspan="11" class="text-center py-5 text-muted">
										<i class="fas fa-folder-open fa-3x mb-3 text-secondary d-block"></i>
										Tidak ada data audit kinerja yang sesuai untuk pegawai atau filter ini.
									</td>
								</tr>
							<?php else: ?>
								<?php $no = 1; foreach ($items as $row): ?>
									<?php if (!empty($row['is_section_header'])): ?>
										<tr id="row-kinerja-<?= htmlspecialchars($row['id']) ?>" style="background-color: #f1f5f9;">
											<td class="text-center text-muted font-weight-bold">—</td>
											<td>
												<span class="badge badge-primary px-2 py-1 mb-1 d-inline-block"><?= htmlspecialchars($row['divisi']) ?></span>
												<div class="font-weight-bold text-dark small"><?= htmlspecialchars($row['posisi']) ?></div>
											</td>
											<td colspan="7" class="align-middle">
												<span class="font-weight-bold text-dark"><?= htmlspecialchars($row['jobdesk']) ?></span>
												<?php if (preg_match('/^https?:\/\//i', (string)$row['link_dokumen'])): ?>
													<a href="<?= htmlspecialchars($row['link_dokumen']) ?>" target="_blank" class="small ml-2 no-print"><i class="fas fa-folder-open mr-1"></i>Buka folder dokumen</a>
												<?php endif; ?>
											</td>
											<td class="col-aksi-print"></td>
											<td></td>
										</tr>
									<?php continue; endif; ?>
									<tr id="row-kinerja-<?= htmlspecialchars($row['id']) ?>">
										<td class="text-center font-weight-bold text-muted"><?= $no++ ?></td>
										<td>
											<span class="badge badge-primary px-2 py-1 mb-1 d-inline-block"><?= htmlspecialchars($row['divisi']) ?></span>
											<div class="font-weight-bold text-dark small"><?= htmlspecialchars($row['posisi']) ?></div>
										</td>
										<td class="font-weight-600 text-dark">
											<?= htmlspecialchars($row['jobdesk']) ?>
											<?php if (!empty($row['detail_proyek'])): ?>
												<div class="small text-muted mt-1 font-weight-normal font-italic"><i class="fas fa-project-diagram mr-1 text-secondary"></i><?= htmlspecialchars($row['detail_proyek']) ?></div>
											<?php endif; ?>
										</td>
										<td class="small" style="background-color: #f0fdf4;">
											<?php if (!empty($row['sasaran_mutu'])): ?>
												<div class="font-weight-bold text-success small"><?= htmlspecialchars($row['sasaran_mutu']) ?></div>
												<?php if (!empty($row['indikator_keberhasilan'])): ?>
												<div class="text-muted mt-1" style="font-size: 10px;"><?= htmlspecialchars($row['indikator_keberhasilan']) ?></div>
												<?php endif; ?>
											<?php else: ?>
												<span class="badge badge-light text-muted border font-weight-normal">-</span>
											<?php endif; ?>
										</td>
										<td class="small" style="background-color: #f0fdf4;">
											<?php if (!empty($row['metode_pengukuran'])): ?>
												<div class="font-weight-bold text-dark"><?= htmlspecialchars($row['metode_pengukuran']) ?></div>
											<?php endif; ?>
											<?php if (!empty($row['keterangan'])): ?>
												<?php
													if (!function_exists('audit_pct_color')) {
														function audit_pct_color($pct) {
															$p = max(0, min(100, (float)$pct));
															$hue = (int)round(($p / 100) * 120);
															return "hsl({$hue}, 78%, 38%)";
														}
													}
													$ketClass = !empty($row['metode_pengukuran']) ? 'badge badge-info mt-1 font-weight-bold' : 'font-weight-bold text-dark';
													$ketStyle = '';
													if (preg_match('/(\d+(?:[.,]\d+)?)\s*%/', $row['keterangan'], $pctMatch)) {
														$pctVal = (float)str_replace(',', '.', $pctMatch[1]);
														$ketClass = 'badge mt-1 font-weight-bold text-white px-2 py-1';
														$ketStyle = 'background-color: ' . audit_pct_color($pctVal) . ';';
													}
												?>
												<div class="<?= $ketClass ?>"<?= $ketStyle ? ' style="' . $ketStyle . '"' : '' ?>>
													<?= htmlspecialchars($row['keterangan']) ?>
												</div>
											<?php endif; ?>
											<?php if (empty($row['metode_pengukuran']) && empty($row['keterangan'])): ?>
												<span class="text-muted">-</span>
											<?php endif; ?>
										</td>
										<td class="multiline-text" id="imp-kinerja-<?= htmlspecialchars($row['id']) ?>">
											<?php if (!empty($row['implementasi'])): ?>
												<span class="text-dark small"><?= htmlspecialchars($row['implementasi']) ?></span>
											<?php else: ?>
												<span class="badge badge-light text-muted border font-weight-normal"><i class="fas fa-pen"></i> Belum diisi</span>
											<?php endif; ?>
										</td>
										<td id="cell-link-<?= htmlspecialchars($row['id']) ?>">
											<?php if (!empty($row['link_dokumen'])): ?>
												<a href="<?= htmlspecialchars($row['link_dokumen']) ?>" target="_blank" class="doc-link-btn" title="Buka Dokumen Bukti Pekerjaan">
													<i class="fas fa-external-link-alt text-primary"></i>
													<span>Buka Dokumen Pekerjaan</span>
												</a>
												<div class="text-truncate small text-muted mt-1 no-print" style="max-width: 190px;" title="<?= htmlspecialchars($row['link_dokumen']) ?>">
													<?= htmlspecialchars($row['link_dokumen']) ?>
												</div>
												<div class="print-doc-text">
													<span style="color:#15803d;font-weight:bold;">[✓ Dokumen Ada]</span><br>
													<span style="font-size:6.5pt;color:#333;"><?= htmlspecialchars(strlen($row['link_dokumen']) > 38 ? substr($row['link_dokumen'], 0, 35) . '...' : $row['link_dokumen']) ?></span>
												</div>
											<?php else: ?>
												<span class="badge badge-light text-muted border font-weight-normal no-print">
													<i class="fas fa-link-slash"></i> Belum ada link dokumen
												</span>
												<div class="print-doc-text text-muted font-italic" style="color:#94a3b8 !important;">
													- Belum dilampirkan -
												</div>
											<?php endif; ?>
										</td>
										<td class="text-center" id="cell-status-<?= htmlspecialchars($row['id']) ?>">
											<?php 
											$statusClass = 'badge-secondary';
											if ($row['status_audit'] === 'Terverifikasi / Sesuai') {
												$statusClass = 'badge-success';
											} else if ($row['status_audit'] === 'Perlu Bukti Tambahan') {
												$statusClass = 'badge-warning';
											} else if ($row['status_audit'] === 'Temuan / Tidak Sesuai') {
												$statusClass = 'badge-danger';
											}
											?>
											<span class="badge <?= $statusClass ?> px-2 py-1 font-weight-bold" style="font-size: 11px;">
												<?= htmlspecialchars($row['status_audit']) ?>
											</span>
											<?php if (!empty($row['audited_by_name'])): ?>
												<div class="small text-muted mt-1" style="font-size: 10px;">
													Oleh: <?= htmlspecialchars($row['audited_by_name']) ?>
												</div>
											<?php endif; ?>
										</td>
										<td class="small text-secondary" id="cell-catatan-<?= htmlspecialchars($row['id']) ?>">
											<?= !empty($row['catatan_audit']) ? htmlspecialchars($row['catatan_audit']) : '<span class="text-muted">-</span>' ?>
											<?php if (!empty($riwayat_temuan[$row['id']])): ?>
												<div class="riwayat-temuan mt-2 pt-1 border-top" style="font-size: 10px;">
													<strong>Riwayat Temuan:</strong>
													<?php foreach ($riwayat_temuan[$row['id']] as $h): ?>
														<div class="mt-1">
															<?= date('d/m/Y H:i', strtotime($h['created_at'])) ?> - <strong><?= htmlspecialchars($h['status_audit']) ?></strong>
															<?php if ($h['catatan'] !== ''): ?><br><?= htmlspecialchars($h['catatan']) ?><?php endif; ?>
															<br><span class="text-muted">Oleh: <?= htmlspecialchars($h['dicatat_oleh_nm']) ?></span>
														</div>
													<?php endforeach; ?>
												</div>
											<?php endif; ?>
										</td>
										<td class="text-center col-aksi-print">
											<?php if ($can_edit && ($posisi_terkunci === '' || strcasecmp(trim($row['posisi']), trim($posisi_terkunci)) !== 0)): ?>
											<button type="button" class="btn btn-xs btn-outline-primary" title="Input Dokumen / Verifikasi Audit" onclick='openModalKinerja(<?= json_encode($row) ?>)'>
												<i class="fas fa-clipboard-check"></i> Audit
											</button>
											<?php else: ?>
											<button type="button" class="btn btn-xs btn-outline-info" title="Lihat Detail Hasil Audit" onclick='openModalKinerja(<?= json_encode($row) ?>)'>
												<i class="fas fa-eye"></i> Detail
											</button>
											<?php endif; ?>
										</td>
										<td class="col-checklist-audit" id="cell-check-<?= htmlspecialchars($row['id']) ?>">
											<?php if ($row['status_audit'] === 'Terverifikasi / Sesuai'): ?>
												<div class="checklist-box selesai" title="Audit Selesai & Sesuai">
													<i class="fas fa-check-circle mr-1"></i> SELESAI
												</div>
											<?php elseif ($row['status_audit'] === 'Temuan / Tidak Sesuai'): ?>
												<div class="checklist-box temuan" title="Ada Temuan / Tidak Sesuai">
													<i class="fas fa-times-circle mr-1"></i> TEMUAN
												</div>
											<?php elseif ($row['status_audit'] === 'Perlu Bukti Tambahan'): ?>
												<div class="checklist-box pending" title="Perlu Bukti Tambahan">
													<i class="fas fa-exclamation-circle mr-1"></i> PENDING
												</div>
											<?php else: ?>
												<div class="checklist-box belum" title="Belum Diaudit">
													<i class="far fa-circle mr-1"></i> BELUM
												</div>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
			<!-- Print Footer Resmi Standar ISO -->
			<?php ob_start(); // Blok tanda tangan: dicetak di lampiran CAPA, atau di LHA jika tidak ada karyawan yang dipilih ?>
				<table style="width: 100%; border: 1.5px solid #000; border-collapse: collapse; text-align: center; font-size: 7.5pt;">
					<thead>
						<?php if (!empty($is_same_auditor_and_head)): ?>
						<tr style="background: #f1f5f9;">
							<th style="width: 50%; border: 1px solid #000; padding: 4px; font-weight: bold;">Yang Diaudit (Auditee)</th>
							<th style="width: 50%; border: 1px solid #000; padding: 4px; font-weight: bold;">Lead Auditor Internal &amp; Atasan Langsung (General Affair)</th>
						</tr>
						<?php else: ?>
						<tr style="background: #f1f5f9;">
							<th style="width: 33.33%; border: 1px solid #000; padding: 4px; font-weight: bold;">Yang Diaudit (Auditee)</th>
							<th style="width: 33.33%; border: 1px solid #000; padding: 4px; font-weight: bold;">Lead Auditor Internal</th>
							<th style="width: 33.33%; border: 1px solid #000; padding: 4px; font-weight: bold;">Disetujui / Mengetahui (Atasan / Head Divisi)</th>
						</tr>
						<?php endif; ?>
					</thead>
					<tbody>
						<tr>
							<!-- 1. Auditee -->
							<td style="height: 72px; width: <?= !empty($is_same_auditor_and_head) ? '50%' : '33.33%' ?>; border: 1px solid #000; vertical-align: bottom; padding: 4px 6px;">
								<div style="font-size: 6.5pt; color: #555; margin-bottom: 2px;">Tanda Tangan:</div>
								<div class="ttd-box-container" style="min-height: 44px; display: flex; align-items: center; justify-content: center;">
									<?php if (!empty($is_auditee_signed) && $has_auditee_ttd): ?>
										<img src="<?= base_url($auditee_ttd) ?>" 
											 class="ttd-stamp-img" 
											 alt="TTD Auditee" 
											 style="max-height: 44px; max-width: 110px; object-fit: contain; margin: 0 auto; display: block;" 
											 onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='block';">
										<div class="ttd-manual-blank" style="height: 40px; display: none;"></div>
									<?php else: ?>
										<div class="ttd-manual-blank" style="height: 40px; display: block;"></div>
									<?php endif; ?>
								</div>
								<div style="font-weight: bold; text-decoration: underline; font-size: 8pt;">
									<?= !empty($selected_pegawai) ? htmlspecialchars($selected_pegawai['nama']) : '( ..................................................... )' ?>
								</div>
								<div style="font-size: 7pt; color: #333; margin-top: 1px;">
									<?= !empty($selected_pegawai) ? htmlspecialchars($selected_pegawai['posisi']) : 'Karyawan / Auditee' ?>
								</div>
								<div style="font-size: 6.5pt; color: #555; margin-top: 2px;">Tgl: <?= !empty($is_auditee_signed) ? date('d / m / Y', strtotime($auditee_signed_at)) : '.... / .... / ........' ?></div>
							</td>

							<?php if (!empty($is_same_auditor_and_head)): ?>
							<!-- 2. Terpadu: Lead Auditor Internal & Atasan Langsung (General Affair) -->
							<td style="height: 72px; width: 50%; border: 1px solid #000; vertical-align: bottom; padding: 4px 6px;">
								<div style="font-size: 6.5pt; color: #555; margin-bottom: 2px;">Tanda Tangan &amp; Cap:</div>
								<div class="ttd-box-container" style="min-height: 44px; display: flex; align-items: center; justify-content: center;">
									<?php if (!empty($auditor_ttd) && $has_auditor_ttd): ?>
										<img src="<?= base_url($auditor_ttd) ?>" 
											 class="ttd-stamp-img" 
											 id="imgTtdHead" 
											 alt="TTD Lead Auditor & Head" 
											 style="max-height: 44px; max-width: 110px; object-fit: contain; margin: 0 auto; display: block;" 
											 onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='block';">
										<div class="ttd-manual-blank" id="blankTtdHead" style="height: 40px; display: none;"></div>
									<?php else: ?>
										<div class="ttd-manual-blank" id="blankTtdHead" style="height: 40px; display: block;"></div>
									<?php endif; ?>
								</div>
								<div style="font-weight: bold; text-decoration: underline; font-size: 8pt;" id="textTtdHeadName">
									<?= htmlspecialchars($lead_auditor_name) ?>
								</div>
								<div style="font-size: 7pt; color: #333; margin-top: 1px;" id="textTtdHeadJabatan">
									Lead Auditor Internal &amp; General Affair
								</div>
								<div style="font-size: 6.5pt; color: #555; margin-top: 2px;" id="textTtdHeadDate">Tgl: <?= $head_date ?></div>
							</td>
							<?php else: ?>
							<!-- 2. Lead Auditor -->
							<td style="height: 72px; width: 33.33%; border: 1px solid #000; vertical-align: bottom; padding: 4px 6px;">
								<div style="font-size: 6.5pt; color: #555; margin-bottom: 2px;">Tanda Tangan:</div>
								<div class="ttd-box-container" style="min-height: 44px; display: flex; align-items: center; justify-content: center;">
									<img src="<?= base_url($auditor_ttd) ?>" 
										 class="ttd-stamp-img" 
										 alt="TTD Lead Auditor" 
										 style="max-height: 44px; max-width: 110px; object-fit: contain; margin: 0 auto; display: block;" 
										 onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='block';">
									<div class="ttd-manual-blank" style="height: 40px; display: none;"></div>
								</div>
								<div style="font-weight: bold; text-decoration: underline; font-size: 8pt;"><?= htmlspecialchars($lead_auditor_name) ?></div>
								<div style="font-size: 7pt; color: #333; margin-top: 1px;"><?= htmlspecialchars($lead_auditor_pos) ?></div>
								<div style="font-size: 6.5pt; color: #555; margin-top: 2px;">Tgl: <?= date('d / m / Y') ?></div>
							</td>

							<!-- 3. Head Divisi / Atasan Langsung -->
							<td style="height: 72px; width: 33.33%; border: 1px solid #000; vertical-align: bottom; padding: 4px 6px;">
								<div style="font-size: 6.5pt; color: #555; margin-bottom: 2px;">Tanda Tangan &amp; Cap:</div>
								<div class="ttd-box-container" style="min-height: 44px; display: flex; align-items: center; justify-content: center;">
									<?php if (!empty($head_ttd) && $has_head_ttd): ?>
										<img src="<?= base_url($head_ttd) ?>" 
											 class="ttd-stamp-img" 
											 id="imgTtdHead" 
											 alt="TTD Atasan / Head Divisi" 
											 style="max-height: 44px; max-width: 110px; object-fit: contain; margin: 0 auto; display: block;" 
											 onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='block';">
										<div class="ttd-manual-blank" id="blankTtdHead" style="height: 40px; display: none;"></div>
									<?php else: ?>
										<div class="ttd-manual-blank" id="blankTtdHead" style="height: 40px; display: block;"></div>
									<?php endif; ?>
								</div>
								<div style="font-weight: bold; text-decoration: underline; font-size: 8pt;" id="textTtdHeadName">
									<?= htmlspecialchars($head_name) ?>
								</div>
								<div style="font-size: 7pt; color: #333; margin-top: 1px;" id="textTtdHeadJabatan">
									<?= htmlspecialchars($head_jabatan) ?>
								</div>
								<div style="font-size: 6.5pt; color: #555; margin-top: 2px;" id="textTtdHeadDate">Tgl: <?= $head_date ?></div>
							</td>
							<?php endif; ?>
						</tr>
					</tbody>
				</table>
			<?php $blok_ttd = ob_get_clean(); ?>
			<div class="print-footer">
				<?php if (empty($selected_pegawai)): ?>
					<?= $blok_ttd ?>
				<?php else: ?>
					<div style="border: 1px solid #000; padding: 5px; text-align: center; font-size: 7.5pt;">Persetujuan dan tanda tangan hasil audit ini ada di Lembar CAPA (Lampiran LHA).</div>
				<?php endif; ?>
				<div style="display: flex; justify-content: space-between; font-size: 6.5pt; color: #666; margin-top: 3px; padding: 0 2px;">
					<span><em>Lembar Hasil Audit (LHA) No. <?= htmlspecialchars($no_surat_audit ?? 'FM-VYM-AUD-01') ?> — Dokumen ini merupakan rekaman mutu resmi Audit Internal PT Visi Yosindo Medikal dan bersifat Rahasia.</em></span>
					<span><em>Formulir FM-VYM-AUD-01 — Sistem Informasi Office (office.visiyosindo.id)</em></span>
				</div>
			</div>
			<?php if (isset($lampiran_capa) && is_array($lampiran_capa)): ?>
			<!-- Lampiran LHA: rekap NCR & CAPA, mulai di halaman baru -->
			<div class="lampiran-capa">
				<div style="text-align: center; font-weight: bold; margin-bottom: 8px;">
					<div>LAMPIRAN LHA No. <?= htmlspecialchars($no_surat_audit ?? '-') ?></div>
					<div>REKAP NCR &amp; CAPA &mdash; <?= htmlspecialchars($selected_pegawai['nama']) ?> (Audit Tahun <?= (int)$selected_year ?>)</div>
				</div>
				<?php if (empty($lampiran_capa)): ?>
					<div style="border: 1px solid #000; padding: 10px; text-align: center;">Tidak ada temuan / lembar CAPA untuk item pada LHA ini.</div>
				<?php else: ?>
					<table class="tabel-lampiran">
						<thead>
							<tr>
								<th style="width: 4%;">No</th>
								<th style="width: 18%;">No. CAPA &amp; Item</th>
								<th style="width: 33%;">Temuan &amp; Akar Masalah (5-Why)</th>
								<th style="width: 35%;">Tindakan Koreksi &amp; Pencegahan</th>
								<th style="width: 10%;">Status</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($lampiran_capa as $i => $c): ?>
							<tr>
								<td style="text-align: center;"><?= $i + 1 ?></td>
								<td><strong><?= htmlspecialchars($c['nomor_capa'] ?? '-') ?></strong><br><?= htmlspecialchars($c['jobdesk'] ?? '-') ?></td>
								<td>
									<strong>Temuan:</strong> <?= htmlspecialchars(($c['catatan_audit'] ?? '') ?: '-') ?><br>
									<strong>5-Why:</strong> <?= htmlspecialchars(($c['akar_masalah'] ?? '') ?: '-') ?>
								</td>
								<td>
									<strong>Koreksi:</strong> <?= htmlspecialchars(($c['tindakan_koreksi'] ?? '') ?: '-') ?><br>
									<strong>Pencegahan:</strong> <?= htmlspecialchars(($c['tindakan_preventif'] ?? '') ?: '-') ?>
								</td>
								<td style="text-align: center;"><strong><?= htmlspecialchars(($c['status_capa'] ?? '') ?: 'OPEN') ?></strong></td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
				<!-- Satu pengesahan untuk hasil audit dan lembar CAPA -->
				<div style="margin-top: 10px; page-break-inside: avoid; break-inside: avoid;">
					<div style="margin-bottom: 4px;">Tanda tangan di bawah ini berlaku untuk hasil audit (LHA) dan lembar CAPA.</div>
					<?= $blok_ttd ?>
				</div>
			</div>
			<script>window.addEventListener('load', function() { window.print(); });</script>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
</div>

<!-- Modal Audit Kinerja & Input Link Dokumen -->
<div class="modal fade" id="modalAuditKinerja" tabindex="-1" role="dialog" aria-labelledby="modalAuditKinerjaLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content" style="border-radius: 12px; overflow: hidden;">
			<div class="modal-header bg-dark text-white">
				<h5 class="modal-title font-weight-bold" id="modalAuditKinerjaLabel">
					<i class="fas fa-clipboard-check text-primary mr-1"></i> Audit Kinerja & Dokumen Pekerjaan
				</h5>
				<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form id="formSaveKinerja" onsubmit="saveKinerjaData(event);">
				<input type="hidden" name="item_id" id="kinerjaItemId">
				<input type="hidden" name="year" id="kinerjaYear" value="<?= $selected_year ?>">

				<div class="modal-body p-4" style="background-color: #f8fafc;">
					<div class="alert alert-warning small" id="kinerjaInfoTerkunci" style="display: none;">
						<i class="fas fa-lock mr-1"></i> Audit Novemby hanya bisa diverifikasi oleh Auditor Silang (Dirangga Madali) dari akunnya sendiri.
					</div>
					<!-- Rincian Jobdesk -->
					<div class="card p-3 mb-3 border bg-white">
						<div class="d-flex justify-content-between align-items-center mb-1">
							<span class="badge badge-primary font-weight-bold px-2 py-1" id="kinerjaBadgeDivisi">Divisi</span>
							<span class="text-muted small">Posisi: <strong id="kinerjaTextPosisi">Posisi</strong></span>
						</div>
						<div class="font-weight-bold text-dark mt-1" id="kinerjaTextJobdesk">
							Jobdesk text...
						</div>
						<div class="small text-muted mt-1 font-italic font-weight-normal" id="kinerjaTextDetailProyek"></div>
					</div>

					<!-- Sasaran Mutu & Target (Referensi Auditor) -->
					<div class="card p-3 mb-3 border bg-white" style="border-left: 4px solid #10b981 !important;">
						<div class="small font-weight-bold text-uppercase text-muted mb-1">
							<i class="fas fa-bullseye text-success mr-1"></i> Sasaran Mutu 2026 &amp; Target Kuantitatif
						</div>
						<div class="font-weight-bold text-dark" id="kinerjaTextSasaranMutu">-</div>
						<div class="small text-muted mt-1" id="kinerjaTextIndikator">-</div>
						<div class="small text-success font-weight-bold mt-1" id="kinerjaTextTarget">-</div>
					</div>

					<!-- Form Input Link Dokumen Pekerjaan -->
					<div class="card p-3 mb-3 border bg-white" style="border-left: 4px solid #3b82f6 !important;">
						<label class="font-weight-bold text-dark mb-1">
							<i class="fas fa-link text-primary mr-1"></i> Link Dokumen Pekerjaan
						</label>
						<p class="small text-muted mb-2">
							Masukkan URL Google Drive, Google Docs, link PDF, SharePoint, atau repository file bukti hasil pekerjaan.
						</p>
						<input type="url" name="link_dokumen" id="kinerjaInputLink" class="form-control" placeholder="https://drive.google.com/... atau https://docs.google.com/...">
					</div>

					<!-- Update Implementasi Realisasi Pekerjaan -->
					<div class="card p-3 mb-3 border bg-white">
						<div class="d-flex justify-content-between align-items-center flex-wrap mb-1" style="gap: 8px;">
							<label class="font-weight-bold text-dark mb-0">
								<i class="fas fa-tasks text-success mr-1"></i> Realisasi Capaian Lapangan
							</label>
							<button type="button" class="btn btn-xs btn-outline-success font-weight-bold" id="btnFetchSyncModal" onclick="fetchSyncForKinerjaModal();" title="Otomatis ambil rangkuman task selesai & laporan mingguan karyawan">
								<i class="fas fa-sync-alt mr-1"></i> Tarik Otomatis dari Task & Laporan
							</button>
						</div>
						<div id="syncModalInfo" class="small text-muted mb-2 font-italic" style="display: none;"></div>
						<textarea name="implementasi" id="kinerjaInputImplementasi" class="form-control" rows="4" placeholder="Uraian realisasi nyata pelaksanaan jobdesk..."></textarea>
					</div>

					<!-- Respons / Bukti Validasi dari Auditee (jika ada temuan) -->
					<div id="cardValidasiAuditee" class="card p-3 mb-3 border bg-white" style="display: none; border-left: 4px solid #8b5cf6 !important;">
						<div class="d-flex justify-content-between align-items-center mb-1">
							<label class="font-weight-bold text-dark mb-0">
								<i class="fas fa-shield-alt mr-1" style="color: #8b5cf6;"></i> Tindak Lanjut / Bukti Validasi Auditee
							</label>
							<span id="badgeStatusValidasi" class="badge badge-info px-2 py-1">Menunggu Verifikasi</span>
						</div>
						<div class="small text-muted mb-2" id="textSubmittedAt"></div>
						<div class="mb-2" id="boxLinkValidasi"></div>
						<div class="small bg-light p-2 rounded border mb-2" id="textCatatanAuditee" style="display: none;">
							<strong>Keterangan Auditee:</strong> <span id="contentCatatanAuditee"></span>
						</div>
						<div class="d-flex align-items-center mt-2" style="gap: 8px;">
							<button type="button" class="btn btn-xs btn-success font-weight-bold" onclick="acceptValidasiAuditee();">
								<i class="fas fa-check-circle mr-1"></i> Terima Validasi (Ubah ke Sesuai)
							</button>
							<button type="button" class="btn btn-xs btn-outline-danger font-weight-bold" onclick="rejectValidasiAuditee();">
								<i class="fas fa-times-circle mr-1"></i> Tolak Validasi (Minta Revisi)
							</button>
						</div>
					</div>

					<!-- Form Verifikasi Auditor -->
					<div class="card p-3 border bg-white" style="border-left: 4px solid #f59e0b !important;">
						<h6 class="font-weight-bold text-warning mb-2" style="color: #b45309 !important;">
							<i class="fas fa-user-shield mr-1"></i> Evaluasi & Verifikasi Auditor
						</h6>
						<div class="row">
							<div class="col-md-6 mb-2">
								<label class="small font-weight-bold text-dark">Status Hasil Audit</label>
								<select name="status_audit" id="kinerjaSelectStatus" class="form-control font-weight-bold">
									<option value="Belum Diaudit">Belum Diaudit</option>
									<option value="Terverifikasi / Sesuai" class="text-success font-weight-bold">Terverifikasi / Sesuai</option>
									<option value="Perlu Bukti Tambahan" class="text-warning font-weight-bold">Perlu Bukti Tambahan</option>
									<option value="Temuan / Tidak Sesuai" class="text-danger font-weight-bold">Temuan / Tidak Sesuai</option>
								</select>
							</div>
							<div class="col-md-6 mb-2">
								<label class="small font-weight-bold text-dark">Catatan Auditor / Temuan</label>
								<textarea name="catatan_audit" id="kinerjaInputCatatan" class="form-control" rows="2" placeholder="Catatan auditor atas bukti dokumen & kinerja..."></textarea>
							</div>
						</div>
					</div>
				</div>

				<div class="modal-footer bg-white border-top">
					<button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
						<i class="fas fa-times"></i> <?= $can_edit ? 'Batal' : 'Tutup' ?>
					</button>
					<?php if ($can_edit): ?>
					<button type="submit" id="btnSubmitKinerja" class="btn btn-primary btn-sm font-weight-bold px-4">
						<i class="fas fa-save mr-1"></i> Simpan Audit & Dokumen
					</button>
					<?php endif; ?>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Persetujuan & TTD Digital Head Divisi -->
<div class="modal fade" id="modalSignHead" tabindex="-1" role="dialog" aria-labelledby="modalSignHeadLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content" style="border-radius: 12px; overflow: hidden;">
			<div class="modal-header bg-primary text-white">
				<h5 class="modal-title font-weight-bold" id="modalSignHeadLabel">
					<i class="fas fa-signature mr-2"></i> Tanda Tangan &amp; Persetujuan Head Divisi
				</h5>
				<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<form id="formSignHead" onsubmit="submitSignHead(event)">
				<div class="modal-body bg-light">
					<input type="hidden" name="pegawai_id" id="signHeadPegawaiId" value="<?= !empty($selected_pegawai) ? htmlspecialchars($selected_pegawai['pengguna_id']) : '' ?>">
					<input type="hidden" name="year" id="signHeadYear" value="<?= $selected_year ?>">

					<div class="card p-3 mb-3 border bg-white shadow-sm">
						<div class="small text-muted text-uppercase font-weight-bold mb-2">Informasi Lembar Audit Karyawan</div>
						<table class="table table-sm table-borderless mb-0" style="font-size: 12px;">
							<tr>
								<td style="width: 130px;" class="font-weight-bold text-secondary">Karyawan (Auditee)</td>
								<td class="font-weight-bold text-dark">: <?= !empty($selected_pegawai) ? htmlspecialchars($selected_pegawai['nama']) : '-' ?></td>
							</tr>
							<tr>
								<td class="font-weight-bold text-secondary">Posisi / Divisi</td>
								<td>: <?= !empty($selected_pegawai) ? htmlspecialchars($selected_pegawai['posisi']) . ' (' . htmlspecialchars($selected_pegawai['divisi']) . ')' : '-' ?></td>
							</tr>
							<tr>
								<td class="font-weight-bold text-secondary">Tahun Evaluasi</td>
								<td>: <?= $selected_year ?></td>
							</tr>
							<tr>
								<td class="font-weight-bold text-secondary">Lead Auditor</td>
								<td>: <?= htmlspecialchars($lead_auditor_name) ?></td>
							</tr>
						</table>
					</div>

				<!-- Dropdown Pilih Pejabat / Pimpinan Penandatangan -->
				<div class="form-group mb-3">
					<label class="font-weight-bold text-dark">
						<i class="fas fa-user-tie text-primary mr-1"></i> Pilih Pejabat / Pimpinan Penandatangan:
					</label>
					<select name="selected_head_id" id="selectHeadSigner" class="form-control font-weight-bold"
					        onchange="onHeadSignerChange(this.value)" required>
						<option value="">-- Pilih Nama Pejabat / Pimpinan --</option>
						<?php foreach ($kandidat_pimpinan as $kp): ?>
						<option value="<?= $kp['pengguna_id'] ?>"
						        data-nama="<?= htmlspecialchars($kp['nama']) ?>"
						        data-jabatan="<?= htmlspecialchars($kp['jabatan']) ?>"
						        data-has-ttd="<?= $kp['has_ttd'] ? '1' : '0' ?>"
						        data-ttd-url="<?= $kp['has_ttd'] ? base_url('uploads/file_karyawan/ttd/ttd_' . $kp['pengguna_id'] . '.png') : '' ?>">
							<?= htmlspecialchars($kp['nama']) ?> — <?= htmlspecialchars($kp['jabatan']) ?>
							<?= !$kp['has_ttd'] ? ' (⚠ Belum ada TTD digital)' : '' ?>
						</option>
						<?php endforeach; ?>
					</select>
					<input type="hidden" name="selected_head_name" id="hiddenHeadSignerName" value="">
					<small class="text-muted">Pilih pejabat yang akan menandatangani lembar audit ini sebagai persetujuan Head / Pimpinan.</small>
				</div>
				<!-- Preview TTD Pejabat yang Dipilih -->
				<div id="previewSignerBox" class="card p-3 mb-3 border bg-white shadow-sm text-center" style="display: none;">
					<label class="font-weight-bold small text-dark mb-1 d-block">
						<i class="fas fa-stamp text-success mr-1"></i> Preview Tanda Tangan Digital Pejabat yang Dipilih:
					</label>
					<div class="p-2 border rounded bg-light d-flex align-items-center justify-content-center" style="min-height: 70px;">
						<img id="imgPreviewSigner" src="" alt="TTD"
						     style="max-height: 60px; max-width: 160px; object-fit: contain;"
						     onerror="this.style.display='none'; document.getElementById('warningNoTtdSigner').style.display='flex';">
						<div id="warningNoTtdSigner" class="text-warning small font-weight-bold align-items-center" style="display: none;">
							<i class="fas fa-exclamation-triangle mr-1"></i>
							TTD digital pejabat ini belum ada di sistem. Kolom TTD akan tampil kosong bergaris pada lembar cetak.
						</div>
					</div>
					<div id="textPreviewSignerName" class="font-weight-bold text-dark mt-2" style="font-size: 13px;"></div>
					<div id="textPreviewSignerJabatan" class="small text-muted"></div>
				</div>

					<div class="form-group mb-0">
						<label class="font-weight-bold small text-dark">Catatan / Arahan Head Divisi (Opsional):</label>
						<textarea name="catatan_head" id="inputCatatanHead" class="form-control" rows="2" placeholder="Catatan evaluasi, saran perbaikan, atau instruksi tindak lanjut..."></textarea>
					</div>
				</div>

				<div class="modal-footer bg-white border-top">
					<button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
						<i class="fas fa-times mr-1"></i> Batal
					</button>
					<button type="submit" id="btnSubmitSignHead" class="btn btn-primary btn-sm font-weight-bold px-3">
						<i class="fas fa-check-circle mr-1"></i> Setujui &amp; Tanda Tangani Digital
					</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
	const divTreeData = <?= json_encode($div_tree) ?>;
	let currentKinerjaRow = null;

	function updatePosisiDropdown() {
		const divSelect = document.getElementById('filterDivisi');
		const posSelect = document.getElementById('filterPosisi');
		const chosenDiv = divSelect.value;

		posSelect.innerHTML = '<option value="all">-- Semua Posisi --</option>';

		if (chosenDiv === 'all') {
			for (const div in divTreeData) {
				divTreeData[div].forEach(pos => {
					const opt = document.createElement('option');
					opt.value = pos;
					opt.textContent = pos + ' (' + div + ')';
					posSelect.appendChild(opt);
				});
			}
		} else if (divTreeData[chosenDiv]) {
			divTreeData[chosenDiv].forEach(pos => {
				const opt = document.createElement('option');
				opt.value = pos;
				opt.textContent = pos;
				posSelect.appendChild(opt);
			});
		}
	}

	const canEditKinerja = <?= $can_edit ? 'true' : 'false' ?>;

	const posisiTerkunci = <?= json_encode(strtolower(trim($posisi_terkunci))) ?>;

	function openModalKinerja(row) {
		currentKinerjaRow = row;
		// Akun Novemby / General Affair hanya bisa melihat audit milik Novemby
		const terkunci = posisiTerkunci !== '' && (row.posisi || '').trim().toLowerCase() === posisiTerkunci;
		document.getElementById('kinerjaInfoTerkunci').style.display = terkunci ? 'block' : 'none';
		document.querySelectorAll('#formSaveKinerja input, #formSaveKinerja select, #formSaveKinerja textarea, #formSaveKinerja button:not([data-dismiss])').forEach(el => { el.disabled = terkunci; });
		document.getElementById('kinerjaItemId').value = row.id;
		document.getElementById('kinerjaYear').value = row.year || '<?= $selected_year ?>';

		document.getElementById('kinerjaBadgeDivisi').textContent = row.divisi;
		document.getElementById('kinerjaTextPosisi').textContent = row.posisi;
		document.getElementById('kinerjaTextJobdesk').textContent = row.jobdesk;
		const elDetail = document.getElementById('kinerjaTextDetailProyek');
		if (elDetail) {
			elDetail.textContent = row.detail_proyek ? ('Proyek: ' + row.detail_proyek) : '';
		}

		// Sasaran Mutu referensi auditor
		document.getElementById('kinerjaTextSasaranMutu').textContent = row.sasaran_mutu || '-';
		document.getElementById('kinerjaTextIndikator').textContent = row.indikator_keberhasilan || '-';
		
		let targetText = '-';
		if (row.metode_pengukuran) {
			targetText = 'Target: ' + row.metode_pengukuran;
			if (row.keterangan) targetText += ' (' + row.keterangan + ')';
		} else if (row.keterangan) {
			targetText = 'Target: ' + row.keterangan;
		}
		document.getElementById('kinerjaTextTarget').textContent = targetText;

		document.getElementById('kinerjaInputLink').value = row.link_dokumen || '';
		document.getElementById('kinerjaInputImplementasi').value = row.implementasi || '';
		document.getElementById('kinerjaSelectStatus').value = row.status_audit || 'Belum Diaudit';
		document.getElementById('kinerjaInputCatatan').value = row.catatan_audit || '';

		const syncInfo = document.getElementById('syncModalInfo');
		if (syncInfo) {
			syncInfo.style.display = 'none';
			syncInfo.textContent = '';
		}

		// Ambil data validasi dari auditee (jika pernah submit temuan)
		const cardVal = document.getElementById('cardValidasiAuditee');
		if (cardVal) {
			cardVal.style.display = 'none';
			fetch('<?= base_url('audit/get_validasi_item') ?>?item_id=' + encodeURIComponent(row.id) + '&year=' + encodeURIComponent(row.year || '<?= $selected_year ?>'))
				.then(r => r.json())
				.then(res => {
					if (res && res.success && res.validasi) {
						const v = res.validasi;
						cardVal.style.display = 'block';
						document.getElementById('badgeStatusValidasi').textContent = v.status_validasi || 'Menunggu Verifikasi';
						document.getElementById('textSubmittedAt').textContent = v.submitted_at ? ('Dikirim pada: ' + v.submitted_at) : '';

						const links = v.links || [];
						const boxLink = document.getElementById('boxLinkValidasi');
						boxLink.style.display = links.length ? 'block' : 'none';
						boxLink.innerHTML = links.map((link, n) => `
							<div class="d-flex align-items-center mb-1" style="gap: 8px;">
								<a href="${/^https?:/i.test(link) ? escapeHtml(link) : '#'}" target="_blank" rel="noopener" class="btn btn-xs btn-primary font-weight-bold text-nowrap">
									<i class="fas fa-external-link-alt mr-1"></i> Buka Link Bukti${links.length > 1 ? ' ' + (n + 1) : ' dari Auditee'}
								</a>
								<span class="small text-muted text-truncate" title="${escapeHtml(link)}">${escapeHtml(link)}</span>
							</div>`).join('');

						const catBox = document.getElementById('textCatatanAuditee');
						if (v.catatan_auditee) {
							catBox.style.display = 'block';
							document.getElementById('contentCatatanAuditee').textContent = v.catatan_auditee;
						} else {
							catBox.style.display = 'none';
						}
					}
				})
				.catch(() => {});
		}

		$('#modalAuditKinerja').modal('show');
	}

	function acceptValidasiAuditee() {
		document.getElementById('kinerjaSelectStatus').value = 'Terverifikasi / Sesuai';
		const catatan = document.getElementById('kinerjaInputCatatan');
		if (catatan && !catatan.value.includes('[Validasi auditee diterima]')) {
			catatan.value = (catatan.value ? catatan.value + '\n' : '') + '[Validasi auditee diterima]';
		}

		const fd = new FormData();
		fd.append('item_id', document.getElementById('kinerjaItemId').value);
		fd.append('year', document.getElementById('kinerjaYear').value);
		fd.append('status_reverifikasi', 'Diterima Auditor');
		fd.append('catatan_reverifikasi', 'Bukti validasi auditee telah diverifikasi dan diterima.');
		fetch('<?= base_url('audit/save_reverifikasi') ?>', { method: 'POST', body: fd });

		if (typeof Swal !== 'undefined') {
			Swal.fire({
				icon: 'success',
				title: 'Status Diubah ke Terverifikasi',
				text: 'Status hasil audit telah diubah ke "Terverifikasi / Sesuai". Klik "Simpan Audit & Dokumen" untuk menyimpan final.',
				timer: 2500,
				showConfirmButton: false
			});
		} else {
			alert('Status hasil audit telah diubah ke Terverifikasi / Sesuai. Silakan klik Simpan Audit & Dokumen.');
		}
	}

	function rejectValidasiAuditee() {
		document.getElementById('kinerjaSelectStatus').value = 'Temuan / Tidak Sesuai';
		const catatan = document.getElementById('kinerjaInputCatatan');
		if (catatan && !catatan.value.includes('[Perlu revisi bukti validasi]')) {
			catatan.value = (catatan.value ? catatan.value + '\n' : '') + '[Perlu revisi bukti validasi]';
		}

		const fd = new FormData();
		fd.append('item_id', document.getElementById('kinerjaItemId').value);
		fd.append('year', document.getElementById('kinerjaYear').value);
		fd.append('status_reverifikasi', 'Ditolak Auditor');
		fd.append('catatan_reverifikasi', 'Bukti validasi ditolak / masih belum memenuhi kriteria.');
		fetch('<?= base_url('audit/save_reverifikasi') ?>', { method: 'POST', body: fd });

		if (typeof Swal !== 'undefined') {
			Swal.fire({
				icon: 'warning',
				title: 'Validasi Ditolak',
				text: 'Status validasi ditolak. Masukkan catatan temuan dan klik Simpan Audit & Dokumen.',
				timer: 2500,
				showConfirmButton: false
			});
		} else {
			alert('Validasi auditee ditolak. Silakan tambahkan catatan dan klik Simpan Audit & Dokumen.');
		}
	}

	function fetchSyncForKinerjaModal() {
		if (!currentKinerjaRow) return;
		const btn = document.getElementById('btnFetchSyncModal');
		const syncInfo = document.getElementById('syncModalInfo');
		const originalText = btn.innerHTML;
		btn.disabled = true;
		btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menarik Data...';

		const formData = new FormData();
		formData.append('tahun', currentKinerjaRow.year || '<?= $selected_year ?>');
		formData.append('item_id', currentKinerjaRow.id);
		formData.append('jobdesk', currentKinerjaRow.jobdesk || '');
		formData.append('posisi', currentKinerjaRow.posisi || '');

		fetch('<?= base_url('sasaran_mutu/ajax_sync_item') ?>', {
			method: 'POST',
			body: formData
		})
		.then(res => res.json())
		.then(res => {
			btn.disabled = false;
			btn.innerHTML = originalText;
			if (res.status === 'success' && res.data) {
				const impEl = document.getElementById('kinerjaInputImplementasi');
				const linkEl = document.getElementById('kinerjaInputLink');

				if (res.data.compiled_impl) {
					if (!impEl.value.trim()) {
						impEl.value = res.data.compiled_impl;
					} else if (!impEl.value.includes(res.data.compiled_impl.substring(0, 30))) {
						impEl.value = impEl.value + "\n\n" + res.data.compiled_impl;
					}
				}

				if (res.data.compiled_link && !linkEl.value.trim()) {
					linkEl.value = res.data.compiled_link;
				}

				if (syncInfo) {
					syncInfo.style.display = 'block';
					syncInfo.innerHTML = `<span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Ditemukan ${res.data.task_count} Task Selesai & ${res.data.laporan_count} Laporan Mingguan Terkait. Data berhasil ditarik ke form!</span>`;
				}
			} else {
				if (syncInfo) {
					syncInfo.style.display = 'block';
					syncInfo.innerHTML = `<span class="text-warning"><i class="fas fa-info-circle mr-1"></i> Belum ada rekam jejak task / laporan terkait untuk jobdesk ini.</span>`;
				}
			}
		})
		.catch(err => {
			btn.disabled = false;
			btn.innerHTML = originalText;
			alert('Gagal mengambil data sinkronisasi.');
		});
	}

	function triggerSyncAllActivities() {
		if (!confirm('Apakah Anda yakin ingin menarik data implementasi dan link dokumen dari semua Task Proyek & Laporan Mingguan secara massal ke Audit Kinerja?')) {
			return;
		}

		const btn = document.getElementById('btnSyncAllActivities');
		if (btn) {
			btn.disabled = true;
			btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mensinkronkan...';
		}

		const formData = new FormData();
		formData.append('tahun', '<?= $selected_year ?>');
		formData.append('divisi', '<?= $selected_div ?>');
		formData.append('posisi', '<?= $selected_pos ?>');

		fetch('<?= base_url('audit/sync_all_activities') ?>', {
			method: 'POST',
			body: formData
		})
		.then(res => res.json())
		.then(res => {
			if (btn) {
				btn.disabled = false;
				btn.innerHTML = '<i class="fas fa-sync-alt mr-1"></i> Tarik Sinkronisasi Task & Laporan';
			}
			if (res.status === 'success') {
				if (typeof Swal !== 'undefined') {
					Swal.fire({
						icon: 'success',
						title: 'Sinkronisasi Selesai!',
						text: res.message,
						confirmButtonText: 'Segarkan Halaman'
					}).then(() => {
						location.reload();
					});
				} else {
					alert(res.message);
					location.reload();
				}
			} else {
				alert(res.message || 'Gagal melakukan sinkronisasi.');
			}
		})
		.catch(err => {
			if (btn) {
				btn.disabled = false;
				btn.innerHTML = '<i class="fas fa-sync-alt mr-1"></i> Tarik Sinkronisasi Task & Laporan';
			}
			alert('Terjadi kesalahan saat memproses sinkronisasi massal.');
		});
	}

	function kirimNotifTemuan(btn) {
		if (!confirm('Kirim notifikasi temuan yang belum divalidasi ke akun Office ' + btn.dataset.nama + '?')) return;

		const fd = new FormData();
		fd.append('pegawai_id', btn.dataset.pegawaiId);
		fd.append('year', '<?= (int)$selected_year ?>');
		btn.disabled = true;

		fetch('<?= base_url('audit/kirim_notif_temuan') ?>', { method: 'POST', body: fd })
			.then(res => res.json())
			.then(res => {
				if (typeof Swal !== 'undefined') {
					Swal.fire({ icon: res.success ? 'success' : 'info', title: res.success ? 'Terkirim!' : 'Belum Terkirim', text: res.message });
				} else {
					alert(res.message);
				}
			})
			.catch(() => alert('Terjadi kesalahan koneksi.'))
			.finally(() => { btn.disabled = false; });
	}

	function saveKinerjaData(e) {
		e.preventDefault();
		const btn = document.getElementById('btnSubmitKinerja');
		btn.disabled = true;
		btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

		const form = document.getElementById('formSaveKinerja');
		const formData = new FormData(form);

		fetch('<?= base_url('audit/save_kinerja') ?>', {
			method: 'POST',
			body: formData
		})
		.then(res => res.json())
		.then(data => {
			btn.disabled = false;
			btn.innerHTML = '<i class="fas fa-save mr-1"></i> Simpan Audit & Dokumen';

			if (data.status === 'success') {
				const itemId = formData.get('item_id');
				const linkVal = formData.get('link_dokumen');
				const statusVal = formData.get('status_audit');
				const catatanVal = formData.get('catatan_audit');
				const impVal = formData.get('implementasi');

				// Update Link DOM
				const linkCell = document.getElementById('cell-link-' + itemId);
				if (linkCell) {
					if (linkVal) {
						linkCell.innerHTML = `
							<a href="${escapeHtml(linkVal)}" target="_blank" class="doc-link-btn" title="Buka Dokumen Bukti Pekerjaan">
								<i class="fas fa-external-link-alt text-primary"></i>
								<span>Buka Dokumen Pekerjaan</span>
							</a>
							<div class="text-truncate small text-muted mt-1" style="max-width: 190px;" title="${escapeHtml(linkVal)}">
								${escapeHtml(linkVal)}
							</div>
						`;
					} else {
						linkCell.innerHTML = '<span class="badge badge-light text-muted border font-weight-normal"><i class="fas fa-link-slash"></i> Belum ada link dokumen</span>';
					}
				}

				// Update Implementasi DOM
				const impCell = document.getElementById('imp-kinerja-' + itemId);
				if (impCell && impVal) {
					impCell.innerHTML = '<span class="text-dark small">' + escapeHtml(impVal) + '</span>';
				}

				// Update Status DOM
				const statusCell = document.getElementById('cell-status-' + itemId);
				if (statusCell) {
					let sClass = 'badge-secondary';
					if (statusVal === 'Terverifikasi / Sesuai') sClass = 'badge-success';
					else if (statusVal === 'Perlu Bukti Tambahan') sClass = 'badge-warning';
					else if (statusVal === 'Temuan / Tidak Sesuai') sClass = 'badge-danger';

					statusCell.innerHTML = `<span class="badge ${sClass} px-2 py-1 font-weight-bold" style="font-size: 11px;">${escapeHtml(statusVal)}</span>`;
				}

				// Update Checklist DOM
				const checkCell = document.getElementById('cell-check-' + itemId);
				if (checkCell) {
					if (statusVal === 'Terverifikasi / Sesuai') {
						checkCell.innerHTML = '<div class="checklist-box selesai" title="Audit Selesai & Sesuai"><i class="fas fa-check-circle mr-1"></i> SELESAI</div>';
					} else if (statusVal === 'Temuan / Tidak Sesuai') {
						checkCell.innerHTML = '<div class="checklist-box temuan" title="Ada Temuan / Tidak Sesuai"><i class="fas fa-times-circle mr-1"></i> TEMUAN</div>';
					} else if (statusVal === 'Perlu Bukti Tambahan') {
						checkCell.innerHTML = '<div class="checklist-box pending" title="Perlu Bukti Tambahan"><i class="fas fa-exclamation-circle mr-1"></i> PENDING</div>';
					} else {
						checkCell.innerHTML = '<div class="checklist-box belum" title="Belum Diaudit"><i class="far fa-circle mr-1"></i> BELUM</div>';
					}
				}

				// Update Catatan DOM
				const catCell = document.getElementById('cell-catatan-' + itemId);
				if (catCell) {
					const riwayat = catCell.querySelector('.riwayat-temuan');
					catCell.textContent = catatanVal || '-';
					if (riwayat) catCell.appendChild(riwayat);
				}

				$('#modalAuditKinerja').modal('hide');

				if (typeof Swal !== 'undefined') {
					Swal.fire({
						icon: 'success',
						title: 'Berhasil!',
						text: data.message,
						timer: 1800,
						showConfirmButton: false
					});
				} else {
					alert(data.message);
				}
			} else {
				alert(data.message || 'Gagal menyimpan.');
			}
		})
		.catch(err => {
			btn.disabled = false;
			btn.innerHTML = '<i class="fas fa-save mr-1"></i> Simpan Audit & Dokumen';
			console.error(err);
			alert('Terjadi kesalahan koneksi.');
		});
	}

	function filterMyWorkKinerja(jabatan) {
		if (!jabatan) return;
		const qInput = document.getElementById('filterKinerjaQuery');
		if (qInput) {
			qInput.value = jabatan;
			document.getElementById('formFilterKinerja').submit();
		}
	}

	function onPegawaiFilterChange(pegId) {
		const form = document.getElementById('formFilterKinerja');
		if (!form) return;
		if (pegId) {
			// Otomatis submit saat pegawai dipilih dari dropdown filter
			form.submit();
		} else {
			// Jika memilih semua / kosong, reset pegawai_id
			form.submit();
		}
	}

	let activeDivisiFilter = 'all';
	let activeStatusFilter = 'all';

	function filterByDivisiPill(divName, el) {
		activeDivisiFilter = (divName || 'all').toLowerCase();
		document.querySelectorAll('.divisi-pill').forEach(pill => pill.classList.remove('active'));
		if (el) el.classList.add('active');
		applyPegawaiFilters();
	}

	function filterByStatusPill(statusCode, el) {
		activeStatusFilter = (statusCode || 'all').toLowerCase();
		document.querySelectorAll('.status-pill').forEach(pill => pill.classList.remove('active'));
		if (el) el.classList.add('active');
		applyPegawaiFilters();
	}

	function filterPegawaiGrid() {
		applyPegawaiFilters();
	}

	function applyPegawaiFilters() {
		const input = document.getElementById('quickSearchPegawai');
		const search = input ? input.value.toLowerCase().trim() : '';
		const items = document.querySelectorAll('.pegawai-card-item');

		items.forEach(item => {
			const nama = item.getAttribute('data-nama') || '';
			const posisi = item.getAttribute('data-posisi') || '';
			const divisi = item.getAttribute('data-divisi') || '';
			const status = item.getAttribute('data-status') || '';

			const matchSearch = (!search || nama.includes(search) || posisi.includes(search) || divisi.includes(search));
			const matchDiv = (activeDivisiFilter === 'all' || divisi === activeDivisiFilter || divisi.includes(activeDivisiFilter));
			const matchStatus = (activeStatusFilter === 'all' || status === activeStatusFilter);

			if (matchSearch && matchDiv && matchStatus) {
				item.style.display = '';
			} else {
				item.style.display = 'none';
			}
		});
	}

	function escapeHtml(text) {
		if (!text) return '';
		return text
			.replace(/&/g, "&amp;")
			.replace(/</g, "&lt;")
			.replace(/>/g, "&gt;")
			.replace(/"/g, "&quot;")
			.replace(/'/g, "&#039;");
	}

	function toggleDigitalSignature(enable) {
		if (enable) {
			document.body.classList.remove('hide-ttd-digital');
		} else {
			document.body.classList.add('hide-ttd-digital');
		}
	}

	const defaultHeadSignerId = '<?= !empty($default_head_id) ? $default_head_id : '' ?>';

	function openModalSignHead() {
		// Set otomatis ke atasan langsung karyawan jika ada di dropdown
		const sel = document.getElementById('selectHeadSigner');
		if (sel) {
			if (defaultHeadSignerId && sel.querySelector('option[value="' + defaultHeadSignerId + '"]')) {
				sel.value = defaultHeadSignerId;
				onHeadSignerChange(defaultHeadSignerId);
			} else {
				sel.value = '';
				const preview = document.getElementById('previewSignerBox');
				if (preview) preview.style.display = 'none';
			}
		}
		$('#modalSignHead').modal('show');
	}

	function onHeadSignerChange(val) {
		const sel   = document.getElementById('selectHeadSigner');
		const opt   = sel.options[sel.selectedIndex];
		const nama    = opt ? (opt.getAttribute('data-nama') || '') : '';
		const jabatan = opt ? (opt.getAttribute('data-jabatan') || '') : '';
		const hasTtd  = opt ? opt.getAttribute('data-has-ttd') === '1' : false;
		const ttdUrl  = opt ? (opt.getAttribute('data-ttd-url') || '') : '';

		document.getElementById('hiddenHeadSignerName').value = nama;

		const previewBox = document.getElementById('previewSignerBox');
		if (!val) {
			previewBox.style.display = 'none';
			return;
		}
		previewBox.style.display = 'block';

		const imgEl  = document.getElementById('imgPreviewSigner');
		const warnEl = document.getElementById('warningNoTtdSigner');
		const nameEl = document.getElementById('textPreviewSignerName');
		const jabEl  = document.getElementById('textPreviewSignerJabatan');

		if (hasTtd) {
			imgEl.src          = ttdUrl;
			imgEl.style.display = 'block';
			warnEl.style.display = 'none';
		} else {
			imgEl.src           = '';
			imgEl.style.display = 'none';
			warnEl.style.display = 'flex';
		}
		if (nameEl) nameEl.textContent = nama;
		if (jabEl)  jabEl.textContent  = jabatan;
	}

	function submitSignHead(e) {
		e.preventDefault();

		// Validasi: harus memilih pejabat penandatangan dari dropdown
		const selectedHeadId = document.getElementById('selectHeadSigner').value;
		if (!selectedHeadId) {
			alert('⚠ Silakan pilih nama pejabat / pimpinan yang akan menandatangani terlebih dahulu.');
			return;
		}

		const btn = document.getElementById('btnSubmitSignHead');
		const origText = btn.innerHTML;
		btn.disabled = true;
		btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan TTD...';

		const form = document.getElementById('formSignHead');
		const fd = new FormData(form);

		fetch('<?= base_url('audit/save_approval_head') ?>', {
			method: 'POST',
			body: fd
		})
		.then(res => res.json())
		.then(res => {
			btn.disabled = false;
			btn.innerHTML = origText;

			if (res.status === 'success') {
				$('#modalSignHead').modal('hide');

				// Update banner status
				const cardStatus = document.getElementById('cardApprovalHeadStatus');
				if (cardStatus) {
					cardStatus.style.border = '1px solid #86efac';
					cardStatus.style.background = '#f0fdf4';
				}
				const iconStatus = document.getElementById('iconHeadApprovalStatus');
				if (iconStatus) {
					iconStatus.className = 'mr-3 text-success';
					iconStatus.innerHTML = '<i class="fas fa-check-circle fa-2x"></i>';
				}
				const titleStatus = document.getElementById('titleHeadApprovalStatus');
				if (titleStatus) {
					titleStatus.className = 'font-weight-bold text-success';
					titleStatus.textContent = 'Lembar Audit Kinerja Telah Disetujui Head Divisi';
				}
				const descStatus = document.getElementById('textHeadApprovalDesc');
				if (descStatus) {
					descStatus.innerHTML = 'Ditandatangani secara digital oleh <strong class="text-dark">' + escapeHtml(res.head_user_name) + '</strong> pada <span class="text-dark">' + res.head_signed_at + '</span>';
				}

				const btnOpen = document.getElementById('btnOpenSignHead');
				if (btnOpen) btnOpen.style.display = 'none';
				const btnBatal = document.getElementById('btnBatalSignHead');
				if (btnBatal) btnBatal.style.display = 'inline-block';

				// Kolom TTD di lembar cetak baru memuat gambar setelah halaman dimuat ulang
				setTimeout(() => window.location.reload(), 2000);

				// Update signature area at print-footer
				const imgHead = document.getElementById('imgTtdHead');
				if (imgHead) {
					imgHead.src = res.ttd_url;
					imgHead.style.display = 'block';
				}
				const blankHead = document.getElementById('blankTtdHead');
				if (blankHead) blankHead.style.display = 'none';

				const nameHead = document.getElementById('textTtdHeadName');
				if (nameHead) nameHead.textContent = res.head_user_name;
				if (res.head_user_jabatan) {
					const jabHead = document.getElementById('textTtdHeadJabatan');
					if (jabHead) jabHead.textContent = res.head_user_jabatan;
				}
				const dateHead = document.getElementById('textTtdHeadDate');
				if (dateHead) dateHead.textContent = 'Tgl: ' + res.head_signed_at;

				if (typeof Swal !== 'undefined') {
					Swal.fire({
						icon: 'success',
						title: 'Tanda Tangan Berhasil Disematkan',
						text: res.message,
						timer: 2000,
						showConfirmButton: false
					});
				} else {
					alert(res.message);
				}
			} else {
				if (typeof Swal !== 'undefined') {
					Swal.fire({ icon: 'error', title: 'Gagal', text: res.message || 'Terjadi kesalahan sistem.' });
				} else {
					alert(res.message || 'Terjadi kesalahan');
				}
			}
		})
		.catch(err => {
			btn.disabled = false;
			btn.innerHTML = origText;
			alert('Terjadi kesalahan jaringan.');
		});
	}

	<?php if (!empty($selected_pegawai) && (string)$selected_pegawai['pengguna_id'] === (string)$current_user_id): ?>
	function ttdAuditee(btn) {
		if (!confirm('Saya sudah membaca hasil audit kinerja tahun <?= $selected_year ?> dan menyetujuinya. Tanda tangan saya akan dicantumkan di Lembar CAPA (Lampiran LHA).')) return;
		btn.disabled = true;

		const fd = new FormData();
		fd.append('year', '<?= $selected_year ?>');
		fd.append('hasil_hash', '<?= $selected_pegawai['hasil_hash'] ?>');

		fetch('<?= base_url('audit/save_ttd_auditee') ?>', { method: 'POST', body: fd })
			.then(res => res.json())
			.then(res => {
				alert(res.message);
				if (res.success) window.location.reload();
				else btn.disabled = false;
			})
			.catch(() => { btn.disabled = false; alert('Terjadi kesalahan jaringan.'); });
	}
	<?php endif; ?>

	function batalSignHead(pegawaiId) {
		if (!confirm('Apakah Anda yakin ingin membatalkan tanda tangan / persetujuan Head Divisi untuk karyawan ini?')) {
			return;
		}

		const fd = new FormData();
		fd.append('pegawai_id', pegawaiId);
		fd.append('year', '<?= $selected_year ?>');

		fetch('<?= base_url('audit/batal_approval_head') ?>', {
			method: 'POST',
			body: fd
		})
		.then(res => res.json())
		.then(res => {
			if (res.status === 'success') {
				window.location.reload();
			} else {
				alert(res.message || 'Gagal membatalkan');
			}
		})
		.catch(() => alert('Terjadi kesalahan jaringan'));
	}
</script>
