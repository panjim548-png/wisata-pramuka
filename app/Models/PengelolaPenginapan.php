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
}
