<?php
declare(strict_types=1);

namespace App\Models;

final class Penginapan
{
    public static function available(): array
    {
        return \db()->query("SELECT * FROM penginapan WHERE status = 'tersedia' ORDER BY id_penginapan")->fetchAll();
    }

    public static function forAdmin(): array
    {
        return \db()->query(
            'SELECT p.id_penginapan, p.nama_penginapan, p.jenis, p.kapasitas, p.status,
                    pp.id_pengelola, pp.nama AS nama_pengelola, pp.status AS status_pengelola
             FROM penginapan p
             LEFT JOIN pengelola_penginapan pp ON pp.id_pengelola = p.id_pengelola
             ORDER BY p.nama_penginapan'
        )->fetchAll();
    }

    public static function assignManager(int $propertyId, ?int $managerId): bool
    {
        $pdo = \db();
        $propertyStatement = $pdo->prepare('SELECT id_penginapan FROM penginapan WHERE id_penginapan = ?');
        $propertyStatement->execute([$propertyId]);
        if (!$propertyStatement->fetch()) {
            return false;
        }

        if ($managerId !== null) {
            $managerStatement = $pdo->prepare(
                "SELECT id_pengelola FROM pengelola_penginapan WHERE id_pengelola = ? AND status = 'aktif'"
            );
            $managerStatement->execute([$managerId]);
            if (!$managerStatement->fetch()) {
                throw new \DomainException('Akun pengelola yang dipilih tidak aktif atau tidak tersedia.');
            }
        }

        $statement = $pdo->prepare('UPDATE penginapan SET id_pengelola = ? WHERE id_penginapan = ?');
        $statement->execute([$managerId, $propertyId]);

        return true;
    }

    public static function menus(int $stayId): array
    {
        $statement = \db()->prepare('SELECT * FROM menu_penginapan WHERE id_penginapan = ? ORDER BY id_menu');
        $statement->execute([$stayId]);
        return $statement->fetchAll();
    }

    public static function fish(int $stayId): array
    {
        $statement = \db()->prepare('SELECT * FROM pilihan_ikan WHERE id_penginapan = ? ORDER BY id_ikan');
        $statement->execute([$stayId]);
        return $statement->fetchAll();
    }

    public static function grillPacks(int $stayId): array
    {
        $statement = \db()->prepare('SELECT * FROM paket_panggang WHERE id_penginapan = ? ORDER BY id_paket');
        $statement->execute([$stayId]);
        return $statement->fetchAll();
    }
}
