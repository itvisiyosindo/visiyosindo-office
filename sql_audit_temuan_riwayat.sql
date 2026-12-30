-- Tabel baru untuk riwayat temuan audit kinerja. Tidak mengubah tabel yang sudah ada.
CREATE TABLE IF NOT EXISTS audit_temuan_riwayat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year INT NOT NULL,
  item_id VARCHAR(100) NOT NULL,
  status_audit VARCHAR(50) NOT NULL,
  catatan TEXT NULL,
  dicatat_oleh INT NULL,
  dicatat_oleh_nm VARCHAR(150) NULL,
  created_at DATETIME NULL,
  KEY idx_year_item (year, item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
