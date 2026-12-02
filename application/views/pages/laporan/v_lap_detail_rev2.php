<?php
if (!function_exists('lap_limit_text')) {
    function lap_limit_text($str, $n = 100)
    {
        $str = (string)$str;
        if ($str === '') return '';
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            return (mb_strlen($str) <= $n) ? $str : mb_substr($str, 0, $n) . '...';
        }
        return (strlen($str) <= $n) ? $str : substr($str, 0, $n) . '...';
    }
}
?><!-- 
	Create by KURNIAWAN  
	12-06-2025
-->

<header class="page-header">
	<h2><i class="fas fa-clipboard-list"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>
</header>

<style>
    table.table-bordered, 
    table.table-bordered th, 
    table.table-bordered td {
        border: 1px solid #666 !important;
    }


		table.striped tbody tr:nth-child(odd) {
			background-color: #f0f0f0;
		}
		table.striped tbody tr:nth-child(even) {
			background-color: #ffffff; 
		}

  @media (min-width: 768px) {
    .modal-dialog.modal-custom {
      max-width: 800px; /* Ubah ini sesuai kebutuhan (default Bootstrap = 500px) */
    }
  }
  .laporan-card {
    border-radius: 12px;
    border: 1px solid #eef2f6;
    background: #ffffff;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
  }
  .score-badge {
    display: inline-flex;
    align-items: center;
    border-radius: 6px;
    font-size: 11.5px;
    overflow: hidden;
    border: 1px solid;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
  }
  .score-badge:hover {
    transform: translateY(-1px);
    box-shadow: 0 3px 6px rgba(0,0,0,0.06);
  }
  .score-badge .score-range {
    padding: 4px 8px;
    font-weight: 700;
    font-family: 'Inter', sans-serif;
  }
  .score-badge .score-label {
    padding: 4px 8px;
    font-weight: 600;
  }

  .badge-istimewa { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
  .badge-istimewa .score-range { background: #10b981; color: #ffffff; }

  .badge-sangat-baik { background: #f0fdfa; border-color: #99f6e4; color: #115e59; }
  .badge-sangat-baik .score-range { background: #0d9488; color: #ffffff; }

  .badge-baik { background: #f0f9ff; border-color: #bae6fd; color: #075985; }
  .badge-baik .score-range { background: #0284c7; color: #ffffff; }

  .badge-cukup-baik { background: #eef2ff; border-color: #c7d2fe; color: #3730a3; }
  .badge-cukup-baik .score-range { background: #6366f1; color: #ffffff; }

  .badge-cukup { background: #fffbeb; border-color: #fde68a; color: #92400e; }
  .badge-cukup .score-range { background: #f59e0b; color: #ffffff; }

  .badge-kurang { background: #fff7ed; border-color: #fed7aa; color: #9a3412; }
  .badge-kurang .score-range { background: #ea580c; color: #ffffff; }

  .badge-kurang-sekali { background: #fff1f2; border-color: #fecdd3; color: #9f1239; }
  .badge-kurang-sekali .score-range { background: #e11d48; color: #ffffff; }

  /* Custom Week Dropdown Styling */
  .custom-week-dropdown .dropdown-toggle {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      transition: all 0.2s ease;
  }
  .custom-week-dropdown .dropdown-toggle:hover,
  .custom-week-dropdown.show .dropdown-toggle {
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15) !important;
      background: #f8fafc;
  }
  .custom-week-dropdown .dropdown-toggle::after {
      display: none !important;
  }
  .custom-week-dropdown.show .dropdown-arrow {
      transform: rotate(180deg);
  }
  .dropdown-arrow {
      transition: transform 0.2s ease;
  }
  .custom-week-menu {
      border-radius: 12px;
      border: 1px solid #e2e8f0;
      box-shadow: 0 12px 30px -4px rgba(15, 23, 42, 0.12), 0 4px 6px -2px rgba(15, 23, 42, 0.04);
      padding: 0;
      min-width: 320px;
      max-width: 360px;
      margin-top: 6px;
      animation: weekDropdownIn 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
      transform-origin: top right;
      overflow: hidden;
  }
  @keyframes weekDropdownIn {
      from {
          opacity: 0;
          transform: scale(0.97) translateY(-6px);
      }
      to {
          opacity: 1;
          transform: scale(1) translateY(0);
      }
  }
  .custom-week-scroll {
      max-height: 290px;
      overflow-y: auto;
      padding: 6px;
  }
  .custom-week-scroll::-webkit-scrollbar {
      width: 6px;
  }
  .custom-week-scroll::-webkit-scrollbar-track {
      background: #f1f5f9;
      border-radius: 4px;
  }
  .custom-week-scroll::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 4px;
  }
  .custom-week-scroll::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
  }
  .custom-week-item {
      padding: 8px 12px;
      border-radius: 8px;
      margin-bottom: 3px;
      transition: all 0.15s ease;
      color: #334155;
      border-left: 3px solid transparent;
      display: block;
      text-decoration: none !important;
  }
  .custom-week-item:hover {
      background: #f1f5f9;
      color: #0f172a;
      border-left-color: #3b82f6;
      transform: translateX(2px);
  }
  .custom-week-item.active {
      background: #eff6ff !important;
      color: #1d4ed8 !important;
      border-left-color: #2563eb;
  }
  .custom-week-item .week-title {
      font-size: 12.5px;
      font-weight: 700;
      line-height: 1.3;
  }
  .custom-week-item .week-dates {
      font-size: 11px;
      color: #64748b;
      margin-top: 2px;
  }
  /* Clean, Neat, Responsive Table Styling */
  .table-responsive,
  .custom-table-scroll {
      width: 100% !important;
      max-width: 100% !important;
      overflow-x: auto !important;
      overflow-y: hidden !important;
      -webkit-overflow-scrolling: touch !important;
      border-radius: 8px !important;
      border: 1px solid #cbd5e1 !important;
      background: #ffffff !important;
      margin-bottom: 1.25rem !important;
      scrollbar-width: thin !important;
      scrollbar-color: #94a3b8 #f1f5f9 !important;
  }
  .table-responsive::-webkit-scrollbar,
  .custom-table-scroll::-webkit-scrollbar {
      height: 8px !important;
  }
  .table-responsive::-webkit-scrollbar-track,
  .custom-table-scroll::-webkit-scrollbar-track {
      background: #f1f5f9 !important;
      border-radius: 4px !important;
  }
  .table-responsive::-webkit-scrollbar-thumb,
  .custom-table-scroll::-webkit-scrollbar-thumb {
      background: #94a3b8 !important;
      border-radius: 4px !important;
  }
  .table-responsive::-webkit-scrollbar-thumb:hover,
  .custom-table-scroll::-webkit-scrollbar-thumb:hover {
      background: #64748b !important;
  }
  .table-modern {
      margin-bottom: 0 !important;
      border: none !important;
      width: 100% !important;
      table-layout: auto !important;
  }
  .table-modern thead th {
      background-color: #f8fafc !important;
      color: #1e293b !important;
      font-weight: 700 !important;
      font-size: 11px !important;
      text-transform: uppercase !important;
      letter-spacing: 0.3px !important;
      padding: 10px 8px !important;
      vertical-align: middle !important;
      border-bottom: 2px solid #cbd5e1 !important;
      border-top: none !important;
      border-left: 1px solid #e2e8f0 !important;
      border-right: 1px solid #e2e8f0 !important;
      white-space: nowrap !important;
      text-align: center;
  }
  .table-modern tbody td {
      padding: 10px 12px !important;
      font-size: 12.5px !important;
      color: #334155 !important;
      vertical-align: middle !important;
      border: 1px solid #e2e8f0 !important;
      line-height: 1.5 !important;
      word-break: normal !important;
      overflow-wrap: break-word !important;
      white-space: normal;
  }
  .table-modern tbody tr:nth-of-type(even) {
      background-color: #fafbfd;
  }
  .table-modern tbody tr:hover {
      background-color: #f0f7ff !important;
  }
  .table-modern .row-summary td {
      background-color: #f8fafc !important;
      font-weight: 700 !important;
      color: #0f172a !important;
      border-top: 2px solid #cbd5e1 !important;
      padding: 11px 12px !important;
  }

  /* Real-time score input validation styles */
  .score-input {
      transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out, background-color 0.15s ease-in-out;
  }
  .score-input.is-invalid {
      border-color: #ef4444 !important;
      background-color: #fef2f2 !important;
      color: #b91c1c !important;
      box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.2) !important;
      background-image: none !important;
  }
  .score-input.is-valid {
      border-color: #10b981 !important;
      background-color: #ffffff !important;
      color: #0f172a !important;
      box-shadow: none !important;
      background-image: none !important;
      padding-right: 6px !important;
  }

  /* Page wrapper: keep every section inside the content area so wide tables scroll horizontally */
  .lap-detail-page,
  .lap-detail-page > form,
  .lap-detail-page .card,
  .lap-detail-page .card-body {
      display: block;
      width: 100%;
      max-width: 100%;
      min-width: 0;
  }
  .lap-detail-page .table-responsive {
      display: block;
  }
  .lap-detail-page .table-modern input.form-control {
      min-width: 60px;
  }

  /* Laptop (<= 1440px) — slightly more compact */
  @media (max-width: 1440px) {
      .lap-detail-page .table-modern tbody td {
          padding: 8px 10px !important;
          font-size: 12px !important;
      }
      .lap-detail-page .table-modern thead th {
          font-size: 10.5px !important;
          padding: 9px 7px !important;
      }
  }

  /* Tablet & mobile */
  @media (max-width: 767px) {
      .lap-detail-page .week-selector-wrap,
      .lap-detail-page .custom-week-dropdown,
      .lap-detail-page .custom-week-dropdown .dropdown-toggle {
          width: 100%;
          min-width: 0 !important;
      }
      .lap-detail-page .custom-week-dropdown {
          flex: 1 1 100%;
      }
      .lap-detail-page .custom-week-menu {
          min-width: 0;
          max-width: 100%;
          width: 100%;
      }
      .lap-detail-page h5 {
          font-size: 13px !important;
          line-height: 1.5;
      }
  }
</style>

<div class="lap-detail-page">
		<div class="card laporan-card mb-4">
			<div class="card-body p-3 p-md-4">
				<!-- User Info Header -->
				<div class="d-flex flex-wrap align-items-center justify-content-between pb-3 mb-3" style="border-bottom: 1px solid #f1f5f9; gap: 15px;">
					<div class="d-flex align-items-center" style="gap: 14px;">
						<div style="width: 46px; height: 46px; border-radius: 10px; background: #eff6ff; color: #3b82f6; display: flex; align-items: center; justify-content: center; font-size: 20px;">
							<i class="fas fa-user-circle"></i>
						</div>
						<div>
							<h5 class="mb-0 font-weight-bold text-dark" style="font-size: 15px;"><?= $data_job->nama ?></h5>
							<div class="text-muted small" style="font-size: 12px;">
								<span class="mr-3"><i class="fas fa-id-badge text-primary mr-1"></i> NPP: <strong><?= $data_job->no_pegawai ?></strong></span>
								<span><i class="fas fa-briefcase text-info mr-1"></i> Jabatan: <strong><?= $data_job->jabatan ?></strong></span>
							</div>
						</div>
					</div>
					<div class="d-flex align-items-center" style="gap: 8px;">
						<button type="button" class="btn btn-sm btn-outline-danger shadow-sm btn-petujuk" style="border-radius: 8px; font-weight: 600; padding: 6px 12px; display: inline-flex; align-items: center; gap: 5px;">
							<i class="fas fa-info-circle"></i> Petunjuk Nilai
						</button>
					</div>
				</div>

				<!-- Toolbar & Week Selector Row -->
				<div class="d-flex flex-wrap align-items-center justify-content-between pb-3 mb-3" style="border-bottom: 1px solid #f1f5f9; gap: 12px;">
					<!-- Left: Action Buttons -->
					<div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
						<a href="<?= base_url('laporan/print_mingguan/' . encrypt($data_job->pengguna_id) . '/' . $week_offset) ?>" target="_blank" class="btn btn-sm btn-success shadow-sm" style="border-radius: 8px; font-weight: 600; padding: 7px 14px; display: inline-flex; align-items: center; gap: 6px; font-size: 12px;">
							<i class="fas fa-print"></i> Cetak Laporan Mingguan
						</a>
						<button type="button" class="btn btn-sm btn-primary shadow-sm" data-toggle="modal" data-target="#modal-cetak-bulanan" style="border-radius: 8px; font-weight: 600; padding: 7px 14px; display: inline-flex; align-items: center; gap: 6px; font-size: 12px;">
							<i class="fas fa-file-pdf"></i> Cetak Rangkuman 1 Bulan
						</button>
					</div>

					<!-- Right: Week Selector Custom Dropdown -->
					<div class="d-flex align-items-center week-selector-wrap" style="gap: 8px;">
						<?php 
							$curr_m_time = strtotime("monday this week {$week_offset} week");
							$curr_s_time = strtotime("sunday this week {$week_offset} week");
							$curr_start = date('d/m/Y', $curr_m_time);
							$curr_end = date('d/m/Y', $curr_s_time);
							$curr_title = ($week_offset == 0) ? 'Minggu Ini' : 'Minggu ' . abs($week_offset) . ' Lalu';
						?>
						<div class="dropdown custom-week-dropdown">
							<button class="btn btn-sm btn-white border dropdown-toggle d-flex align-items-center justify-content-between shadow-sm" type="button" id="dropdownWeekMenu" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="min-width: 290px; border-radius: 8px; font-weight: 500; font-size: 12.5px; padding: 7px 14px; background: #ffffff; color: #334155; border-color: #cbd5e1;">
								<span class="d-flex align-items-center text-truncate mr-2">
									<i class="fas fa-calendar-week text-primary mr-2" style="font-size: 13px;"></i>
									<span class="font-weight-bold text-dark mr-1"><?= $curr_title ?></span>
									<span class="text-muted" style="font-size: 11.5px;">(<?= $curr_start ?> - <?= $curr_end ?>)</span>
								</span>
								<i class="fas fa-chevron-down text-muted dropdown-arrow" style="font-size: 10px;"></i>
							</button>
							<div class="dropdown-menu dropdown-menu-right shadow-lg custom-week-menu" aria-labelledby="dropdownWeekMenu">
								<div class="dropdown-header d-flex align-items-center justify-content-between py-2 px-3 bg-light border-bottom">
									<span class="font-weight-bold text-dark" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
										<i class="fas fa-history mr-1 text-primary"></i> Pilih Periode Minggu
									</span>
									<span class="badge badge-primary badge-pill" style="font-size: 10px; font-weight: 600;">Riwayat Minggu</span>
								</div>
								<div class="p-2 border-bottom bg-white">
									<div class="input-group input-group-sm">
										<div class="input-group-prepend">
											<span class="input-group-text bg-light border-right-0" style="border-radius: 6px 0 0 6px;"><i class="fas fa-search text-muted" style="font-size: 11px;"></i></span>
										</div>
										<input type="text" class="form-control form-control-sm border-left-0 week-search-input" placeholder="Cari minggu / tanggal..." style="border-radius: 0 6px 6px 0; font-size: 12px;" onclick="event.stopPropagation();">
									</div>
								</div>
								<div class="custom-week-scroll">
									<?php 
										$base_m_ts = strtotime("monday this week");
										$base_s_ts = strtotime("sunday this week");
										for ($i = 0; $i >= -50; $i--): 
											$m_time = $base_m_ts + ($i * 604800);
											$s_time = $base_s_ts + ($i * 604800);
											$start_w = date('d/m/Y', $m_time);
											$end_w = date('d/m/Y', $s_time);
											$is_active = ($week_offset == $i);
											$title = ($i == 0) ? 'Minggu Ini' : 'Minggu ' . abs($i) . ' Lalu';
										?>
										<a class="dropdown-item custom-week-item <?= $is_active ? 'active' : '' ?>" href="<?= base_url('laporan/show/detail/laporan_detail_rev2/' . $id_pengaju . '/' . $i) ?>" data-text="<?= strtolower($title . ' ' . $start_w . ' ' . $end_w) ?>">
											<div class="d-flex align-items-center justify-content-between w-100">
												<div>
													<div class="week-title"><?= $title ?></div>
													<div class="week-dates"><i class="far fa-calendar-alt mr-1"></i><?= $start_w ?> - <?= $end_w ?></div>
												</div>
												<?php if ($is_active): ?>
													<span class="badge badge-primary badge-pill px-2 py-1" style="font-size: 10px; font-weight: 600;">
														<i class="fas fa-check mr-1"></i> Aktif
													</span>
												<?php endif; ?>
											</div>
										</a>
									<?php endfor; ?>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- Modern Keterangan Nilai Legend Bar -->
				<div class="p-2 p-md-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
					<div class="d-flex align-items-center mb-2" style="font-size: 11.5px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">
						<i class="fas fa-award mr-2 text-primary" style="font-size: 13px;"></i> Keterangan Skala Nilai:
					</div>
					<div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
						<span class="score-badge badge-istimewa" title="Nilai 96 s/d 100: Istimewa">
							<span class="score-range">96 – 100</span>
							<span class="score-label">Istimewa</span>
						</span>
						<span class="score-badge badge-sangat-baik" title="Nilai 90 s/d 95: Sangat Baik">
							<span class="score-range">90 – 95</span>
							<span class="score-label">Sangat Baik</span>
						</span>
						<span class="score-badge badge-baik" title="Nilai 85 s/d 89: Baik">
							<span class="score-range">85 – 89</span>
							<span class="score-label">Baik</span>
						</span>
						<span class="score-badge badge-cukup-baik" title="Nilai 80 s/d 84: Cukup Baik">
							<span class="score-range">80 – 84</span>
							<span class="score-label">Cukup Baik</span>
						</span>
						<span class="score-badge badge-cukup" title="Nilai 75 s/d 79: Cukup">
							<span class="score-range">75 – 79</span>
							<span class="score-label">Cukup</span>
						</span>
						<span class="score-badge badge-kurang" title="Nilai 70 s/d 74: Kurang">
							<span class="score-range">70 – 74</span>
							<span class="score-label">Kurang</span>
						</span>
						<span class="score-badge badge-kurang-sekali" title="Nilai 60 s/d 69: Kurang Sekali">
							<span class="score-range">60 – 69</span>
							<span class="score-label">Kurang Sekali</span>
						</span>
					</div>
				</div>
			</div>
		</div>

				<input type="hidden" id="id_po" value="<?= $data_job->pengguna_id ?>" />

				<?php $id = $data_job->pengguna_id ?> 
				<input type="hidden" name="id" id="id" value="<?= $data_job->pengguna_id ?>">

				<?php
				$is_admin_user = (isAdmin() || isAdminInventory() || in_array((int)sessPenggunaId(), [1, 778], true));
				$is_bulk_nilai_hrd_allowed = ($is_admin_user || isHrd() || in_array((int)sessPenggunaId(), [58, 69, 744, 29, 759], true));
				?>
				<?php if ($is_bulk_nilai_hrd_allowed) { ?>
				<div class="card laporan-card mb-4" style="border-left: 4px solid #0ea5e9;">
					<div class="card-body p-3">
						<form id="bulk-nilai-adm-form" class="row align-items-end" onsubmit="runBulkNilaiAdmDirect(event); return false;">
							<div class="col-lg-3 col-md-4 col-sm-12 mb-2 mb-md-0">
								<label for="bulk-nilai-adm-input" class="mb-1" style="font-size: 12.5px;"><strong><i class="fas fa-bolt text-info mr-1"></i> Bulk Action Nilai (HRD / Admin)</strong></label>
								<input type="number" min="60" max="100" step="1" id="bulk-nilai-adm-input" class="form-control form-control-sm" placeholder="Contoh: 95" style="border-radius: 6px;">
							</div>
							<div class="col-lg-3 col-md-4 col-sm-12 mb-2 mb-md-0">
								<label for="bulk-nilai-adm-mode" class="mb-1" style="font-size: 12.5px;"><strong>Target Kolom Nilai</strong></label>
								<select id="bulk-nilai-adm-mode" class="form-control form-control-sm" style="border-radius: 6px;">
									<option value="adm">Nilai A (HRD)</option>
									<option value="penilai">Nilai B (Penilai / Atasan)</option>
									<option value="both">Nilai A &amp; Nilai B Sekaligus</option>
								</select>
							</div>
							<div class="col-lg-3 col-md-4 col-sm-12 mb-2 mb-md-0">
								<button type="button" class="btn btn-sm btn-primary shadow-sm w-100" id="btn-bulk-nilai-adm-submit" onclick="runBulkNilaiAdmDirect(event);" style="border-radius: 6px; font-weight: 600; padding: 6px 12px;"><i class="fas fa-magic mr-1"></i> Terapkan Nilai ke Form</button>
							</div>
							<div class="col-lg-3 col-md-12 col-sm-12 mt-1 mt-lg-0">
								<small class="text-muted">Mengisi seluruh kolom nilai di form secara instan. Klik tombol <strong>Simpan Penilaian</strong> untuk menyimpan.</small>
							</div>
						</form>
					</div>
				</div>
				<script>
				function runBulkNilaiAdmDirect(e) {
					if (e && typeof e.preventDefault === 'function') {
						e.preventDefault();
					}
					var inputEl = document.getElementById('bulk-nilai-adm-input');
					var nilaiInput = inputEl ? inputEl.value.trim() : '';
					var nilaiBulk = parseFloat(nilaiInput);

					if (nilaiInput === '' || isNaN(nilaiBulk)) {
						if (typeof Swal !== 'undefined') {
							Swal.fire('Nilai tidak valid', 'Masukkan nilai antara 60 sampai 100.', 'warning');
						} else {
							alert('Masukkan nilai antara 60 sampai 100.');
						}
						return false;
					}

					if (nilaiBulk < 60 || nilaiBulk > 100) {
						if (typeof Swal !== 'undefined') {
							Swal.fire('Nilai di luar rentang', 'Nilai yang diperbolehkan adalah 60 sampai 100.', 'warning');
						} else {
							alert('Nilai yang diperbolehkan adalah 60 sampai 100.');
						}
						return false;
					}

					var nilaiFinal = (Math.floor(nilaiBulk) === nilaiBulk)
						? nilaiBulk.toString()
						: nilaiBulk.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');

					var modeEl = document.getElementById('bulk-nilai-adm-mode');
					var selectedMode = modeEl && modeEl.value ? modeEl.value : 'adm';

					var pointsCount = 0;

					function isTargetField(name, mode) {
						if (!name) return false;
						var isA = name.indexOf('nilaia') !== -1 || name.indexOf('nilaipa') !== -1;
						var isB = name.indexOf('nilaib') !== -1 || name.indexOf('nilaipb') !== -1;
						if (mode === 'adm') return isA;
						if (mode === 'penilai') return isB;
						if (mode === 'both') return isA || isB;
						return false;
					}

					// 1. Scan semua elemen input
					var allInputs = document.querySelectorAll('input');
					for (var i = 0; i < allInputs.length; i++) {
						var inp = allInputs[i];
						var type = (inp.type || '').toLowerCase();
						if (type === 'hidden' || type === 'checkbox' || type === 'radio' || type === 'button' || type === 'submit') {
							continue;
						}
						var nm = inp.name || '';
						if (nm.indexOf('catatan') !== -1 || inp.id === 'bulk-nilai-adm-input') {
							continue;
						}

						var match = isTargetField(nm, selectedMode);
						// Fallback: Jika mode adm/both dan elemen memiliki class score-input
						if (!match && (selectedMode === 'adm' || selectedMode === 'both') && inp.classList.contains('score-input')) {
							match = true;
						}

						if (match) {
							inp.value = nilaiFinal;
							inp.classList.remove('is-invalid');
							inp.classList.add('is-valid');
							// Dispatch native input & change events
							try {
								inp.dispatchEvent(new Event('input', { bubbles: true }));
								inp.dispatchEvent(new Event('change', { bubbles: true }));
							} catch (err) {}
							pointsCount++;
						}
					}

					// 2. Trigger jQuery trigger jika jQuery tersedia
					if (window.jQuery) {
						var $ = window.jQuery;
						$('input.score-input, input[name*="nilaia"], input[name*="nilaib"], input[name*="nilaipa"], input[name*="nilaipb"]').not('#bulk-nilai-adm-input').not('[name*="catatan"]').filter(function() {
							return isTargetField(this.name, selectedMode) || $(this).hasClass('score-input');
						}).val(nilaiFinal).trigger('input').trigger('change');

						if (typeof window.recalculateAllScoresAdm === 'function') {
							window.recalculateAllScoresAdm();
						}
					}

					if (typeof Swal !== 'undefined') {
						Swal.fire({
							icon: 'success',
							title: 'Nilai Berhasil Diterapkan!',
							text: 'Nilai ' + nilaiFinal + ' berhasil dimasukkan ke ' + pointsCount + ' kolom inputan. Silakan review dan klik tombol "Simpan" untuk menyimpan.',
							timer: 2500,
							showConfirmButton: true,
							confirmButtonColor: '#2563eb'
						});
					} else {
						alert('Nilai ' + nilaiFinal + ' berhasil dimasukkan ke ' + pointsCount + ' kolom inputan!');
					}

					return false;
				}
				window.runBulkNilaiAdm = runBulkNilaiAdmDirect;
				</script>
				<?php } ?>

    <?= form_open('laporan/inputNilaiLaporanAdm', array('id' => 'main-form', 'autocomplete' => 'off')); ?>
		<input type="hidden" name="pengguna_id" value="<?= $data_job->pengguna_id ?>">
		<input type="hidden" name="wednesday" value="<?= $wednesday ?>">
		<input type="hidden" name="id_pengg" value="<?= $data_job->pengguna_id ?>">
		<input type="hidden" name="hari_rabu" value="<?= $wednesday ?>">

		<div class="card laporan-card mb-4">
		<div class="card-body p-3 p-md-4">
			<div class="d-flex align-items-center justify-content-between mb-3">
				<h5 class="font-weight-bold text-dark mb-0" style="font-size: 14.5px;">
					<i class="fas fa-calendar-day text-primary mr-1"></i> Laporan Mingguan dari Tanggal <span class="text-primary font-weight-bold"><?= $startDate ?></span> sampai <span class="text-primary font-weight-bold"><?= $endDate ?></span>
				</h5>
			</div>
						
			<div class="table-responsive custom-table-scroll mb-3">									
                <table class="table table-bordered table-hover table-modern mb-0" id="kt_table_1" style="min-width: 1450px;">
                        <thead>
                            <tr>
                                <th style="width: 50px; min-width: 45px;">No</th>
                                <th style="min-width: 240px; max-width: 320px; text-align: left;">Jobdesk</th>
                                <th style="width: 130px; min-width: 120px;">Jenis</th>
                                <th style="width: 140px; min-width: 130px;">Tanggal</th>
                                <th style="min-width: 200px; max-width: 300px; text-align: left;">Keterangan Proyek</th>
                                <th style="width: 130px; min-width: 120px;">Status Pekerjaan</th>
                                <th style="min-width: 180px; max-width: 260px; text-align: left;">Hasil Kerja</th>
                                <th style="width: 140px; min-width: 130px; text-align: left;">Pihak Terkait</th>
                                <th style="min-width: 180px; max-width: 260px; text-align: left;">Keterangan</th>
                                <th style="width: 90px; min-width: 85px;">Nilai A</th>
                                <th style="width: 80px; min-width: 75px;">Nilai B</th>
                                <th style="width: 95px; min-width: 90px;">Total Nilai</th>
                            </tr>
                        </thead>

                        <?php
                            $total_nilai_a = 0;
                            $jumlah_nilai_a = 0;
                            $total_nilai_b = 0;
                            $jumlah_nilai_b = 0;

                            foreach ($nilai_point_map as $poin) {
                                if (!empty($poin->nilai_a) && is_numeric($poin->nilai_a)) {
                                    $total_nilai_a += $poin->nilai_a;
                                    $jumlah_nilai_a++;
                                }

                                if (!empty($poin->nilai_b) && is_numeric($poin->nilai_b)) {
                                    $total_nilai_b += $poin->nilai_b;
                                    $jumlah_nilai_b++;
                                }
                            }

                            $nilaiRataLapA = ($jumlah_nilai_a > 0) ? ($total_nilai_a / $jumlah_nilai_a) : 0;
                            $nilaiRataLap = ($jumlah_nilai_b > 0) ? ($total_nilai_b / $jumlah_nilai_b) : 0;
                            $rataAll = ($jumlah_nilai_a > 0 || $jumlah_nilai_b > 0) ? (($nilaiRataLapA + $nilaiRataLap) / (($jumlah_nilai_a > 0 && $jumlah_nilai_b > 0) ? 2 : 1)) : 0;
                        ?>

                        <?php
                        $_renderUmumNilaiB = function($idx, $val) use ($is_bulk_nilai_hrd_allowed) {
                            $safe = htmlspecialchars($val);
                            if (!$is_bulk_nilai_hrd_allowed) {
                                return $safe;
                            }
                            return '<input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaib' . $idx . '" value="' . $safe . '" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">';
                        };
                        $_renderUmumCatatanB = function($idx, $val) use ($is_bulk_nilai_hrd_allowed) {
                            $safe = htmlspecialchars($val);
                            if (!$is_bulk_nilai_hrd_allowed) {
                                return $safe;
                            }
                            return '<input class="form-control form-control-sm" type="text" name="catatanb' . $idx . '" value="' . $safe . '" style="border-radius: 6px; border-color: #cbd5e1; background-color: #ffffff;">';
                        };
                        ?>
                        <tbody>
                          <?php 
                            $no = 1;
                            $grouped_data = [];
                            $point_has_lap = [];
                            $point_has_nilai_isi_1 = [];
                            $point_fallback_row_id = [];
                            $point_score_rendered = [];
                            foreach ($data_detail as $row) {

                                if (!isset($grouped_data[$row->id])) {
                                    $grouped_data[$row->id] = [];
                                }
                                $grouped_data[$row->id][] = $row;

                                if ($row->nilai_isi == 1) {
                                    $point_has_nilai_isi_1[$row->point] = true;
                                }

                                // Cek point yang punya id_lap
                                if (!empty($row->id_lap) && $row->jenis !== 'TIDAK ADA PEKERJAAN DI MINGGU INI') {
                                    $point_has_lap[$row->point] = true;
                                    if (!isset($point_fallback_row_id[$row->point])) {
                                        $point_fallback_row_id[$row->point] = $row->id;
                                    }
                                }
                            }
                            ?>

                            <?php foreach ($grouped_data as $id_desc => $rows): ?>
                                <?php 
                                $firstRow = true;
                                $rowspan = count($rows);
                                foreach ($rows as $row): 

                                    $hari = array('Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu');
                                    $nama_hari = $hari[date('l', strtotime($row->tanggal))];

                                    $tgl_format = date('d-m-Y', strtotime($row->tanggal));

                                    if (!empty($row->link) && empty($row->ket_hasil)) {
                                        $link_download = '<a href="' . htmlspecialchars($row->link, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-primary shadow-sm" style="border-radius: 6px; font-size: 11px; padding: 2px 8px;"><i class="fas fa-link mr-1"></i> Hasil Kerja</a>';
                                    } elseif (empty($row->link) && !empty($row->ket_hasil)) {
                                        $link_download = htmlspecialchars($row->ket_hasil, ENT_QUOTES, 'UTF-8');
                                    } else {
                                        $link_download = '<span class="text-muted small">-</span>';
                                    }

                                    // Gunakan week_offset untuk menghitung Senin dan Jumat berdasarkan minggu
                                    $monday = date('Y-m-d', strtotime("monday this week +$week_offset week"));
                                    $Sunday = date('Y-m-d', strtotime("Sunday this week +$week_offset week"));

                                    // Cek apakah tanggal created_at berada di luar rentang minggu
                                    $created_at = date('Y-m-d', strtotime($row->created_at));
                                    $is_outside_range = ($created_at < $monday || $created_at > $Sunday);
                                ?>
                                <tr 
                                    <?php 
                                        if ($row->nilai_isi == 1) {
                                            echo 'style="background-color: #f1f5f9; font-weight: 600;"';
                                        } elseif ($is_outside_range && !empty($row->id_lap)) {
                                            echo 'style="background-color: #fff1f2;"';
                                        }
                                    ?>
                                >

                                    <?php if ($firstRow): ?>
                                        <td rowspan="<?= $rowspan ?>" style="text-align:center; font-weight: 600; color: #475569;"><?= $no++ ?></td>
                                        <?php if($row->nilai_isi != 1){ ?>
                                            <td rowspan="<?= $rowspan ?>" style="min-width: 240px; max-width: 320px; font-weight: 500;"><?= $row->deskripsi ?></td>
                                        <?php }else{ ?>
                                            <td rowspan="<?= $rowspan ?>" style="min-width: 240px; max-width: 320px; font-weight: 700; color: #1e293b;"><?= $row->deskripsi ?></td>
                                        <?php } ?>
                                    <?php endif; ?>

                                    <td style="text-align:center">
                                        <?php if (!empty($row->id_lap)): ?>
                                            <span class="badge badge-light border text-dark font-weight-bold" style="font-size: 11px; padding: 4px 7px; border-radius: 6px;"><?= $row->jenis ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:center; white-space: nowrap;">
                                        <?php if (!empty($row->id_lap)): ?>
                                            <div style="font-weight: 600; font-size: 12px; color: #334155;"><?= $nama_hari ?>, <?= $tgl_format ?></div>
                                            <?php if ($is_outside_range): ?>
                                                <span class="badge badge-danger mt-1" style="font-size: 10px; border-radius: 4px;" title="Diisi terlambat / di luar minggu berjalan"><i class="fas fa-exclamation-triangle mr-1"></i> Terlambat</span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td style="min-width: 200px; max-width: 300px;">
                                        <?= !empty($row->id_lap) ? $row->progress : '' ?> 
                                        <input type="hidden" name="id_sodetail[]" value="<?= $row->id_lap ?>">
                                    </td>
                                    <?php if($row->jenis == 'TIDAK ADA PEKERJAAN DI MINGGU INI'){ ?>
                                        <td style="text-align:center">-</td>
                                        <td style="text-align:center">-</td>
                                    <?php }else{ ?>
                                        <td style="text-align:center">
                                            <?php 
                                                if (!empty($row->id_lap)) {
                                                    $st = strtoupper(trim($row->status_pekerjaan));
                                                    if ($st == 'SELESAI') {
                                                        echo '<span class="badge badge-success px-2 py-1 font-weight-bold" style="font-size: 11px; border-radius: 6px;"><i class="fas fa-check-circle mr-1"></i> SELESAI</span>';
                                                    } elseif ($st == 'PROSES') {
                                                        echo '<span class="badge badge-warning text-dark px-2 py-1 font-weight-bold" style="font-size: 11px; border-radius: 6px;"><i class="fas fa-clock mr-1"></i> PROSES</span>';
                                                    } elseif (!empty($st)) {
                                                        echo '<span class="badge badge-secondary px-2 py-1 font-weight-bold" style="font-size: 11px; border-radius: 6px;">' . htmlspecialchars($row->status_pekerjaan) . '</span>';
                                                    }
                                                }
                                            ?>
                                        </td>
                                        <td style="min-width: 180px; max-width: 260px;"><?= !empty($row->id_lap) ? $link_download : '' ?></td>
                                    <?php } ?>
                                    <td><?= !empty($row->id_lap) ? $row->pihak : '' ?></td>
                                    <td style="min-width: 180px; max-width: 260px;"><?= !empty($row->id_lap) ? $row->keterangan : '' ?></td>
                                    <?php
                                        $show_point_score = false;
                                        if ($firstRow && !isset($point_score_rendered[$row->point])) {
                                            if (isset($point_has_lap[$row->point])) {
                                                if ($row->nilai_isi == 1) {
                                                    $show_point_score = true;
                                                } elseif (!isset($point_has_nilai_isi_1[$row->point]) && isset($point_fallback_row_id[$row->point]) && $point_fallback_row_id[$row->point] == $row->id) {
                                                    $show_point_score = true;
                                                }
                                            } else {
                                                // Fallback jika tidak ada laporan pada poin ini dalam minggu berjalan:
                                                // Tampilkan input penilaian pada baris pertama agar HRD / Penilai tetap dapat memberikan nilai jobdesk
                                                if ($row->nilai_isi == 1 || !isset($point_has_nilai_isi_1[$row->point])) {
                                                    $show_point_score = true;
                                                }
                                            }
                                            if ($show_point_score) {
                                                $point_score_rendered[$row->point] = true;
                                            }
                                        }
                                    ?>
                                    <td style="text-align:center;">
                                        <?php 
                                        if ($show_point_score) { 
                                                $nilai_a = isset($nilai_point_map[$row->point]) ? $nilai_point_map[$row->point]->nilai_a : '';
                                        ?>
                                                <input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaia[<?= $row->point ?>]" value="<?= htmlspecialchars($nilai_a) ?>" data-point="<?= $row->point ?>" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">
                                        <?php 
                                        } 
                                        ?>
                                    </td>
                                    <td style="text-align:center">
                                        <?php 
                                        if ($show_point_score) { 
                                                $nilai_b = isset($nilai_point_map[$row->point]) ? $nilai_point_map[$row->point]->nilai_b : '';
                                                if ($is_bulk_nilai_hrd_allowed) {
                                        ?>
                                                <input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaib[<?= $row->point ?>]" value="<?= htmlspecialchars($nilai_b) ?>" data-point-b="<?= $row->point ?>" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">
                                        <?php   } else { ?>
                                                <span class="font-weight-bold" style="font-size: 13px; color: #1e293b;" data-point-b="<?= $row->point ?>"><?= htmlspecialchars($nilai_b) ?></span>
                                        <?php   }
                                        } 
                                        ?>
                                    </td>
                                    <td style="text-align:center">
                                        <?php 
                                        if ($show_point_score) { 
                                            $val_a = (isset($nilai_point_map[$row->point]->nilai_a) && is_numeric($nilai_point_map[$row->point]->nilai_a)) ? (float)$nilai_point_map[$row->point]->nilai_a : null;
                                            $val_b = (isset($nilai_point_map[$row->point]->nilai_b) && is_numeric($nilai_point_map[$row->point]->nilai_b)) ? (float)$nilai_point_map[$row->point]->nilai_b : null;
                                            $row_tot_disp = '-';
                                            if ($val_a !== null && $val_b !== null) {
                                                $row_tot_disp = number_format(($val_a + $val_b) / 2, 2);
                                            } elseif ($val_a !== null) {
                                                $row_tot_disp = number_format($val_a, 2);
                                            } elseif ($val_b !== null) {
                                                $row_tot_disp = number_format($val_b, 2);
                                            }
                                        ?>
                                            <span class="font-weight-bold row-total-score" style="font-size: 12.5px; color: #10b981;" data-point-total="<?= $row->point ?>"><?= $row_tot_disp ?></span>
                                        <?php 
                                        } 
                                        ?>
                                    </td>
                                </tr>
                                <?php 
                                $firstRow = false;
                                endforeach; 
                                ?>
                            <?php endforeach; ?>

                            <tr class="row-summary">
                                <td colspan="9" style="text-align:right; font-weight: 700; color: #1e293b;">Rata-rata :</td>		
                                <td style="text-align:center; font-weight: 700; color: #2563eb; font-size: 13px;" id="val-rata-lap-a"><?= number_format($nilaiRataLapA, 2) ?></td>
                                <td style="text-align:center; font-weight: 700; color: #2563eb; font-size: 13px;" id="val-rata-lap-b"><?= number_format($nilaiRataLap, 2) ?></td>
                                <td style="text-align:center; font-weight: 700; color: #10b981; font-size: 13px;" id="val-rata-lap-all"><?= number_format($rataAll, 2) ?></td>
                            </tr>

                        </tbody>
                    </table>
                </div>

                <div class="mt-3 clearfix">
                    <button type="button" class="btn btn-success btn-save float-right shadow-sm" style="border-radius: 8px; font-weight: 600; padding: 7px 20px;"><i class="fas fa-save mr-1"></i> Simpan Penilaian</button>
                </div>
			</div>
		</div>

		<!-- PROJECT & TASK YANG DISELESAIKAN (SINKRON TASK & PROYEK) -->
		<div class="card laporan-card mb-4">
			<div class="card-body p-3 p-md-4">
				<?php
				$cnt_selesai_ps = 0;
				$cnt_aktif_ps = 0;
				$cnt_sp_ps = 0;
				if (!empty($data_project_selesai)) {
					foreach ($data_project_selesai as $_tp) {
						if ((int)$_tp->status_task === 4) $cnt_selesai_ps++;
						else $cnt_aktif_ps++;
						if ((int)($_tp->sp_level ?? 0) >= 1) $cnt_sp_ps++;
					}
				}
				?>
				<div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap: 10px;">
					<div>
						<h5 class="font-weight-bold text-dark mb-1" style="font-size: 14.5px;">
							<i class="fas fa-tasks text-primary mr-1"></i> Project & Task (Aktif & Diselesaikan): <span class="text-primary font-weight-bold"><?= $startDate ?></span> s/d <span class="text-primary font-weight-bold"><?= $endDate ?></span>
						</h5>
						<div class="text-muted small">
							<i class="fas fa-sync-alt mr-1 text-success"></i> Task/Proyek yang belum selesai akan tetap tampil otomatis. Lewat deadline maks ⭐1; telat &ge;1 mgg <strong>SP 1</strong>, &ge;2 mgg <strong>SP 2</strong>, &ge;3 mgg <strong>SP 3 + Jadwal HRD</strong>.
						</div>
					</div>
					<div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
						<?php if ($cnt_aktif_ps > 0): ?>
							<span class="badge badge-light-warning text-warning font-weight-bold px-3 py-2" style="border-radius: 8px; font-size: 12px;">
								<i class="fas fa-spinner mr-1"></i> <?= $cnt_aktif_ps ?> Belum Selesai
							</span>
						<?php endif; ?>
						<span class="badge badge-light-success font-weight-bold px-3 py-2" style="border-radius: 8px; font-size: 12px;">
							<i class="fas fa-check-circle mr-1"></i> <?= $cnt_selesai_ps ?> Selesai
						</span>
						<?php if ($cnt_sp_ps > 0): ?>
							<span class="badge badge-danger font-weight-bold px-3 py-2" style="border-radius: 8px; font-size: 12px;">
								<i class="fas fa-gavel mr-1"></i> <?= $cnt_sp_ps ?> Terkena SP
							</span>
						<?php endif; ?>
						<a href="<?= base_url('task_proyek') ?>" target="_blank" class="btn btn-sm btn-outline-primary shadow-sm" style="border-radius: 8px; font-weight: 600; padding: 6px 14px;">
							<i class="fas fa-external-link-alt mr-1"></i> Menu Task & Proyek
						</a>
					</div>
				</div>
				
				<div class="table-responsive">
                    <table class="table table-bordered table-hover table-modern mb-0" id="kt_table_project_selesai" style="min-width: 1080px; width: 100%;">
                        <thead>
                            <tr>
                                <th style="width: 45px; text-align: center;">No</th>
                                <th style="width: 120px; text-align: center;">Kode Task</th>
                                <th style="min-width: 220px; text-align: left;">Judul & Deskripsi</th>
                                <th style="width: 150px; text-align: left;">Proyek / Jenis</th>
                                <th style="width: 140px; text-align: left;">Pemberi Tugas</th>
                                <th style="width: 145px; text-align: center;">Deadline & Tgl Selesai</th>
                                <th style="width: 150px; text-align: left;">Hasil / Bukti</th>
                                <th style="width: 150px; text-align: center;">Rating & Ulasan</th>
                                <th style="width: 135px; text-align: center;">Status & Sanksi SP</th>
                            </tr>
                        </thead>
                        <?php
                        $_renderUmumNilaiB = function($idx, $val) use ($is_bulk_nilai_hrd_allowed) {
                            $safe = htmlspecialchars($val);
                            if (!$is_bulk_nilai_hrd_allowed) {
                                return $safe;
                            }
                            return '<input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaib' . $idx . '" value="' . $safe . '" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">';
                        };
                        $_renderUmumCatatanB = function($idx, $val) use ($is_bulk_nilai_hrd_allowed) {
                            $safe = htmlspecialchars($val);
                            if (!$is_bulk_nilai_hrd_allowed) {
                                return $safe;
                            }
                            return '<input class="form-control form-control-sm" type="text" name="catatanb' . $idx . '" value="' . $safe . '" style="border-radius: 6px; border-color: #cbd5e1; background-color: #ffffff;">';
                        };
                        ?>
                        <tbody>
                            <?php 
                            $no_ps = 1;
                            $count_ps = !empty($data_project_selesai) ? count($data_project_selesai) : 0;
                            if ($count_ps > 0):
                                foreach ($data_project_selesai as $t): 
                                    $tgl_selesai = !empty($t->tgl_dinilai) ? $t->tgl_dinilai : (!empty($t->tgl_submit) ? $t->tgl_submit : $t->updated_at);
                                    $prio_badge = 'badge-secondary';
                                    if ($t->prioritas === 'Urgent') $prio_badge = 'badge-danger';
                                    elseif ($t->prioritas === 'High') $prio_badge = 'badge-warning text-dark';
                                    elseif ($t->prioritas === 'Medium') $prio_badge = 'badge-info';
                                    $sp_lvl = (int)($t->sp_level ?? 0);
                            ?>
                                <tr <?= $sp_lvl >= 1 ? 'style="background-color: #fff5f5;"' : '' ?>>
                                    <td style="text-align:center; font-weight: 600; color: #475569;"><?= $no_ps++ ?></td>
                                    <td style="text-align:center;">
                                        <div class="font-weight-bold text-dark" style="font-size: 12px;"><?= htmlspecialchars($t->kode_task) ?></div>
                                        <span class="badge <?= $prio_badge ?> mt-1" style="font-size: 10px; padding: 2px 6px;"><?= htmlspecialchars($t->prioritas ?: 'Normal') ?></span>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold text-dark mb-1" style="font-size: 13px;"><?= htmlspecialchars($t->judul) ?></div>
                                        <?php if (!empty($t->deskripsi)): ?>
                                            <div class="text-muted small" style="line-height: 1.4;"><?= nl2br(htmlspecialchars(lap_limit_text($t->deskripsi, 120))) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($t->nama_proyek)): ?>
                                            <div class="font-weight-600 text-dark small mb-1"><i class="fas fa-folder-open text-primary mr-1"></i><?= htmlspecialchars($t->nama_proyek) ?></div>
                                        <?php endif; ?>
                                        <span class="badge badge-light-primary text-primary" style="font-size: 11px;"><?= htmlspecialchars($t->jenis ?: 'Task') ?></span>
                                    </td>
                                    <td>
                                        <div class="font-weight-600 text-dark small"><?= htmlspecialchars($t->nama_pemberi ?: '-') ?></div>
                                        <?php if (!empty($t->jabatan_pemberi)): ?>
                                            <div class="text-muted" style="font-size: 11px;"><?= htmlspecialchars($t->jabatan_pemberi) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:center; white-space: nowrap; font-size: 11.5px;">
                                        <div class="text-muted small">
                                            <i class="far fa-calendar-alt mr-1"></i>DL: <strong><?= !empty($t->tgl_deadline) ? date('d-m-Y', strtotime($t->tgl_deadline)) : '-' ?></strong>
                                        </div>
                                        <?php if ((int)$t->status_task >= 2 && !empty($tgl_selesai)): ?>
                                            <div class="text-success font-weight-bold mt-1">
                                                <i class="far fa-calendar-check mr-1"></i><?= date('d-m-Y', strtotime($tgl_selesai)) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-warning font-weight-bold mt-1">
                                                <i class="fas fa-hourglass-half mr-1"></i>Belum Selesai
                                            </div>
                                        <?php endif; ?>
                                        <?php $maxB = (int)($t->max_bintang ?? 5); ?>
                                        <?php if (!empty($t->is_late)): ?>
                                            <span class="badge badge-danger mt-1" style="font-size: 10px;">
                                                Telat H+<?= (int)$t->hari_telat ?> (Maks ⭐<?= $maxB ?>)
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if (!empty($t->bukti_selesai)): 
                                            $is_url = filter_var($t->bukti_selesai, FILTER_VALIDATE_URL) || preg_match('/^(http|https):\/\//i', $t->bukti_selesai);
                                            if ($is_url):
                                        ?>
                                            <a href="<?= htmlspecialchars($t->bukti_selesai, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-primary shadow-sm" style="border-radius: 6px; font-size: 11px; padding: 2px 8px;">
                                                <i class="fas fa-external-link-alt mr-1"></i> Bukti Kerja
                                            </a>
                                        <?php else: ?>
                                            <span class="small text-dark font-weight-500"><?= htmlspecialchars($t->bukti_selesai) ?></span>
                                        <?php endif; endif; ?>

                                        <?php if (!empty($t->catatan_bawahan)): ?>
                                            <div class="text-muted small mt-1" style="font-style: italic; line-height: 1.3;">"<?= htmlspecialchars(lap_limit_text($t->catatan_bawahan, 80)) ?>"</div>
                                        <?php endif; ?>

                                        <?php if (empty($t->bukti_selesai) && empty($t->catatan_bawahan)): ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:center;">
                                        <?php if (!empty($t->rating_bintang)): ?>
                                            <div class="text-warning mb-1" style="font-size: 11px; letter-spacing: 1px;">
                                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                                    <?= $s <= (int)$t->rating_bintang ? '<i class="fas fa-star text-warning"></i>' : '<i class="far fa-star text-muted"></i>' ?>
                                                <?php endfor; ?>
                                                <span class="font-weight-bold text-dark ml-1" style="font-size: 12px;"><?= $t->rating_bintang ?>/5</span>
                                            </div>
                                            <?php if (!empty($t->is_late)): ?>
                                                <div class="badge badge-light-danger text-danger mb-1" style="font-size: 9.5px;">Maks ⭐<?= $maxB ?> (Lewat Deadline)</div>
                                            <?php elseif (!empty($t->is_revised)): ?>
                                                <div class="badge badge-light-warning text-warning mb-1" style="font-size: 9.5px;">Maks ⭐4 (Revisi)</div>
                                            <?php endif; ?>
                                            <?php if (!empty($t->ulasan_atasan)): ?>
                                                <div class="text-muted small" style="font-style: italic; line-height: 1.3;">"<?= htmlspecialchars(lap_limit_text($t->ulasan_atasan, 60)) ?>"</div>
                                            <?php endif; ?>
                                        <?php elseif (!empty($t->is_late)): ?>
                                            <span class="badge badge-danger px-2 py-1" style="border-radius: 6px; font-size: 10.5px;">
                                                <i class="fas fa-lock mr-1"></i> Maks ⭐ <?= $maxB ?>/5
                                            </span>
                                            <div class="text-muted small mt-1" style="font-size: 10.5px;">Lewat deadline</div>
                                        <?php elseif (!empty($t->is_revised)): ?>
                                            <span class="badge badge-warning text-dark px-2 py-1" style="border-radius: 6px; font-size: 10.5px;">
                                                <i class="fas fa-redo mr-1"></i> Maks ⭐ 4/5
                                            </span>
                                            <div class="text-muted small mt-1" style="font-size: 10.5px;">Pernah direvisi</div>
                                        <?php else: ?>
                                            <span class="badge badge-light-warning text-warning small px-2 py-1" style="border-radius: 6px;">
                                                <i class="far fa-clock mr-1"></i> Menunggu Rating
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:center;">
                                        <?php if ((int)$t->status_task === 4): ?>
                                            <span class="badge badge-success px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                                                <i class="fas fa-check-double mr-1"></i> Selesai
                                            </span>
                                        <?php elseif ((int)$t->status_task === 2): ?>
                                            <span class="badge badge-warning text-dark px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                                                <i class="fas fa-hourglass-half mr-1"></i> Menunggu Penilaian
                                            </span>
                                        <?php elseif ((int)$t->status_task === 3): ?>
                                            <span class="badge badge-danger px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                                                <i class="fas fa-redo mr-1"></i> Revisi
                                            </span>
                                        <?php elseif ((int)$t->status_task === 1): ?>
                                            <span class="badge badge-info px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                                                <i class="fas fa-spinner mr-1"></i> Proses (<?= (int)$t->progres ?>%)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                                                Baru (<?= (int)$t->progres ?>%)
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($sp_lvl >= 1): ?>
                                            <div class="mt-1">
                                                <span class="badge badge-danger px-2 py-1 font-weight-bold" style="font-size: 10.5px; border-radius: 6px;" title="<?= htmlspecialchars($t->sp_desc ?? '') ?>">
                                                    <i class="fas fa-gavel mr-1"></i> <?= htmlspecialchars($t->sp_label ?? ('SP ' . $sp_lvl)) ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($sp_lvl >= 3): ?>
                                            <?php if (!empty($t->hrd_jadwal_tgl)): ?>
                                                <div class="mt-1 p-1 rounded text-left" style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; font-size:10px; line-height:1.3;">
                                                    <strong><i class="fas fa-handshake"></i> Jadwal HRD:</strong><br>
                                                    <?= date('d-m-Y', strtotime($t->hrd_jadwal_tgl)) ?> <?= !empty($t->hrd_jadwal_jam) ? htmlspecialchars($t->hrd_jadwal_jam) : '' ?>
                                                </div>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-xs btn-danger font-weight-bold mt-1 btn-jadwal-hrd-sp3"
                                                style="border-radius: 5px; font-size: 10px; padding: 2px 6px;"
                                                data-id="<?= (int)$t->id_task ?>"
                                                data-kode="<?= htmlspecialchars($t->kode_task) ?>"
                                                data-judul="<?= htmlspecialchars($t->judul) ?>"
                                                data-karyawan="<?= htmlspecialchars($data_job->nama ?? '-') ?>"
                                                data-telat="<?= (int)($t->hari_telat ?? 21) ?>"
                                                data-tgl="<?= htmlspecialchars($t->hrd_jadwal_tgl ?? '') ?>"
                                                data-jam="<?= htmlspecialchars($t->hrd_jadwal_jam ?? '10:00') ?>"
                                                data-metode="<?= htmlspecialchars($t->hrd_jadwal_metode ?? 'Tatap Muka (Offline)') ?>"
                                                data-lokasi="<?= htmlspecialchars($t->hrd_jadwal_lokasi ?? 'Ruang HRD') ?>"
                                                data-catatan="<?= htmlspecialchars($t->hrd_jadwal_catatan ?? '') ?>">
                                                <i class="fas fa-calendar-check"></i> <?= !empty($t->hrd_jadwal_tgl) ? 'Ubah Jadwal HRD' : 'Jadwalkan HRD' ?>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php 
                                endforeach;
                            else: 
                            ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4" style="background: #fafbfc;">
                                        <div class="my-2">
                                            <i class="fas fa-clipboard-check text-muted fa-2x d-block mb-2" style="opacity: 0.5;"></i>
                                            <span class="font-weight-bold text-dark">Belum ada project atau task aktif maupun selesai pada periode minggu ini.</span><br>
                                            <small class="text-muted">Task atau proyek karyawan di menu <a href="<?= base_url('task_proyek') ?>" target="_blank" class="font-weight-bold">Task & Proyek</a> akan otomatis tampil di sini hingga selesai.</small>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
			</div>
		</div>
		<!-- PROJECT & TASK YANG DISELESAIKAN -->

        <?php 
        $jumlah_data_pencapaian = !empty($data_detail_pencapaian) ? count($data_detail_pencapaian) : 0;
        $total_nilai = 0;
        $total_nilai_b = 0;
        $nilaiRataA = 0;
        $nilaiRataB = 0;
        $nilaiRataPencapaian = 0;

        if ($jumlah_data_pencapaian > 0): 
            foreach ($data_detail_pencapaian as $row) {
                $total_nilai += (float)$row->nilai_a;
                $total_nilai_b += (float)$row->nilai_b;
            }
            $nilaiRataA = $total_nilai / $jumlah_data_pencapaian;
            $nilaiRataB = $total_nilai_b / $jumlah_data_pencapaian;
            $nilaiRataPencapaian = ($nilaiRataA + $nilaiRataB) / 2;
        ?>
		<!-- ARSIP PENCAPAIAN SEBELUMNYA -->
		<div class="card laporan-card mb-4 border-warning" style="background-color: #fffdfa;">
			<div class="card-body p-3 p-md-4">
				<div class="d-flex align-items-center justify-content-between mb-3">
					<div>
						<h5 class="font-weight-bold text-dark mb-0" style="font-size: 14.5px;">
							<i class="fas fa-archive text-warning mr-1"></i> Riwayat Pencapaian Sebelumnya: <span class="text-primary font-weight-bold"><?= $startDate ?></span> s/d <span class="text-primary font-weight-bold"><?= $endDate ?></span>
							<span class="badge badge-warning ml-2" style="font-size: 11px;">Data Arsip</span>
						</h5>
						<div class="text-muted small mt-1">Data pencapaian manual periode ini tetap tersimpan utuh dan dapat dinilai oleh Atasan jika diperlukan.</div>
					</div>
				</div>
				<div class="table-responsive">
	                <table class="table table-bordered table-hover table-modern mb-0" id="kt_table_pencapaian" style="min-width: 1100px;">
	                    <thead>
	                        <tr>
	                            <th style="width: 50px; min-width: 45px;">No</th>
	                            <th style="width: 140px; min-width: 130px;">Tanggal</th>
	                            <th style="min-width: 250px; text-align: left;">Deskripsi</th>
	                            <th style="min-width: 150px;">Hasil Kerja</th>
	                            <th style="width: 90px; min-width: 85px;">Nilai A</th>
	                            <th style="width: 80px; min-width: 75px;">Nilai B</th>
	                            <th style="min-width: 150px;">Catatan A</th>
	                            <th style="min-width: 150px;">Catatan B</th>
	                        </tr>
	                    </thead>
	                    <tbody>
	                       <?php 
	                        $no = 1;
	                        foreach ($data_detail_pencapaian as $row):
	                            if (!empty($row->link) && empty($row->keterangan)) {
	                                $link_download = '<a href="' . htmlspecialchars($row->link, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-primary shadow-sm" style="border-radius: 6px; font-size: 11px; padding: 2px 8px;"><i class="fas fa-link mr-1"></i> Hasil Kerja</a>';
	                            } elseif (empty($row->link) && !empty($row->keterangan)) {
	                                $link_download = htmlspecialchars($row->keterangan, ENT_QUOTES, 'UTF-8');
	                            } else {
	                                $link_download = '<span class="text-muted small">-</span>';
	                            }

	                            $hari = array('Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu');
	                            $nama_hari = isset($hari[date('l', strtotime($row->tanggal))]) ? $hari[date('l', strtotime($row->tanggal))] : '-';

	                            $id = $row->id;
	                        ?>
	                            <tr>
	                                <td style="text-align:center; font-weight: 600; color: #475569;"><?= $no++ ?></td>
	                                <td style="text-align:center; white-space: nowrap; font-weight: 500;"><?= $nama_hari . ', ' . date('d-m-Y', strtotime($row->tanggal)); ?></td>
	                                <td style="word-break: normal; overflow-wrap: break-word;"><?= htmlspecialchars($row->detail) ?></td>
	                                <td style="text-align:center"><?= $link_download ?></td>
	                                <td style="text-align:center;">
	                                    <input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaipa[<?= $id ?>]" value="<?= $row->nilai_a ?>" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">
	                                </td>
	                                <td style="text-align:center; font-weight: 700; color: #1e293b;">
	                                    <?php if ($is_bulk_nilai_hrd_allowed): ?>
	                                        <input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaipb[<?= $id ?>]" value="<?= htmlspecialchars($row->nilai_b) ?>" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">
	                                    <?php else: ?>
	                                        <?= $row->nilai_b ?>
	                                    <?php endif; ?>
	                                </td>
	                                <td>
	                                    <input class="form-control form-control-sm" type="text" name="catatanpa[<?= $id ?>]" value="<?= htmlspecialchars($row->catatan_a) ?>" style="border-radius: 6px; border-color: #cbd5e1; background-color: #ffffff;">
	                                </td>
	                                <td>
	                                    <?php if ($is_bulk_nilai_hrd_allowed): ?>
	                                        <input class="form-control form-control-sm" type="text" name="catatanpb[<?= $id ?>]" value="<?= htmlspecialchars($row->catatan_b) ?>" style="border-radius: 6px; border-color: #cbd5e1; background-color: #ffffff;">
	                                    <?php else: ?>
	                                        <?= htmlspecialchars($row->catatan_b) ?>
	                                    <?php endif; ?>
	                                </td>
	                            </tr>
	                        <?php endforeach; ?>

	                        <tr class="row-summary">
	                            <td colspan="4" style="text-align:right; font-weight: 700; color: #1e293b;">Rata-rata :</td>
	                            <td style="text-align:center; font-weight: 700; color: #2563eb; font-size: 13px;" id="val-rata-pa-a"><?= number_format($nilaiRataA, 2) ?></td>
	                            <td style="text-align:center; font-weight: 700; color: #2563eb; font-size: 13px;" id="val-rata-pa-b"><?= number_format($nilaiRataB, 2) ?></td>
	                            <td colspan="2" style="text-align:center; font-weight: 700; color: #10b981; font-size: 13px;" id="val-rata-pa-total">Total Rata-rata: <?= number_format($nilaiRataPencapaian, 2) ?></td>
	                        </tr>
	                    </tbody>
	                </table>
				</div>

				<div class="mt-3 clearfix">
                    <button type="button" class="btn btn-success btn-save float-right shadow-sm" style="border-radius: 8px; font-weight: 600; padding: 7px 20px;"><i class="fas fa-save mr-1"></i> Simpan Penilaian Arsip</button>
                </div>
			</div>
		</div>
		<!-- ARSIP PENCAPAIAN SEBELUMNYA -->
        <?php else: ?>
            <span id="val-rata-pa-a" style="display:none;">0</span>
            <span id="val-rata-pa-b" style="display:none;">0</span>
            <span id="val-rata-pa-total" style="display:none;">0</span>
        <?php endif; ?>

		<!-- PENILAIAN UMUM -->
		<div class="card laporan-card mb-4">
			<div class="card-body p-3 p-md-4">
				<div class="d-flex align-items-center justify-content-between mb-3">
					<h5 class="font-weight-bold text-dark mb-0" style="font-size: 14.5px;">
						<i class="fas fa-star text-warning mr-1"></i> Penilaian Umum: <span class="text-primary font-weight-bold"><?= $startDate ?></span> s/d <span class="text-primary font-weight-bold"><?= $endDate ?></span>
					</h5>
				</div>

				<div class="table-responsive">
                    <table class="table table-bordered table-hover table-modern mb-0" id="kt_table_umum" style="min-width: 1200px;">
                        <thead>
                            <tr>
                                <th style="width: 50px; min-width: 45px;">No</th>
                                <th style="width: 200px; min-width: 180px; text-align: left;">Indikator</th>
                                <th style="min-width: 320px; text-align: left;">Keterangan</th>
                                <th style="width: 90px; min-width: 85px;">Nilai A</th>
                                <th style="width: 80px; min-width: 75px;">Nilai B</th>
                                <th style="min-width: 160px; text-align: left;">Catatan A</th>
                                <th style="min-width: 160px; text-align: left;">Catatan B</th>
                            </tr>
                        </thead>
                        <?php
                        $_renderUmumNilaiB = function($idx, $val) use ($is_bulk_nilai_hrd_allowed) {
                            $safe = htmlspecialchars($val);
                            if (!$is_bulk_nilai_hrd_allowed) {
                                return $safe;
                            }
                            return '<input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaib' . $idx . '" value="' . $safe . '" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">';
                        };
                        $_renderUmumCatatanB = function($idx, $val) use ($is_bulk_nilai_hrd_allowed) {
                            $safe = htmlspecialchars($val);
                            if (!$is_bulk_nilai_hrd_allowed) {
                                return $safe;
                            }
                            return '<input class="form-control form-control-sm" type="text" name="catatanb' . $idx . '" value="' . $safe . '" style="border-radius: 6px; border-color: #cbd5e1; background-color: #ffffff;">';
                        };
                        ?>
                        <tbody>
                            <tr>
								<td style="text-align:center; font-weight: 600; color: #475569;">1</td>
								<td style="font-weight: 600; color: #1e293b;">Inisiatif & Kreativitas</td>
								<td style="line-height: 1.6;">
                                    a. Mampu mengerjakan pekerjaan rutin secara efektif dan/atau secara keseluruhan meskipun tanpa arahan atasan tanpa kendala.<br>
									b. Mampu melaksanakan tindakan awal sesuai kapasitas/kewenangannya untuk mencegah/menyelesaikan permasalahan yang dihadapi pribadi/bersama.				
								</td>
								<td style="text-align:center;">
                                    <input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaia1" value="<?= htmlspecialchars($penilaian_umum->nilaia1) ?>" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">
                                </td>
								<td style="text-align:center; font-weight: 700; color: #1e293b;"><?= $_renderUmumNilaiB(1, $penilaian_umum->nilaib1) ?></td>
								<td>
                                    <input class="form-control form-control-sm" type="text" name="catatana1" value="<?= htmlspecialchars($penilaian_umum->catatana1) ?>" style="border-radius: 6px; border-color: #cbd5e1; background-color: #ffffff;">
                                </td>
								<td><?= $_renderUmumCatatanB(1, $penilaian_umum->catatanb1) ?></td>
							</tr>
							<tr>
								<td style="text-align:center; font-weight: 600; color: #475569;">2</td>
								<td style="font-weight: 600; color: #1e293b;">Kepatuhan Peraturan</td>
								<td style="line-height: 1.6;">
                                    a. Memahami setiap SOP pekerjaaannya.<br>
									b. Melaksanakan pekerjaannya sesuai SOP yang diberikan.<br>
									c. Memahami Peraturan dan Tata Tertib Perusahaan.<br>
									d. Melaksanakan pekerjaan sesuai SOP dan Peraturan/Tata Tertib Perusahaan.<br>
									e. Kepatuhan dalam menjalankan semua Peraturan/Tata Tertib Peraturan.				
								</td>
								<td style="text-align:center;">
                                    <input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaia2" value="<?= htmlspecialchars($penilaian_umum->nilaia2) ?>" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">
                                </td>
								<td style="text-align:center; font-weight: 700; color: #1e293b;"><?= $_renderUmumNilaiB(2, $penilaian_umum->nilaib2) ?></td>
								<td>
                                    <input class="form-control form-control-sm" type="text" name="catatana2" value="<?= htmlspecialchars($penilaian_umum->catatana2) ?>" style="border-radius: 6px; border-color: #cbd5e1; background-color: #ffffff;">
                                </td>
								<td><?= $_renderUmumCatatanB(2, $penilaian_umum->catatanb2) ?></td>
							</tr>
							<tr>
								<td style="text-align:center; font-weight: 600; color: #475569;">3</td>
								<td style="font-weight: 600; color: #1e293b;">Analisa atas Masalah</td>
								<td style="line-height: 1.6;">
                                    a. Mampu melakukan analisa atas trouble/problem yang dihadapi.<br>
									b. Mampu menganalisa risiko/hasil akhir atas trouble/problem yang dihadapi.<br>
									c. Mampu melakukan penanganan awal atas trouble/problem yang dihadapi sesuai kewenangan/kapasitasnya.				
								</td>
								<td style="text-align:center;">
                                    <input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaia3" value="<?= htmlspecialchars($penilaian_umum->nilaia3) ?>" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">
                                </td>
								<td style="text-align:center; font-weight: 700; color: #1e293b;"><?= $_renderUmumNilaiB(3, $penilaian_umum->nilaib3) ?></td>
								<td>
                                    <input class="form-control form-control-sm" type="text" name="catatana3" value="<?= htmlspecialchars($penilaian_umum->catatana3) ?>" style="border-radius: 6px; border-color: #cbd5e1; background-color: #ffffff;">
                                </td>
								<td><?= $_renderUmumCatatanB(3, $penilaian_umum->catatanb3) ?></td>
							</tr>
							<tr>
								<td style="text-align:center; font-weight: 600; color: #475569;">4</td>
								<td style="font-weight: 600; color: #1e293b;">Komunikasi & Kerja sama tim</td>
								<td style="line-height: 1.6;">
                                    a. Mampu berkoordinasi lintas fungsi.<br>
									b. Mampu berkomunikasi dengan baik secara internal maupun eksternal divisi maupun perusahaan.<br>
									c. Mampu berkomunikasi dengan efektif.<br>
									d. Kesesuaian lokasi komunikasi (Personal/Group).<br>
									e. Kemampuan membuat pelaporan on time.				
								</td>
								<td style="text-align:center;">
                                    <input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaia4" value="<?= htmlspecialchars($penilaian_umum->nilaia4) ?>" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">
                                </td>
								<td style="text-align:center; font-weight: 700; color: #1e293b;"><?= $_renderUmumNilaiB(4, $penilaian_umum->nilaib4) ?></td>
								<td>
                                    <input class="form-control form-control-sm" type="text" name="catatana4" value="<?= htmlspecialchars($penilaian_umum->catatana4) ?>" style="border-radius: 6px; border-color: #cbd5e1; background-color: #ffffff;">
                                </td>
								<td><?= $_renderUmumCatatanB(4, $penilaian_umum->catatanb4) ?></td>
							</tr>
							<tr>
								<td style="text-align:center; font-weight: 600; color: #475569;">5</td>
								<td style="font-weight: 600; color: #1e293b;">Ketelitian, Administrasi dan Teknologi</td>
								<td style="line-height: 1.6;">
                                    a. Kemampuan penguasaan penggunaan platform komunikasi/laporan secara maksimal dalam melaksanakan pekerjaan.<br>
									b. Kemampuan melakukan administrasi pekerjaan yang dilakukan sesuai jobdesc/kewenangannya secara lengkap.<br>
									c. Pelaksanaan pekerjaan secara efektif dan minim human error.						
								</td>
								<td style="text-align:center;">
                                    <input class="form-control form-control-sm text-center font-weight-bold score-input" type="number" min="60" max="100" step="any" name="nilaia5" value="<?= htmlspecialchars($penilaian_umum->nilaia5) ?>" style="border-radius: 6px; border-color: #cbd5e1; max-width: 80px; margin: 0 auto; background-color: #ffffff;">
                                </td>
								<td style="text-align:center; font-weight: 700; color: #1e293b;"><?= $_renderUmumNilaiB(5, $penilaian_umum->nilaib5) ?></td>
								<td>
                                    <input class="form-control form-control-sm" type="text" name="catatana5" value="<?= htmlspecialchars($penilaian_umum->catatana5) ?>" style="border-radius: 6px; border-color: #cbd5e1; background-color: #ffffff;">
                                </td>
								<td><?= $_renderUmumCatatanB(5, $penilaian_umum->catatanb5) ?></td>
							</tr>
							<?php
								$sum_a = 0; $cnt_a = 0;
								$sum_b = 0; $cnt_b = 0;
								for ($idx_p = 1; $idx_p <= 5; $idx_p++) {
									$fa = "nilaia$idx_p";
									$fb = "nilaib$idx_p";
									if (isset($penilaian_umum->$fa) && is_numeric($penilaian_umum->$fa)) {
										$sum_a += (float)$penilaian_umum->$fa;
										$cnt_a++;
									}
									if (isset($penilaian_umum->$fb) && is_numeric($penilaian_umum->$fb)) {
										$sum_b += (float)$penilaian_umum->$fb;
										$cnt_b++;
									}
								}
								$nilaiRataa = ($cnt_a > 0) ? ($sum_a / $cnt_a) : 0;
								$nilaiRatab = ($cnt_b > 0) ? ($sum_b / $cnt_b) : 0;
								$nilaiRataPumum = ($cnt_a > 0 || $cnt_b > 0) ? (($nilaiRataa + $nilaiRatab) / (($cnt_a > 0 && $cnt_b > 0) ? 2 : 1)) : 0;
							?>
							<tr class="row-summary">
                                <td colspan="3" style="text-align:right; font-weight: 700; color: #1e293b;">Rata-rata :</td>
								<td style="text-align:center; font-weight: 700; color: #2563eb; font-size: 13px;" id="val-rata-umum-a"><?= number_format($nilaiRataa, 2) ?></td>
								<td style="text-align:center; font-weight: 700; color: #2563eb; font-size: 13px;" id="val-rata-umum-b"><?= number_format($nilaiRatab, 2) ?></td>
								<td colspan="2" style="text-align:center; font-weight: 700; color: #10b981; font-size: 13px;" id="val-rata-umum-total">Total Rata-rata: <?= number_format($nilaiRataPumum, 2) ?></td>
							</tr>

                        </tbody>
                    </table>
                </div>

                <!-- Modern Summary Card -->
                <div class="p-3 mt-4" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
                    <div class="d-flex align-items-center mb-3" style="font-size: 13px; font-weight: 700; color: #1e293b; text-transform: uppercase; letter-spacing: 0.5px;">
                        <i class="fas fa-calculator text-primary mr-2"></i> Rangkuman Nilai Akhir
                    </div>
                    <div class="row" style="row-gap: 12px;">
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-white rounded border shadow-sm d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small font-weight-500">Laporan Mingguan</div>
                                    <div class="font-weight-bold text-dark mt-1" style="font-size: 18px;" id="card-sum-lap"><?= number_format($rataAll, 2) ?></div>
                                </div>
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #eff6ff; color: #3b82f6; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-white rounded border shadow-sm d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small font-weight-500">Penilaian Umum</div>
                                    <div class="font-weight-bold text-dark mt-1" style="font-size: 18px;" id="card-sum-umum"><?= number_format($nilaiRataPumum, 2) ?></div>
                                </div>
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-star"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-white rounded border shadow-sm d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small font-weight-500">Rata-rata Gabungan</div>
                                    <div class="font-weight-bold text-primary mt-1" style="font-size: 18px;" id="card-sum-gabungan"><?= number_format(($rataAll+$nilaiRataPumum)/2, 2) ?></div>
                                </div>
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #e0e7ff; color: #4338ca; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-white rounded border shadow-sm d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small font-weight-500">Project Diselesaikan</div>
                                    <div class="font-weight-bold text-success mt-1" style="font-size: 18px;"><?= !empty($data_project_selesai) ? count($data_project_selesai) : 0 ?> <span style="font-size: 13px; font-weight: 500;" class="text-muted">Task</span></div>
                                    <span id="card-sum-pencapaian" style="display:none;"><?= number_format($nilaiRataPencapaian, 2) ?></span>
                                </div>
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-tasks"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Action & Navigation Buttons -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-2" style="gap: 10px;">
                    <div>
                        <a href="<?= base_url('laporan/show/detail/laporan_detail_rev2/' . $id_pengaju . '/'  . ($week_offset - 1)) ?>" class="btn btn-sm btn-outline-secondary shadow-sm mr-2" style="border-radius: 8px; font-weight: 600; padding: 7px 16px;">
                            <i class="fas fa-chevron-left mr-1"></i> Minggu Sebelumnya
                        </a>
                        <a href="<?= base_url('laporan/show/detail/laporan_detail_rev2/' . $id_pengaju . '/'  . ($week_offset + 1)) ?>" class="btn btn-sm btn-outline-secondary shadow-sm" style="border-radius: 8px; font-weight: 600; padding: 7px 16px;">
                            Minggu Berikutnya <i class="fas fa-chevron-right ml-1"></i>
                        </a>
                    </div>
                    <div>
                        <button type="button" class="btn btn-success btn-save shadow-sm" style="border-radius: 8px; font-weight: 600; padding: 7px 20px;">
                            <i class="fas fa-save mr-1"></i> Simpan Penilaian Umum
                        </button>
                    </div>
                </div>

			</div>
		</div>
		<!-- PENILAIAN UMUM -->
		<?= form_close(); ?>
</div><!-- /.lap-detail-page -->


<div id="main-modal-indikatorPenilaian" class="modal fade" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" style="display: none;" aria-hidden="true">
	<div class="modal-dialog modal-custom" role="document">
		<div class="modal-content ">
			<div class="modal-header bg-dark text-light">
				<h5 id="modal-label" class="mb-0 d-flex justify-content-between w-100 align-items-center">
					<span><i class="flaticon2-avatar icon-2x text-grey-light"></i> Indikator Skala Penilaian 60–100</span>
					<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="font-size: 1.5rem;">
						<span aria-hidden="true">&times;</span>
					</button>
				</h5>
			</div>

			<div class="modal-body">
				<div class="table-responsive">
					<table class="table table-bordered table-striped">
						<thead class="bg-light">
							<tr>
								<th style="width: 20%; text-align: center; background-color: #C7C6C1;">Nilai</th>
								<th style="text-align: center; background-color: #C7C6C1;">Indikator Penilaian</th>
							</tr>
						</thead>
						<tbody>
						<tr>
							<td style="text-align: center;">96 – 100 <br> Istimewa (Outstanding) </td>
							<td>
								Kinerja luar biasa, melebihi semua target yang ditetapkan. Sangat proaktif, menunjukkan inisiatif tinggi, kepemimpinan kuat, dan menjadi panutan bagi rekan kerja.
							</td>
						</tr>
						<tr>
							<td style="text-align: center;">90 – 95 <br> Sangat Baik (Excellent)</td>
							<td>
								Kinerja sangat memuaskan. Mencapai semua target dan sering kali melebihi ekspektasi. Disiplin, mandiri, dan berkinerja konsisten.
							</td>
						</tr>
						<tr>
							<td style="text-align: center;">85 – 89 <br> Baik (Very Good)</td>
							<td>
								Kinerja baik dan memenuhi seluruh target kerja. Terkadang menunjukkan inisiatif, bisa diandalkan dan bekerja efektif dengan pengawasan minimal.
							</td>
						</tr>
						<tr>
							<td style="text-align: center;">80 – 84 <br> Cukup Baik (Good)</td>
							<td>
								Umumnya memenuhi target kerja, meskipun masih ada beberapa aspek yang perlu ditingkatkan. Perlu dorongan untuk lebih proaktif dan konsisten.
							</td>
						</tr>
						<tr>
							<td style="text-align: center;">75 – 79 <br> Cukup (Fair)</td>
							<td>
								Kinerja memenuhi sebagian besar harapan, namun ada beberapa kekurangan yang perlu diperbaiki. Memerlukan pemantauan dan bimbingan lebih lanjut.
							</td>
						</tr>
						<tr>
							<td style="text-align: center;">70 – 74 <br> Kurang (Below Average)</td>
							<td>
								Beberapa target tidak tercapai. Kurang inisiatif, kurang akurat dalam bekerja, dan membutuhkan peningkatan dalam beberapa aspek penting.
							</td>
						</tr>
						<tr>
							<td style="text-align: center;">60 – 69 <br> Kurang Sekali (Poor)</td>
							<td>
								Kinerja jauh di bawah standar yang ditetapkan. Gagal mencapai sebagian besar target, kurang tanggung jawab, dan perlu evaluasi menyeluruh untuk perbaikan
							</td>
						</tr>
						
					</tbody>
				</table>

			<!--	<p class="mt-2"><i>TOTAL PENILAIAN </i></p>
<p class="mt-2">
96 – 100 = Istimewa (Outstanding) | 90 – 95 = Sangat Baik (Excellent) | 85 – 89 = Baik (Very Good) | 80 – 84 = Cukup Baik (Good) | 75 – 79 = Cukup (Fair) | 70 – 74 = Kurang (Below Average) | 60 – 69 = Kurang Sekali (Poor)
</p>-->


				</div>
			</div>

			<div class="modal-footer">
				<div class="is_aktif"></div>
				<input type="hidden" id="id_pelanggan" name="id_pelanggan">
				<button type="button" class="btn btn-secondary btn-clear-form" data-dismiss="modal">Tutup</button>
			</div>
		</div>
	</div>
</div>


<script>
	window.runBulkNilaiAdm = function(e) {
		if (e && typeof e.preventDefault === 'function') {
			e.preventDefault();
		}
		var $ = window.jQuery;
		var inputEl = document.getElementById('bulk-nilai-adm-input');
		var nilaiInput = inputEl ? inputEl.value.trim() : '';
		var nilaiBulk = parseFloat(nilaiInput);

		if (nilaiInput === '' || isNaN(nilaiBulk)) {
			if (typeof Swal !== 'undefined') {
				Swal.fire('Nilai tidak valid', 'Masukkan nilai antara 60 sampai 100.', 'warning');
			} else {
				alert('Masukkan nilai antara 60 sampai 100.');
			}
			return false;
		}

		if (nilaiBulk < 60 || nilaiBulk > 100) {
			if (typeof Swal !== 'undefined') {
				Swal.fire('Nilai di luar rentang', 'Nilai yang diperbolehkan adalah 60 sampai 100.', 'warning');
			} else {
				alert('Nilai yang diperbolehkan adalah 60 sampai 100.');
			}
			return false;
		}

		var nilaiFinal = (Math.floor(nilaiBulk) === nilaiBulk)
			? nilaiBulk.toString()
			: nilaiBulk.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');

		var modeEl = document.getElementById('bulk-nilai-adm-mode');
		var selectedMode = modeEl && modeEl.value ? modeEl.value : 'adm';

		var pointsCount = 0;

		// Fungsi pencocokan nama field yang 100% aman dan tahan banting
		function isTargetField(name, mode) {
			if (!name) return false;
			var isA = name.startsWith('nilaia[') || name.startsWith('nilaipa[') || /^nilaia[1-5]$/.test(name);
			var isB = name.startsWith('nilaib[') || name.startsWith('nilaipb[') || /^nilaib[1-5]$/.test(name);
			if (mode === 'adm') return isA;
			if (mode === 'penilai') return isB;
			if (mode === 'both') return isA || isB;
			return false;
		}

		// 1. Scan seluruh input yang ada di halaman (baik form laporan mingguan, pencapaian arsip, maupun penilaian umum)
		var allInputs = document.querySelectorAll('input');
		allInputs.forEach(function(inp) {
			var nm = inp.name || '';
			// Cek apakah target field cocok, atau input bertipe number dengan class score-input jika mode adm/both
			var match = isTargetField(nm, selectedMode);
			if (!match && (selectedMode === 'adm' || selectedMode === 'both') && inp.classList.contains('score-input') && nm.indexOf('catatan') === -1) {
				match = true;
			}
			if (match) {
				inp.value = nilaiFinal;
				inp.classList.remove('is-invalid');
				inp.classList.add('is-valid');
				pointsCount++;
			}
		});

		// 2. Trigger event input dan change pada jQuery dan DOM native
		if ($) {
			$('input.score-input, input[name^="nilaia["], input[name^="nilaipa["], input[name^="nilaib["], input[name^="nilaipb["], input[name^="nilaia"], input[name^="nilaib"]').filter(function() {
				return isTargetField(this.name, selectedMode) || $(this).hasClass('score-input');
			}).trigger('input').trigger('change');

			if (typeof window.recalculateAllScoresAdm === 'function') {
				window.recalculateAllScoresAdm();
			}
		}

		if (typeof Swal !== 'undefined') {
			Swal.fire({
				icon: 'success',
				title: 'Nilai Berhasil Diterapkan!',
				text: 'Nilai ' + nilaiFinal + ' berhasil dimasukkan ke seluruh kolom inputan (' + pointsCount + ' field). Silakan review dan klik tombol "Simpan Penilaian" untuk menyimpan.',
				timer: 2000,
				showConfirmButton: true,
				confirmButtonColor: '#2563eb'
			});
		} else {
			alert('Nilai ' + nilaiFinal + ' berhasil dimasukkan ke seluruh kolom inputan!');
		}

		return false;
	};

	document.addEventListener('DOMContentLoaded', function() {


				$(document).on('click', '.btn-selesai', function() {
        	var id = $('#id').val();
			
            Swal.fire({
				title: 'Selesaikan Penilaian Laporan Mingguan?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak'
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        method: 'POST',
                        url: 'laporan/endPenilaianRev2',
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

				// Real-time recalculation function
				function recalculateAllScores() {
					// 1. Laporan Mingguan
					var sumLapA = 0, countLapA = 0;
					$('input[name^="nilaia["]').each(function() {
						var raw = $(this).val();
						var pt = $(this).data('point');
						var vA = null;
						if (typeof raw !== 'undefined' && raw !== null && raw.toString().trim() !== '') {
							var v = parseFloat(raw);
							if (!isNaN(v) && v >= 60 && v <= 100) {
								sumLapA += v;
								countLapA++;
								vA = v;
							}
						}
						// Update per-row Total Nilai realtime
						if (pt) {
							var $txtB = $('[data-point-b="' + pt + '"]');
							var vB = null;
							var rawB = $txtB.length ? ($txtB.is('input') ? $txtB.val() : $txtB.text()) : '';
							if (rawB !== undefined && rawB !== null && rawB.toString().trim() !== '' && !isNaN(parseFloat(rawB.toString().trim()))) {
								vB = parseFloat(rawB.toString().trim());
							}
							var $totEl = $('[data-point-total="' + pt + '"]');
							if ($totEl.length) {
								if (vA !== null && vB !== null) {
									$totEl.text(((vA + vB) / 2).toFixed(2));
								} else if (vA !== null) {
									$totEl.text(vA.toFixed(2));
								} else if (vB !== null) {
									$totEl.text(vB.toFixed(2));
								} else {
									$totEl.text('-');
								}
							}
						}
					});
					var $lapBInputs = $('input[name^="nilaib["]');
					var avgLapB = parseFloat('<?= $nilaiRataLap ?>') || 0;
					if ($lapBInputs.length) {
						var sumLapB = 0, countLapB = 0;
						$lapBInputs.each(function() {
							var raw = $(this).val();
							if (typeof raw !== 'undefined' && raw !== null && raw.toString().trim() !== '') {
								var v = parseFloat(raw);
								if (!isNaN(v) && v >= 60 && v <= 100) {
									sumLapB += v;
									countLapB++;
								}
							}
						});
						avgLapB = (countLapB > 0) ? (sumLapB / countLapB) : 0;
					}
					var avgLapA = (countLapA > 0) ? (sumLapA / countLapA) : 0;
					var avgLapAll = (avgLapA > 0 && avgLapB > 0) ? ((avgLapA + avgLapB) / 2) : (avgLapA > 0 ? avgLapA : avgLapB);

					$('#val-rata-lap-a').text(avgLapA.toFixed(2));
					$('#val-rata-lap-b').text(avgLapB.toFixed(2));
					$('#val-rata-lap-all').text(avgLapAll.toFixed(2));
					$('#card-sum-lap').text(avgLapAll.toFixed(2));

					// 2. Pencapaian
					var sumPaA = 0;
					var totalRowsPa = <?= (int)(isset($jumlah_data_pencapaian) ? $jumlah_data_pencapaian : 0) ?>;
					$('input[name^="nilaipa["]').each(function() {
						var raw = $(this).val();
						if (typeof raw !== 'undefined' && raw !== null && raw.toString().trim() !== '') {
							var v = parseFloat(raw);
							if (!isNaN(v) && v >= 60 && v <= 100) {
								sumPaA += v;
							}
						}
					});
					var $paBInputs = $('input[name^="nilaipb["]');
					var avgPaB = parseFloat('<?= isset($nilaiRataB) ? $nilaiRataB : 0 ?>') || 0;
					if ($paBInputs.length) {
						var sumPaB = 0;
						$paBInputs.each(function() {
							var raw = $(this).val();
							if (typeof raw !== 'undefined' && raw !== null && raw.toString().trim() !== '') {
								var v = parseFloat(raw);
								if (!isNaN(v) && v >= 60 && v <= 100) {
									sumPaB += v;
								}
							}
						});
						avgPaB = (totalRowsPa > 0) ? (sumPaB / totalRowsPa) : 0;
					}
					var avgPaA = (totalRowsPa > 0) ? (sumPaA / totalRowsPa) : 0;
					var avgPaTotal = (totalRowsPa > 0) ? ((avgPaA + avgPaB) / 2) : 0;

					$('#val-rata-pa-a').text(avgPaA.toFixed(2));
					$('#val-rata-pa-b').text(avgPaB.toFixed(2));
					$('#val-rata-pa-total').text('Total Rata-rata: ' + avgPaTotal.toFixed(2));
					$('#card-sum-pencapaian').text(avgPaTotal.toFixed(2));

					// 3. Penilaian Umum
					var sumUmumA = 0;
					for (var i = 1; i <= 5; i++) {
						var v = parseFloat($('input[name="nilaia' + i + '"]').val()) || 0;
						sumUmumA += v;
					}
					var avgUmumA = sumUmumA / 5;
					var avgUmumB = parseFloat('<?= isset($nilaiRatab) ? $nilaiRatab : 0 ?>') || 0;
					if ($('input[name="nilaib1"]').length) {
						var sumUmumB = 0;
						for (var j = 1; j <= 5; j++) {
							sumUmumB += parseFloat($('input[name="nilaib' + j + '"]').val()) || 0;
						}
						avgUmumB = sumUmumB / 5;
					}
					var avgUmumTotal = (avgUmumA + avgUmumB) / 2;

					$('#val-rata-umum-a').text(avgUmumA.toFixed(2));
					$('#val-rata-umum-b').text(avgUmumB.toFixed(2));
					$('#val-rata-umum-total').text('Total Rata-rata: ' + avgUmumTotal.toFixed(2));
					$('#card-sum-umum').text(avgUmumTotal.toFixed(2));

					// 4. Rata-rata Gabungan
					var avgGabungan = (avgLapAll + avgUmumTotal) / 2;
					$('#card-sum-gabungan').text(avgGabungan.toFixed(2));
				}
				window.recalculateAllScoresAdm = recalculateAllScores;

				// Real-time input validation on score fields
				$(document).on('input change keyup', '.score-input', function() {
					var raw = $(this).val();
					if (typeof raw === 'undefined' || raw === null || raw.toString().trim() === '') {
						$(this).removeClass('is-invalid is-valid');
					} else {
						var val = parseFloat(raw);
						if (isNaN(val) || val < 60 || val > 100) {
							$(this).addClass('is-invalid').removeClass('is-valid');
						} else {
							$(this).removeClass('is-invalid').addClass('is-valid');
						}
					}
					recalculateAllScores();
				});

				// Intercept save button: fast client-side pre-validation
				$(document).on('click', '.btn-save', function(e) {
					var $form = $(this).closest('form');
					var hasInvalid = false;
					var firstInvalid = null;

					$form.find('.score-input').each(function() {
						var raw = $(this).val();
						if (typeof raw !== 'undefined' && raw !== null && raw.toString().trim() !== '') {
							var val = parseFloat(raw);
							if (isNaN(val) || val < 60 || val > 100) {
								hasInvalid = true;
								$(this).addClass('is-invalid');
								if (!firstInvalid) firstInvalid = $(this);
							}
						}
					});

					if (hasInvalid) {
						e.preventDefault();
						e.stopImmediatePropagation();
						if (firstInvalid) {
							firstInvalid.focus();
						}
						Swal.fire({
							icon: 'warning',
							title: 'Nilai Tidak Valid',
							text: 'Semua nilai yang diisi harus berada pada rentang 60 sampai 100. Harap periksa kembali input yang ditandai merah.',
							confirmButtonColor: '#2563eb'
						});
						return false;
					}
				});

				$(document).ready(function () {
					$('.btn-petujuk').click(function () {
							$('.form-control').val(null);      // Kosongkan input
							$('.btn-isactive').remove();       // Hapus elemen kalau ada
							$('#main-modal-indikatorPenilaian').modal('show'); // Tampilkan modal
					});
				// Search filter for custom week dropdown
				$(document).on('keyup', '.week-search-input', function(e) {
					e.stopPropagation();
					var val = $(this).val().toLowerCase().trim();
					var $menu = $(this).closest('.custom-week-menu');
					$menu.find('.custom-week-item').each(function() {
						var text = $(this).attr('data-text') || $(this).text().toLowerCase();
						if (text.indexOf(val) > -1) {
							$(this).show();
						} else {
							$(this).hide();
						}
					});
				});

	 })

	function goBack() {
        window.history.back();
    }

</script>

<div id="modal-cetak-bulanan" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-sm" role="document">
		<div class="modal-content">
			<form action="<?= base_url('laporan/print_bulanan/' . encrypt($data_job->pengguna_id)) ?>" method="GET" target="_blank" onsubmit="$('#modal-cetak-bulanan').modal('hide');">
				<div class="modal-header bg-dark text-light">
					<h5 class="modal-title"><i class="fas fa-print"></i> Cetak Rangkuman Bulanan</h5>
					<button type="button" class="close text-light" data-dismiss="modal" aria-label="Close">&times;</button>
				</div>
				<div class="modal-body">
					<div class="form-group">
						<label class="form-control-label">Pilih Bulan & Tahun :</label>
						<input type="month" name="month" class="form-control" value="<?= date('Y-m') ?>" required>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
					<button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> Cetak PDF</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- MODAL JADWALKAN PERTEMUAN HRD (SP 3) -->
<div class="modal fade" id="modalJadwalHrdSp3" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formJadwalHrdSp3">
                <input type="hidden" name="id_task" id="jhrd_id_task">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-gavel mr-1"></i> Penjadwalan Pertemuan HRD (Tindak Lanjut SP 3)
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger py-2 px-3 mb-3 small">
                        <strong><i class="fas fa-exclamation-triangle mr-1"></i> Peringatan Eskalasi SP 3:</strong><br>
                        Task <strong id="jhrd_kode_task">-</strong> (<span id="jhrd_judul_task">-</span>) untuk karyawan <strong id="jhrd_nama_karyawan">-</strong> telah melewati deadline selama <strong id="jhrd_hari_telat">21</strong> hari (&ge; 3 minggu). Silakan atur jadwal pertemuan evaluasi dengan HRD.
                    </div>
                    <div class="row">
                        <div class="col-md-7 form-group">
                            <label class="font-weight-bold small">Tanggal Pertemuan HRD <span class="text-danger">*</span></label>
                            <input type="date" name="hrd_jadwal_tgl" id="jhrd_tgl" class="form-control" required value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                        </div>
                        <div class="col-md-5 form-group">
                            <label class="font-weight-bold small">Jam Pertemuan <span class="text-danger">*</span></label>
                            <input type="time" name="hrd_jadwal_jam" id="jhrd_jam" class="form-control" required value="10:00">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Metode Pertemuan</label>
                            <select name="hrd_jadwal_metode" id="jhrd_metode" class="form-control">
                                <option value="Tatap Muka (Offline)">Tatap Muka (Offline)</option>
                                <option value="Online (Zoom / Google Meet)">Online (Zoom / Google Meet)</option>
                                <option value="Telepon / WhatsApp Call">Telepon / WhatsApp Call</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Lokasi / Link Meeting <span class="text-danger">*</span></label>
                            <input type="text" name="hrd_jadwal_lokasi" id="jhrd_lokasi" class="form-control" required placeholder="Ruang HRD / Link Meet" value="Ruang HRD">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Agenda / Catatan Pemanggilan HRD</label>
                        <textarea name="hrd_jadwal_catatan" id="jhrd_catatan" rows="2" class="form-control" placeholder="Evaluasi keterlambatan penyelesaian task proyek & pembinaan disiplin SP 3..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm font-weight-bold" id="btnSubmitJadwalHrdSp3">
                        <i class="fas fa-calendar-check mr-1"></i> Simpan Jadwal & Kirim Notifikasi WA
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var $ = window.jQuery;
    if (!$) return;
    $(document).on('click', '.btn-jadwal-hrd-sp3', function() {
        var $b = $(this);
        $('#jhrd_id_task').val($b.data('id'));
        $('#jhrd_kode_task').text($b.data('kode') || '-');
        $('#jhrd_judul_task').text($b.data('judul') || '-');
        $('#jhrd_nama_karyawan').text($b.data('karyawan') || '-');
        $('#jhrd_hari_telat').text($b.data('telat') || '21');
        if ($b.data('tgl')) $('#jhrd_tgl').val($b.data('tgl'));
        $('#jhrd_jam').val($b.data('jam') || '10:00');
        $('#jhrd_metode').val($b.data('metode') || 'Tatap Muka (Offline)');
        $('#jhrd_lokasi').val($b.data('lokasi') || 'Ruang HRD');
        $('#jhrd_catatan').val($b.data('catatan') || '');
        $('#modalJadwalHrdSp3').modal('show');
    });
    $('#formJadwalHrdSp3').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btnSubmitJadwalHrdSp3');
        var orig = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
        var formData = $(this).serializeArray();
        formData.push({ name: '<?= $this->security->get_csrf_token_name() ?>', value: '<?= $this->security->get_csrf_hash() ?>' });
        $.ajax({
            url: '<?= base_url('task_proyek/jadwalkan_hrd') ?>',
            type: 'POST',
            data: $.param(formData),
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false).html(orig);
                if (res && res.status === 'success') {
                    $('#modalJadwalHrdSp3').modal('hide');
                    alert(res.msg);
                    window.location.reload();
                } else {
                    alert((res && res.msg) ? res.msg : 'Gagal menyimpan jadwal HRD.');
                }
            },
            error: function() {
                $btn.prop('disabled', false).html(orig);
                alert('Terjadi kesalahan jaringan.');
            }
        });
    });
});
</script>