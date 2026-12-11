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
								<?php if (isAdmin() || isHrd() || isTeamMarketing() || isCRO() || isGa() || sessPenggunaId() == '75' || sessPenggunaId() == '755' || sessPenggunaId() == '754' || sessPenggunaId() == '64' || sessPenggunaId() == '747') { ?>
									<option value="<?= base_url('dashboard_marketing') ?>">Marketing</option>
								<?php } ?>
								<?php if (isAdmin() || isHrd() || isCRO() || isGa() || sessPenggunaId() == '54' || sessPenggunaId() == '84' || sessPenggunaId() == '75' || sessPenggunaId() == '15' || sessPenggunaId() == '736' || sessPenggunaId() == '754' || sessPenggunaId() == '25' || sessPenggunaId() == '765' || sessPenggunaId() == '755' || sessPenggunaId() == '770' || sessPenggunaId() == '780' || isYuliannisa()) { ?>
									<option value="<?= base_url('dashboard_visilab') ?>">Visilab</option>
								<?php } ?>
								<?php if (isAccountingUser()) { ?>
									<option value="<?= base_url('dashboard_accounting') ?>" selected>Accounting & Tax</option>
								<?php } ?>
							</select>
						</span>
					</li>

					<?php
					$seg1 = (string) $this->uri->segment(1);
					$seg2 = (string) $this->uri->segment(2);
					$legacySidebarSegs = [
						'acc_pemasok', 'acc_master_pemasok', 'acc_sk_ketentuan',
						'acc_bukti_lapor_pajak', 'acc_laporan_keuangan',
						'surat_new', 'export_persetujuan', 'salary',
						'po_system', 'after_sales', 'Member_visiacademy', 'member_visiacademy'
					];
					$legacySidebarPages = [
						'acc_pemasok/v_data_pemasok', 'acc_pemasok/v_detail_pemasok',
						'acc_pemasok/v_master_data', 'acc_pemasok/v_sk_ketentuan',
						'acc_pemasok/v_bukti_lapor_pajak', 'acc_pemasok/v_laporan_keuangan',
						'surat_new/v_list_app_pajak', 'surat_new/v_detail_app_pajak', 'surat_new/v_app_pajak',
						'surat/v_export_persetujuan', 'po/v_po_list', 'po/v_po_form',
						'after_sales/v_after_sales_list', 'after_sales/v_after_sales_form',
						'v_member_visiacademy', 'member_visiacademy/v_member_visiacademy'
					];
					$isVisiAccActive = (!in_array($seg1, $legacySidebarSegs, true) && !in_array($page_name, $legacySidebarPages, true));
					?>

					<!-- 1. Visi Accounting (Single Entry Point — All Accurate-Style Submenus in Top Bar) -->
					<li class="<?= $isVisiAccActive ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('dashboard_accounting') ?>">
							<i class="fas fa-calculator" aria-hidden="true"></i>
							<span>Visi Accounting</span>
						</a>
					</li>

					<!-- 2. Menu Operasional & Pajak Sebelumnya (Sidebar Utama) -->
					<li class="<?= in_array($page_name, ['acc_pemasok/v_data_pemasok', 'acc_pemasok/v_detail_pemasok']) ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('acc_pemasok') ?>">
							<i class="fas fa-truck-loading" aria-hidden="true"></i>
							<span>Data Pemasok</span>
						</a>
					</li>

					<li class="<?= in_array($page_name, ['acc_pemasok/v_master_data']) ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('acc_master_pemasok') ?>">
							<i class="fas fa-database" aria-hidden="true"></i>
							<span>Master Data Pemasok</span>
						</a>
					</li>

					<li class="<?= $page_name == 'acc_pemasok/v_sk_ketentuan' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('acc_sk_ketentuan') ?>">
							<i class="fas fa-file-contract" aria-hidden="true"></i>
							<span>Data Dokumen SK & Ketentuan</span>
						</a>
					</li>

					<li class="<?= $page_name == 'acc_pemasok/v_bukti_lapor_pajak' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('acc_bukti_lapor_pajak') ?>">
							<i class="fas fa-file-invoice-dollar" aria-hidden="true"></i>
							<span>Data Bukti Lapor Pajak</span>
						</a>
					</li>

					<li class="<?= $page_name == 'acc_pemasok/v_laporan_keuangan' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('acc_laporan_keuangan') ?>">
							<i class="fas fa-balance-scale" aria-hidden="true"></i>
							<span>Data Laporan Keuangan</span>
						</a>
					</li>

					<li class="nav-parent <?= in_array($page_name, ['surat_new/v_list_app_pajak', 'surat_new/v_detail_app_pajak', 'surat_new/v_app_pajak']) ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-file-invoice" aria-hidden="true"></i>
							<span>Approval Faktur Pajak</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= ($page_name == 'surat_new/v_app_pajak') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('surat_new/show/permintaan/app_pajak?from=accounting') ?>">Pengajuan / Upload Approval</a>
							</li>
							<li class="<?= in_array($page_name, ['surat_new/v_list_app_pajak', 'surat_new/v_detail_app_pajak']) ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('surat_new/show/list/app_pajak?from=accounting') ?>">Daftar Persetujuan</a>
							</li>
						</ul>
					</li>

					<li class="<?= $page_name == 'surat/v_export_persetujuan' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('export_persetujuan?from=accounting') ?>">
							<i class="fas fa-file-excel text-success" aria-hidden="true"></i>
							<span>Export Excel Persetujuan</span>
						</a>
					</li>

					<?php if (isAdmin() || isHrd() || sessPenggunaId() == 64) { ?>
					<li class="<?= ($seg1 == 'salary') ? 'nav-active' : ''; ?>">
						<a class="nav-link" href="<?= base_url('salary') ?>">
							<i class="fas fa-file-invoice-dollar" aria-hidden="true"></i>
							<span>Import PPh 21 (Salary)</span>
						</a>
					</li>
					<?php } ?>

					<li class="nav-parent <?= ($seg1 == 'po_system') ? 'nav-active nav-expanded' : ''; ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-file-signature" aria-hidden="true"></i>
							<span>Penerimaan & Kroscek PO</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= (in_array($page_name, ['po/v_po_list']) || ($seg1 == 'po_system' && empty($seg2))) ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('po_system?from=accounting') ?>">Daftar PO Masuk</a>
							</li>
							<li class="<?= (in_array($page_name, ['po/v_po_form']) && $seg2 == 'tambah') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('po_system/tambah?from=accounting') ?>">Input PO Baru</a>
							</li>
						</ul>
					</li>

					<!-- 3. Menu Operasional Lainnya -->
					<li class="nav-parent <?= ($seg1 == 'after_sales') ? 'nav-active nav-expanded' : ''; ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-tools" aria-hidden="true"></i>
							<span>After Sales Service</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= (in_array($page_name, ['after_sales/v_after_sales_list']) || ($seg1 == 'after_sales' && empty($seg2))) ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('after_sales?from=accounting') ?>">Daftar Servis / Tiket</a>
							</li>
							<li class="<?= (in_array($page_name, ['after_sales/v_after_sales_form']) && $seg2 == 'tambah') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('after_sales/tambah?from=accounting') ?>">Input Tiket Baru</a>
							</li>
						</ul>
					</li>

					<li class="<?= in_array($page_name, ['v_member_visiacademy', 'member_visiacademy/v_member_visiacademy']) ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('Member_visiacademy?nav=accounting') ?>">
							<i class="fas fa-handshake" aria-hidden="true"></i>
							<span>Visiyosindo Afiliasi</span>
						</a>
					</li>

					<li>
						<a class="nav-link text-danger border-top" href="<?= base_url('auth/logout') ?>">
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
