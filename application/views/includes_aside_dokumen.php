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
								<option value="<?= base_url("dashboard") ?>">Home</option>
								<option value="<?= base_url("dashboard_dokumen") ?>" selected>Dokumen Perusahaan</option>
								<option value="<?= base_url("dashboard_kepegawaian") ?>">Kepegawaian</option>
								<option value="<?= base_url("dashboard_helpdesk") ?>">Helpdesk</option>
								<option value="<?= base_url("dashboard_inventory") ?>">Inventory</option>
								<?php if (isAdmin() || isHrd() || isTeamMarketing() || isCRO() || isGa() || sessPenggunaId() == '75' || sessPenggunaId() == '754' || sessPenggunaId() == '747') { ?>
									<option value="<?= base_url("dashboard_marketing") ?>">Marketing</option>
								<?php } ?>
								<?php if (
									isAdmin() ||
									isHrd() ||
									isCRO() ||
									isGa() ||
									sessPenggunaId() == "54" ||
									sessPenggunaId() == "84" ||
									sessPenggunaId() == "75" ||
									sessPenggunaId() == "15" ||
									sessPenggunaId() == "736" ||
									sessPenggunaId() == "754" ||
									sessPenggunaId() == "757" ||
									sessPenggunaId() == "765" ||
									sessPenggunaId() == '770'
								 || sessPenggunaId() == '780' || isYuliannisa()) { ?>
									<option value="<?= base_url("dashboard_visilab") ?>">Visilab</option>
								<?php } ?>
							
								<?php if (isAccountingUser()) { ?>
									<option value="<?= base_url('dashboard_accounting') ?>" <?= $switch == 'accounting' ? 'selected' : '' ?>>Accounting & Tax</option>
								<?php } ?>
							</select>
						</span>
					</li>

					<li class="<?= in_array($page_name, ["dokumen/v_kategori_dok"])
									? "nav-active"
									: "" ?>">
						<a class="nav-link" href="<?= base_url("dokumen/index/kategori") ?>">
							<i class="fas fa-file" aria-hidden="true"></i>
							<span>Kategori Dokumen</span>
						</a>
					</li>

					<?php if (
						isAdmin() ||
						isGa() ||
						sessPenggunaId() == "54" ||
						sessPenggunaId() == "15" ||
						sessPenggunaId() == "74" ||
						sessPenggunaId() == "75" ||
						sessPenggunaId() == "83" ||
						sessPenggunaId() == "86" ||
						sessPenggunaId() == "23" ||
						sessPenggunaId() == "84" ||
						sessPenggunaId() == "69" ||
						sessPenggunaId() == "744" ||
						sessPenggunaId() == "766"
					) { ?>
						<li class="<?= in_array($page_name, ["dokumen/v_dok_rahasia"])
										? "nav-active"
										: "" ?>">
							<a class="nav-link" href="<?= base_url("dokumen/index/rahasia") ?>">
								<i class="fas fa-file" aria-hidden="true"></i>
								<span>Dokumen Rahasia</span>
							</a>
						</li>
					<?php } ?>

					<li class="<?= in_array($page_name, ["dokumen/v_dok_umum"])
									? "nav-active"
									: "" ?>">
						<a class="nav-link" href="<?= base_url("dokumen/index/umum") ?>">
							<i class="fas fa-file" aria-hidden="true"></i>
							<span>Dokumen Umum</span>
						</a>
					</li>
					<li class="nav-parent <?= in_array($page_name, ["dokumen/v_regulatory_knowledge"]) ? "nav-active nav-expanded" : "" ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-balance-scale" aria-hidden="true"></i>
							<span>Regulatory Affairs</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= ($page_name == "dokumen/v_regulatory_knowledge" && isset($instansi_aktif) && $instansi_aktif == "oss") ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("regulatory_knowledge/instansi/oss") ?>">
									OSS
								</a>
							</li>
							<li class="<?= ($page_name == "dokumen/v_regulatory_knowledge" && isset($instansi_aktif) && $instansi_aktif == "kemenkes") ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("regulatory_knowledge/instansi/kemenkes") ?>">
									Kemenkes
								</a>
							</li>
							<li class="<?= ($page_name == "dokumen/v_regulatory_knowledge" && isset($instansi_aktif) && $instansi_aktif == "bapeten") ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("regulatory_knowledge/instansi/bapeten") ?>">
									BAPETEN
								</a>
							</li>
						</ul>
					</li>
					<?php
					$tpPages = [
						"dokumen/v_tracking_perizinan",
						"dokumen/v_detail_tracking_perizinan",
						"dokumen/v_surat_kontrol_form",
						"dokumen/v_master_tracking_perizinan",
						"dokumen/v_reminder_akl",
						"dokumen/v_permintaan_internal_perizinan",
					];
					$tpInstansiMenu = [
						(object) ['kode' => 'kemenkes', 'nama' => 'Kemenkes'],
						(object) ['kode' => 'bapeten',  'nama' => 'BAPETEN'],
						(object) ['kode' => 'kemendag', 'nama' => 'Kemendag'],
					];
					$tpMyOpenReqCount = 0;
					$CI =& get_instance();
					if (isset($CI->db) && !empty($CI->db->conn_id)) {
						$origDbDebug = $CI->db->db_debug;
						$CI->db->db_debug = FALSE;
						$chkTpTbl = @$CI->db->query("SHOW TABLES LIKE 'tp_instansi'");
						if ($chkTpTbl && $chkTpTbl->num_rows() > 0) {
							$rowsTpIns = $CI->db->select('kode, nama')->from('tp_instansi')->where('is_active', 1)->order_by('urutan', 'ASC')->order_by('id', 'ASC')->get()->result();
							if (!empty($rowsTpIns)) {
								$tpInstansiMenu = $rowsTpIns;
							}
						}
						$chkTpReqTbl = @$CI->db->query("SHOW TABLES LIKE 'tp_permintaan_internal'");
						if ($chkTpReqTbl && $chkTpReqTbl->num_rows() > 0 && function_exists('sessPenggunaId') && (int) sessPenggunaId() > 0) {
							$uidTp = (int) sessPenggunaId();
							$hasCheckerCol = @$CI->db->query("SHOW COLUMNS FROM `tp_permintaan_internal` LIKE 'checker_pengguna_id'");
							$CI->db->from('tp_permintaan_internal r')
								->join('tp_tracking t', 't.id = r.id_tracking AND t.is_deleted = 0', 'left')
								->where('r.is_deleted', 0)
								->where('(r.id_tracking IS NULL OR r.id_tracking = 0 OR t.id IS NOT NULL)', null, false);
							if ($hasCheckerCol && $hasCheckerCol->num_rows() > 0) {
								$CI->db->where("((r.target_pengguna_id = {$uidTp} AND r.status_permintaan IN ('diminta','proses','revisi','revisi_checker')) OR (r.checker_pengguna_id = {$uidTp} AND r.status_permintaan = 'menunggu_checker'))", null, false);
							} else {
								$CI->db->where('r.target_pengguna_id', $uidTp)
									->where_in('r.status_permintaan', ['diminta', 'proses', 'revisi']);
							}
							$tpMyOpenReqCount = (int) $CI->db->count_all_results();
						}
						$CI->db->db_debug = $origDbDebug;
					}
					?>
					<li class="nav-parent <?= in_array($page_name, $tpPages) ? "nav-active nav-expanded" : "" ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-clipboard-check" aria-hidden="true"></i>
							<span>Tracking Dokumen Perizinan</span>
						</a>
						<ul class="nav nav-children">
							<li class="<?= ($page_name == "dokumen/v_tracking_perizinan" && isset($instansi_aktif) && $instansi_aktif == "semua") ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("tracking_perizinan/instansi/semua") ?>">
									Semua Dokumen (General)
								</a>
							</li>
							<?php foreach ($tpInstansiMenu as $tpIns): ?>
								<li class="<?= (in_array($page_name, ["dokumen/v_tracking_perizinan", "dokumen/v_detail_tracking_perizinan"]) && isset($instansi_aktif) && $instansi_aktif == $tpIns->kode) ? "nav-active" : "" ?>">
									<a class="nav-link" href="<?= base_url("tracking_perizinan/instansi/" . $tpIns->kode) ?>">
										<?= htmlspecialchars($tpIns->nama, ENT_QUOTES, 'UTF-8') ?>
									</a>
								</li>
							<?php endforeach; ?>
							<li class="<?= ($page_name == "dokumen/v_permintaan_internal_perizinan") ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("tracking_perizinan/permintaan_internal") ?>">
									Permintaan Internal
									<?php if ($tpMyOpenReqCount > 0): ?>
										<span class="badge badge-warning ml-1"><?= $tpMyOpenReqCount ?></span>
									<?php endif; ?>
								</a>
							</li>
							<li class="<?= ($page_name == "dokumen/v_master_tracking_perizinan") ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("tracking_perizinan/master") ?>">
									Master Dokumen
								</a>
							</li>
							<li class="<?= ($page_name == "dokumen/v_reminder_akl") ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("tracking_perizinan/reminder_akl") ?>">
									Monitoring AKL &amp; AKD
								</a>
							</li>
						</ul>
					</li>
					<li class="nav-parent <?= in_array($page_name, ["v_dok_product", "dokumen/v_dok_product", "v_bhn_presentasi", "v_brosur", "v_manual_book", "v_e_suket"])
												? "nav-active nav-expanded"
												: "" ?>">
						<a class="nav-link" href="#">
							<i class="fas fa-folder" aria-hidden="true"></i>
							<span>Dokumen Product</span>
						</a>
						<ul class="nav nav-children">
							<?php
							$this->load->helper("session_helper");
							foreach (dokumenproduct() as $row) {
								echo "<li>";
								echo '<a class="nav-link" href="' .
									base_url("dokumen/index/product/" . encrypt($row->id)) .
									'">';
								echo "<span>" . $row->keterangan . "</span></a></li>";
							}
							?>
							<li class="<?= $page_name == "v_bhn_presentasi" ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("dokumen/index/bahan_presentasi") ?>">
									Bahan Presentasi
								</a>
							</li>

							<li class="<?= $page_name == "v_brosur" ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("dokumen/index/brosur") ?>">
									Brochure
								</a>
							</li>
							<li class="<?= $page_name == "v_manual_book" ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("dokumen/index/manual_book") ?>">
									Manual Book
								</a>
							</li>

							<li class="<?= $page_name == "v_e_suket" ? "nav-active" : "" ?>">
								<a class="nav-link" href="<?= base_url("dokumen/e_suket") ?>">
									e-Suket
								</a>
							</li>
						</ul>
					</li>



					<?php if (
						isAdmin() ||
						isGa() ||
						sessPenggunaId() == "74" ||
						sessPenggunaId() == "83" ||
						sessPenggunaId() == "84" ||
						sessPenggunaId() == "86" ||
						sessPenggunaId() == "754" ||
						sessPenggunaId() == "736" ||
						sessPenggunaId() == "15" ||
						sessPenggunaId() == "23" ||
						sessPenggunaId() == "54" ||
						sessPenggunaId() == "33" ||
						sessPenggunaId() == "69" ||
						sessPenggunaId() == "744" ||
						sessPenggunaId() == "75" ||
						sessPenggunaId() == "757" ||
						sessPenggunaId() == "760" ||
						sessPenggunaId() == "780"
					) { ?>
						<li class="nav-parent <?= in_array($page_name, ["v_dok_visilab", "visilab/v_dokumen_rahasia"])
													? "nav-active nav-expanded"
													: "" ?>">
							<a class="nav-link" href="#">
								<i class="fas fa-folder" aria-hidden="true"></i>
								<span>Dokumen Visilab</span>
							</a>
							<ul class="nav nav-children">

								<li class="<?= in_array($page_name, ["visilab/v_dokumen_rahasia"])
												? "nav-active"
												: "" ?>">
									<a class="nav-link" href="<?= base_url("Dokumen_rahasia_visilab") ?>">
										<span>Dokumen Rahasia Visilab</span>
									</a>
								</li>

								<?php
								$this->load->helper("session_helper");
								foreach (dokumenvisilab() as $row) {
									echo '<li class="text-wrap">';
									echo '<a class="nav-link" href="' .
										base_url(
											"dokumen/index/visilab/" .
												encrypt($row->id)
										) .
										'">';
									echo "<span>" .
										$row->keterangan .
										"</span></a></li>";
								}
								?>
								<style>
									.text-wrap a {
										display: block;
										white-space: normal !important;
										overflow-wrap: break-word;
										word-break: break-word;

									}
								</style>
							</ul>
						</li>

						<li class="<?= in_array($page_name, ["dokumen/v_kategori_dok_visilab"])
										? "nav-active"
										: "" ?>">
							<a class="nav-link" href="<?= base_url("dokumen/index/kategori_visilab") ?>">
								<i class="fas fa-file" aria-hidden="true"></i>
								<span>Kategori Dokumen Visilab</span>
							</a>
						</li>


					<?php } ?>

					<li class="<?= in_array($page_name, ["dokumen/v_dok_umum_visilab"])
									? "nav-active"
									: "" ?>">
						<a class="nav-link" href="<?= base_url("dokumen/index/umum_visilab") ?>">
							<i class="fas fa-file" aria-hidden="true"></i>
							<span>Dokumen Umum Visilab</span>
						</a>
					</li>

					<li>
						<a class="nav-link text-danger border-top" href="<?= base_url('auth/logout') ?>">
							<i class="fas fa-sign-out-alt text-danger" aria-hidden="true"></i>
							<span>Logout</span>
						</a>
					</li>

					<!-- 
					<li class="<?= in_array($page_name, ["dokumen/v_dok_product"])
									? "nav-active"
									: "" ?>">
						<a class="nav-link" href="<?= base_url("dokumen/product") ?>">
							<i class="fas fa-file" aria-hidden="true"></i>
							<span>Dokumen Product</span>
						</a>
					</li>
					-->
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