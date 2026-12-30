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
								<option value="<?= base_url('dashboard') ?>">Home</option>
								<option value="<?= base_url('dashboard_dokumen') ?>">Dokumen Perusahaan</option>
								<option value="<?= base_url('dashboard_kepegawaian') ?>">Kepegawaian</option>
								<option value="<?= base_url('dashboard_helpdesk') ?>">Helpdesk</option>
								<option value="<?= base_url('dashboard_inventory') ?>">Inventory</option>
								<?php if (isAdmin() || isHrd() || isTeamMarketing() || isCRO() || isGa() || (function_exists('canAccessPiutangMacet') && canAccessPiutangMacet()) || sessPenggunaId() == '75' || sessPenggunaId() == '755' || sessPenggunaId() == '754' || sessPenggunaId() == '64' || sessPenggunaId() == '747') { ?>
									<option value="<?= base_url('dashboard_marketing') ?>" selected>Marketing</option>
								<?php } ?>
								<?php if (isAdmin() || isHrd() || isCRO() || isGa() || sessPenggunaId() == '54' || sessPenggunaId() == '84' || sessPenggunaId() == '75' || sessPenggunaId() == '15' || sessPenggunaId() == '736' || sessPenggunaId() == '754' || sessPenggunaId() == '25' || sessPenggunaId() == '757' || sessPenggunaId() == '770' || sessPenggunaId() == '780' || isYuliannisa()) { ?>
									<option value="<?= base_url('dashboard_visilab') ?>">Visilab</option>
								<?php } ?>
							
								<?php if (isAccountingUser()) { ?>
									<option value="<?= base_url('dashboard_accounting') ?>" <?= $switch == 'accounting' ? 'selected' : '' ?>>Accounting & Tax</option>
								<?php } ?>
							</select>
						</span>
					</li>

					<?php if (isAdmin() || isHrd() || isEksekutif() || isTeamMarketing() || isCRO() || isGa() || in_array((int)sessPenggunaId(), [7, 68, 743, 769, 755, 754, 747], true)) { ?>
						<li class="<?= ($this->uri->segment(1) == 'marketing_dashboard' && $this->uri->segment(2) != 'kpi') ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('marketing_dashboard') ?>">
								<i class="fas fa-chart-bar text-primary" aria-hidden="true"></i>
								<span>Dashboard Marketing</span>
							</a>
						</li>
					<?php } ?>

					<li class="<?= ($page_name == 'dashboard_marketing' || $this->uri->segment(1) == 'dashboard_marketing') ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('dashboard_marketing') ?>">
							<i class="fas fa-tachometer-alt text-info" aria-hidden="true"></i>
							<span>Monitoring Harian</span>
						</a>
					</li>

					<?php if (isAdmin() || isHrd() || isEksekutif() || isTeamMarketing() || isCRO() || isGa() || in_array((int)sessPenggunaId(), [7, 68, 743, 769, 755, 754, 747], true)) {
						$isMktV2Active = in_array($this->uri->segment(1), ['marketing_plan', 'marketing_pipeline', 'marketing_config', 'pengajuan_demo'], true)
							|| ($this->uri->segment(1) == 'marketing_dashboard' && $this->uri->segment(2) == 'kpi');
					?>
						<li class="nav-parent <?= $isMktV2Active ? 'nav-active nav-expanded' : '' ?>">
							<a class="nav-link" href="#">
								<i class="fas fa-project-diagram text-primary" aria-hidden="true"></i>
								<span>Marketing CRM</span>
							</a>
							<ul class="nav nav-children">
								<li class="<?= ($this->uri->segment(1) == 'marketing_plan' && $this->uri->segment(2) != 'daily') ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('marketing_plan') ?>">
										Weekly Plan &amp; Transfer
									</a>
								</li>
								<li class="<?= ($this->uri->segment(1) == 'marketing_plan' && $this->uri->segment(2) == 'daily') ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('marketing_plan/daily') ?>">
										Daily Activity &amp; Verifikasi
									</a>
								</li>
								<li class="<?= ($this->uri->segment(1) == 'marketing_pipeline' && $this->uri->segment(2) == 'funnel') ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('marketing_pipeline/funnel') ?>">
										Data Funnel (Riwayat)
									</a>
								</li>
								<li class="<?= ($this->uri->segment(1) == 'marketing_pipeline' && $this->uri->segment(2) != 'funnel') ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('marketing_pipeline') ?>">
										Opportunity &amp; Pipeline
									</a>
								</li>
								<li class="<?= ($this->uri->segment(1) == 'marketing_dashboard' && $this->uri->segment(2) == 'kpi') ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('marketing_dashboard/kpi') ?>">
										Target, KPI &amp; Omzet
									</a>
								</li>
								<li class="<?= $this->uri->segment(1) == 'pengajuan_demo' ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('pengajuan_demo') ?>">
										Pengajuan Presentasi / Demo
									</a>
								</li>
								<?php if (isAdmin() || isHrd() || isEksekutif() || sessPenggunaId() == '754') { ?>
									<li class="<?= $this->uri->segment(1) == 'marketing_config' ? 'nav-active' : '' ?>">
										<a class="nav-link" href="<?= base_url('marketing_config') ?>">
											Master Konfigurasi
										</a>
									</li>
								<?php } ?>
							</ul>
						</li>
					<?php } ?>

					<li class="<?= ($page_name == 'marketing/v_omset_marketing' || $this->uri->segment(1) == 'omset_marketing') ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('omset_marketing') ?>">
							<i class="fas fa-chart-line text-success" aria-hidden="true"></i>
							<span>Omset Marketing</span>
						</a>
					</li>

					<li class="<?= ($page_name == 'marketing/v_broadcast_pesan') ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('broadcast_pesan') ?>">
							<i class="fas fa-bullhorn text-warning" aria-hidden="true"></i>
							<span>Broadcast Pesan</span>
						</a>
					</li>

					<?php if (isAdmin() || isHrd() || isTeamMarketing() || isCRO() || isGa() || sessPenggunaId() == '755' || sessPenggunaId() == '754') { ?>
						<li class="nav-parent <?= in_array($page_name, ['marketing/v_calonpelanggan', 'marketing/v_pelangganan']) ? 'nav-active nav-expanded' : ''; ?>">
							<a class="nav-link" href="#">
								<i class="fas fa-database" aria-hidden="true"></i>
								<span>Master Data Customer</span>
							</a>
							<ul class="nav nav-children">
								<?php if (isAdmin() || isHrd() || isTeamMarketing() || isCRO() || isGa() || sessPenggunaId() == '755' || sessPenggunaId() == '754') { ?>
									<li class="<?= $this->uri->segment(1) == 'calonpelanggan'  ? 'nav-active' : '' ?>">
										<a class="nav-link" href="<?= base_url('calonpelanggan') ?>">
											Data Calon Pelanggan
										</a>
									</li>
									<li class="<?= $this->uri->segment(1) == 'pelangganan'  ? 'nav-active' : '' ?>">
										<a class="nav-link" href="<?= base_url('pelangganan') ?>">
											Data Pelanggan
										</a>
									</li>
									<li class="<?= $this->uri->segment(1) == 'survey_monitoring' ? 'nav-active' : '' ?>">
										<a class="nav-link" href="<?= base_url('survey_monitoring') ?>">
											Survey Kepuasan
										</a>
									</li>
								<?php } ?>
							</ul>
						</li>
					<?php } ?>
					<?php /*if (isAdmin() || isHrd() || isTeamMarketing() || isCRO() || isGa()) { ?>
						<li class="<?= in_array($page_name, ['v_funnels']) ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('funnel') ?>">
								<i class="fas fa-filter" aria-hidden="true"></i>
								<span>Funnel</span>
							</a>
						</li>
						<?php } */ ?>

					<?php if (isAdmin() || isHrd() || isTeamMarketing() || isCRO() || isGa() || sessPenggunaId() == '755' || sessPenggunaId() == '754') { ?>
						<li class="<?= in_array($page_name, ['marketing/v_funnels_beta']) ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('funnel/show') ?>">
								<i class="fas fa-filter" aria-hidden="true"></i>
								<span>Funnel</span>
							</a>
						</li>
					<?php } ?>

					<?php if (isAdmin() || isHrd() || isCRO() || isGa() || isTeamMarketing() || sessPenggunaId() == '755' || sessPenggunaId() == '754') { ?>
						<li class="<?= in_array($page_name, ['marketing/v_pengajuan_fpp', 'marketing/v_aju_fpp', 'marketing/v_detail_fpp']) ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('fpp/show/permintaan/penawaran') ?>">
								<i class="fas fa-digital-tachograph" aria-hidden="true"></i>
								<span>Form Permintaan Penawaran</span>
							</a>
						</li>
					<?php } ?>

					<?php if (isAdmin() || isHrd() || isCRO() || isGa() || isTeamMarketing() || sessPenggunaId() == '755' || sessPenggunaId() == '754' || sessPenggunaId() == '64') { ?>
						<li class="<?= in_array($page_name, ['marketing/v_pengajuan_presentase', 'marketing/v_aju_presentase', 'marketing/v_detail_presentase']) ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('fpp/show/permintaan/presentase') ?>">
								<i class="fas fa-digital-tachograph" aria-hidden="true"></i>
								<span>Form Presentase</span>
							</a>
						</li>
					<?php } ?>

					<?php if (isAdmin() || isHrd() || isCRO() || isGa() || isTeamMarketing() || sessPenggunaId() == '755' || sessPenggunaId() == '754') { ?>
						<li class="<?= in_array($page_name, ['marketing/v_pengajuan_trouble', 'marketing/v_aju_trouble', 'marketing/v_detail_trouble']) ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('fpp/show/permintaan/trouble') ?>">
								<i class="fas fa-digital-tachograph" aria-hidden="true"></i>
								<span>Form Trouble</span>
							</a>
						</li>
					<?php } ?>
					<?php if (isAdmin() || isHrd() || isCRO() || isGa() || isTeamMarketing() || sessPenggunaId() == '755' || sessPenggunaId() == '754' || sessPenggunaId() == '64') { ?>
						<!-- Menu Sistem PO (Penerimaan & Kroscek PO) -->
						<li class="nav-parent <?= ($this->uri->segment(1) == 'po_system') ? 'nav-active nav-expanded' : ''; ?>">
							<a class="nav-link" href="#">
								<i class="fas fa-file-signature" aria-hidden="true"></i>
								<span>Penerimaan & Kroscek PO</span>
							</a>
							<ul class="nav nav-children">
								<li class="<?= (in_array($page_name, ['po/v_po_list']) || ($this->uri->segment(1) == 'po_system' && empty($this->uri->segment(2)))) ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('po_system?from=marketing') ?>">
										Daftar PO Masuk
									</a>
								</li>
								<li class="<?= (in_array($page_name, ['po/v_po_form']) && $this->uri->segment(2) == 'tambah') ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('po_system/tambah?from=marketing') ?>">
										Input PO Baru
									</a>
								</li>
							</ul>

						<!-- Menu After Sales Service -->
						<li class="nav-parent <?= ($this->uri->segment(1) == 'after_sales') ? 'nav-active nav-expanded' : ''; ?>">
							<a class="nav-link" href="#">
								<i class="fas fa-tools" aria-hidden="true"></i>
								<span>After Sales Service</span>
							</a>
							<ul class="nav nav-children">
								<li class="<?= (in_array($page_name, ['after_sales/v_after_sales_list']) || ($this->uri->segment(1) == 'after_sales' && empty($this->uri->segment(2)))) ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('after_sales?from=marketing') ?>">
										Daftar Servis / Tiket
									</a>
								</li>
								<li class="<?= (in_array($page_name, ['after_sales/v_after_sales_form']) && $this->uri->segment(2) == 'tambah') ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('after_sales/tambah?from=marketing') ?>">
										Input Tiket Baru
									</a>
								</li>
							</ul>
						</li>
						</li>
					<?php } ?>
					<?php if (isAdmin() || isHrd() || isTeamMarketing() || isCRO() || sessPenggunaId() == '755' || sessPenggunaId() == '754') { ?>
						<li class="nav-parent <?= in_array($page_name, ['marketing/v_target_list', 'marketing/v_target_dashboard', 'marketing/v_target_bulanan']) ? 'nav-active nav-expanded' : ''; ?>">
							<a class="nav-link" href="#">
								<i class="fas fa-bullseye" aria-hidden="true"></i>
								<span>Target Penjualan</span>
							</a>
							<ul class="nav nav-children">
								<li class="<?= $page_name == 'marketing/v_target_list' ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('marketing_target') ?>">
										Funnel & Target Prospek
									</a>
								</li>
								<li class="<?= $page_name == 'marketing/v_target_dashboard' ? 'nav-active' : '' ?>">
									<a class="nav-link" href="<?= base_url('marketing_target/dashboard') ?>">
										Dashboard Rekap Target
									</a>
								</li>
								<?php if (isAdmin() || isHrd() || isEksekutif() || sessPenggunaId() == '754') { ?>
									<li class="<?= $page_name == 'marketing/v_target_bulanan' ? 'nav-active' : '' ?>">
										<a class="nav-link" href="<?= base_url('marketing_target/target_bulanan') ?>">
											Setting Target Bulanan
										</a>
									</li>
								<?php } ?>
							</ul>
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

					<?php if (isAdmin() || isHrd() || isEksekutif() || isTeamMarketing() || isCRO() || isGa() || sessPenggunaId() == '64' || sessPenggunaId() == '75' || sessPenggunaId() == '747' || sessPenggunaId() == '754' || sessPenggunaId() == '755') { ?>
						<li class="<?= ($page_name == 'marketing/v_kompetitor' || $this->uri->segment(1) == 'kompetitor') ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('kompetitor') ?>">
								<i class="fas fa-chess-knight" aria-hidden="true"></i>
								<span>Database Kompetitor</span>
							</a>
						</li>
					<?php } ?>

					<li
						class="nav-parent <?= in_array($page_name, ['v_brosur', 'v_price_list', 'kalkulator/v_kalkulator', 'kalkulator/v_kalkulator_gov', 'v_pop_penjualan_produk', 'v_kalkulasi_cicilan', 'v_detail_package_mesin', 'inv_lain2/v_video_tutorial']) ? 'nav-active nav-expanded' : ''; ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-box"></i>
							<span>Produk</span>
						</a>
						<ul class="nav nav-children">
							<!--<li class="<?= $page_name == 'v_brosur' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('brosur') ?>">
									Brosur
								</a>
							</li>-->
							<li class="<?= $page_name == 'v_detail_package_mesin' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('detail_package_mesin') ?>">
									Detail Package Mesin
								</a>
							</li>
							<li class="<?= $page_name == 'v_price_list' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('price_list') ?>">
									Price List
								</a>
							</li>
							<li class="<?= $page_name == 'kalkulator/v_kalkulator' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('kalkulator') ?>">
									Kalkulator Price List Swasta
								</a>
							</li>
							<li class="<?= $page_name == 'kalkulator/v_kalkulator_gov' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('kalkulator/gov') ?>">
									Kalkulator Price List Government
								</a>
							</li>
							<li class="<?= $page_name == 'v_pop_penjualan_produk' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('pop_penjualan_produk') ?>">
									Populasi Penjualan Produk
								</a>
							</li>
						</ul>
					</li>
					<!--
						<li class="<?= in_array($page_name, ['marketing/v_pengajuan_fpp_marketing', 'marketing/v_aju_fpp', 'marketing/v_detail_fpp']) ? 'nav-active' : '' ?>">
							<a class="nav-link" href="<?= base_url('fpp/show/marketing/penawaran') ?>">
								<i class="fas fa-digital-tachograph" aria-hidden="true"></i>
								<span>Form Permintaan Penawaran (FPP)</span>
							</a>
						</li>
						-->

					<li class="<?= in_array($page_name, ['v_member_visiacademy', 'member_visiacademy/v_member_visiacademy']) ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('Member_visiacademy?nav=marketing') ?>">
							<i class="fas fa-handshake" aria-hidden="true"></i>
							<span>Visiyosindo Afiliasi</span>
						</a>
					</li>

					<li>
						<a class="nav-link text-danger" href="<?= base_url('auth/logout') ?>">
							<i class="fas fa-sign-out-alt text-danger" aria-hidden="true"></i>
							<span>Logout</span>
						</a>
					</li>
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
