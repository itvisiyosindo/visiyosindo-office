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
				<button type="button" id="btn-download-semua" class="btn btn-sm btn-success">
				    <i class="fas fa-download"></i>&nbsp;&nbsp;Download Semua (PDF)
				</button>
		</div>
		<br>
		<div class="card-body">
			<div class="table-responsive">
				<table class="table table-striped table-sm table-bordered table-hover" id="kt_table_1">
					<thead>
						<tr>
							<th> # </th>
							<th> Nomor</th>
							<th> Tanggal</th>
							<th> Penyerah</th>
							<th> Penerima</th>
							<th> Status</th>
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
				url: 'surat_new/pagination/list_sta',
				type: 'POST',
				data: function(e) {
					e.tahun = $('#tahun').val()
					e.csrf_token = token
				}
			},
			columnDefs: [{
				targets: [0, 1, 2, 3, 4, 5],
				className: 'text-center'
			}]
		})

		$('#btn-download-semua').on('click', async function() {
			const btn = $(this)
			const label = btn.html()
			btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>&nbsp;&nbsp;Menyiapkan PDF, mohon tunggu...')
			try {
				const res = await fetch('surat_new/download_semua_sta', { credentials: 'same-origin' })
				if (res.status === 404) throw new Error('Belum ada surat Serah Terima Aset yang bisa diunduh.')
				if (!res.ok || !(res.headers.get('Content-Type') || '').includes('application/pdf')) {
					throw new Error('PDF gagal dibuat. Muat ulang halaman lalu coba lagi.')
				}
				const nama = /filename="([^"]+)"/.exec(res.headers.get('Content-Disposition') || '')
				const url = URL.createObjectURL(await res.blob())
				const a = document.createElement('a')
				a.href = url
				a.download = nama ? nama[1] : 'Serah_Terima_Aset_Semua.pdf'
				document.body.appendChild(a)
				a.click()
				a.remove()
				setTimeout(() => URL.revokeObjectURL(url), 60000)
			} catch (e) {
				Swal.fire('Gagal', e.message, 'error')
			} finally {
				btn.prop('disabled', false).html(label)
			}
		})
	})

	function updateDatatable() {
		table.ajax.reload(null, false)
	}
</script>