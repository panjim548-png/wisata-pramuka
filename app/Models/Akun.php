<?php
declare(strict_types=1);

namespace App\Models;

final class Akun
{
    public static function byEmail(string $email): array
    {
        $statement = \db()->prepare(
            "SELECT role, id, nama, email, password, status
            FROM (
                SELECT 'admin' AS role, id_admin AS id, nama, email, password, 'aktif' AS status FROM admin WHERE email = ?
                UNION ALL
                SELECT 'pelanggan', id_pelanggan, nama, email, password, 'aktif' FROM pelanggan WHERE email = ?
                UNION ALL
                SELECT 'pengelola', id_pengelola, nama, email, password, status FROM pengelola_penginapan WHERE email = ?
                UNION ALL
                SELECT 'pemandu', id_pemandu, nama, email, password, status FROM pemandu_wisata WHERE email = ?
                UNION ALL
                SELECT 'catering', id_pengelola_catering, nama, email, password, status FROM pengelola_catering WHERE email = ?
            ) AS accounts"
        );
        $statement->execute([$email, $email, $email, $email, $email]);

        return $statement->fetchAll();
    }

    public static function find(string $role, int $id): ?array
    {
        $account = match ($role) {
            'admin' => Admin::find($id),
            'pelanggan' => Pelanggan::find($id),
            'pengelola' => PengelolaPenginapan::find($id),
            'pemandu' => PemanduWisata::find($id),
            'catering' => PengelolaCatering::find($id),
            default => null,
        };

        if (!$account) {
            return null;
        }

        return [
            'role' => $role,
            'nama' => $account['nama'],
            'email' => $account['email'],
        ];
    }
}
