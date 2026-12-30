<?php
// Self-check aturan persetujuan dan jumlah hari cuti (Md_surat_part_two)
// Jalankan: php -d zend.assertions=1 tests/cuti_approval_test.php
if (!defined('BASEPATH')) {
	define('BASEPATH', __DIR__);
}
if (!defined('GA_USER_ID')) {
	define('GA_USER_ID', 771);
}
if (!class_exists('CI_Model')) {
	class CI_Model {}
}
require_once __DIR__ . '/../application/models/Md_surat_part_two.php';

// 1. Urutan GA -> HR -> GM
assert(Md_surat_part_two::levelCutiUntukUser(0, 771) === 'ttd_1');
assert(Md_surat_part_two::levelCutiUntukUser(1, 69) === 'ttd_2');
assert(Md_surat_part_two::levelCutiUntukUser(1, 744) === 'ttd_2');
assert(Md_surat_part_two::levelCutiUntukUser(2, 33) === 'ttd_3');

// 2. Tidak boleh melompati tahap, dan tidak boleh memundurkan status
assert(Md_surat_part_two::cekTahapCuti(0, 'ttd_3', 33)['allowed'] === false);
assert(Md_surat_part_two::cekTahapCuti(3, 'ttd_1', 771)['allowed'] === false);

// 3. Karyawan lain tidak berhak di tahap mana pun, dan level yang tidak dikenal ditolak
foreach (['ttd_1', 'ttd_2', 'ttd_3', 'ttd_9', ''] as $i => $level) {
	assert(Md_surat_part_two::cekTahapCuti($i, $level, 200)['allowed'] === false);
}

// 4. Surat yang disetujui final, ditolak, atau dibatalkan tidak bisa diproses lagi
foreach ([3, 4, 5] as $status) {
	foreach ([1, 771, 69, 744, 33] as $user) {
		assert(Md_surat_part_two::levelCutiUntukUser($status, $user) === '');
	}
}

// 5. Cuti SGM berhenti di HR
assert(Md_surat_part_two::levelCutiUntukUser(1, 744, true) === 'ttd_2');
assert(Md_surat_part_two::levelCutiUntukUser(2, 33, true) === '');

// 6. Jumlah hari harus sama dengan hari kerja
assert(Md_surat_part_two::cekTotalHariCuti('3', 3)['valid'] === true);
foreach (['1', '4', '-3', '3 hari', ''] as $total) {
	assert(Md_surat_part_two::cekTotalHariCuti($total, 3)['valid'] === false);
}
assert(Md_surat_part_two::cekTotalHariCuti('0', 0)['valid'] === false);

// 7. Pilihan backup boleh satu nilai atau beberapa, tanpa duplikat dan nilai kosong
assert(Md_surat_part_two::daftarIdBackup('') === []);
assert(Md_surat_part_two::daftarIdBackup('201') === [201]);
assert(Md_surat_part_two::daftarIdBackup(['201', '', '200', '201']) === [201, 200]);

// 8. Tanda tangan: atasan di kanan baris pertama, backup mengisi kolom lainnya
$backup = function ($id, $tercatat = 1) { return (object)['id_pengguna' => $id, 'nama' => 'B' . $id, 'jabatan' => 'Staf', 'disetujui' => 0, 'tercatat' => $tercatat]; };
$atasan = (object)['pengguna_id' => 9, 'nama' => 'Atasan', 'jabatan' => 'Staf'];
$susun = function ($daftar, $atasan) {
	return array_map(function ($baris) {
		return array_map(function ($t) { return $t['id'] ?? null; }, $baris);
	}, Md_surat_part_two::susunTtdPendukung($daftar, $atasan, false));
};
assert($susun([], null) === []);
assert($susun([$backup(1, 0)], null) === []);
assert($susun([], $atasan) === [[null, null, 9]]);
assert($susun([$backup(1)], null) === [[1, null, null]]);
assert($susun([$backup(1)], $atasan) === [[1, null, 9]]);
assert($susun([$backup(1), $backup(2)], $atasan) === [[1, 2, 9]]);
assert($susun([$backup(1), $backup(2), $backup(3)], $atasan) === [[1, 2, 9], [3, null, null]]);

// 9. HR/GM yang menjadi backup tidak tanda tangan dua kali, backup lain dan atasan tetap
assert(Md_surat_part_two::kolomTtdUtama(744) === 'ttd_2' && Md_surat_part_two::kolomTtdUtama(69) === 'ttd_2');
assert(Md_surat_part_two::kolomTtdUtama('33') === 'ttd_3');
assert(Md_surat_part_two::kolomTtdUtama(771) === '' && Md_surat_part_two::kolomTtdUtama(1) === '');
assert($susun([$backup(33)], null) === []);
assert($susun([$backup(744), $backup(1)], $atasan) === [[1, null, 9]]);
assert($susun([$backup(1), $backup(33), $backup(2)], $atasan) === [[1, 2, 9]]);
$gm = (object)['pengguna_id' => '33', 'nama' => 'GM', 'jabatan' => 'GM'];
assert($susun([], $gm) === []);
assert($susun([$backup(1), $backup(744)], $gm) === [[1, null, null]]);

echo "OK\n";
