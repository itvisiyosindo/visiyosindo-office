<aside id="sidebar-left" class="sidebar-left">
	<input type="hidden" name="token" value="<?= $this->security->get_csrf_hash() ?>">
	<!-- Mobile Sidebar Header with Close Button -->
	<div class="sidebar-header-mobile d-md-none">
		<div class="sidebar-mobile-title">Office Menu</div>
		<button class="sidebar-mobile-close" data-toggle-class="sidebar-left-opened" data-target="html" data-fire-event="sidebar-left-opened">
			<i class="fas fa-times"></i>
		</button>
	</div>
	<div class="nano">
		<div class="nano-content">
			<nav id="menu" class="nav-main" role="navigation">
				<ul class="nav nav-main">
					<li>
						<span>
							<select class="form-control" style="width:90%; margin:5%" id="switch_menu">
								<option value="<?= base_url('dashboard') ?>" selected>Home</option>
								<option value="<?= base_url('dashboard_dokumen') ?>">Dokumen Perusahaan</option>
								<option value="<?= base_url('dashboard_kepegawaian') ?>">Kepegawaian</option>
								<option value="<?= base_url('dashboard_helpdesk') ?>">Helpdesk</option>
								<option value="<?= base_url('dashboard_inventory') ?>">Inventory</option>
								<?php if (isAdmin() || isHrd() || isTeamMarketing() || isCRO() || isGa() || sessPenggunaId() == '75' || sessPenggunaId() == '755' || sessPenggunaId() == '754' || sessPenggunaId() == '64' || sessPenggunaId() == '747') { ?>
									<option value="<?= base_url('dashboard_marketing') ?>">Marketing</option>
								<?php } ?>
								<?php if (isAdmin() || isHrd() || isCRO() || isGa() || sessPenggunaId() == '54' || sessPenggunaId() == '84' || sessPenggunaId() == '75' || sessPenggunaId() == '15' || sessPenggunaId() == '736' || sessPenggunaId() == '754' || sessPenggunaId() == '25' || sessPenggunaId() == '757' || sessPenggunaId() == '765' || sessPenggunaId() == '770' || sessPenggunaId() == '780' || isYuliannisa()) { ?>
									<option value="<?= base_url('dashboard_visilab') ?>">Visilab</option>
								<?php } ?>

								<?php if (isAccountingUser()) { ?>
									<option value="<?= base_url('dashboard_accounting') ?>" <?= $switch == 'accounting' ? 'selected' : '' ?>>Accounting & Tax</option>
								<?php } ?>
							</select>
						</span>
					</li>

					<li class="<?= in_array($page_name, ['dashboard']) ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('Dashboard') ?>">
							<i class="fas fa-tachometer-alt" aria-hidden="true"></i>
							<span>Dashboard</span>
						</a>
					</li>

					<?php if (false) : ?>
					<li class="<?= ($page_name == 'marketing/v_omset_marketing' || $this->uri->segment(1) == 'omset_marketing') ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('omset_marketing?from=home') ?>">
							<i class="fas fa-chart-line text-success" aria-hidden="true"></i>
							<span>Omset Marketing</span>
						</a>
					</li>
					<?php endif; ?>

					<li class="<?= $page_name == 'v_pengguna_detail' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('pengguna/show/detail_pengguna/' . encrypt(sessPenggunaId())) ?>">
							<i class="fas fa-user " aria-hidden="true"></i>
							<span>Data Karyawan</span>
						</a>
					</li>
					<!--<li class="<?= $page_name == 'v_do_absen' ? 'nav-active' : '' ?>">-->
					<!--	<a class="nav-link" href="<?= base_url('absensi/show/do_absen/' . encrypt(sessPenggunaId())) ?>">-->
					<!--		<i class="far fa-calendar-check" aria-hidden="true"></i>-->
					<!--		<span>Absen</span>-->
					<!--	</a>-->
					<!--</li>-->

					<li class="nav-parent <?= in_array($page_name, ['v_do_absen', 'v_do_absen2', 'v_do_absen_dinas', 'v_do_absen_dinas2', 'v_wfa_pengguna']) ? 'nav-active nav-expanded' : ''; ?>">
						<a class="nav-link" href="#">
							<i class="far fa-calendar-check" aria-hidden="true"></i>
							<span>Absen</span>
						</a>
						<ul class="nav nav-children">

							<li class="<?= $page_name == 'v_do_absen2' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('absensi/show/do_absen2/' . encrypt(sessPenggunaId())) ?>">
									<span>Absen Kantor</span>
								</a>
							</li>

							<li class="<?= $page_name == 'v_do_absen_dinas2' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('absensi/show/do_absen_dinas2/' . encrypt(sessPenggunaId())) ?>">
									<span>Absen Dinas</span>
								</a>
							</li>

							<?php if (isAdmin() || isHrd()) { ?>
								<li class="<?= $page_name == 'v_wfa_pengguna' ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('absensi_config/manage_pengguna_wfa') ?>">
										<span>Manajemen WFA/WFH</span>
									</a>
								</li>
							<?php } ?>
						</ul>
					</li>
					<!--				    <li class="nav-parent <?= in_array($page_name, ['v_suratpimp', 'v_suratpijk']) ? 'nav-active nav-expanded' : ''; ?>">
							<a class="nav-link" href="#">
								<i class="far fa-calendar-times" style="color:red" aria-hidden="true"></i>
								<span>Izin</span>
							</a>
							<ul class="nav nav-children">
								<li class="<?= $page_name == 'v_suratpimp' ? 'nav-active' : '' ?>">
						            <a class="nav-link" href="<?= base_url('absensi/show/izinfull/' . encrypt(sessPenggunaId())) ?>">
							            <span>Izin Meninggalkan Pekerjaan</span>
						            </a>
				            	</li>
				            	<li class="<?= $page_name == 'v_suratpijk' ? 'nav-active' : '' ?>">
						            <a class="nav-link" href="<?= base_url('absensi/show/izinjamkerja/' . encrypt(sessPenggunaId())) ?>">
							            <span>Izin Jam Kerja</span>
						            </a>
				            	</li>
				            	
								<?php ?>
							</ul>
				    </li>
-->
					<!--<li class="nav-parent <?= in_array($page_name, ['v_stock_gudang', 'v_penerimaan_barang', 'v_pengeluaran_barang', 'v_penerimaan_barang_form', 'v_pengeluaran_barang_form', 'v_pengeluaran_barang_form_invoice']) ? 'nav-active nav-expanded' : ''; ?>">-->
					<!--			<a class="nav-link" href="#">-->
					<!--				<i class="far fa-calendar-check" aria-hidden="true"></i>-->
					<!--				<span>Uji Coba Absen</span>-->
					<!--			</a>-->
					<!--			<ul class="nav nav-children">-->
					<!--				<li class="<?= $page_name == 'v_do_absen' ? 'nav-active' : '' ?>">-->
					<!--		            <a class="nav-link" href="<?= base_url('absensi/show/do_absen/' . encrypt(sessPenggunaId())) ?>">-->
					<!--			            <span>Absen Kantor</span>-->
					<!--		            </a>-->
					<!--            	</li>-->
					<!--				<?php if (isAdminInventory() || isStafAdmin() || isMarketing()) { ?>-->
					<!--				<li class="<?= in_array($page_name, ['v_penerimaan_barang', 'v_penerimaan_barang_form']) ? 'nav-active' : '' ?>">-->
					<!--					<a class="nav-link" href="<?= base_url('penerimaan_barang') ?>">-->
					<!--						Absen Dinas-->
					<!--					</a>-->
					<!--				</li>-->
					<!--				<?php } ?>-->
					<!--			</ul>-->
					<!--</li>-->

					<li class="<?= $page_name == 'v_rekap_absensi' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('absensi/show/rekap_absensi/' . encrypt(sessPenggunaId())) ?>">
							<i class="fas fa-digital-tachograph " aria-hidden="true"></i>
							<span>Rekap Absensi </span>
						</a>
					</li>

					<?php if (isAdmin() || isGa() || isHrd() || sessPenggunaId() == '771' || sessPenggunaId() == '778') { ?>
						<?php
						$ciSidebar =& get_instance();
						$pendingLrHome = 0;
						if (isset($ciSidebar->db) && $ciSidebar->db->field_exists('is_luar_radius', 'absensi')) {
							$pendingLrHome = (int)$ciSidebar->db->from('absensi')
								->where('perusahaan', grantAccessForPerusahaan())
								->where('is_luar_radius', 1)
								->where('acc_ga', 0)
								->count_all_results();
						}
						?>
						<li class="<?= $page_name == 'v_approval_luar_radius' ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('absensi/show/approval_luar_radius') ?>">
								<i class="fas fa-map-marker-alt" aria-hidden="true"></i>
								<span>
									ACC Luar Radius
									<?php if ($pendingLrHome > 0): ?>
										<span class="badge badge-danger ml-1"><?= $pendingLrHome ?></span>
									<?php endif; ?>
								</span>
							</a>
						</li>
					<?php } ?>

					<li class="<?= $page_name == 'voting/v_voting' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('voting') ?>">
							<i class="icons fas fa-poll" aria-hidden="true"></i>
							<span>Voting</span>
						</a>
					</li>


					<li class="<?= $page_name == 'v_bukutamu' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('BukuTamu/dataBukutamu') ?>">
							<i class="fas fa-digital-tachograph" aria-hidden="true"></i>
							<span>Buku Tamu</span>
						</a>
					</li>

					<li class="<?= $page_name == 'v_announcement_list' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('Announcement/daftar') ?>">
							<i class="fas fa-bullhorn" aria-hidden="true"></i>
							<span>Pengumuman</span>
						</a>
					</li>

					<?php
					$ciReqIt =& get_instance();
					$pendingReqIt = 0;
					if (isAdmin() && isset($ciReqIt->db) && $ciReqIt->db->table_exists('request_fitur_it')) {
						$pendingReqIt = (int) $ciReqIt->db->from('request_fitur_it')
							->where('is_deleted', 0)
							->where('status', 'baru')
							->count_all_results();
					}
					?>
					<li class="<?= $page_name == 'v_request_fitur_it' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('request_fitur_it') ?>">
							<i class="fas fa-lightbulb text-warning" aria-hidden="true"></i>
							<span>
								Minta Fitur ke IT
								<?php if ($pendingReqIt > 0): ?>
									<span class="badge badge-danger ml-1"><?= $pendingReqIt ?></span>
								<?php endif; ?>
							</span>
						</a>
					</li>

					<?php if (function_exists('canAccessCctv') && canAccessCctv()) { ?>
						<?php
						$cctvExtRaw = isset($_ENV['CCTV_EXTERNAL_URL']) ? $_ENV['CCTV_EXTERNAL_URL'] : getenv('CCTV_EXTERNAL_URL');
						$cctvHasExt = (bool) preg_match('#^https?://#i', trim((string) $cctvExtRaw));
						?>
						<li class="<?= ($page_name == 'v_cctv' || $page_name == 'v_cctv_redirect') ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('cctv') ?>"<?= $cctvHasExt ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
								<i class="fas fa-video text-info" aria-hidden="true"></i>
								<span>Live CCTV<?= $cctvHasExt ? ' <i class="fas fa-external-link-alt ml-1" style="font-size:10px;opacity:.7;"></i>' : '' ?></span>
							</a>
						</li>
					<?php } ?>

					<?php if (function_exists('canAccessPiutangMacet') && canAccessPiutangMacet()) { ?>
						<?php
						$ciPm =& get_instance();
						$pendingPmAcc = 0;
						if ((function_exists('canAccPiutangMacet') ? canAccPiutangMacet() : (isAdmin() || isAccountingUser())) && isset($ciPm->db) && $ciPm->db->table_exists('piutang_macet_bukti')) {
							$pendingPmAcc = (int) $ciPm->db->from('piutang_macet_bukti')
								->where('status_acc', 'PENDING')
								->count_all_results();
						}
						?>
						<li class="<?= $page_name == 'v_piutang_macet' ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('piutang_macet') ?>">
								<i class="fas fa-exclamation-triangle text-warning" aria-hidden="true"></i>
								<span>
									Tracking Piutang
									<?php if ($pendingPmAcc > 0): ?>
										<span class="badge badge-danger ml-1"><?= $pendingPmAcc ?></span>
									<?php endif; ?>
								</span>
							</a>
						</li>
					<?php } ?>

					<?php if (in_array((string)sessPenggunaId(), ['33', '23', '69', '744', '54', '107'])) { ?>
						<li>
							<a class="nav-link" href="<?= base_url('audit/index.html') ?>">
								<i class="fas fa-file-invoice-dollar text-primary" aria-hidden="true"></i>
								<span>Audit PBOK & Kinerja</span>
							</a>
						</li>
					<?php } ?>


					<!--<li class="<?= $page_name == 'v_slip_gaji' ? 'nav-active' : '' ?>">-->
					<!--	<a class="nav-link" href="<?= base_url('slip_gaji') ?>">-->
					<!--		<i class="fas fa-file-invoice-dollar"  aria-hidden="true"></i>-->
					<!--		<span>Slip Gaji</span>-->
					<!--	</a>-->
					<!--</li> -->



					<li class="nav-group-label">Lain Lain</li>
					<?php if (isAdmin()) { ?>
						<li class="<?= $page_name == 'v_whatsapp_config' ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('whatsapp_config') ?>">
								<i class="fab fa-whatsapp text-success" aria-hidden="true"></i>
								<span>WhatsApp API Config</span>
							</a>
						</li>
						<li class="<?= $page_name == 'chat/v_chat_panel' ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('chat?nav=home') ?>">
								<i class="fas fa-comments text-success" aria-hidden="true"></i>
								<span>Panel WhatsApp Chat</span>
							</a>
						</li>
						<li class="<?= $page_name == 'v_whatsapp_sessions' ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('reminder_wa') ?>">
								<i class="fas fa-user-clock text-info" aria-hidden="true"></i>
								<span>Sesi WhatsApp 24 Jam</span>
							</a>
						</li>
						<li class="<?= $page_name == 'v_db_backup' ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('db_backup') ?>">
								<i class="fas fa-database text-warning" aria-hidden="true"></i>
								<span>Database Backup</span>
							</a>
						</li>
						<li class="<?= $page_name == 'v_export_customer' ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('customer/export_db') ?>">
								<i class="fas fa-file-excel text-info" aria-hidden="true"></i>
								<span>Export Database Customer</span>
							</a>
						</li>
					<?php } ?>
					<?php if (in_array((int) sessPenggunaId(), array(744, 771, 778), true)) { ?>
						<li class="<?= $page_name == 'log' || ($this->uri->segment(1) == 'log' && $this->uri->segment(2) != 'online') ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('log') ?>">
								<i class="fas fa-list-alt " aria-hidden="true"></i>
								<span>Log Aktivitas</span>
							</a>
						</li>
						<li class="<?= $page_name == 'log_online' ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('log/online') ?>">
								<i class="fas fa-broadcast-tower text-success" aria-hidden="true"></i>
								<span>User Online (Live)</span>
							</a>
						</li>
					<?php } ?>
					<li>
						<a class="nav-link text-danger" href="<?= base_url('auth/logout') ?>">
							<i class="fas fa-sign-out-alt text-danger" aria-hidden="true"></i>
							<span>Logout</span>
						</a>
					</li>
					<li class="sidebar-spacer d-md-none" style="height: 150px; list-style: none;"></li>
				</ul>
			</nav>

		</div>
	</div>
</aside>

<script>
	document.getElementById("switch_menu").onchange = function() {
		if (this.value !== "") {
			window.location.href = this.value;
		}
	};
</script>