<?php
declare(strict_types=1);

namespace App\Models;

final class Admin
{
    public static function find(int $id): ?array
    {
        $statement = \db()->prepare('SELECT id_admin, nama, email FROM admin WHERE id_admin = ?');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $statement = \db()->prepare('SELECT * FROM admin WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        return $statement->fetch() ?: null;
    }

    public static function create(string $name, string $email, string $password): int
    {
        $statement = \db()->prepare('INSERT INTO admin (nama, email, password) VALUES (?, ?, ?)');
        $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        return (int) \db()->lastInsertId();
    }
}
