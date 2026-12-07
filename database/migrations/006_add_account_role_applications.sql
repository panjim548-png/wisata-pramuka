USE db_wisata_pramuka;

CREATE TABLE permohonan_akun (
  id_permohonan BIGINT AUTO_INCREMENT PRIMARY KEY,
  role ENUM('pengelola','pemandu') NOT NULL,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  no_telepon VARCHAR(20) NULL,
  alamat TEXT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_permohonan_akun_email_status (email, status),
  INDEX idx_permohonan_akun_status_created (status, created_at)
) ENGINE=InnoDB;
