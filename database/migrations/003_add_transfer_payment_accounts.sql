USE db_wisata_pramuka;

CREATE TABLE rekening_pembayaran (
  id_rekening INT AUTO_INCREMENT PRIMARY KEY,
  nama_bank VARCHAR(80) NOT NULL UNIQUE,
  nomor_rekening VARCHAR(34) NULL,
  nama_pemilik VARCHAR(100) NULL,
  aktif BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB;

INSERT INTO rekening_pembayaran (nama_bank) VALUES
('Bank BCA'),
('Bank BNI'),
('Bank BRI'),
('Bank Jakarta'),
('SeaBank');

ALTER TABLE pembayaran
  ADD COLUMN nama_bank VARCHAR(80) NULL AFTER metode,
  ADD COLUMN nomor_rekening VARCHAR(34) NULL AFTER nama_bank,
  ADD COLUMN nama_pemilik VARCHAR(100) NULL AFTER nomor_rekening;
