-- Migration: Fitur Jadwal Instalasi Unit (REQ-IT-202612-004)
-- Tanggal: 2026-12-18

CREATE TABLE IF NOT EXISTS `jadwal_instalasi_unit` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `kode_jadwal` VARCHAR(32) NOT NULL,
  `jenis_po` ENUM('PO Mesin', 'PO Ukes & Upar', 'PO Kalibrasi') NOT NULL DEFAULT 'PO Mesin',
  `no_po` VARCHAR(100) DEFAULT NULL,
  `id_pelanggan` INT(11) DEFAULT NULL,
  `nama_customer` VARCHAR(200) NOT NULL,
  `alamat_customer` TEXT DEFAULT NULL,
  `provinsi` VARCHAR(100) DEFAULT NULL,
  `kota` VARCHAR(100) DEFAULT NULL,
  `unit_instalasi` VARCHAR(255) NOT NULL,
  `catatan` TEXT DEFAULT NULL,

  -- Penjadwalan & Integrasi Kalender
  `tanggal_mulai` DATE DEFAULT NULL,
  `tanggal_selesai` DATE DEFAULT NULL,
  `teknisi_id` INT(11) DEFAULT NULL,
  `visilab_jadwal_id` INT(11) DEFAULT NULL,

  -- Form Customer & Verifikasi Ganda (Visilab + Teknisi)
  `form_customer_sent_at` DATETIME DEFAULT NULL,
  `verif_visilab_by` INT(11) DEFAULT NULL,
  `verif_visilab_at` DATETIME DEFAULT NULL,
  `verif_teknisi_by` INT(11) DEFAULT NULL,
  `verif_teknisi_at` DATETIME DEFAULT NULL,
  `is_locked` TINYINT(1) NOT NULL DEFAULT 0,

  -- Pengajuan Surat Dinas (GA) & Opsi Pesawat
  `surat_dinas_status` ENUM('belum', 'diajukan', 'diproses', 'selesai') NOT NULL DEFAULT 'belum',
  `surat_dinas_diajukan_by` INT(11) DEFAULT NULL,
  `surat_dinas_diajukan_at` DATETIME DEFAULT NULL,
  `surat_dinas_nomor` VARCHAR(100) DEFAULT NULL,
  `perlu_pesawat` TINYINT(1) NOT NULL DEFAULT 0,
  `opsi_jadwal_pesawat` TEXT DEFAULT NULL,

  -- Akomodasi & Pembiayaan (Accounting)
  `akomodasi_status` ENUM('belum', 'menunggu', 'diproses', 'disetujui') NOT NULL DEFAULT 'belum',
  `estimasi_biaya` DECIMAL(14,2) DEFAULT NULL,
  `akomodasi_catatan` TEXT DEFAULT NULL,
  `akomodasi_verified_by` INT(11) DEFAULT NULL,
  `akomodasi_verified_at` DATETIME DEFAULT NULL,

  -- Output / Dokumentasi
  `dokumentasi` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('draft', 'rencana', 'terkunci', 'selesai', 'batal') NOT NULL DEFAULT 'draft',

  `created_by` INT(11) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_by` INT(11) DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kode_jadwal` (`kode_jadwal`),
  KEY `idx_tanggal` (`tanggal_mulai`, `tanggal_selesai`),
  KEY `idx_teknisi` (`teknisi_id`),
  KEY `idx_status` (`status`),
  KEY `idx_visilab_jadwal` (`visilab_jadwal_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
