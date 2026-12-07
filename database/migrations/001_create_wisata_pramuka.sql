CREATE DATABASE IF NOT EXISTS db_wisata_pramuka
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_wisata_pramuka;

CREATE TABLE admin (
  id_admin INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  no_telepon VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
  id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  no_telepon VARCHAR(20),
  alamat TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE penginapan (
  id_penginapan INT AUTO_INCREMENT PRIMARY KEY,
  nama_penginapan VARCHAR(100) NOT NULL,
  jenis ENUM('apung','homestay') NOT NULL,
  harga_per_malam DECIMAL(12,2) NOT NULL,
  deskripsi TEXT,
  kapasitas INT DEFAULT 1,
  status ENUM('tersedia','penuh','nonaktif') DEFAULT 'tersedia'
) ENGINE=InnoDB;

CREATE TABLE pemandu_wisata (
  id_pemandu INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  no_telepon VARCHAR(20),
  email VARCHAR(100),
  password VARCHAR(255),
  status ENUM('aktif','nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB;

CREATE TABLE menu_penginapan (
  id_menu INT AUTO_INCREMENT PRIMARY KEY,
  id_penginapan INT NOT NULL,
  nama_menu VARCHAR(100) NOT NULL,
  harga DECIMAL(12,2) NOT NULL DEFAULT 0,
  termasuk_paket BOOLEAN DEFAULT FALSE,
  CONSTRAINT fk_menu_penginapan FOREIGN KEY (id_penginapan) REFERENCES penginapan(id_penginapan)
) ENGINE=InnoDB;

CREATE TABLE pilihan_ikan (
  id_ikan INT AUTO_INCREMENT PRIMARY KEY,
  id_penginapan INT NOT NULL,
  nama_ikan VARCHAR(100) NOT NULL,
  berat_kg DECIMAL(5,2) DEFAULT 1,
  harga DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_ikan_penginapan FOREIGN KEY (id_penginapan) REFERENCES penginapan(id_penginapan)
) ENGINE=InnoDB;

CREATE TABLE layanan_wisata (
  id_layanan INT AUTO_INCREMENT PRIMARY KEY,
  nama_layanan VARCHAR(100) NOT NULL,
  satuan ENUM('per_perjalanan','per_set','per_orang','per_2_jam','per_hari') NOT NULL,
  harga_min DECIMAL(12,2) NOT NULL,
  harga_max DECIMAL(12,2) NOT NULL,
  keterangan TEXT,
  aktif BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE pesanan (
  id_pesanan BIGINT AUTO_INCREMENT PRIMARY KEY,
  kode_pesanan VARCHAR(30) NOT NULL UNIQUE,
  id_pelanggan INT NOT NULL,
  tanggal_pesan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  jumlah_orang INT DEFAULT 1,
  total_harga DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('menunggu','dikonfirmasi','dibayar','berjalan','selesai','dibatalkan') DEFAULT 'menunggu',
  catatan TEXT,
  CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
) ENGINE=InnoDB;

CREATE TABLE detail_penginapan (
  id_detail BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan BIGINT NOT NULL,
  id_penginapan INT NOT NULL,
  jumlah_malam INT NOT NULL DEFAULT 1,
  harga_per_malam DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_detail_penginapan_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan),
  CONSTRAINT fk_detail_penginapan_master FOREIGN KEY (id_penginapan) REFERENCES penginapan(id_penginapan)
) ENGINE=InnoDB;

CREATE TABLE pilihan_menu_pesanan (
  id_pilihan BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_detail BIGINT NOT NULL,
  id_menu INT NOT NULL,
  jumlah INT NOT NULL DEFAULT 1,
  harga_satuan DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_pilihan_menu_detail FOREIGN KEY (id_detail) REFERENCES detail_penginapan(id_detail),
  CONSTRAINT fk_pilihan_menu_master FOREIGN KEY (id_menu) REFERENCES menu_penginapan(id_menu)
) ENGINE=InnoDB;

CREATE TABLE pilihan_ikan_pesanan (
  id_pilihan BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_detail BIGINT NOT NULL,
  id_ikan INT NOT NULL,
  jumlah INT NOT NULL DEFAULT 1,
  harga_satuan DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_pilihan_ikan_detail FOREIGN KEY (id_detail) REFERENCES detail_penginapan(id_detail),
  CONSTRAINT fk_pilihan_ikan_master FOREIGN KEY (id_ikan) REFERENCES pilihan_ikan(id_ikan)
) ENGINE=InnoDB;

CREATE TABLE paket_panggang (
  id_paket INT AUTO_INCREMENT PRIMARY KEY,
  id_penginapan INT NOT NULL,
  nama_paket VARCHAR(100) NOT NULL,
  harga DECIMAL(12,2) NOT NULL DEFAULT 0,
  keterangan TEXT,
  CONSTRAINT fk_paket_panggang_penginapan FOREIGN KEY (id_penginapan) REFERENCES penginapan(id_penginapan)
) ENGINE=InnoDB;

CREATE TABLE pilihan_panggang_pesanan (
  id_pilihan BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_detail BIGINT NOT NULL,
  id_paket INT NOT NULL,
  harga_saat_pesan DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_panggang_detail FOREIGN KEY (id_detail) REFERENCES detail_penginapan(id_detail),
  CONSTRAINT fk_panggang_paket FOREIGN KEY (id_paket) REFERENCES paket_panggang(id_paket)
) ENGINE=InnoDB;

CREATE TABLE detail_layanan (
  id_detail_layanan BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan BIGINT NOT NULL,
  id_layanan INT NOT NULL,
  id_pemandu INT NULL,
  tujuan_pulau VARCHAR(150),
  jumlah INT NOT NULL DEFAULT 1,
  durasi_jam INT,
  harga_satuan DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  tanggal_layanan DATE,
  jam_layanan TIME,
  status ENUM('menunggu','dikonfirmasi','selesai','dibatalkan') DEFAULT 'menunggu',
  CONSTRAINT fk_detail_layanan_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan),
  CONSTRAINT fk_detail_layanan_master FOREIGN KEY (id_layanan) REFERENCES layanan_wisata(id_layanan),
  CONSTRAINT fk_detail_layanan_pemandu FOREIGN KEY (id_pemandu) REFERENCES pemandu_wisata(id_pemandu)
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id_pembayaran BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan BIGINT NOT NULL,
  metode ENUM('transfer','qris','tunai') NOT NULL,
  jumlah_bayar DECIMAL(12,2) NOT NULL,
  status ENUM('menunggu','berhasil','gagal','dikembalikan') DEFAULT 'menunggu',
  tanggal_bayar DATETIME NULL,
  bukti_pembayaran VARCHAR(255),
  CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
) ENGINE=InnoDB;

INSERT INTO penginapan (nama_penginapan, jenis, harga_per_malam, deskripsi, kapasitas) VALUES
('Penginapan Apung', 'apung', 400000, 'Penginapan di atas perairan.', 4),
('Penginapan Homestay', 'homestay', 600000, 'Paket 1 hari 1 malam termasuk makan pagi, siang, dan malam.', 6);

INSERT INTO menu_penginapan (id_penginapan, nama_menu, harga, termasuk_paket) VALUES
(1, 'Makan Pagi', 20000, FALSE), (1, 'Makan Siang', 35000, FALSE), (1, 'Makan Malam', 50000, FALSE),
(2, 'Makan Pagi', 0, TRUE), (2, 'Makan Siang', 0, TRUE), (2, 'Makan Malam', 0, TRUE);

INSERT INTO pilihan_ikan (id_penginapan, nama_ikan, berat_kg, harga) VALUES
(1, 'Tongkol', 1, 0), (1, 'Tenggiri', 1, 0), (1, 'Bronang', 1, 0), (1, 'Bandeng', 1, 0),
(2, 'Tongkol', 1, 20000), (2, 'Tenggiri', 1, 30000), (2, 'Bronang', 1, 25000), (2, 'Bandeng', 1, 25000);

INSERT INTO layanan_wisata (nama_layanan, satuan, harga_min, harga_max, keterangan) VALUES
('Penyewaan Kapal', 'per_perjalanan', 500000, 600000, 'Dari Pulau Pramuka menuju pulau tujuan. Tarif akhir mengikuti tujuan dan kesepakatan sewa.'),
('Penyewaan Alat Renang', 'per_set', 30000, 30000, 'Masker renang, pelampung, dan life jacket.'),
('Banana Boat', 'per_orang', 35000, 50000, 'Harga per orang untuk satu sesi atau putaran.'),
('Sepeda Listrik 2 Jam', 'per_2_jam', 30000, 30000, 'Sewa sepeda listrik selama 2 jam.'),
('Sepeda Listrik Seharian', 'per_hari', 150000, 150000, 'Sewa sepeda listrik seharian.');

UPDATE layanan_wisata SET aktif = 0 WHERE nama_layanan = 'Sepeda Listrik 2 Jam';

INSERT INTO paket_panggang (id_penginapan, nama_paket, harga, keterangan) VALUES
(1, 'Alat Panggang Lengkap', 0, 'Harga paket belum ditentukan, perlu konfirmasi admin.'),
(2, 'Alat Panggang Lengkap', 0, 'Harga paket belum ditentukan, perlu konfirmasi admin.');
