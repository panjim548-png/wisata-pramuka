USE db_wisata_pramuka;

ALTER TABLE pilihan_ikan_pesanan
  ADD COLUMN tanggal_pilihan DATE NULL AFTER jumlah;

ALTER TABLE pilihan_panggang_pesanan
  ADD COLUMN tanggal_panggang DATE NULL AFTER id_paket;
