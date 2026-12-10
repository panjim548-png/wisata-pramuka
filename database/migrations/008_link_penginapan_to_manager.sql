USE db_wisata_pramuka;

ALTER TABLE penginapan
  ADD COLUMN id_pengelola INT NULL AFTER id_penginapan,
  ADD INDEX idx_penginapan_id_pengelola (id_pengelola),
  ADD CONSTRAINT fk_penginapan_pengelola
    FOREIGN KEY (id_pengelola) REFERENCES pengelola_penginapan(id_pengelola)
    ON DELETE SET NULL;
