<header class="page-header">
	<h2><i class="icons icon-user-follow"></i>&nbsp;<?= $page_title ?></h2>
	<div class="right-wrapper text-left">
		<ol class="breadcrumbs">
			<li><span><?= $page_desc ?></span></li>
		</ol>
	</div>
</header>

<div class="row">
	<div class="col">
		<div class="">
				<a href="surat/show/pengajuan/surat_peringatan" id="btn-a-per_biaya" class="btn btn-sm btn-success">
				    <i class="fas fa-plus">&nbsp;&nbsp;Ajukan Surat Peringatan Karyawan</i></a>
				<?php $this->load->view('pages/surat/_tombol_unduh_semua', ['jenis' => 'sp', 'cakupan' => 'milik']); ?>
			
		</div>
		<br>
		<div class="card-body">
			<div class="table-responsive">
				<table class="table table-striped table-sm table-bordered table-hover" id="kt_table_1">
					<thead>
						<tr>
							<th> # </th>
							<th> Kode Surat</th>
							<th> Kategori</th>
							<th> Status</th>
							<th> Aksi</th>
						</tr>
					</thead>
				</table>
			</div>
		</div>
	</div>
</div>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		table = $('#kt_table_1').DataTable({
			responsive: false,
			processing: true,
			serverSide: true,
			order: [ 
				[0, 'desc']
			],
			ajax: {
				url: 'surat/pagination/my_surat_peringatan',
				type: 'POST',
				data: function(e) {
					e.tahun = $('#tahun').val()
					e.csrf_token = token
				}
			},
			columnDefs: [{
				targets: [0, 1, 2, 3, 4],
				className: 'text-center'
			}]
		})

		$(document).on('click', '.btn-resend-sp', function() {
			var id = $(this).data('id')
			Swal.fire({
				title: 'Kirim Ulang Notifikasi?',
				text: 'Notifikasi in-app dan WhatsApp akan dikirim ulang kepada penerima SP.',
				icon: 'question',
				showCancelButton: true,
				confirmButtonText: 'Ya, Kirim',
				cancelButtonText: 'Batal'
			}).then(function(result) {
				if (result.isConfirmed) {
					$.ajax({
						url: 'surat/resend_notif_sp/' + id,
						type: 'POST',
						dataType: 'json',
						data: { csrf_token: token },
						success: function(res) {
							if (res && res.status === 'success') {
								Swal.fire('Berhasil', res.message, 'success')
							} else {
								Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal mengirim notifikasi.', 'error')
							}
						},
						error: function() {
							Swal.fire('Error', 'Terjadi kesalahan saat mengirim notifikasi.', 'error')
						}
					})
				}
			})
		})
	})

	function updateDatatable() {
		table.ajax.reload(null, false)
	}
</script>