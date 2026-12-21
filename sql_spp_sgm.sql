-- ============================================================================
-- Pengajuan SPP Khusus SGM (PT. Sumpah Gajah Mada)
-- REQ-IT-202612-005
-- Alur: Karyawan SGM -> Accounting (Meilina Safitri) -> Direktur (Bob Ariyos)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `spp_sgm` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `no_spp` VARCHAR(50) NOT NULL,
  `tanggal_pembayaran` DATE NOT NULL,
  `keterangan` TEXT NOT NULL,
  `total_nominal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `terbilang` TEXT NOT NULL,
  `nama_bank` VARCHAR(100) NOT NULL,
  `no_rekening` VARCHAR(100) NOT NULL,
  `atas_nama` VARCHAR(150) NOT NULL,
  `lokasi_pengajuan` VARCHAR(100) NOT NULL DEFAULT 'Yogyakarta',
  `tanggal_pengajuan` DATE NOT NULL,
  `lampiran_file` VARCHAR(255) DEFAULT NULL,
  `lampiran_nama` VARCHAR(255) DEFAULT NULL,
  `lampiran_link` TEXT DEFAULT NULL,
  `status` ENUM('menunggu_accounting','menunggu_direktur','disetujui','ditolak') NOT NULL DEFAULT 'menunggu_accounting',
  `ttd_accounting` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=pending, 1=disetujui, 2=ditolak',
  `accounting_by` INT(11) DEFAULT NULL,
  `accounting_by_name` VARCHAR(150) DEFAULT NULL,
  `accounting_at` DATETIME DEFAULT NULL,
  `catatan_accounting` TEXT DEFAULT NULL,
  `ttd_direktur` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=pending, 1=disetujui, 2=ditolak',
  `direktur_by` INT(11) DEFAULT NULL,
  `direktur_by_name` VARCHAR(150) DEFAULT NULL,
  `direktur_at` DATETIME DEFAULT NULL,
  `catatan_direktur` TEXT DEFAULT NULL,
  `alasan_penolakan` TEXT DEFAULT NULL,
  `rejected_stage` ENUM('accounting','direktur') DEFAULT NULL,
  `rejected_by` INT(11) DEFAULT NULL,
  `rejected_by_name` VARCHAR(150) DEFAULT NULL,
  `rejected_at` DATETIME DEFAULT NULL,
  `revisi_ke` INT(11) NOT NULL DEFAULT 0,
  `riwayat_json` LONGTEXT DEFAULT NULL,
  `created_by` INT(11) NOT NULL DEFAULT 0,
  `created_by_nama` VARCHAR(150) DEFAULT NULL,
  `created_by_jabatan` VARCHAR(150) DEFAULT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spp_sgm_no` (`no_spp`),
  KEY `idx_spp_sgm_status` (`is_deleted`, `status`),
  KEY `idx_spp_sgm_created_by` (`created_by`),
  KEY `idx_spp_sgm_tgl_pengajuan` (`tanggal_pengajuan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `spp_sgm_detail` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_spp_sgm` INT(11) NOT NULL,
  `tanggal_pembayaran` DATE DEFAULT NULL,
  `keterangan` TEXT NOT NULL,
  `nominal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `urutan` INT(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_spp_sgm_detail_parent` (`id_spp_sgm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
