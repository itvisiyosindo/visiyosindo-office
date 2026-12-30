<?php $isAccEmbed = ($this->input->get('embed', true) === '1'); ?>
<!doctype html>
<html class="modern fixed <?= $isAccEmbed ? 'acc-embed-mode' : 'has-top-menu has-left-sidebar-half' ?>" data-style-switcher-options="{'changeLogo': false}">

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
	<?php if ($isAccEmbed): ?>
	<style>
		html.acc-embed-mode, html.acc-embed-mode body { background: #f4f6f9 !important; overflow-x: hidden; }
		html.acc-embed-mode .inner-wrapper { padding-top: 0 !important; min-height: 100vh !important; }
		html.acc-embed-mode .content-body,
		html.acc-embed-mode .content-body.content-body-modern {
			margin-left: 0 !important;
			padding: 10px 14px 20px !important;
			width: 100% !important;
		}
		html.acc-embed-mode header.page-header { display: none !important; }
		html.acc-embed-mode .acc-page-wrap { padding-top: 0 !important; }
	</style>
	<?php endif; ?>

	<!-- Head Libs -->
	<script src="<?= base_url('assets/') ?>vendor/modernizr/modernizr.js"></script>

</head>

<body>
	<section class="body">

		<?php if (!$isAccEmbed): ?>
		<!-- start: header -->
		<?php include 'includes_header.php'; ?>
		<!-- end: header -->
		<?php endif; ?>

		<div class="inner-wrapper">
			<?php if (!$isAccEmbed): ?>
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
			<?php endif; ?>

			<section role="main" class="content-body content-body-modern mt-0">
				<!-- start: page -->
				<?php if (function_exists('renderApprovalRejectionBannerForCurrentPage')) { echo renderApprovalRejectionBannerForCurrentPage($page_name); } ?>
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
			<?php if (!$isAccEmbed && function_exists('sessPenggunaId') && sessPenggunaId()): ?>
				<?php include 'includes_internal_chat_widget.php'; ?>
				<?php /* Robot 3D VISION disembunyikan sementara agar halaman lebih ringan: include 'includes_ai_assistant_widget.php'; */ ?>
			<?php endif; ?>
			<?php if ($isAccEmbed): ?>
			<script>
			(function() {
				if (!window.parent || window.parent === window || !window.parent.AccWorkspace) return;
				document.addEventListener('click', function(ev) {
					if (ev.ctrlKey || ev.metaKey || ev.shiftKey) return;
					var a = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
					if (!a) return;
					if (a.getAttribute('target') === '_blank' || a.hasAttribute('download')) return;
					var href = a.getAttribute('href') || '';
					if (!href || href === '#' || href.indexOf('javascript:') === 0) return;
					if (/print_|export_|download_|logout/i.test(href)) return;
					if (/\/(acc_[a-z0-9_]+|dashboard_accounting)/i.test(href)) {
						ev.preventDefault();
						var title = (a.getAttribute('title') || a.textContent || 'Visi Accounting').trim().replace(/\s+/g, ' ').slice(0, 32);
						window.parent.AccWorkspace.openTab(href, title);
					}
				});
			})();
			</script>
			<?php endif; ?>
	</section>
</body>

</html>