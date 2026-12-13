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
					$seg1 = strtolower((string) $this->uri->segment(1));
					$seg2 = strtolower((string) $this->uri->segment(2));
					$kbTab = strtolower((string) $this->input->get('tab', true));
					if ($kbTab === '') { $kbTab = 'rekening'; }
					$umTipe = strtoupper((string) $this->input->get('tipe', true));
					if ($umTipe !== 'PEMBELIAN') { $umTipe = 'PENJUALAN'; }

					$vaPerusahaanSegs  = ['acc_preferensi', 'acc_mata_uang', 'acc_periode', 'acc_saldo_awal'];
					$vaBukuBesarSegs   = ['acc_coa', 'acc_beban', 'acc_jurnal', 'acc_buku_besar', 'acc_revaluasi_kurs', 'acc_payroll_posting'];
					$vaKasBankSegs     = ['acc_kas_bank'];
					$vaPenjualanSegs   = ['acc_penjualan', 'acc_piutang', 'acc_retur_jual'];
					$vaPembelianSegs   = ['acc_pembelian', 'acc_landed_cost', 'acc_hutang', 'acc_retur_beli'];
					$vaPersediaanSegs  = ['acc_persediaan', 'acc_pemindahan_barang', 'acc_penyesuaian_stok', 'acc_aset_penyusutan'];
					$vaPajakSegs       = ['acc_pajak_keluaran', 'acc_pajak_masukan', 'acc_spt_ppn', 'acc_pph'];

					$isVaPerusahaan  = in_array($seg1, $vaPerusahaanSegs, true) || ($seg1 === 'acc_modul' && $seg2 === 'saldo_awal');
					$isVaBukuBesar   = in_array($seg1, $vaBukuBesarSegs, true);
					$isVaKasBank     = in_array($seg1, $vaKasBankSegs, true);
					$isVaPenjualan   = in_array($seg1, $vaPenjualanSegs, true) || ($seg1 === 'acc_uang_muka' && $umTipe === 'PENJUALAN');
					$isVaPembelian   = in_array($seg1, $vaPembelianSegs, true) || ($seg1 === 'acc_uang_muka' && $umTipe === 'PEMBELIAN');
					$isVaPersediaan  = in_array($seg1, $vaPersediaanSegs, true);
					$isVaPajak       = in_array($seg1, $vaPajakSegs, true);
					$isVaLaporan     = ($seg1 === 'acc_laporan');
					$isVaBeranda     = ($seg1 === 'dashboard_accounting' || $page_name === 'dashboard_accounting');
					$isVisiAccActive = ($isVaBeranda || $isVaPerusahaan || $isVaBukuBesar || $isVaKasBank || $isVaPenjualan || $isVaPembelian || $isVaPersediaan || $isVaPajak || $isVaLaporan);
					?>

					<!-- 1. Visi Accounting (Semua Submenu di Sidebar) -->
					<li class="nav-parent <?= $isVisiAccActive ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="javascript:void(0);">
							<i class="fas fa-calculator" aria-hidden="true"></i>
							<span>Visi Accounting <span class="badge badge-warning ml-1" style="font-size:9px;letter-spacing:.5px;vertical-align:middle;padding:2px 5px;background:#f59e0b;color:#fff;font-weight:700;">BETA</span></span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= $isVaBeranda ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('dashboard_accounting') ?>">Beranda</a>
							</li>
							<li class="nav-parent <?= $isVaPerusahaan ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Perusahaan</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_preferensi') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_preferensi') ?>">Preferensi & HPP</a></li>
									<li class="<?= ($seg1 === 'acc_mata_uang') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_mata_uang') ?>">Mata Uang & Kurs</a></li>
									<li class="<?= ($seg1 === 'acc_periode') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_periode') ?>">Periode & Tutup Buku</a></li>
									<li class="<?= ($seg1 === 'acc_saldo_awal' || ($seg1 === 'acc_modul' && $seg2 === 'saldo_awal')) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_saldo_awal') ?>">Saldo Awal (Cut-Off)</a></li>
									<li class="<?= ($page_name === 'acc_pemasok/v_sk_ketentuan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_sk_ketentuan') ?>">SK & Ketentuan</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaBukuBesar ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Buku Besar</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_coa') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_coa') ?>">Akun Perkiraan (COA)</a></li>
									<li class="<?= ($seg1 === 'acc_beban') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_beban') ?>">Pencatatan Beban</a></li>
									<li class="<?= ($seg1 === 'acc_jurnal') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_jurnal') ?>">Jurnal Umum</a></li>
									<li class="<?= ($seg1 === 'acc_buku_besar') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_buku_besar') ?>">Buku Besar & Neraca Saldo</a></li>
									<li class="<?= ($seg1 === 'acc_revaluasi_kurs') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_revaluasi_kurs') ?>">Revaluasi Kurs Valas</a></li>
									<li class="<?= ($seg1 === 'acc_payroll_posting') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_payroll_posting') ?>">Auto-Jurnal Gaji</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaKasBank ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Kas & Bank</a>
								<ul class="nav nav-children">
									<li class="<?= ($isVaKasBank && $kbTab === 'rekening') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_kas_bank?tab=rekening') ?>">Rekening Kas & Bank</a></li>
									<li class="<?= ($isVaKasBank && $kbTab === 'transaksi') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_kas_bank?tab=transaksi') ?>">Penerimaan & Pengeluaran</a></li>
									<li class="<?= ($isVaKasBank && $kbTab === 'transfer') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_kas_bank?tab=transfer') ?>">Transfer Antar Bank</a></li>
									<li class="<?= ($isVaKasBank && $kbTab === 'histori') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_kas_bank?tab=histori') ?>">Histori Bank</a></li>
									<li class="<?= ($isVaKasBank && $kbTab === 'rekonsiliasi') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_kas_bank?tab=rekonsiliasi') ?>">Rekonsiliasi Bank</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaPenjualan ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Penjualan</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_penjualan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_penjualan') ?>">Faktur Penjualan (Invoice)</a></li>
									<li class="<?= ($seg1 === 'acc_piutang') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_piutang') ?>">Penerimaan Penjualan (AR)</a></li>
									<li class="<?= ($seg1 === 'acc_uang_muka' && $umTipe === 'PENJUALAN') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_uang_muka?tipe=PENJUALAN') ?>">Uang Muka Penjualan (DP)</a></li>
									<li class="<?= ($seg1 === 'acc_retur_jual') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_retur_jual') ?>">Retur Penjualan</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaPembelian ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Pembelian</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_pembelian') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pembelian') ?>">Faktur Pembelian (AP)</a></li>
									<li class="<?= ($seg1 === 'acc_landed_cost') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_landed_cost') ?>">Landed Cost & PIB Impor</a></li>
									<li class="<?= ($seg1 === 'acc_hutang') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_hutang') ?>">Pembayaran Pembelian (AP)</a></li>
									<li class="<?= ($seg1 === 'acc_uang_muka' && $umTipe === 'PEMBELIAN') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_uang_muka?tipe=PEMBELIAN') ?>">Uang Muka Pembelian (DP)</a></li>
									<li class="<?= ($seg1 === 'acc_retur_beli') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_retur_beli') ?>">Retur Pembelian</a></li>
									<li class="<?= ($seg1 === 'acc_pemasok') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pemasok') ?>">Data Pemasok</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaPersediaan ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Persediaan & Aset</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_persediaan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_persediaan') ?>">Kartu Stok & Valuasi HPP</a></li>
									<li class="<?= ($seg1 === 'acc_pemindahan_barang') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pemindahan_barang') ?>">Pemindahan Barang</a></li>
									<li class="<?= ($seg1 === 'acc_penyesuaian_stok') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_penyesuaian_stok') ?>">Penyesuaian Persediaan</a></li>
									<li class="<?= ($seg1 === 'acc_aset_penyusutan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_aset_penyusutan') ?>">Penyusutan & Disposisi Aset</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaPajak ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Pajak (Coretax)</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_pajak_keluaran') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pajak_keluaran') ?>">Faktur Pajak Keluaran & XML</a></li>
									<li class="<?= ($seg1 === 'acc_pajak_masukan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pajak_masukan') ?>">Faktur Pajak Masukan</a></li>
									<li class="<?= ($seg1 === 'acc_spt_ppn') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_spt_ppn') ?>">Rekap SPT Masa PPN</a></li>
									<li class="<?= ($seg1 === 'acc_pph') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pph') ?>">Bukti Potong PPh & e-Bupot</a></li>
								</ul>
							</li>
							<li class="<?= $isVaLaporan ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_laporan') ?>">Laporan</a>
							</li>
						</ul>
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
						<a class="nav-link" href="javascript:void(0);">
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
						<a class="nav-link" href="javascript:void(0);">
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
						<a class="nav-link" href="javascript:void(0);">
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

	(function() {
		var aside = document.getElementById('sidebar-left');
		if (!aside) return;

		// Restore & persist sidebar scroll position immediately before paint
		var scroller = aside.querySelector('.nano-content');
		if (scroller) {
			try {
				var savedPos = localStorage.getItem('sidebar-left-position');
				if (savedPos !== null) scroller.scrollTop = parseInt(savedPos, 10) || 0;
			} catch (e) {}
			scroller.addEventListener('scroll', function() {
				try { localStorage.setItem('sidebar-left-position', String(scroller.scrollTop)); } catch (e) {}
			}, { passive: true });
		}

		aside.addEventListener('click', function(ev) {
			var a = ev.target && ev.target.closest ? ev.target.closest('a.nav-link') : null;
			if (!a) return;
			if (scroller) {
				try { localStorage.setItem('sidebar-left-position', String(scroller.scrollTop)); } catch (e) {}
			}

			// Guard parent toggle links so <base href> never reloads page
			var rawHref = a.getAttribute('href') || '';
			if (rawHref === '#' || rawHref.indexOf('javascript:') === 0) {
				ev.preventDefault();
				return;
			}
			// Never intercept Logout or modified clicks (Ctrl/Shift/Meta)
			if (ev.ctrlKey || ev.metaKey || ev.shiftKey || /auth\/logout/i.test(rawHref)) {
				return;
			}

			var label = (a.textContent || '').trim().replace(/\s+/g, ' ');

			// If inside Accurate Multi-Tab Workspace -> open as tab with ZERO page refresh!
			if (window.AccWorkspace && typeof window.AccWorkspace.openTab === 'function') {
				ev.preventDefault();
				window.AccWorkspace.openTab(rawHref, label || 'Visi Accounting');
				return;
			}

			// If on a standalone accounting page, open inside Workspace shell seamlessly
			if (/\/(acc_[a-z0-9_]+|dashboard_accounting)/i.test(rawHref)) {
				try {
					var base = new URL('<?= base_url() ?>');
					var target = new URL(rawHref, base);
					var rel = (target.pathname.replace(base.pathname, '') + (target.search || '')).replace(/^\/+/, '');
					if (rel && rel.toLowerCase() !== 'dashboard_accounting') {
						ev.preventDefault();
						window.location.href = '<?= base_url('dashboard_accounting') ?>?open=' + encodeURIComponent(rel) + '&title=' + encodeURIComponent(label || 'Modul');
						return;
					}
				} catch (e) {}
			}

			// Optimistically update active highlight right away for instant feedback
			aside.querySelectorAll('li.nav-active:not(.nav-parent)').forEach(function(li) {
				li.classList.remove('nav-active');
			});
			if (a.parentElement && !a.parentElement.classList.contains('nav-parent')) {
				a.parentElement.classList.add('nav-active');
			}

			// In-page tab switch without reload for Kas & Bank tabs when already on acc_kas_bank
			if (window.location.pathname.toLowerCase().indexOf('/acc_kas_bank') !== -1 && rawHref.toLowerCase().indexOf('acc_kas_bank?tab=') !== -1) {
				var m = rawHref.match(/[?&]tab=([a-z0-9_]+)/i);
				if (m && m[1]) {
					var tabBtn = document.querySelector('#kbTabs .acc-tab-btn[data-tab="tab-' + m[1] + '"]');
					if (tabBtn) {
						ev.preventDefault();
						tabBtn.click();
						var ul = a.closest('ul.nav-children');
						if (ul) {
							ul.querySelectorAll('li').forEach(function(li) { li.classList.remove('nav-active'); });
						}
						if (a.parentElement) a.parentElement.classList.add('nav-active');
						if (window.history && window.history.replaceState) {
							window.history.replaceState(null, '', rawHref);
						}
					}
				}
			}
		});
	})();
</script>
