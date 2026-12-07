<?php
declare(strict_types=1);

namespace App\Models;

final class Pelanggan
{
    public static function find(int $id): ?array
    {
        $statement = \db()->prepare('SELECT id_pelanggan, nama, email, no_telepon, alamat FROM pelanggan WHERE id_pelanggan = ?');
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $statement = \db()->prepare('SELECT * FROM pelanggan WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        return $statement->fetch() ?: null;
    }

    public static function create(string $name, string $email, string $password, string $phone, string $address): int
    {
        $statement = \db()->prepare(
            'INSERT INTO pelanggan (nama, email, password, no_telepon, alamat) VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone ?: null, $address ?: null]);
        return (int) \db()->lastInsertId();
    }

}
