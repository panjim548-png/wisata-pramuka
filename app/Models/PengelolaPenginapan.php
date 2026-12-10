<?php
declare(strict_types=1);

namespace App\Models;

final class PengelolaPenginapan
{
    public static function create(string $name, string $email, string $password, string $phone, string $address): int
    {
        $statement = \db()->prepare(
            "INSERT INTO pengelola_penginapan (nama, email, password, no_telepon, alamat, status)
            VALUES (?, ?, ?, ?, ?, 'aktif')"
        );
        $statement->execute([
            $name,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $phone ?: null,
            $address ?: null,
        ]);

        return (int) \db()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $statement = \db()->prepare('SELECT id_pengelola, nama, email FROM pengelola_penginapan WHERE id_pengelola = ?');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    public static function active(): array
    {
        return \db()->query(
            "SELECT id_pengelola, nama, email
             FROM pengelola_penginapan
             WHERE status = 'aktif'
             ORDER BY nama"
        )->fetchAll();
    }

    public static function dashboard(int $managerId): array
    {
        $propertyStatement = \db()->prepare(
            'SELECT id_penginapan, nama_penginapan, jenis, harga_per_malam, kapasitas, status
             FROM penginapan
             WHERE id_pengelola = ?
             ORDER BY nama_penginapan'
        );
        $propertyStatement->execute([$managerId]);
        $properties = $propertyStatement->fetchAll();

        $statsStatement = \db()->prepare(
            "SELECT
                COUNT(DISTINCT CASE
                    WHEN p.status <> 'dibatalkan' AND p.tanggal_selesai >= CURRENT_DATE
                    THEN p.id_pesanan
                END) AS upcoming_reservations,
                COUNT(DISTINCT CASE
                    WHEN p.status <> 'dibatalkan' AND p.tanggal_mulai = CURRENT_DATE
                    THEN p.id_pesanan
                END) AS check_ins_today,
                COUNT(DISTINCT CASE
                    WHEN p.status <> 'dibatalkan' AND p.tanggal_selesai = CURRENT_DATE
                    THEN p.id_pesanan
                END) AS check_outs_today
             FROM penginapan h
             LEFT JOIN detail_penginapan dp ON dp.id_penginapan = h.id_penginapan
             LEFT JOIN pesanan p ON p.id_pesanan = dp.id_pesanan
             WHERE h.id_pengelola = ?"
        );
        $statsStatement->execute([$managerId]);

        $reservationStatement = \db()->prepare(
            "SELECT p.id_pesanan, p.kode_pesanan, p.tanggal_mulai, p.tanggal_selesai,
                    p.jumlah_orang, p.status, pl.nama AS nama_pelanggan, pl.no_telepon,
                    h.nama_penginapan, dp.jumlah_malam,
                    (SELECT GROUP_CONCAT(CONCAT(mp.nama_menu, ' × ', pmp.jumlah) SEPARATOR ', ')
                     FROM pilihan_menu_pesanan pmp
                     JOIN menu_penginapan mp ON mp.id_menu = pmp.id_menu
                     WHERE pmp.id_detail = dp.id_detail) AS menu_dipesan
             FROM detail_penginapan dp
             JOIN penginapan h ON h.id_penginapan = dp.id_penginapan
             JOIN pesanan p ON p.id_pesanan = dp.id_pesanan
             JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
             WHERE h.id_pengelola = ?
             ORDER BY p.tanggal_mulai DESC, p.id_pesanan DESC
             LIMIT 50"
        );
        $reservationStatement->execute([$managerId]);

        return [
            'properties' => $properties,
            'stats' => $statsStatement->fetch() ?: [
                'upcoming_reservations' => 0,
                'check_ins_today' => 0,
                'check_outs_today' => 0,
            ],
            'reservations' => $reservationStatement->fetchAll(),
        ];
    }
}
