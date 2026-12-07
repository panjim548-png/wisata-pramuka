<?php
declare(strict_types=1);

namespace App\Models;

final class PemanduWisata
{
    public static function create(string $name, string $email, string $password, string $phone): int
    {
        $statement = \db()->prepare(
            "INSERT INTO pemandu_wisata (nama, email, password, no_telepon, status)
            VALUES (?, ?, ?, ?, 'aktif')"
        );
        $statement->execute([
            $name,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $phone ?: null,
        ]);

        return (int) \db()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $statement = \db()->prepare(
            'SELECT id_pemandu, nama, email, status FROM pemandu_wisata WHERE id_pemandu = ?'
        );
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    public static function active(): array
    {
        return \db()->query("SELECT id_pemandu, nama FROM pemandu_wisata WHERE status = 'aktif' ORDER BY nama")->fetchAll();
    }

    public static function assignedOrders(int $guideId): array
    {
        $statement = \db()->prepare(
            "SELECT p.id_pesanan, p.kode_pesanan, p.tanggal_mulai, p.tanggal_selesai,
                    p.jumlah_orang, p.status, pl.nama AS nama_pelanggan, pl.no_telepon,
                   lw.nama_layanan, dl.tujuan_pulau, dl.jumlah, dl.tanggal_layanan, dl.jam_layanan
             FROM detail_layanan dl
             JOIN pesanan p ON p.id_pesanan = dl.id_pesanan
             JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
             JOIN layanan_wisata lw ON lw.id_layanan = dl.id_layanan
             WHERE dl.id_pemandu = ?
             ORDER BY p.tanggal_mulai DESC, p.id_pesanan DESC"
        );
        $statement->execute([$guideId]);

        return $statement->fetchAll();
    }
}
