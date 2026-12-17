<?php
declare(strict_types=1);

namespace App\Models;

use RuntimeException;
use Throwable;

final class PermohonanAkun
{
    public static function emailExists(string $email): bool
    {
        $statement = \db()->prepare(
            "SELECT 1 FROM permohonan_akun
             WHERE email = ? AND status = 'pending'
             LIMIT 1"
        );
        $statement->execute([$email]);

        return (bool) $statement->fetchColumn();
    }

    public static function create(
        string $role,
        string $name,
        string $email,
        string $password,
        string $phone,
        string $address
    ): void {
        if (!in_array($role, ['pengelola', 'pemandu', 'catering'], true)) {
            throw new \InvalidArgumentException('Role permohonan akun tidak valid.');
        }

        $statement = \db()->prepare(
            "INSERT INTO permohonan_akun
                (role, nama, email, password, no_telepon, alamat, status)
             VALUES (?, ?, ?, ?, ?, ?, 'pending')"
        );
        $statement->execute([
            $role,
            $name,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $phone ?: null,
            $address ?: null,
        ]);
    }

    public static function pending(): array
    {
        return \db()->query(
            "SELECT id_permohonan, role, nama, email, no_telepon, alamat, created_at
             FROM permohonan_akun
             WHERE status = 'pending'
             ORDER BY created_at, id_permohonan"
        )->fetchAll();
    }

    public static function decide(int $id, string $decision): bool
    {
        if (!in_array($decision, ['approve', 'reject'], true)) {
            throw new \InvalidArgumentException('Keputusan permohonan tidak valid.');
        }

        $pdo = \db();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                "SELECT * FROM permohonan_akun
                 WHERE id_permohonan = ? AND status = 'pending'
                 FOR UPDATE"
            );
            $statement->execute([$id]);
            $application = $statement->fetch();
            if (!$application) {
                $pdo->rollBack();
                return false;
            }

            if ($decision === 'reject') {
                $statement = $pdo->prepare(
                    "DELETE FROM permohonan_akun
                     WHERE id_permohonan = ? AND status = 'pending'"
                );
                $statement->execute([$id]);
                if ($statement->rowCount() !== 1) {
                    throw new RuntimeException('Permohonan tidak berhasil ditolak.');
                }
                $pdo->commit();

                return true;
            }

            $statement = $pdo->prepare(
                "SELECT 1 FROM (
                    SELECT email FROM admin WHERE email = ?
                    UNION ALL SELECT email FROM pelanggan WHERE email = ?
                    UNION ALL SELECT email FROM pengelola_penginapan WHERE email = ?
                    UNION ALL SELECT email FROM pemandu_wisata WHERE email = ?
                    UNION ALL SELECT email FROM pengelola_catering WHERE email = ?
                ) AS accounts LIMIT 1"
            );
                $statement->execute(array_fill(0, 5, $application['email']));
            if ($statement->fetchColumn()) {
                throw new \DomainException('Email permohonan sudah digunakan akun lain.');
            }

            if ($application['role'] === 'pengelola') {
                $statement = $pdo->prepare(
                    "INSERT INTO pengelola_penginapan
                        (nama, email, password, no_telepon, alamat, status)
                     VALUES (?, ?, ?, ?, ?, 'aktif')"
                );
            } elseif ($application['role'] === 'pemandu') {
                $statement = $pdo->prepare(
                    "INSERT INTO pemandu_wisata
                        (nama, email, password, no_telepon, status)
                     VALUES (?, ?, ?, ?, 'aktif')"
                );
            } else {
                $statement = $pdo->prepare(
                    "INSERT INTO pengelola_catering
                        (nama, email, password, no_telepon, alamat, status)
                     VALUES (?, ?, ?, ?, ?, 'aktif')"
                );
            }
            $statement->execute([
                $application['nama'],
                $application['email'],
                $application['password'],
                $application['no_telepon'],
                ...(
                    $application['role'] === 'pengelola' || $application['role'] === 'catering'
                        ? [$application['alamat']]
                        : []
                ),
            ]);

            $statement = $pdo->prepare(
                "UPDATE permohonan_akun SET status = 'approved'
                 WHERE id_permohonan = ? AND status = 'pending'"
            );
            $statement->execute([$id]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('Status permohonan tidak berhasil diperbarui.');
            }
            $pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
