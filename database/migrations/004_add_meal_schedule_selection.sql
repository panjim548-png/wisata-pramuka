USE db_wisata_pramuka;

ALTER TABLE pilihan_menu_pesanan
  ADD COLUMN tanggal_makan DATE NULL AFTER id_menu;

ALTER TABLE detail_penginapan
  ADD COLUMN jadwal_makan_dipilih BOOLEAN NOT NULL DEFAULT FALSE AFTER jumlah_malam;
