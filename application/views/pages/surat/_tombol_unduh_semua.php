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
<?php }
$namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
foreach (['dari' => 1, 'sampai' => 12] as $batas => $awal) { ?>
	<?php if ($batas === 'sampai') { ?><span class="small text-muted">s/d</span><?php } ?>
	<select id="bulan-<?= $batas ?>" class="form-control form-control-sm d-inline-block align-middle bulan-unduh" style="width: auto; font-weight: 600;" title="Pilih tahun dulu" disabled>
		<?php foreach ($namaBulan as $i => $nama) { ?>
			<option value="<?= $i + 1 ?>" <?= $i + 1 === $awal ? 'selected' : '' ?>><?= $nama ?></option>
		<?php } ?>
	</select>
<?php } ?>
<button type="button" id="btn-download-semua" class="btn btn-sm btn-success font-weight-bold text-nowrap">
	<i class="fas fa-download mr-1"></i> Download Semua (ZIP)
</button>
<script>
	document.addEventListener('DOMContentLoaded', function() {
		const pilihanTahun = $('#tahun-unduh, #tahun').first()
		const dari = $('#bulan-dari')
		const sampai = $('#bulan-sampai')

		// Rentang bulan baru bisa dipilih setelah tahunnya dipilih
		const aturBulan = () => {
			const adaTahun = !!pilihanTahun.val()
			$('.bulan-unduh').prop('disabled', !adaTahun).attr('title', adaTahun ? 'Rentang bulan surat yang diunduh' : 'Pilih tahun dulu')
			if (!adaTahun) {
				dari.val('1')
				sampai.val('12')
			}
		}
		pilihanTahun.on('change', aturBulan)
		aturBulan()
		dari.on('change', () => +dari.val() > +sampai.val() && sampai.val(dari.val()))
		sampai.on('change', () => +sampai.val() < +dari.val() && dari.val(sampai.val()))

		$('#btn-download-semua').on('click', async function() {
			const btn = $(this)
			const label = btn.html()
			btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyiapkan ZIP, mohon tunggu...')
			try {
				const periode = new URLSearchParams({
					tahun: pilihanTahun.val() || '',
					dari: dari.val(),
					sampai: sampai.val()
				})
				const res = await fetch('<?= base_url('surat_unduh/zip/' . $jenis . '/' . ($cakupan ?? 'semua')) ?>?' + periode, {
					credentials: 'same-origin'
				})
				if (!res.ok || !(res.headers.get('Content-Type') || '').includes('application/zip')) {
					const info = await res.json().catch(() => ({}))
					throw new Error(info.msg || 'File ZIP gagal dibuat. Muat ulang halaman lalu coba lagi.')
				}
				const nama = /filename="([^"]+)"/.exec(res.headers.get('Content-Disposition') || '')
				const url = URL.createObjectURL(await res.blob())
				const a = document.createElement('a')
				a.href = url
				a.download = nama ? nama[1] : 'Surat.zip'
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
