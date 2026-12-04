-- Migrasi Tabel `surat_peringatan` untuk mendukung Master Template Surat Peringatan PT Visi Yosindo Medikal
-- Aman dijalankan pada database existing (hanya menambah kolom baru, tidak mengubah/menghapus data lama)

ALTER TABLE `surat_peringatan`
  ADD COLUMN `nik` varchar(50) DEFAULT NULL AFTER `nama`,
  ADD COLUMN `departemen` varchar(100) DEFAULT NULL AFTER `jabatan`,
  ADD COLUMN `pasal` varchar(100) DEFAULT NULL AFTER `kesalahan`,
  ADD COLUMN `ayat` varchar(100) DEFAULT NULL AFTER `pasal`,
  ADD COLUMN `judul_ketentuan` text DEFAULT NULL AFTER `ayat`,
  ADD COLUMN `tgl_mulai` date DEFAULT NULL AFTER `masa`,
  ADD COLUMN `tgl_berakhir` date DEFAULT NULL AFTER `tgl_mulai`,
  ADD COLUMN `tempat_surat` varchar(100) DEFAULT 'Pekanbaru' AFTER `tgl_pengajuan`,
  ADD COLUMN `tgl_penerimaan` date DEFAULT NULL AFTER `ttd_3`;
