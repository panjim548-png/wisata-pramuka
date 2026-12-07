USE db_wisata_pramuka;

INSERT INTO layanan_wisata (nama_layanan, satuan, harga_min, harga_max, keterangan, aktif)
SELECT 'Jasa Fotografer', 'per_hari', 90000, 90000,
       'Dokumentasi perjalanan wisata oleh fotografer.', TRUE
WHERE NOT EXISTS (
  SELECT 1 FROM layanan_wisata WHERE nama_layanan = 'Jasa Fotografer'
);
