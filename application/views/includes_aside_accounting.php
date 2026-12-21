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
					$getTab = strtolower((string) $this->input->get('tab', true));
					$kbTab = $getTab !== '' ? $getTab : 'rekening';
					$umTipe = strtoupper((string) $this->input->get('tipe', true));
					if ($umTipe !== 'PEMBELIAN') { $umTipe = 'PENJUALAN'; }

					$vaPerusahaanSegs  = ['acc_preferensi', 'acc_proyek', 'acc_mata_uang', 'acc_transaksi_berulang', 'acc_persetujuan', 'acc_periode', 'acc_saldo_awal'];
					$vaBukuBesarSegs   = ['acc_coa', 'acc_beban', 'acc_jurnal', 'acc_buku_besar', 'acc_anggaran', 'acc_revaluasi_kurs', 'acc_payroll_posting'];
					$vaKasBankSegs     = ['acc_kas_bank', 'acc_giro'];
					$vaPenjualanSegs   = ['acc_penjualan', 'acc_penjualan_siklus', 'acc_piutang', 'acc_retur_jual', 'acc_pelanggan', 'acc_harga_jual', 'acc_pos'];
					$vaPembelianSegs   = ['acc_pembelian', 'acc_pembelian_siklus', 'acc_landed_cost', 'acc_hutang', 'acc_retur_beli'];
					$vaPersediaanSegs  = ['acc_barang_jasa', 'acc_persediaan', 'acc_pemindahan_barang', 'acc_penyesuaian_stok', 'acc_pekerjaan_pesanan'];
					$vaManufakturSegs  = ['acc_manufaktur'];
					$vaAsetTetapSegs   = ['acc_aset_tetap', 'acc_aset_penyusutan'];
					$vaPajakSegs       = ['acc_pajak_keluaran', 'acc_pajak_masukan', 'acc_spt_ppn', 'acc_pph'];

					$isVaPerusahaan  = in_array($seg1, $vaPerusahaanSegs, true) || ($seg1 === 'acc_perusahaan' && $getTab !== 'nsfp') || ($seg1 === 'acc_modul' && $seg2 === 'saldo_awal');
					$isVaBukuBesar   = in_array($seg1, $vaBukuBesarSegs, true);
					$isVaKasBank     = in_array($seg1, $vaKasBankSegs, true);
					$isVaPenjualan   = in_array($seg1, $vaPenjualanSegs, true) || ($seg1 === 'acc_uang_muka' && $umTipe === 'PENJUALAN');
					$isVaPembelian   = in_array($seg1, $vaPembelianSegs, true) || ($seg1 === 'acc_uang_muka' && $umTipe === 'PEMBELIAN');
					$isVaPersediaan  = in_array($seg1, $vaPersediaanSegs, true);
					$isVaManufaktur  = in_array($seg1, $vaManufakturSegs, true);
					$isVaAsetTetap   = in_array($seg1, $vaAsetTetapSegs, true);
					$isVaPajak       = in_array($seg1, $vaPajakSegs, true) || ($seg1 === 'acc_perusahaan' && $getTab === 'nsfp');
					$isVaLaporan     = ($seg1 === 'acc_laporan');
					$isVaBeranda     = ($seg1 === 'dashboard_accounting' || $page_name === 'dashboard_accounting');
					$isVisiAccActive = ($isVaBeranda || $isVaPerusahaan || $isVaBukuBesar || $isVaKasBank || $isVaPenjualan || $isVaPembelian || $isVaPersediaan || $isVaManufaktur || $isVaAsetTetap || $isVaPajak || $isVaLaporan);
					?>

					<!-- 1. Visi Accounting (100% Setara Modul Accurate Online) -->
					<li class="nav-parent <?= $isVisiAccActive ? 'nav-active nav-expanded' : '' ?>">
						<a class="nav-link" href="javascript:void(0);">
							<i class="fas fa-calculator" aria-hidden="true"></i>
							<span>Visi Accounting <span class="badge badge-success ml-1" style="font-size:9px;letter-spacing:.4px;vertical-align:middle;padding:2px 5px;background:#059669;color:#fff;font-weight:700;">FULL</span></span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= $isVaBeranda ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('dashboard_accounting') ?>">Beranda</a>
							</li>
							<li class="nav-parent <?= $isVaPerusahaan ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Perusahaan</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_preferensi') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_preferensi') ?>">Preferensi &amp; HPP</a></li>
									<li class="<?= ($seg1 === 'acc_perusahaan' && in_array($getTab, ['', 'cabang', 'departemen'], true)) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_perusahaan?tab=cabang') ?>">Cabang &amp; Departemen</a></li>
									<li class="<?= ($seg1 === 'acc_proyek') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_proyek') ?>">Proyek</a></li>
									<li class="<?= ($seg1 === 'acc_mata_uang') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_mata_uang') ?>">Mata Uang &amp; Kurs</a></li>
									<li class="<?= ($seg1 === 'acc_perusahaan' && $getTab === 'syarat') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_perusahaan?tab=syarat') ?>">Syarat Pembayaran</a></li>
									<li class="<?= ($seg1 === 'acc_perusahaan' && in_array($getTab, ['pengiriman', 'fob'], true)) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_perusahaan?tab=pengiriman') ?>">Pengiriman &amp; FOB</a></li>
									<li class="<?= ($seg1 === 'acc_perusahaan' && $getTab === 'pajak') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_perusahaan?tab=pajak') ?>">Tarif Pajak</a></li>
									<li class="<?= ($seg1 === 'acc_perusahaan' && $getTab === 'karyawan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_perusahaan?tab=karyawan') ?>">Karyawan &amp; Sales</a></li>
									<li class="<?= ($seg1 === 'acc_transaksi_berulang') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_transaksi_berulang') ?>">Transaksi Berulang</a></li>
									<li class="<?= ($seg1 === 'acc_persetujuan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_persetujuan') ?>">Persetujuan (Approval)</a></li>
									<li class="<?= ($seg1 === 'acc_periode') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_periode') ?>">Periode &amp; Proses Akhir Bulan</a></li>
									<li class="<?= ($seg1 === 'acc_saldo_awal' || ($seg1 === 'acc_modul' && $seg2 === 'saldo_awal')) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_saldo_awal') ?>">Saldo Awal (Cut-Off)</a></li>
									<li class="<?= ($seg1 === 'acc_perusahaan' && $getTab === 'log') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_perusahaan?tab=log') ?>">Log Aktivitas</a></li>
									<li class="<?= ($page_name === 'acc_pemasok/v_sk_ketentuan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_sk_ketentuan') ?>">SK &amp; Ketentuan</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaBukuBesar ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Buku Besar</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_coa') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_coa') ?>">Akun Perkiraan (COA)</a></li>
									<li class="<?= ($seg1 === 'acc_beban') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_beban') ?>">Pencatatan Beban</a></li>
									<li class="<?= ($seg1 === 'acc_jurnal') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_jurnal') ?>">Jurnal Umum</a></li>
									<li class="<?= ($seg1 === 'acc_buku_besar') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_buku_besar') ?>">Buku Besar &amp; Neraca Saldo</a></li>
									<li class="<?= ($seg1 === 'acc_anggaran') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_anggaran') ?>">Anggaran (Budgeting)</a></li>
									<li class="<?= ($seg1 === 'acc_revaluasi_kurs') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_revaluasi_kurs') ?>">Revaluasi Kurs Valas</a></li>
									<li class="<?= ($seg1 === 'acc_payroll_posting') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_payroll_posting') ?>">Auto-Jurnal Gaji</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaKasBank ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Kas &amp; Bank</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_kas_bank' && $kbTab === 'rekening') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_kas_bank?tab=rekening') ?>">Rekening Kas &amp; Bank</a></li>
									<li class="<?= ($seg1 === 'acc_kas_bank' && $kbTab === 'transaksi') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_kas_bank?tab=transaksi') ?>">Penerimaan &amp; Pengeluaran</a></li>
									<li class="<?= ($seg1 === 'acc_kas_bank' && $kbTab === 'transfer') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_kas_bank?tab=transfer') ?>">Transfer Antar Bank</a></li>
									<li class="<?= ($seg1 === 'acc_kas_bank' && $kbTab === 'histori') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_kas_bank?tab=histori') ?>">Histori Bank</a></li>
									<li class="<?= ($seg1 === 'acc_kas_bank' && $kbTab === 'rekonsiliasi') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_kas_bank?tab=rekonsiliasi') ?>">Rekonsiliasi &amp; SmartLink</a></li>
									<li class="<?= ($seg1 === 'acc_giro') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_giro') ?>">Giro &amp; Cek Mundur</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaPenjualan ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Penjualan</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_penjualan_siklus' && in_array($getTab, ['', 'penawaran'], true)) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_penjualan_siklus?tab=penawaran') ?>">Penawaran Penjualan (SQ)</a></li>
									<li class="<?= ($seg1 === 'acc_penjualan_siklus' && $getTab === 'pesanan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_penjualan_siklus?tab=pesanan') ?>">Pesanan Penjualan (SO)</a></li>
									<li class="<?= ($seg1 === 'acc_penjualan_siklus' && $getTab === 'pengiriman') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_penjualan_siklus?tab=pengiriman') ?>">Pengiriman Pesanan (DO)</a></li>
									<li class="<?= ($seg1 === 'acc_penjualan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_penjualan') ?>">Faktur Penjualan (Invoice)</a></li>
									<li class="<?= ($seg1 === 'acc_piutang') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_piutang') ?>">Penerimaan Penjualan (AR)</a></li>
									<li class="<?= ($seg1 === 'acc_uang_muka' && $umTipe === 'PENJUALAN') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_uang_muka?tipe=PENJUALAN') ?>">Uang Muka Penjualan (DP)</a></li>
									<li class="<?= ($seg1 === 'acc_retur_jual') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_retur_jual') ?>">Retur Penjualan</a></li>
									<li class="<?= ($seg1 === 'acc_penjualan_siklus' && $getTab === 'tukar_faktur') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_penjualan_siklus?tab=tukar_faktur') ?>">Tukar Faktur</a></li>
									<li class="<?= ($seg1 === 'acc_penjualan_siklus' && $getTab === 'komisi') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_penjualan_siklus?tab=komisi') ?>">Komisi Penjual</a></li>
									<li class="<?= ($seg1 === 'acc_penjualan_siklus' && $getTab === 'klaim') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_penjualan_siklus?tab=klaim') ?>">Klaim Pelanggan</a></li>
									<li class="<?= ($seg1 === 'acc_pelanggan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pelanggan') ?>">Pelanggan &amp; Limit Kredit</a></li>
									<li class="<?= ($seg1 === 'acc_harga_jual') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_harga_jual') ?>">Daftar Harga Jual</a></li>
									<li class="<?= ($seg1 === 'acc_pos') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pos') ?>">POS / Kasir</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaPembelian ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Pembelian</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_pembelian_siklus' && in_array($getTab, ['', 'permintaan'], true)) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pembelian_siklus?tab=permintaan') ?>">Permintaan Pembelian (PR)</a></li>
									<li class="<?= ($seg1 === 'acc_pembelian_siklus' && $getTab === 'pesanan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pembelian_siklus?tab=pesanan') ?>">Pesanan Pembelian (PO)</a></li>
									<li class="<?= ($seg1 === 'acc_pembelian_siklus' && $getTab === 'penerimaan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pembelian_siklus?tab=penerimaan') ?>">Penerimaan Barang (GRN)</a></li>
									<li class="<?= ($seg1 === 'acc_pembelian') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pembelian') ?>">Faktur Pembelian (AP)</a></li>
									<li class="<?= ($seg1 === 'acc_landed_cost') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_landed_cost') ?>">Landed Cost &amp; PIB Impor</a></li>
									<li class="<?= ($seg1 === 'acc_hutang') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_hutang') ?>">Pembayaran Pembelian (AP)</a></li>
									<li class="<?= ($seg1 === 'acc_uang_muka' && $umTipe === 'PEMBELIAN') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_uang_muka?tipe=PEMBELIAN') ?>">Uang Muka Pembelian (DP)</a></li>
									<li class="<?= ($seg1 === 'acc_retur_beli') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_retur_beli') ?>">Retur Pembelian</a></li>
									<li class="<?= ($seg1 === 'acc_pembelian_siklus' && $getTab === 'harga_pemasok') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pembelian_siklus?tab=harga_pemasok') ?>">Harga Pemasok</a></li>
									<li class="<?= ($seg1 === 'acc_pembelian_siklus' && $getTab === 'klaim') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pembelian_siklus?tab=klaim') ?>">Klaim Pemasok</a></li>
									<li class="<?= ($seg1 === 'acc_pemasok') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pemasok') ?>">Data Pemasok</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaPersediaan ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Persediaan</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_barang_jasa' && in_array($getTab, ['', 'barang'], true)) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_barang_jasa?tab=barang') ?>">Barang &amp; Jasa</a></li>
									<li class="<?= ($seg1 === 'acc_barang_jasa' && in_array($getTab, ['kategori', 'satuan'], true)) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_barang_jasa?tab=kategori') ?>">Kategori &amp; Satuan</a></li>
									<li class="<?= ($seg1 === 'acc_barang_jasa' && in_array($getTab, ['gudang', 'per_gudang'], true)) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_barang_jasa?tab=per_gudang') ?>">Gudang &amp; Stok per Gudang</a></li>
									<li class="<?= ($seg1 === 'acc_barang_jasa' && $getTab === 'stok_min') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_barang_jasa?tab=stok_min') ?>">Stok Minimum</a></li>
									<li class="<?= ($seg1 === 'acc_persediaan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_persediaan') ?>">Kartu Stok &amp; Valuasi HPP</a></li>
									<li class="<?= ($seg1 === 'acc_barang_jasa' && $getTab === 'permintaan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_barang_jasa?tab=permintaan') ?>">Permintaan Barang</a></li>
									<li class="<?= ($seg1 === 'acc_pemindahan_barang') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pemindahan_barang') ?>">Pemindahan Barang</a></li>
									<li class="<?= ($seg1 === 'acc_barang_jasa' && $getTab === 'opname') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_barang_jasa?tab=opname') ?>">Perintah &amp; Hasil Opname</a></li>
									<li class="<?= ($seg1 === 'acc_penyesuaian_stok') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_penyesuaian_stok') ?>">Penyesuaian Persediaan</a></li>
									<li class="<?= ($seg1 === 'acc_pekerjaan_pesanan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pekerjaan_pesanan') ?>">Pekerjaan Pesanan (Job)</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaManufaktur ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Manufaktur</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_manufaktur' && in_array($getTab, ['', 'bom'], true)) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_manufaktur?tab=bom') ?>">Formula Produksi (BOM)</a></li>
									<li class="<?= ($seg1 === 'acc_manufaktur' && $getTab === 'tahapan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_manufaktur?tab=tahapan') ?>">Tahapan Produksi</a></li>
									<li class="<?= ($seg1 === 'acc_manufaktur' && $getTab === 'rencana') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_manufaktur?tab=rencana') ?>">Rencana Produksi</a></li>
									<li class="<?= ($seg1 === 'acc_manufaktur' && $getTab === 'wo') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_manufaktur?tab=wo') ?>">Perintah Kerja (WO)</a></li>
									<li class="<?= ($seg1 === 'acc_manufaktur' && $getTab === 'bahan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_manufaktur?tab=bahan') ?>">Ambil / Kembali Bahan</a></li>
									<li class="<?= ($seg1 === 'acc_manufaktur' && $getTab === 'hasil') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_manufaktur?tab=hasil') ?>">Penyelesaian Barang Jadi</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaAsetTetap ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Aset Tetap</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_aset_tetap' && in_array($getTab, ['', 'daftar'], true)) ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_aset_tetap?tab=daftar') ?>">Daftar Aset Tetap</a></li>
									<li class="<?= ($seg1 === 'acc_aset_tetap' && $getTab === 'kategori') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_aset_tetap?tab=kategori') ?>">Kategori Aset &amp; Pajak</a></li>
									<li class="<?= ($seg1 === 'acc_aset_tetap' && $getTab === 'perubahan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_aset_tetap?tab=perubahan') ?>">Perubahan / Revaluasi Aset</a></li>
									<li class="<?= ($seg1 === 'acc_aset_tetap' && $getTab === 'pindah') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_aset_tetap?tab=pindah') ?>">Pindah Aset / Lokasi</a></li>
									<li class="<?= ($seg1 === 'acc_aset_penyusutan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_aset_penyusutan') ?>">Penyusutan &amp; Disposisi</a></li>
								</ul>
							</li>
							<li class="nav-parent <?= $isVaPajak ? 'nav-active nav-expanded' : '' ?>">
								<a class="nav-link" href="javascript:void(0);">Pajak (Coretax)</a>
								<ul class="nav nav-children">
									<li class="<?= ($seg1 === 'acc_pajak_keluaran') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pajak_keluaran') ?>">Faktur Pajak Keluaran &amp; XML</a></li>
									<li class="<?= ($seg1 === 'acc_pajak_masukan') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pajak_masukan') ?>">Faktur Pajak Masukan</a></li>
									<li class="<?= ($seg1 === 'acc_perusahaan' && $getTab === 'nsfp') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_perusahaan?tab=nsfp') ?>">Penomoran Faktur Pajak (NSFP)</a></li>
									<li class="<?= ($seg1 === 'acc_spt_ppn') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_spt_ppn') ?>">Rekap SPT Masa PPN</a></li>
									<li class="<?= ($seg1 === 'acc_pph') ? 'nav-active' : '' ?>"><a class="nav-link" href="<?= base_url('acc_pph') ?>">Bukti Potong PPh &amp; e-Bupot</a></li>
								</ul>
							</li>
							<li class="<?= $isVaLaporan ? 'nav-active' : '' ?>">
								<a class="nav-link" href="<?= base_url('acc_laporan') ?>">Daftar Laporan (16 Kategori)</a>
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

					<?php if (function_exists('canAccessSppSgmPersetujuan') && canAccessSppSgmPersetujuan()): ?>
					<?php
					$pendingSppAcc = 0;
					$ciSppAcc =& get_instance();
					if (isset($ciSppAcc->db) && $ciSppAcc->db->table_exists('spp_sgm')) {
						$stAccWait = [];
						if (isAdmin()) {
							$stAccWait = ['menunggu_accounting', 'menunggu_direktur'];
						} else {
							if (function_exists('isMeilinaSafitri') && isMeilinaSafitri()) $stAccWait[] = 'menunggu_accounting';
							if (function_exists('isBobAriyos') && isBobAriyos()) $stAccWait[] = 'menunggu_direktur';
						}
						if (!empty($stAccWait)) {
							$pendingSppAcc = (int) $ciSppAcc->db->from('spp_sgm')->where('is_deleted', 0)->where_in('status', $stAccWait)->count_all_results();
						}
					}
					?>
					<li class="<?= ($seg1 == 'spp_sgm') ? 'nav-active' : '' ?>">
						<a class="nav-link" href="<?= base_url('spp_sgm?from=accounting') ?>">
							<i class="fas fa-file-invoice-dollar text-success" aria-hidden="true"></i>
							<span>
								SPP Khusus SGM
								<?php if ($pendingSppAcc > 0): ?>
									<span class="badge badge-danger ml-1"><?= $pendingSppAcc ?></span>
								<?php endif; ?>
							</span>
						</a>
					</li>
					<?php endif; ?>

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
