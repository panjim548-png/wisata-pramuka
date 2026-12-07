USE db_wisata_pramuka;

CREATE TABLE IF NOT EXISTS pengelola_penginapan (
  id_pengelola INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  no_telepon VARCHAR(20),
  alamat TEXT,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE pemandu_wisata
  ADD UNIQUE KEY uq_pemandu_wisata_email (email);
