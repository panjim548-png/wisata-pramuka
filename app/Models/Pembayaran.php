<?php
declare(strict_types=1);

namespace App\Models;

final class Pembayaran
{
    public const SUPPORTED_BANKS = ['Bank BCA', 'Bank Jakarta'];

    public static function banks(): array
    {
        return \db()->query(
            'SELECT id_rekening, nama_bank, nomor_rekening, nama_pemilik, aktif
             FROM rekening_pembayaran
             WHERE nama_bank IN (\'Bank BCA\', \'Bank Jakarta\')
             ORDER BY nama_bank'
        )->fetchAll();
    }

    public static function activeBanks(): array
    {
        return \db()->query(
            "SELECT id_rekening, nama_bank, nomor_rekening, nama_pemilik
             FROM rekening_pembayaran
            WHERE aktif = 1 AND nomor_rekening <> '' AND nama_pemilik <> ''
              AND nama_bank IN ('Bank BCA', 'Bank Jakarta')
             ORDER BY nama_bank"
        )->fetchAll();
    }

    public static function updateBank(int $id, string $accountNumber, string $accountName, bool $active): bool
    {
        $statement = \db()->prepare(
            'UPDATE rekening_pembayaran
             SET nomor_rekening = ?, nama_pemilik = ?, aktif = ?
             WHERE id_rekening = ? AND nama_bank IN (?, ?)'
        );
        $statement->execute([
            $accountNumber ?: null,
            $accountName ?: null,
            $active ? 1 : 0,
            $id,
            ...self::SUPPORTED_BANKS,
        ]);

        return $statement->rowCount() > 0 || self::bankExists($id);
    }

    public static function startForOrder(int $orderId, int $customerId, int $bankId): bool
    {
        $pdo = \db();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                "SELECT total_harga FROM pesanan
                 WHERE id_pesanan = ? AND id_pelanggan = ?
                   AND status IN ('menunggu', 'dikonfirmasi')
                 FOR UPDATE"
            );
            $statement->execute([$orderId, $customerId]);
            $total = $statement->fetchColumn();
            if ($total === false) {
                $pdo->rollBack();
                return false;
            }

            $statement = $pdo->prepare('SELECT 1 FROM pembayaran WHERE id_pesanan = ? LIMIT 1');
            $statement->execute([$orderId]);
            if ($statement->fetchColumn()) {
                $pdo->rollBack();
                return false;
            }

            $statement = $pdo->prepare(
                "SELECT nama_bank, nomor_rekening, nama_pemilik
                 FROM rekening_pembayaran
                 WHERE id_rekening = ? AND aktif = 1
                   AND nomor_rekening <> '' AND nama_pemilik <> ''
                   AND nama_bank IN ('Bank BCA', 'Bank Jakarta')"
            );
            $statement->execute([$bankId]);
            $bank = $statement->fetch();
            if (!$bank) {
                $pdo->rollBack();
                return false;
            }

            $statement = $pdo->prepare(
                "INSERT INTO pembayaran (id_pesanan, metode, nama_bank, nomor_rekening, nama_pemilik, jumlah_bayar, status)
                 VALUES (?, 'transfer', ?, ?, ?, ?, 'menunggu')"
            );
            $statement->execute([$orderId, $bank['nama_bank'], $bank['nomor_rekening'], $bank['nama_pemilik'], $total]);
            $pdo->commit();

            return true;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function attachProof(int $orderId, int $customerId, string $path): bool
    {
        $pdo = \db();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                "SELECT pb.id_pembayaran
                 FROM pembayaran pb
                 JOIN pesanan p ON p.id_pesanan = pb.id_pesanan
                 WHERE p.id_pesanan = ? AND p.id_pelanggan = ?
                   AND p.status IN ('menunggu', 'dikonfirmasi')
                   AND pb.status = 'menunggu'
                 ORDER BY pb.id_pembayaran DESC
                 LIMIT 1 FOR UPDATE"
            );
            $statement->execute([$orderId, $customerId]);
            $paymentId = $statement->fetchColumn();
            if ($paymentId === false) {
                $pdo->rollBack();
                return false;
            }

            $statement = $pdo->prepare(
                "UPDATE pembayaran SET bukti_pembayaran = ?
                 WHERE id_pembayaran = ? AND status = 'menunggu'"
            );
            $statement->execute([$path, (int) $paymentId]);
            $pdo->commit();

            return $statement->rowCount() === 1;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function confirmForOrder(int $orderId): bool
    {
        $pdo = \db();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                "SELECT pb.id_pembayaran
                 FROM pembayaran pb
                 JOIN pesanan p ON p.id_pesanan = pb.id_pesanan
                 WHERE pb.id_pesanan = ? AND pb.status = 'menunggu'
                   AND p.status IN ('menunggu', 'dikonfirmasi')
                   AND pb.bukti_pembayaran IS NOT NULL
                 ORDER BY pb.id_pembayaran DESC
                 LIMIT 1 FOR UPDATE"
            );
            $statement->execute([$orderId]);
            $paymentId = $statement->fetchColumn();
            if ($paymentId === false) {
                $pdo->rollBack();
                return false;
            }

            $statement = $pdo->prepare(
                "UPDATE pembayaran SET status = 'berhasil', tanggal_bayar = NOW()
                 WHERE id_pembayaran = ? AND status = 'menunggu'"
            );
            $statement->execute([(int) $paymentId]);
            if ($statement->rowCount() !== 1) {
                $pdo->rollBack();
                return false;
            }

            $statement = $pdo->prepare(
                "UPDATE pesanan SET status = 'dibayar'
                 WHERE id_pesanan = ? AND status IN ('menunggu', 'dikonfirmasi')"
            );
            $statement->execute([$orderId]);
            if ($statement->rowCount() !== 1) {
                $pdo->rollBack();
                return false;
            }
            $pdo->commit();

            return true;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function proofPath(int $paymentId): ?string
    {
        $statement = \db()->prepare(
            'SELECT bukti_pembayaran FROM pembayaran WHERE id_pembayaran = ?'
        );
        $statement->execute([$paymentId]);
        $path = $statement->fetchColumn();

        return is_string($path) && $path !== '' ? $path : null;
    }

    private static function bankExists(int $id): bool
    {
        $statement = \db()->prepare(
            "SELECT 1 FROM rekening_pembayaran
             WHERE id_rekening = ? AND nama_bank IN ('Bank BCA', 'Bank Jakarta')"
        );
        $statement->execute([$id]);

        return (bool) $statement->fetchColumn();
    }
}
