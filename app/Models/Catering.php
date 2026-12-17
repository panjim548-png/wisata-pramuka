<?php
declare(strict_types=1);

namespace App\Models;

final class Catering
{
    public static function providers(): array
    {
        return \db()->query(
            'SELECT c.*, COUNT(mc.id_menu_catering) AS jumlah_menu
             FROM catering c
             LEFT JOIN menu_catering mc ON mc.id_catering = c.id_catering
             GROUP BY c.id_catering
             ORDER BY c.nama_catering'
        )->fetchAll();
    }

    public static function menus(?int $providerId = null): array
    {
        $sql = 'SELECT mc.*, c.nama_catering
                FROM menu_catering mc
                JOIN catering c ON c.id_catering = mc.id_catering';
        $params = [];
        if ($providerId !== null) {
            $sql .= ' WHERE mc.id_catering = ?';
            $params[] = $providerId;
        }
        $sql .= ' ORDER BY c.nama_catering, mc.nama_menu';
        $statement = \db()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public static function createProvider(string $name, string $address, string $phone, string $status): int
    {
        $statement = \db()->prepare(
            'INSERT INTO catering (nama_catering, alamat, no_telepon, status) VALUES (?, ?, ?, ?)'
        );
        $statement->execute([$name, $address, $phone, $status]);
        return (int) \db()->lastInsertId();
    }

    public static function updateProvider(int $id, string $name, string $address, string $phone, string $status): bool
    {
        $statement = \db()->prepare(
            'UPDATE catering SET nama_catering = ?, alamat = ?, no_telepon = ?, status = ? WHERE id_catering = ?'
        );
        $statement->execute([$name, $address, $phone, $status, $id]);
        return $statement->rowCount() >= 0;
    }

    public static function deleteProvider(int $id): bool
    {
        $pdo = \db();
        $pdo->beginTransaction();
        try {
            $menuStatement = $pdo->prepare('DELETE FROM menu_catering WHERE id_catering = ?');
            $menuStatement->execute([$id]);
            $statement = $pdo->prepare('DELETE FROM catering WHERE id_catering = ?');
            $statement->execute([$id]);
            $deleted = $statement->rowCount() > 0;
            if ($deleted) {
                $pdo->commit();
            } else {
                $pdo->rollBack();
            }
            return $deleted;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function createMenu(int $providerId, string $name, string $description, float $price, string $status): int
    {
        $statement = \db()->prepare(
            'INSERT INTO menu_catering (id_catering, nama_menu, keterangan, harga, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$providerId, $name, $description, $price, $status]);
        return (int) \db()->lastInsertId();
    }

    public static function updateMenu(int $id, int $providerId, string $name, string $description, float $price, string $status): bool
    {
        $statement = \db()->prepare(
            'UPDATE menu_catering
             SET id_catering = ?, nama_menu = ?, keterangan = ?, harga = ?, status = ?
             WHERE id_menu_catering = ?'
        );
        $statement->execute([$providerId, $name, $description, $price, $status, $id]);
        return $statement->rowCount() >= 0;
    }

    public static function deleteMenu(int $id): bool
    {
        $statement = \db()->prepare('DELETE FROM menu_catering WHERE id_menu_catering = ?');
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }
}
