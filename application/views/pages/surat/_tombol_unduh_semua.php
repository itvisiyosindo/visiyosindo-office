<?php
// $jenis: kunci di Surat_unduh::_jenis(), $cakupan: 'semua' (default) atau 'milik'
// $pilihTahun: false kalau halamannya sudah punya filter #tahun, supaya tidak ada dua pilihan tahun
?>
<?php if ($pilihTahun ?? true) { ?>
	<select id="tahun-unduh" class="form-control form-control-sm d-inline-block align-middle" style="width: auto; font-weight: 600;" title="Tahun surat yang diunduh">
		<option value="">Semua Tahun</option>
		<?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--) { ?>
			<option value="<?= $y ?>"><?= $y ?></option>
		<?php } ?>
	</select>
<?php } ?>
<button type="button" id="btn-download-semua" class="btn btn-sm btn-success font-weight-bold text-nowrap">
	<i class="fas fa-download mr-1"></i> Download Semua (PDF)
</button>
<script>
	document.addEventListener('DOMContentLoaded', function() {
		$('#btn-download-semua').on('click', async function() {
			const btn = $(this)
			const label = btn.html()
			btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyiapkan PDF, mohon tunggu...')
			try {
				const tahun = $('#tahun-unduh, #tahun').first().val() || ''
				const res = await fetch('<?= base_url('surat_unduh/pdf/' . $jenis . '/' . ($cakupan ?? 'semua')) ?>?tahun=' + encodeURIComponent(tahun), {
					credentials: 'same-origin'
				})
				if (!res.ok || !(res.headers.get('Content-Type') || '').includes('application/pdf')) {
					const info = await res.json().catch(() => ({}))
					throw new Error(info.msg || 'PDF gagal dibuat. Muat ulang halaman lalu coba lagi.')
				}
				const nama = /filename="([^"]+)"/.exec(res.headers.get('Content-Disposition') || '')
				const url = URL.createObjectURL(await res.blob())
				const a = document.createElement('a')
				a.href = url
				a.download = nama ? nama[1] : 'Surat.pdf'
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
</script>
