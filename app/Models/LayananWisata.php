<?php

declare(strict_types=1);

namespace App\Models;

final class LayananWisata
{
    public const UNAVAILABLE_SERVICE_NAME = 'Sepeda Listrik 2 Jam';
    public const DESTINATIONS = [
        'Pulau Ayer',
        'Pulau Dolphin',
        'Pulau Semak Daun',
    ];
    private const DESTINATION_RATE_FACTORS = [
        'Pulau Ayer' => 1,
        'Pulau Dolphin' => 0.5,
        'Pulau Semak Daun' => 0,
    ];
    public const DEPARTURE_TIMES = [
        '08:00',
        '10:00',
        '13:00',
        '15:00',
    ];

    public static function boatPriceForDestination(string $destination, float $minimum, float $maximum): float
    {
        if (!array_key_exists($destination, self::DESTINATION_RATE_FACTORS)) {
            throw new \DomainException('Tujuan pulau tidak tersedia untuk tarif kapal.');
        }

        return $minimum + (($maximum - $minimum) * self::DESTINATION_RATE_FACTORS[$destination]);
    }

    public static function unitLabel(string $unit): string
    {
        return match ($unit) {
            'per_perjalanan' => 'per perjalanan',
            'per_set' => 'per set',
            'per_orang' => 'per orang',
            'per_2_jam' => 'per 2 jam',
            'per_hari' => 'per hari',
            default => $unit,
        };
    }

    public static function active(): array
    {
        $statement = \db()->prepare('SELECT * FROM layanan_wisata WHERE aktif = 1 AND nama_layanan <> ? ORDER BY id_layanan');
        $statement->execute([self::UNAVAILABLE_SERVICE_NAME]);
        return $statement->fetchAll();
    }
}
