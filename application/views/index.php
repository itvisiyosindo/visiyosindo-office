<!doctype html>
<html class="modern fixed has-top-menu has-left-sidebar-half" data-style-switcher-options="{'changeLogo': false}">

<head>
	<base href="<?= base_url() ?>">
	<!-- Basic -->
	<meta charset="UTF-8">

	<title><?= $page_title ?> | <?= $this->config->item('apps_name') ?></title>
	<meta name="keywords" content="Sistem Informasi" />
	<meta name="description" content="<?= $this->config->item('apps_name') ?>">

	<!-- Mobile Metas -->
	<!--<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />-->
	<meta name="viewport" content="width=device-width, initial-scale=1.0">

	<?php include 'includes_css.php'; ?>

	<!-- Head Libs -->
	<script src="<?= base_url('assets/') ?>vendor/modernizr/modernizr.js"></script>

</head>

<body>
	<section class="body">

		<!-- start: header -->
		<?php include 'includes_header.php'; ?>
		<!-- end: header -->

		<div class="inner-wrapper">
			<!-- start: sidebar -->
			<?php
			if ($switch == "home") {
				include 'includes_aside.php';
			} else if ($switch == "kepegawaian") {
				include 'includes_aside_kepegawaian.php';
			} else if ($switch == "helpdesk") {
				include 'includes_aside_helpdesk.php';
			} else if ($switch == "inventory") {
				include 'includes_aside_inventory.php';
			} else if ($switch == "dokumen") {
				include 'includes_aside_dokumen.php';
			} else if ($switch == "marketing") {
				include 'includes_aside_marketing.php';
			} else if ($switch == "visilab") {
				include 'includes_aside_visilab.php';
			} else if ($switch == "accounting") {
				include 'includes_aside_accounting.php';
			}

			?>
			<!-- end: sidebar -->

			<section role="main" class="content-body content-body-modern mt-0">
				<!-- start: page -->
				<?php if (function_exists('renderApprovalRejectionBannerForCurrentPage')) { echo renderApprovalRejectionBannerForCurrentPage($page_name); } ?>
				<?php
				if ($switch == 'accounting') {
					$vaSeg1 = strtolower((string) $this->uri->segment(1));
					$vaExcluded = ($vaSeg1 === 'after_sales' || in_array($page_name, ['v_member_visiacademy', 'member_visiacademy/v_member_visiacademy']));
					if (!$vaExcluded) {
						include 'includes_visi_accounting_topnav.php';
					}
				}
				?>
				<?php include 'pages/' . $page_name . '.php'; ?>
				<?php if (isset($page_name) && (strpos($page_name, 'v_stock_gudang') === 0 || $page_name === 'stock/v_stock')) {
					include 'pages/part_modal_detail_stock.php';
				} ?>
				<?php if (function_exists('renderHelpdeskCatatanPanelForCurrentPage')) { echo renderHelpdeskCatatanPanelForCurrentPage(isset($switch) ? $switch : '', isset($page_name) ? $page_name : ''); } ?>
				<!-- end: page -->
			</section>

			<?php if (isAdmin()) {
				$this->load->view('includes_admin_modal_edit');
			} ?>
			<?php include 'includes_js.php'; ?>
	</section>
</body>

</html>