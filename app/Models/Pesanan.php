<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use Throwable;

final class Pesanan
{
    public static function create(array $payload): int
    {
        $pdo = \db();
        $pdo->beginTransaction();
        try {
            $stayTotal = 0.0;
            $preparedStays = [];
            foreach ($payload['stays'] as $stay) {
                $statement = $pdo->prepare('SELECT * FROM penginapan WHERE id_penginapan = ? AND status = ?');
                $statement->execute([$stay['id'], 'tersedia']);
                $catalogStay = $statement->fetch();
                if (!$catalogStay) {
                    throw new \DomainException('Penginapan yang dipilih Sudah ada yang Pesan atau Dibooking.');
                }
                $nights = (int) $stay['nights'];
                $subtotal = (float) $catalogStay['harga_per_malam'] * $nights;
                $menus = self::selectedMeals(
                    $pdo,
                    (int) $stay['id'],
                    $stay['meals'] ?? [],
                    (string) $payload['start_date'],
                    (string) $payload['end_date'],
                    (int) $payload['people']
                );
                foreach ($menus as $item) {
                    $subtotal += $item['harga'] * $item['quantity'];
                }
                $fish = self::selectedCatalogItems(
                    $pdo,
                    'pilihan_ikan',
                    'id_ikan',
                    $stay['fish'] ?? [],
                    $stay['fish_dates'] ?? [],
                    (int) $stay['id'],
                    (string) $payload['start_date'],
                    (string) $payload['end_date']
                );
                foreach ($fish as $item) {
                    $subtotal += $item['harga'] * $item['quantity'];
                }
                $grill = null;
                if (!empty($stay['grill'])) {
                    $grillDate = $stay['grill_date'] ?? null;
                    if (!is_string($grillDate) || !self::dateWithinRange($grillDate, (string) $payload['start_date'], (string) $payload['end_date'])) {
                        throw new \DomainException('Tanggal paket panggang harus berada dalam rentang perjalanan.');
                    }
                    $statement = $pdo->prepare('SELECT * FROM paket_panggang WHERE id_paket = ? AND id_penginapan = ?');
                    $statement->execute([(int) $stay['grill'], (int) $stay['id']]);
                    $grill = $statement->fetch();
                    if (!$grill) {
                        throw new \DomainException('Paket panggang yang dipilih tidak valid.');
                    }
                    $grill['tanggal_panggang'] = $grillDate;
                    $subtotal += (float) $grill['harga'];
                }
                $stayTotal += $subtotal;
                $preparedStays[] = compact('catalogStay', 'nights', 'subtotal', 'menus', 'fish', 'grill');
            }

            $serviceTotal = 0.0;
            $preparedServices = [];
            foreach ($payload['services'] as $service) {
                $statement = $pdo->prepare('SELECT * FROM layanan_wisata WHERE id_layanan = ? AND aktif = 1 AND nama_layanan <> ?');
                $statement->execute([$service['id'], LayananWisata::UNAVAILABLE_SERVICE_NAME]);
                $catalog = $statement->fetch();
                if (!$catalog) {
                    throw new \DomainException('Layanan wisata yang dipilih tidak tersedia.');
                }
                if ($catalog['nama_layanan'] === 'Jasa Fotografer') {
                    $service['guide'] = null;
                }
                if ($service['guide']) {
                    $statement = $pdo->prepare("SELECT id_pemandu FROM pemandu_wisata WHERE id_pemandu = ? AND status = 'aktif'");
                    $statement->execute([$service['guide']]);
                    if (!$statement->fetch()) {
                        throw new \DomainException('Pemandu yang dipilih tidak tersedia.');
                    }
                }
                $unitPrice = (float) $catalog['harga_min'];
                if ($catalog['nama_layanan'] === 'Penyewaan Kapal') {
                    if (
                        !in_array($service['destination'], LayananWisata::DESTINATIONS, true)
                        || !in_array($service['departure'], LayananWisata::DEPARTURE_TIMES, true)
                    ) {
                        throw new \DomainException('Pilih tujuan dan jadwal keberangkatan kapal yang tersedia.');
                    }
                    $unitPrice = LayananWisata::boatPriceForDestination(
                        $service['destination'],
                        (float) $catalog['harga_min'],
                        (float) $catalog['harga_max']
                    );
                }
                $quantity = $catalog['satuan'] === 'per_orang'
                    ? (int) $payload['people']
                    : (int) $service['quantity'];
                $subtotal = $unitPrice * $quantity;
                $serviceTotal += $subtotal;
                $preparedServices[] = compact('catalog', 'service', 'unitPrice', 'quantity', 'subtotal');
            }

            $total = $stayTotal + $serviceTotal;
            $code = 'WP-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $bankStatement = $pdo->prepare(
                "SELECT nama_bank, nomor_rekening, nama_pemilik FROM rekening_pembayaran
                 WHERE id_rekening = ? AND aktif = 1 AND nomor_rekening <> '' AND nama_pemilik <> ''
                   AND nama_bank IN ('Bank BCA', 'Bank Jakarta')"
            );
            $bankStatement->execute([(int) $payload['bank_id']]);
            $bank = $bankStatement->fetch();
            if (!$bank) {
                throw new \DomainException('Bank pembayaran belum tersedia. Silakan hubungi admin.');
            }
            $statement = $pdo->prepare(
                'INSERT INTO pesanan (kode_pesanan, id_pelanggan, tanggal_mulai, tanggal_selesai, jumlah_orang, total_harga, catatan)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $code,
                $payload['customer_id'],
                $payload['start_date'],
                $payload['end_date'],
                $payload['people'],
                $total,
                $payload['notes'] ?: null,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $statement = $pdo->prepare(
                "INSERT INTO pembayaran (id_pesanan, metode, nama_bank, nomor_rekening, nama_pemilik, jumlah_bayar, status)
                 VALUES (?, 'transfer', ?, ?, ?, ?, 'menunggu')"
            );
            $statement->execute([$orderId, $bank['nama_bank'], $bank['nomor_rekening'], $bank['nama_pemilik'], $total]);

            foreach ($preparedStays as $stay) {
                $statement = $pdo->prepare(
                    'INSERT INTO detail_penginapan
                        (id_pesanan, id_penginapan, jumlah_malam, jadwal_makan_dipilih, harga_per_malam, subtotal)
                     VALUES (?, ?, ?, 1, ?, ?)'
                );
                $statement->execute([$orderId, $stay['catalogStay']['id_penginapan'], $stay['nights'], $stay['catalogStay']['harga_per_malam'], $stay['subtotal']]);
                $detailId = (int) $pdo->lastInsertId();
                self::insertSelectedMeals($pdo, $detailId, $stay['menus']);
                self::insertSelectedItems($pdo, 'pilihan_ikan_pesanan', 'id_ikan', $detailId, $stay['fish']);
                if ($stay['grill']) {
                    $statement = $pdo->prepare('INSERT INTO pilihan_panggang_pesanan (id_detail, id_paket, tanggal_panggang, harga_saat_pesan) VALUES (?, ?, ?, ?)');
                    $statement->execute([
                        $detailId,
                        $stay['grill']['id_paket'],
                        $stay['grill']['tanggal_panggang'],
                        $stay['grill']['harga'],
                    ]);
                }
            }

            foreach ($preparedServices as $row) {
                $service = $row['service'];
                $statement = $pdo->prepare(
                    'INSERT INTO detail_layanan (id_pesanan, id_layanan, id_pemandu, tujuan_pulau, jumlah, durasi_jam, harga_satuan, subtotal, tanggal_layanan, jam_layanan)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $statement->execute([
                    $orderId,
                    $row['catalog']['id_layanan'],
                    $service['guide'] ?: null,
                    $service['destination'] ?: null,
                    $row['quantity'],
                    $service['duration'] ?: null,
                    $row['unitPrice'],
                    $row['subtotal'],
                    $service['date'],
                    $row['catalog']['nama_layanan'] === 'Penyewaan Kapal' ? $service['departure'] : null,
                ]);
            }
            $pdo->commit();
            return $orderId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private static function selectedCatalogItems(
        PDO $pdo,
        string $table,
        string $idColumn,
        array $selected,
        array $dates,
        int $stayId,
        string $startDate,
        string $endDate
    ): array {
        if (count($selected) !== count($dates)) {
            throw new \DomainException('Setiap pilihan ikan harus memiliki tanggal penggunaan.');
        }
        $items = [];
        $query = $pdo->prepare("SELECT * FROM {$table} WHERE {$idColumn} = ? AND id_penginapan = ?");
        foreach ($selected as $id => $quantity) {
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
            if ($quantity === false) {
                throw new \DomainException('Jumlah pilihan tambahan tidak valid.');
            }
            $date = $dates[$id] ?? null;
            if (!is_string($date) || !self::dateWithinRange($date, $startDate, $endDate)) {
                throw new \DomainException('Tanggal ikan yang dipilih disesuaikan dengan tanggal pesanan pelanggan .');
            }
            $query->execute([(int) $id, $stayId]);
            $item = $query->fetch();
            if (!$item) {
                throw new \DomainException('Pilihan tambahan tidak valid.');
            }
            $items[] = [
                'id' => (int) $item[$idColumn],
                'harga' => (float) $item['harga'],
                'quantity' => $quantity,
                'date' => $date,
            ];
        }
        return $items;
    }

    private static function dateWithinRange(string $date, string $startDate, string $endDate): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false
            && $parsed->format('Y-m-d') === $date
            && $date >= $startDate
            && $date <= $endDate;
    }

    private static function selectedMeals(
        PDO $pdo,
        int $stayId,
        array $selections,
        string $startDate,
        string $endDate,
        int $people
    ): array {
        $items = [];
        $query = $pdo->prepare(
            'SELECT id_menu, harga FROM menu_penginapan WHERE id_menu = ? AND id_penginapan = ?'
        );
        foreach ($selections as $date => $menus) {
            $date = (string) $date;
            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (
                !$parsedDate
                || $parsedDate->format('Y-m-d') !== $date
                || $date < $startDate
                || $date > $endDate
                || !is_array($menus)
            ) {
                throw new \DomainException('Tanggal pilihan menu tidak valid.');
            }

            foreach ($menus as $id => $selected) {
                $id = filter_var((string) $id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (!$id || (string) $selected !== '1') {
                    throw new \DomainException('Pilihan menu tidak valid.');
                }
                $query->execute([$id, $stayId]);
                $menu = $query->fetch();
                if (!$menu) {
                    throw new \DomainException('Menu tidak tersedia untuk penginapan yang dipilih.');
                }
                $items[] = [
                    'id' => (int) $menu['id_menu'],
                    'date' => $date,
                    'harga' => (float) $menu['harga'],
                    'quantity' => $people,
                ];
            }
        }

        return $items;
    }

    private static function insertSelectedItems(PDO $pdo, string $table, string $idColumn, int $detailId, array $items): void
    {
        foreach ($items as $item) {
            $statement = $pdo->prepare(
                "INSERT INTO {$table} (id_detail, {$idColumn}, jumlah, tanggal_pilihan, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?, ?)"
            );
            $statement->execute([
                $detailId,
                $item['id'],
                $item['quantity'],
                $item['date'],
                $item['harga'],
                $item['harga'] * $item['quantity'],
            ]);
        }
    }

    private static function insertSelectedMeals(PDO $pdo, int $detailId, array $meals): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO pilihan_menu_pesanan
                (id_detail, id_menu, tanggal_makan, jumlah, harga_satuan, subtotal)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($meals as $meal) {
            $statement->execute([
                $detailId,
                $meal['id'],
                $meal['date'],
                $meal['quantity'],
                $meal['harga'],
                $meal['harga'] * $meal['quantity'],
            ]);
        }
    }

    public static function forAdmin(bool $fullyPaid): array
    {
        $paymentCondition = $fullyPaid
            ? "pb.status = 'berhasil' AND pb.jumlah_bayar >= p.total_harga"
            : "(pb.id_pembayaran IS NULL OR pb.status <> 'berhasil' OR pb.jumlah_bayar < p.total_harga)";

        return \db()->query(
            "SELECT p.*, pl.nama AS nama_pelanggan, pl.email, pl.no_telepon,
                    pb.id_pembayaran, pb.nama_bank, pb.status AS status_pembayaran,
                    pb.bukti_pembayaran,
                    COALESCE(guide_assignment.activity_count, 0) AS jumlah_aktivitas,
                    guide_assignment.assigned_guide_id,
                    (SELECT GROUP_CONCAT(CONCAT(lw.nama_layanan,
                        IF(dl.tujuan_pulau IS NOT NULL AND dl.tujuan_pulau <> '', CONCAT(' ke ', dl.tujuan_pulau), ''),
                        IF(pw.nama IS NOT NULL, CONCAT(' · Pemandu: ', pw.nama), '')) SEPARATOR ', ')
                     FROM detail_layanan dl
                     JOIN layanan_wisata lw ON lw.id_layanan = dl.id_layanan
                     LEFT JOIN pemandu_wisata pw ON pw.id_pemandu = dl.id_pemandu
                     WHERE dl.id_pesanan = p.id_pesanan) AS ringkasan_layanan
             FROM pesanan p
             JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
             LEFT JOIN pembayaran pb ON pb.id_pembayaran = (
                 SELECT MAX(p2.id_pembayaran) FROM pembayaran p2 WHERE p2.id_pesanan = p.id_pesanan
             )
             LEFT JOIN (
                 SELECT id_pesanan, COUNT(*) AS activity_count,
                        CASE
                            WHEN COUNT(*) = COUNT(id_pemandu) AND COUNT(DISTINCT id_pemandu) = 1
                            THEN MIN(id_pemandu)
                            ELSE NULL
                        END AS assigned_guide_id
                 FROM detail_layanan
                 GROUP BY id_pesanan
             ) guide_assignment ON guide_assignment.id_pesanan = p.id_pesanan
             WHERE {$paymentCondition}
             ORDER BY p.tanggal_mulai DESC"
        )->fetchAll();
    }

    public static function assignGuide(int $orderId, int $guideId): bool
    {
        $pdo = \db();
        $guideStatement = $pdo->prepare(
            "SELECT id_pemandu FROM pemandu_wisata WHERE id_pemandu = ? AND status = 'aktif'"
        );
        $guideStatement->execute([$guideId]);
        if (!$guideStatement->fetch()) {
            throw new \DomainException('Pemandu yang dipilih tidak aktif atau tidak tersedia.');
        }

        $activityStatement = $pdo->prepare('SELECT COUNT(*) FROM detail_layanan WHERE id_pesanan = ?');
        $activityStatement->execute([$orderId]);
        if ((int) $activityStatement->fetchColumn() === 0) {
            return false;
        }

        $assignmentStatement = $pdo->prepare('UPDATE detail_layanan SET id_pemandu = ? WHERE id_pesanan = ?');
        $assignmentStatement->execute([$guideId, $orderId]);

        return true;
    }

    public static function forCustomer(int $customerId): array
    {
        $statement = \db()->prepare(
            'SELECT p.*, pb.id_pembayaran, pb.nama_bank, pb.status AS status_pembayaran,
                    pb.bukti_pembayaran, pb.nomor_rekening, pb.nama_pemilik
             FROM pesanan p
             LEFT JOIN pembayaran pb ON pb.id_pembayaran = (
                 SELECT MAX(p2.id_pembayaran) FROM pembayaran p2 WHERE p2.id_pesanan = p.id_pesanan
             )
             WHERE p.id_pelanggan = ?
             ORDER BY p.tanggal_pesan DESC'
        );
        $statement->execute([$customerId]);
        return $statement->fetchAll();
    }

    public static function itineraryForCustomer(int $orderId, int $customerId): ?array
    {
        $statement = \db()->prepare('SELECT * FROM pesanan WHERE id_pesanan = ? AND id_pelanggan = ?');
        $statement->execute([$orderId, $customerId]);
        $order = $statement->fetch();
        if (!$order) {
            return null;
        }

        return self::itineraryDetails($orderId, $order);
    }

    public static function itineraryForGuide(int $orderId, int $guideId): ?array
    {
        $statement = \db()->prepare(
            'SELECT p.*
             FROM pesanan p
             WHERE p.id_pesanan = ?
               AND EXISTS (
                   SELECT 1 FROM detail_layanan dl
                   WHERE dl.id_pesanan = p.id_pesanan AND dl.id_pemandu = ?
               )'
        );
        $statement->execute([$orderId, $guideId]);
        $order = $statement->fetch();
        if (!$order) {
            return null;
        }

        return self::itineraryDetails($orderId, $order);
    }

    private static function itineraryDetails(int $orderId, array $order): array
    {
        $statement = \db()->prepare(
            'SELECT dp.id_detail, dp.id_penginapan, dp.jumlah_malam, dp.jadwal_makan_dipilih,
                    dp.subtotal, p.nama_penginapan
             FROM detail_penginapan dp
             JOIN penginapan p ON p.id_penginapan = dp.id_penginapan
             WHERE dp.id_pesanan = ?
             ORDER BY dp.id_detail'
        );
        $statement->execute([$orderId]);
        $stays = $statement->fetchAll();
        foreach ($stays as &$stay) {
            $stay['items'] = [];
        }
        unset($stay);

        $statement = \db()->prepare(
            "SELECT dp.id_detail, 'menu' AS item_type, mp.nama_menu AS item_name,
                    pmp.jumlah AS quantity, pmp.tanggal_makan AS item_date
             FROM detail_penginapan dp
             JOIN pilihan_menu_pesanan pmp ON pmp.id_detail = dp.id_detail
             JOIN menu_penginapan mp ON mp.id_menu = pmp.id_menu
             WHERE dp.id_pesanan = ?
             UNION ALL
             SELECT dp.id_detail, 'ikan' AS item_type, pi.nama_ikan AS item_name,
                    pip.jumlah AS quantity, pip.tanggal_pilihan AS item_date
             FROM detail_penginapan dp
             JOIN pilihan_ikan_pesanan pip ON pip.id_detail = dp.id_detail
             JOIN pilihan_ikan pi ON pi.id_ikan = pip.id_ikan
             WHERE dp.id_pesanan = ?
             UNION ALL
             SELECT dp.id_detail, 'panggang' AS item_type, pp.nama_paket AS item_name,
                    1 AS quantity, ppp.tanggal_panggang AS item_date
             FROM detail_penginapan dp
             JOIN pilihan_panggang_pesanan ppp ON ppp.id_detail = dp.id_detail
             JOIN paket_panggang pp ON pp.id_paket = ppp.id_paket
             WHERE dp.id_pesanan = ?"
        );
        $statement->execute([$orderId, $orderId, $orderId]);
        $stayIndexes = [];
        foreach ($stays as $index => $stay) {
            $stayIndexes[(int) $stay['id_detail']] = $index;
        }
        foreach ($statement->fetchAll() as $item) {
            $stayIndex = $stayIndexes[(int) $item['id_detail']] ?? null;
            if ($stayIndex !== null) {
                $stays[$stayIndex]['items'][] = $item;
            }
        }

        $statement = \db()->prepare(
            'SELECT dl.*, lw.nama_layanan, pw.nama AS nama_pemandu
             FROM detail_layanan dl
             JOIN layanan_wisata lw ON lw.id_layanan = dl.id_layanan
             LEFT JOIN pemandu_wisata pw ON pw.id_pemandu = dl.id_pemandu
             WHERE dl.id_pesanan = ?
             ORDER BY dl.tanggal_layanan, dl.jam_layanan, dl.id_detail_layanan'
        );
        $statement->execute([$orderId]);

        return [
            'order' => $order,
            'stays' => $stays,
            'services' => $statement->fetchAll(),
        ];
    }

    public static function updateStatus(int $id, string $status): void
    {
        $statement = \db()->prepare('UPDATE pesanan SET status = ? WHERE id_pesanan = ?');
        $statement->execute([$status, $id]);
    }
}
