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

		// Susun ZIP tanpa kompresi (isinya PDF, yang sudah terkompresi)
		const tabelCrc = Uint32Array.from({ length: 256 }, (_, n) => {
			for (let k = 0; k < 8; k++) n = n & 1 ? (n >>> 1) ^ 0xEDB88320 : n >>> 1
			return n >>> 0
		})
		const buatZip = (berkas) => {
			const kini = new Date()
			const jam = (kini.getHours() << 11) | (kini.getMinutes() << 5) | (kini.getSeconds() >> 1)
			const tgl = ((kini.getFullYear() - 1980) << 9) | ((kini.getMonth() + 1) << 5) | kini.getDate()
			const isi = [], indeks = []
			let posisi = 0, panjangIndeks = 0
			const kepala = (ukuran, angka) => {
				const b = new DataView(new ArrayBuffer(ukuran))
				angka.forEach(([letak, nilai, bit]) => bit === 16 ? b.setUint16(letak, nilai, true) : b.setUint32(letak, nilai, true))
				return b.buffer
			}
			berkas.forEach(({ nama, data }) => {
				const namaByte = new TextEncoder().encode(nama)
				let crc = 0xFFFFFFFF
				for (const byte of data) crc = tabelCrc[(crc ^ byte) & 0xFF] ^ (crc >>> 8)
				crc = (crc ^ 0xFFFFFFFF) >>> 0
				const umum = (a) => [[a, 20, 16], [a + 6, jam, 16], [a + 8, tgl, 16], [a + 10, crc], [a + 14, data.length], [a + 18, data.length], [a + 22, namaByte.length, 16]]
				isi.push(kepala(30, [[0, 0x04034b50], ...umum(4)]), namaByte, data)
				indeks.push(kepala(46, [[0, 0x02014b50], [4, 20, 16], ...umum(6), [42, posisi]]), namaByte)
				posisi += 30 + namaByte.length + data.length
				panjangIndeks += 46 + namaByte.length
			})
			const akhir = kepala(22, [[0, 0x06054b50], [8, berkas.length, 16], [10, berkas.length, 16], [12, panjangIndeks], [16, posisi]])
			return new Blob([...isi, ...indeks, akhir], { type: 'application/zip' })
		}

		const alamat = (aksi, tambahan = '') => '<?= base_url('surat_unduh/') ?>' + aksi + '<?= '/' . $jenis . '/' . ($cakupan ?? 'semua') ?>' + tambahan
		const ambilPdf = async (url) => {
			// Dicoba dua kali, karena server kadang hanya sibuk sebentar
			for (let coba = 1; coba <= 2; coba++) {
				try {
					const res = await fetch(url, { credentials: 'same-origin' })
					if (res.ok && (res.headers.get('Content-Type') || '').includes('application/pdf')) {
						return new Uint8Array(await res.arrayBuffer())
					}
				} catch (e) {}
			}
			return null
		}

		$('#btn-download-semua').on('click', async function() {
			const btn = $(this)
			const label = btn.html()
			const proses = (teks) => btn.html('<i class="fas fa-spinner fa-spin mr-1"></i> ' + teks)
			btn.prop('disabled', true)
			proses('Menyiapkan ZIP...')
			try {
				const periode = '?' + new URLSearchParams({
					tahun: pilihanTahun.val() || '',
					dari: dari.val(),
					sampai: sampai.val()
				})
				const res = await fetch(alamat('daftar') + periode, { credentials: 'same-origin' })
				const info = await res.json().catch(() => ({}))
				if (!res.ok || !info.surat) {
					throw new Error(info.msg || 'File ZIP gagal dibuat. Muat ulang halaman lalu coba lagi.')
				}

				const antrean = info.surat.map((s) => ({ nama: s.nama, url: alamat('cetak', '/' + s.id) }))
				if (info.lampiran) {
					antrean.push({ nama: 'Daftar_Lampiran.pdf', url: alamat('lampiran') + periode })
				}
				let berikutnya = 0, selesai = 0
				const pekerja = async () => {
					while (berikutnya < antrean.length) {
						const berkas = antrean[berikutnya++]
						berkas.data = await ambilPdf(berkas.url)
						proses('Menyiapkan ' + (++selesai) + ' dari ' + antrean.length + ' file...')
					}
				}
				await Promise.all([pekerja(), pekerja(), pekerja()])

				const jadi = antrean.filter((b) => b.data)
				const gagal = antrean.filter((b) => !b.data)
				if (!jadi.length) {
					throw new Error('File ZIP gagal dibuat. Muat ulang halaman lalu coba lagi.')
				}
				const url = URL.createObjectURL(buatZip(jadi))
				const a = document.createElement('a')
				a.href = url
				a.download = info.zip
				document.body.appendChild(a)
				a.click()
				a.remove()
				setTimeout(() => URL.revokeObjectURL(url), 60000)
				if (gagal.length) {
					Swal.fire('ZIP belum lengkap', gagal.length + ' file gagal dibuat dan tidak ada di ZIP: ' + gagal.map((b) => b.nama).join(', '), 'warning')
				}
			} catch (e) {
				Swal.fire('Gagal', e.message, 'error')
			} finally {
				btn.prop('disabled', false).html(label)
			}
		})
	})
</script>
