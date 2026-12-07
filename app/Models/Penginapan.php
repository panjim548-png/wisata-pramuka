<?php
declare(strict_types=1);

namespace App\Models;

final class Penginapan
{
    public static function available(): array
    {
        return \db()->query("SELECT * FROM penginapan WHERE status = 'tersedia' ORDER BY id_penginapan")->fetchAll();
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
