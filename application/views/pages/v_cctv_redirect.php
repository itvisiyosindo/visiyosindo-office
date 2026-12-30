<header class="page-header">
	<h2><i class="fas fa-video mr-2"></i><?= html_escape($page_title) ?></h2>
	<div class="right-wrapper text-right">
		<ol class="breadcrumbs">
			<li><a href="<?= base_url('dashboard') ?>"><i class="fas fa-home"></i></a></li>
			<li><span>Live CCTV</span></li>
		</ol>
	</div>
</header>

<div class="row">
	<div class="col-12">
		<div class="card">
			<div class="card-body text-center py-5">
				<i class="fas fa-server fa-3x text-info mb-3"></i>
				<h4 class="font-weight-bold mb-2">Monitoring CCTV Dipindahkan ke Server Terpisah</h4>
				<p class="text-muted mb-3">
					Untuk menjaga performa dan kestabilan server Office, layanan Live CCTV dijalankan pada server tersendiri.
				</p>
				<?php if (!empty($can_manage)): ?>
					<div class="alert alert-info d-inline-block text-left mb-0">
						<strong>Admin:</strong> Tambahkan baris berikut di file <code>.env</code> server agar menu <strong>Live CCTV</strong> otomatis redirect ke server baru:<br>
						<code>CCTV_EXTERNAL_URL=https://cctv.visiyosindo.id</code>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
