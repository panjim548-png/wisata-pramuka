USE db_wisata_pramuka;

CREATE TABLE IF NOT EXISTS pengelola_catering (
  id_pengelola_catering INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  no_telepon VARCHAR(20) NULL,
  alamat TEXT NULL,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE permohonan_akun
  MODIFY COLUMN role ENUM('pengelola','pemandu','catering') NOT NULL;
