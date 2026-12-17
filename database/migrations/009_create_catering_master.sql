USE db_wisata_pramuka;

CREATE TABLE IF NOT EXISTS catering (
  id_catering INT AUTO_INCREMENT PRIMARY KEY,
  nama_catering VARCHAR(100) NOT NULL,
  alamat VARCHAR(255) DEFAULT '',
  no_telepon VARCHAR(20) DEFAULT '',
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS menu_catering (
  id_menu_catering INT AUTO_INCREMENT PRIMARY KEY,
  id_catering INT NOT NULL,
  nama_menu VARCHAR(100) NOT NULL,
  keterangan VARCHAR(255) DEFAULT '',
  harga DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_menu_catering_master FOREIGN KEY (id_catering) REFERENCES catering(id_catering)
) ENGINE=InnoDB;
