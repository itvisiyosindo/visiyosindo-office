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
								<?php if (isAdmin() || isHrd() || isCRO() || isGa() || sessPenggunaId() == '54' || sessPenggunaId() == '84' || sessPenggunaId() == '75' || sessPenggunaId() == '15' || sessPenggunaId() == '736' || sessPenggunaId() == '754' || sessPenggunaId() == '751' || sessPenggunaId() == '25' || sessPenggunaId() == '765' || sessPenggunaId() == '755' || sessPenggunaId() == '770' || sessPenggunaId() == '780' || isYuliannisa()) { ?>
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
					$isModul = function ($slugName) use ($seg1, $seg2) {
						return ($seg1 === 'acc_modul' && $seg2 === $slugName);
					};
					?>

					<!-- 1. Dashboard -->
					<li class="<?= $page_name == 'dashboard_accounting' ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('dashboard_accounting') ?>">
							<i class="fas fa-tachometer-alt" aria-hidden="true"></i>
							<span>Dashboard</span>
						</a>
					</li>

					<!-- 2. Perusahaan (Accurate-style) -->
					<li class="nav-parent <?= (in_array($seg1, ['acc_preferensi', 'acc_mata_uang', 'acc_periode', 'acc_sk_ketentuan']) || $isModul('saldo_awal')) ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-building" aria-hidden="true"></i>
							<span>Perusahaan</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= ($seg1 === 'acc_preferensi') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_preferensi') ?>">Preferensi & Metode HPP</a>
							</li>
							<li class="<?= ($seg1 === 'acc_mata_uang') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_mata_uang') ?>">Mata Uang & Kurs</a>
							</li>
							<li class="<?= ($seg1 === 'acc_periode') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_periode') ?>">Periode & Tutup Buku</a>
							</li>
							<li class="<?= ($seg1 === 'acc_saldo_awal') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_saldo_awal') ?>">Saldo Awal (Cut-Off)</a>
							</li>
							<li class="<?= $page_name == 'acc_pemasok/v_sk_ketentuan' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_sk_ketentuan') ?>">SK & Ketentuan</a>
							</li>
						</ul>
					</li>

					<!-- 3. Buku Besar -->
					<li class="nav-parent <?= (in_array($seg1, ['acc_coa', 'acc_jurnal', 'acc_buku_besar', 'acc_revaluasi_kurs', 'acc_payroll_posting'])) ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-book" aria-hidden="true"></i>
							<span>Buku Besar</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= ($seg1 === 'acc_coa') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_coa') ?>">Akun Perkiraan (COA)</a>
							</li>
							<li class="<?= ($seg1 === 'acc_jurnal') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_jurnal') ?>">Jurnal Umum</a>
							</li>
							<li class="<?= ($seg1 === 'acc_buku_besar') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_buku_besar') ?>">Buku Besar & Neraca Saldo</a>
							</li>
							<li class="<?= ($seg1 === 'acc_revaluasi_kurs') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_revaluasi_kurs') ?>">Revaluasi Kurs Valas</a>
							</li>
							<li class="<?= ($seg1 === 'acc_payroll_posting') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_payroll_posting') ?>">Auto-Jurnal Gaji (Payroll)</a>
							</li>
						</ul>
					</li>

					<!-- 4. Kas & Bank -->
					<?php $kbTab = (string) $this->input->get('tab', true); ?>
					<li class="nav-parent <?= ($seg1 === 'acc_kas_bank') ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-university" aria-hidden="true"></i>
							<span>Kas & Bank</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= ($seg1 === 'acc_kas_bank' && ($kbTab === '' || $kbTab === 'rekening')) ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_kas_bank?tab=rekening') ?>">Rekening Kas & Bank</a>
							</li>
							<li class="<?= ($seg1 === 'acc_kas_bank' && $kbTab === 'transaksi') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_kas_bank?tab=transaksi') ?>">Penerimaan & Pengeluaran</a>
							</li>
							<li class="<?= ($seg1 === 'acc_kas_bank' && $kbTab === 'transfer') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_kas_bank?tab=transfer') ?>">Transfer Antar Bank</a>
							</li>
							<li class="<?= ($seg1 === 'acc_kas_bank' && $kbTab === 'rekonsiliasi') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_kas_bank?tab=rekonsiliasi') ?>">Rekonsiliasi Bank</a>
							</li>
						</ul>
					</li>

					<!-- 5. Penjualan & Piutang -->
					<li class="nav-parent <?= (in_array($seg1, ['po_system', 'invoice', 'acc_penjualan', 'acc_piutang', 'acc_retur_jual']) || ($seg1 === 'acc_uang_muka' && ($this->input->get('tipe') ?: 'PENJUALAN') === 'PENJUALAN')) ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-file-invoice" aria-hidden="true"></i>
							<span>Penjualan</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= (in_array($page_name, ['po/v_po_list']) || ($seg1 == 'po_system' && empty($seg2))) ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('po_system?from=accounting') ?>">Daftar PO Masuk</a>
							</li>
							<li class="<?= (in_array($page_name, ['po/v_po_form']) && $seg2 == 'tambah') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('po_system/tambah?from=accounting') ?>">Input PO Baru</a>
							</li>
							<li class="<?= ($seg1 === 'acc_penjualan') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_penjualan') ?>">Faktur Penjualan (Invoice)</a>
							</li>
							<li class="<?= ($seg1 === 'acc_piutang') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_piutang') ?>">Penerimaan Penjualan (AR)</a>
							</li>
							<li class="<?= ($seg1 === 'acc_uang_muka' && ($this->input->get('tipe') ?: 'PENJUALAN') === 'PENJUALAN') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_uang_muka?tipe=PENJUALAN') ?>">Uang Muka Penjualan (DP)</a>
							</li>
							<li class="<?= ($seg1 === 'acc_retur_jual') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_retur_jual') ?>">Retur Penjualan</a>
							</li>
							<li class="<?= ($seg1 === 'invoice') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('invoice') ?>">Invoice (Mode Gudang)</a>
							</li>
							<li>
								<a class="nav-link" href="<?= base_url('customer') ?>">Pelanggan</a>
							</li>
						</ul>
					</li>

					<!-- 6. Pembelian & Pemasok -->
					<li class="nav-parent <?= (in_array($page_name, ['acc_pemasok/v_data_pemasok', 'acc_pemasok/v_detail_pemasok', 'acc_pemasok/v_master_data']) || in_array($seg1, ['acc_pembelian', 'acc_landed_cost', 'acc_hutang', 'acc_retur_beli']) || ($seg1 === 'acc_uang_muka' && $this->input->get('tipe') === 'PEMBELIAN')) ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-truck-loading" aria-hidden="true"></i>
							<span>Pembelian</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= ($seg1 === 'acc_pembelian') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_pembelian') ?>">Faktur Pembelian (AP)</a>
							</li>
							<li class="<?= ($seg1 === 'acc_landed_cost') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_landed_cost') ?>">Landed Cost & PIB Impor</a>
							</li>
							<li class="<?= ($seg1 === 'acc_hutang') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_hutang') ?>">Pembayaran Pembelian (AP)</a>
							</li>
							<li class="<?= ($seg1 === 'acc_uang_muka' && $this->input->get('tipe') === 'PEMBELIAN') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_uang_muka?tipe=PEMBELIAN') ?>">Uang Muka Pembelian (DP)</a>
							</li>
							<li class="<?= ($seg1 === 'acc_retur_beli') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_retur_beli') ?>">Retur Pembelian</a>
							</li>
							<li class="<?= in_array($page_name, ['acc_pemasok/v_data_pemasok', 'acc_pemasok/v_detail_pemasok']) ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_pemasok') ?>">Data Pemasok</a>
							</li>
							<li class="<?= ($page_name == 'acc_pemasok/v_master_data') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_master_pemasok') ?>">Master Data Pemasok</a>
							</li>
						</ul>
					</li>

					<!-- 7. Persediaan & HPP -->
					<li class="nav-parent <?= in_array($seg1, ['acc_persediaan', 'acc_penyesuaian_stok']) ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-boxes" aria-hidden="true"></i>
							<span>Persediaan</span>
						</a>
						<ul class="nav nav-children">
							<li>
								<a class="nav-link" href="<?= base_url('stock_gudang/show/default') ?>">Stock Gudang (Qty)</a>
							</li>
							<li class="<?= ($seg1 === 'acc_persediaan') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_persediaan') ?>">Kartu Stok & Valuasi HPP</a>
							</li>
							<li class="<?= ($seg1 === 'acc_penyesuaian_stok') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_penyesuaian_stok') ?>">Penyesuaian Persediaan</a>
							</li>
						</ul>
					</li>

					<!-- 8. Aset Tetap -->
					<li class="nav-parent <?= ($seg1 === 'acc_aset_penyusutan') ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-desktop" aria-hidden="true"></i>
							<span>Aset Tetap</span>
						</a>
						<ul class="nav nav-children">
							<li>
								<a class="nav-link" href="<?= base_url('aset/show/list') ?>">Daftar Aset Perusahaan</a>
							</li>
							<li class="<?= ($seg1 === 'acc_aset_penyusutan') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_aset_penyusutan') ?>">Penyusutan Bulanan</a>
							</li>
						</ul>
					</li>

					<!-- 9. Perpajakan & Coretax -->
					<li class="nav-parent <?= (in_array($page_name, ['acc_pemasok/v_bukti_lapor_pajak', 'surat_new/v_list_app_pajak', 'surat_new/v_detail_app_pajak', 'surat_new/v_app_pajak']) || $seg1 == 'salary' || in_array($seg1, ['acc_pajak_keluaran', 'acc_pajak_masukan', 'acc_spt_ppn', 'acc_pph'])) ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-file-invoice-dollar" aria-hidden="true"></i>
							<span>Perpajakan (Coretax)</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= ($seg1 === 'acc_pajak_keluaran') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_pajak_keluaran') ?>">Faktur Pajak Keluaran & XML</a>
							</li>
							<li class="<?= ($seg1 === 'acc_pajak_masukan') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_pajak_masukan') ?>">Faktur Pajak Masukan (Lokal/PIB)</a>
							</li>
							<li class="<?= ($seg1 === 'acc_spt_ppn') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_spt_ppn') ?>">Rekap SPT Masa PPN</a>
							</li>
							<li class="<?= ($seg1 === 'acc_pph') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_pph') ?>">Bukti Potong PPh & e-Bupot</a>
							</li>
							<li class="<?= in_array($page_name, ['surat_new/v_list_app_pajak', 'surat_new/v_detail_app_pajak', 'surat_new/v_app_pajak']) ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('surat_new/show/list_app_pajak') ?>">Approval Faktur Pajak</a>
							</li>
							<li class="<?= $page_name == 'acc_pemasok/v_bukti_lapor_pajak' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_bukti_lapor_pajak') ?>">Data Bukti Lapor Pajak</a>
							</li>
							<?php if (isAdmin() || isHrd() || sessPenggunaId() == 64) { ?>
								<li class="<?= ($seg1 == 'salary') ? 'nav-active' : ''; ?>">
									<a class="nav-link" href="<?= base_url('salary') ?>">Import PPh 21 (Salary)</a>
								</li>
							<?php } ?>
						</ul>
					</li>

					<!-- 10. Daftar Laporan -->
					<li class="nav-parent <?= (in_array($page_name, ['acc_pemasok/v_laporan_keuangan', 'surat/v_export_persetujuan']) || $seg1 === 'acc_laporan') ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-balance-scale" aria-hidden="true"></i>
							<span>Daftar Laporan</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= ($seg1 === 'acc_laporan') ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_laporan') ?>">Laporan Keuangan (Laba Rugi & Neraca)</a>
							</li>
							<li class="<?= $page_name == 'acc_pemasok/v_laporan_keuangan' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_laporan_keuangan') ?>">Arsip Dokumen Laporan Keuangan</a>
							</li>
							<li class="<?= $page_name == 'surat/v_export_persetujuan' ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('export_persetujuan?from=accounting') ?>">Export Excel Persetujuan</a>
							</li>
						</ul>
					</li>

					<!-- 11. Menu Operasional Lainnya -->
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
