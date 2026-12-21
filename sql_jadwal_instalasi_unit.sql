-- Migration: Fitur Jadwal Instalasi Unit & SOP Dinas/Biaya/Hotel/Pesawat (REQ-IT-202612-004)
-- Tanggal: 2026-12-18

CREATE TABLE IF NOT EXISTS `jadwal_instalasi_unit` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `kode_jadwal` VARCHAR(32) NOT NULL,
  `id_tiket` INT(11) DEFAULT NULL,
  `kode_tiket` VARCHAR(64) DEFAULT NULL,
  `jenis_po` ENUM('PO Mesin', 'PO Ukes & Upar', 'PO Kalibrasi') NOT NULL DEFAULT 'PO Mesin',
  `no_po` VARCHAR(100) DEFAULT NULL,
  `id_pelanggan` INT(11) DEFAULT NULL,
  `nama_customer` VARCHAR(200) NOT NULL,
  `alamat_customer` TEXT DEFAULT NULL,
  `provinsi` VARCHAR(100) DEFAULT NULL,
  `kota` VARCHAR(100) DEFAULT NULL,
  `unit_instalasi` VARCHAR(255) NOT NULL,
  `pihak_ketiga` VARCHAR(200) DEFAULT NULL,
  `catatan` TEXT DEFAULT NULL,

  -- Penjadwalan & Integrasi Kalender
  `tanggal_mulai` DATE DEFAULT NULL,
  `tanggal_selesai` DATE DEFAULT NULL,
  `teknisi_id` INT(11) DEFAULT NULL,
  `visilab_jadwal_id` INT(11) DEFAULT NULL,

  -- Form Customer & Verifikasi Ganda (Visilab + Teknisi)
  `form_customer_sent_at` DATETIME DEFAULT NULL,
  `form_customer_catatan` TEXT DEFAULT NULL,
  `verif_visilab_by` INT(11) DEFAULT NULL,
  `verif_visilab_at` DATETIME DEFAULT NULL,
  `verif_teknisi_by` INT(11) DEFAULT NULL,
  `verif_teknisi_at` DATETIME DEFAULT NULL,
  `is_locked` TINYINT(1) NOT NULL DEFAULT 0,

  -- Tarik / Tautkan Surat Dinas dari Modul Surat Dinas (surat_pd_dinas) atau Job Tiket
  `surat_dinas_id` INT(11) DEFAULT NULL,
  `surat_dinas_status` ENUM('belum', 'diajukan', 'disetujui_atasan', 'diproses', 'selesai', 'ditolak') NOT NULL DEFAULT 'belum',
  `surat_dinas_diajukan_by` INT(11) DEFAULT NULL,
  `surat_dinas_diajukan_at` DATETIME DEFAULT NULL,
  `surat_dinas_approved_by` INT(11) DEFAULT NULL,
  `surat_dinas_approved_at` DATETIME DEFAULT NULL,
  `surat_dinas_catatan_approval` TEXT DEFAULT NULL,
  `surat_dinas_nomor` VARCHAR(100) DEFAULT NULL,
  `surat_dinas_file` VARCHAR(255) DEFAULT NULL,
  `surat_dinas_ga_by` INT(11) DEFAULT NULL,
  `surat_dinas_ga_at` DATETIME DEFAULT NULL,

  -- Pengajuan & Booking Pesawat
  `perlu_pesawat` TINYINT(1) NOT NULL DEFAULT 0,
  `opsi_jadwal_pesawat` TEXT DEFAULT NULL,
  `pesawat_nominal` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `pesawat_lampiran` VARCHAR(255) DEFAULT NULL,
  `pesawat_status` ENUM('tidak_perlu', 'diajukan', 'disetujui', 'booked', 'ditolak') NOT NULL DEFAULT 'tidak_perlu',
  `pesawat_kode_booking` VARCHAR(120) DEFAULT NULL,
  `pesawat_approved_by` INT(11) DEFAULT NULL,
  `pesawat_approved_at` DATETIME DEFAULT NULL,

  -- Pengajuan & Booking Hotel / Penginapan
  `perlu_hotel` TINYINT(1) NOT NULL DEFAULT 0,
  `hotel_nama` VARCHAR(200) DEFAULT NULL,
  `hotel_checkin` DATE DEFAULT NULL,
  `hotel_checkout` DATE DEFAULT NULL,
  `hotel_malam` INT(11) NOT NULL DEFAULT 0,
  `hotel_nominal` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `hotel_status` ENUM('tidak_perlu', 'diajukan', 'disetujui', 'booked', 'ditolak') NOT NULL DEFAULT 'tidak_perlu',
  `hotel_kode_booking` VARCHAR(120) DEFAULT NULL,
  `hotel_approved_by` INT(11) DEFAULT NULL,
  `hotel_approved_at` DATETIME DEFAULT NULL,

  -- Rincian Biaya Dinas (SOP LTA) & Approval Accounting / Head of Accounting
  `hari_dinas` INT(11) NOT NULL DEFAULT 1,
  `biaya_darat` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `biaya_bagasi` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `biaya_uang_saku` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `biaya_pulsa` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `biaya_transport_lokasi` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `biaya_lain` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `estimasi_biaya` DECIMAL(14,2) DEFAULT NULL,
  `akomodasi_status` ENUM('belum', 'menunggu', 'verifikasi_acc', 'disetujui', 'ditolak') NOT NULL DEFAULT 'belum',
  `akomodasi_catatan` TEXT DEFAULT NULL,
  `akomodasi_verified_by` INT(11) DEFAULT NULL,
  `akomodasi_verified_at` DATETIME DEFAULT NULL,
  `biaya_approved_by` INT(11) DEFAULT NULL,
  `biaya_approved_at` DATETIME DEFAULT NULL,
  `biaya_approval_catatan` TEXT DEFAULT NULL,

  -- Alur Pemesanan Akomodasi & Transportasi (Non-Lumpsum: PIC <-> Bu Mulya <-> Pak Rangga)
  `moda_transport` VARCHAR(64) DEFAULT NULL,
  `akomodasi_stage` VARCHAR(32) NOT NULL DEFAULT 'belum',
  `pic_request_catatan` TEXT DEFAULT NULL,
  `pic_request_by` INT(11) DEFAULT NULL,
  `pic_request_at` DATETIME DEFAULT NULL,
  `opsi_acc_text` TEXT DEFAULT NULL,
  `opsi_acc_gdrive` TEXT DEFAULT NULL,
  `opsi_acc_by` INT(11) DEFAULT NULL,
  `opsi_acc_at` DATETIME DEFAULT NULL,
  `pilihan_pic_text` TEXT DEFAULT NULL,
  `pilihan_pic_by` INT(11) DEFAULT NULL,
  `pilihan_pic_at` DATETIME DEFAULT NULL,
  `pengajuan_acc_nominal` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `pengajuan_acc_gdrive` TEXT DEFAULT NULL,
  `pesawat_tiket_gdrive` TEXT DEFAULT NULL,
  `hotel_voucher_gdrive` TEXT DEFAULT NULL,
  `tiket_terbit_by` INT(11) DEFAULT NULL,
  `tiket_terbit_at` DATETIME DEFAULT NULL,
  `akomodasi_history` TEXT DEFAULT NULL,

  -- Pra-Keberangkatan Teknisi (Notifikasi Tugas & Form Ceklis Kesiapan)
  `notif_berangkat_sent_at` DATETIME DEFAULT NULL,
  `ceklis_toolkit` TINYINT(1) NOT NULL DEFAULT 0,
  `ceklis_dokumen` TINYINT(1) NOT NULL DEFAULT 0,
  `ceklis_bast` TINYINT(1) NOT NULL DEFAULT 0,
  `ceklis_kondisi_prima` TINYINT(1) NOT NULL DEFAULT 0,
  `ceklis_catatan` TEXT DEFAULT NULL,
  `ceklis_filled_by` INT(11) DEFAULT NULL,
  `ceklis_filled_at` DATETIME DEFAULT NULL,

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

CREATE TABLE IF NOT EXISTS `jadwal_instalasi_config` (
  `config_key` VARCHAR(64) NOT NULL,
  `config_value` TEXT DEFAULT NULL,
  `updated_by` INT(11) DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `jadwal_instalasi_price_cache` (
  `cache_key` VARCHAR(128) NOT NULL,
  `provider` VARCHAR(24) NOT NULL DEFAULT 'serpapi',
  `payload` MEDIUMTEXT NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cache_key`),
  KEY `idx_provider_created` (`provider`, `created_at`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
