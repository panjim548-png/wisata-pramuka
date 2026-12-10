<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LayananWisata;
use App\Models\PemanduWisata;
use App\Models\Penginapan;

final class PenginapanController
{
    public function index(): void
    {
        \render('penginapan/index', ['stays' => Penginapan::available()]);
    }

    public function bookingForm(): void
    {
        \require_customer();
        $stays = Penginapan::available();
        $stayInput = $_GET['penginapan'] ?? '';
        $selectedStayId = null;
        if ($stayInput !== '') {
            $requestedStayId = is_string($stayInput)
                ? filter_var($stayInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : false;
            $availableStayIds = array_map(
                static fn(array $stay): int => (int) $stay['id_penginapan'],
                $stays
            );
            if ($requestedStayId === false || !in_array($requestedStayId, $availableStayIds, true)) {
                \flash('error', 'Penginapan yang dipilih tidak tersedia.');
                \legacy_redirect('/penginapan');
            }
            $selectedStayId = $requestedStayId;
        }
        \render('pesanan/create', [
            'stays' => $stays,
            'selectedStayId' => $selectedStayId,
            'services' => LayananWisata::active(),
            'guides' => PemanduWisata::active(),
            'bankOptions' => \App\Models\Pembayaran::banks(),
            'paymentBanks' => \App\Models\Pembayaran::activeBanks(),
            'menusByStay' => $this->catalogByStay('menus'),
            'fishByStay' => $this->catalogByStay('fish'),
            'grillByStay' => $this->catalogByStay('grillPacks'),
        ]);
    }

    public function storeBooking(): void
    {
        $customer = \require_customer();
        \verify_csrf();
        $start = trim((string) ($_POST['tanggal_mulai'] ?? ''));
        $end = trim((string) ($_POST['tanggal_selesai'] ?? ''));
        $people = filter_var($_POST['jumlah_orang'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        $stays = $_POST['penginapan'] ?? [];
        $services = $_POST['layanan'] ?? [];
        $bankInput = $_POST['id_rekening'] ?? '';
        $bankId = is_string($bankInput)
            ? filter_var($bankInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        $guideInput = $_POST['id_pemandu'] ?? '';
        $guide = is_string($guideInput) && $guideInput !== ''
            ? filter_var($guideInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : null;
        $selectedStayInput = $_POST['penginapan_pilihan'] ?? '';
        $selectedStayId = is_string($selectedStayInput) && $selectedStayInput !== ''
            ? filter_var($selectedStayInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : null;
        if (!is_string($selectedStayInput) || ($selectedStayInput !== '' && $selectedStayId === false)) {
            \flash('error', 'Pilihan penginapan tidak valid.');
            \legacy_redirect('/pesan');
        }
        if (!$this->validDate($start) || !$this->validDate($end) || $end < $start || !$people || !is_array($stays) || !is_array($services) || (!$selectedStayId && !$services)) {
            \flash('error', 'Periksa tanggal, jumlah orang, dan pilih setidaknya satu penginapan atau layanan.');
            \legacy_redirect('/pesan');
        }
        if (!$bankId) {
            \flash('error', 'Pilih bank pembayaran yang tersedia.');
            \legacy_redirect('/pesan');
        }
        if ($guideInput !== '' && !$guide) {
            \flash('error', 'Pilihan pemandu wisata tidak valid.');
            \legacy_redirect('/pesan');
        }
        if ($selectedStayId && !array_key_exists($selectedStayId, $stays)) {
            \flash('error', 'Pilihan penginapan tidak valid.');
            \legacy_redirect('/pesan');
        }
        $stayRows = [];
        foreach ($stays as $stayKey => $row) {
            if (!$selectedStayId || (string) $stayKey !== (string) $selectedStayId) {
                continue;
            }
            if (!is_array($row)) {
                \flash('error', 'Pilihan penginapan tidak valid.');
                \legacy_redirect('/pesan');
            }
            $id = filter_var($stayKey, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $submittedId = filter_var($row['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $nights = max(1, (int) (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days);
            if (!$id || $submittedId !== $id || $nights > 30) {
                \flash('error', 'Pilihan penginapan tidak valid atau durasi menginap melebihi 30 malam.');
                \legacy_redirect('/pesan');
            }
            $mealsInput = $row['makan'] ?? [];
            if (!is_array($mealsInput)) {
                \flash('error', 'Pilihan menu berdasarkan tanggal tidak valid.');
                \legacy_redirect('/pesan');
            }
            $mealSelections = [];
            foreach ($mealsInput as $mealDate => $menusForDate) {
                if (
                    !is_string($mealDate)
                    || !$this->validDate($mealDate)
                    || $mealDate < $start
                    || $mealDate > $end
                    || !is_array($menusForDate)
                ) {
                    \flash('error', 'Tanggal pilihan menu harus berada dalam rentang perjalanan.');
                    \legacy_redirect('/pesan');
                }
                foreach ($menusForDate as $menuId => $selected) {
                    $menuId = filter_var((string) $menuId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if (!$menuId || $selected !== '1') {
                        \flash('error', 'Pilihan menu tidak valid.');
                        \legacy_redirect('/pesan');
                    }
                    $mealSelections[$mealDate][$menuId] = 1;
                }
            }
            $fishInput = $row['ikan'] ?? [];
            $fishDatesInput = $row['ikan_tanggal'] ?? [];
            if (!is_array($fishInput) || !is_array($fishDatesInput) || count($fishInput) !== count($fishDatesInput)) {
                \flash('error', 'Pilihan ikan dan tanggal penggunaannya tidak valid.');
                \legacy_redirect('/pesan');
            }
            $fishSelections = [];
            $fishDates = [];
            foreach ($fishInput as $fishKey => $selected) {
                $fishId = filter_var((string) $fishKey, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $fishDate = $fishDatesInput[$fishKey] ?? null;
                if (
                    !$fishId
                    || $selected !== '1'
                    || !is_string($fishDate)
                    || !$this->validDate($fishDate)
                    || $fishDate < $start
                    || $fishDate > $end
                ) {
                    \flash('error', 'Setiap ikan yang dipilih harus memiliki tanggal dalam rentang perjalanan.');
                    \legacy_redirect('/pesan');
                }
                $fishSelections[$fishId] = 1;
                $fishDates[$fishId] = $fishDate;
            }
            $grillInput = $row['panggang'] ?? '';
            $grillDateInput = $row['panggang_tanggal'] ?? '';
            $grillId = null;
            $grillDate = null;
            if (!is_string($grillInput) || !is_string($grillDateInput)) {
                \flash('error', 'Pilihan paket panggang dan tanggal penggunaannya tidak valid.');
                \legacy_redirect('/pesan');
            }
            if ($grillInput !== '') {
                $grillId = filter_var($grillInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (
                    !$grillId
                    || !$this->validDate($grillDateInput)
                    || $grillDateInput < $start
                    || $grillDateInput > $end
                ) {
                    \flash('error', 'Paket panggang yang dipilih harus memiliki tanggal dalam rentang perjalanan.');
                    \legacy_redirect('/pesan');
                }
                $grillDate = $grillDateInput;
            } elseif ($grillDateInput !== '') {
                \flash('error', 'Tanggal paket panggang tidak valid.');
                \legacy_redirect('/pesan');
            }
            $stayRows[] = [
                'id' => $id,
                'nights' => $nights,
                'meals' => $mealSelections,
                'fish' => $fishSelections,
                'fish_dates' => $fishDates,
                'grill' => $grillId,
                'grill_date' => $grillDate,
            ];
        }
        $serviceRows = [];
        $photographerServiceId = null;
        foreach (LayananWisata::active() as $activeService) {
            if ($activeService['nama_layanan'] === 'Jasa Fotografer') {
                $photographerServiceId = (int) $activeService['id_layanan'];
                break;
            }
        }
        foreach ($services as $row) {
            if (!is_array($row) || empty($row['pilih'])) {
                continue;
            }
            $id = filter_var($row['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var($row['jumlah'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
            if (!$id || !$quantity) {
                \flash('error', 'Pilihan layanan wisata atau jumlahnya tidak valid.');
                \legacy_redirect('/pesan');
            }
            $destination = trim((string) ($row['tujuan'] ?? ''));
            $departure = trim((string) ($row['keberangkatan'] ?? ''));
            $isPhotographer = $id === $photographerServiceId;
            $submittedDates = $row['tanggal'] ?? null;
            if ($isPhotographer) {
                $serviceDates = is_array($submittedDates) ? array_values($submittedDates) : [];
                if (count($serviceDates) !== $quantity) {
                    \flash('error', 'Pilih tanggal yang berbeda untuk setiap hari penyewaan fotografer.');
                    \legacy_redirect('/pesan');
                }
            } else {
                $serviceDates = [$submittedDates];
            }
            $seenDates = [];
            foreach ($serviceDates as $serviceDate) {
                if (
                    !is_string($serviceDate)
                    || !$this->validDate($serviceDate)
                    || $serviceDate < $start
                    || $serviceDate > $end
                    || ($isPhotographer && isset($seenDates[$serviceDate]))
                ) {
                    \flash('error', $isPhotographer
                        ? 'Pilih tanggal yang berbeda untuk setiap hari penyewaan fotografer dalam rentang perjalanan.'
                        : 'Tanggal aktivitas harus berada dalam rentang perjalanan.');
                    \legacy_redirect('/pesan');
                }
                $seenDates[$serviceDate] = true;
            }
            if (
                ($destination !== '' && !in_array($destination, LayananWisata::DESTINATIONS, true))
                || ($departure !== '' && !in_array($departure, LayananWisata::DEPARTURE_TIMES, true))
                || strlen($destination) > 150
            ) {
                \flash('error', 'Periksa tujuan pulau dan jadwal keberangkatan.');
                \legacy_redirect('/pesan');
            }
            foreach ($serviceDates as $serviceDate) {
                $serviceRows[] = [
                    'id' => $id,
                    'quantity' => $isPhotographer ? 1 : $quantity,
                    'guide' => $guide ?: null,
                    'destination' => $destination,
                    'duration' => filter_var($row['durasi'] ?? null, FILTER_VALIDATE_INT) ?: null,
                    'departure' => $departure !== '' ? $departure : null,
                    'date' => $serviceDate,
                ];
            }
        }
        if (!$stayRows && !$serviceRows) {
            \flash('error', 'Pilih minimal satu item pesanan yang valid.');
            \legacy_redirect('/pesan');
        }
        try {
            $orderId = \App\Models\Pesanan::create([
                'customer_id' => $customer['id_pelanggan'],
                'start_date' => $start,
                'end_date' => $end,
                'people' => $people,
                'bank_id' => $bankId,
                'notes' => trim((string) ($_POST['catatan'] ?? '')),
                'stays' => $stayRows,
                'services' => $serviceRows,
            ]);
        } catch (\DomainException $exception) {
            \flash('error', $exception->getMessage());
            \legacy_redirect('/pesan');
        }
        \flash('success', 'Pesanan berhasil dibuat. Lanjutkan pembayaran melalui menu Pesanan saya.');
        \legacy_redirect('/pesanan');
    }

    private function catalogByStay(string $method): array
    {
        $rows = [];
        foreach (Penginapan::available() as $stay) {
            $rows[$stay['id_penginapan']] = Penginapan::$method((int) $stay['id_penginapan']);
        }
        return $rows;
    }

    private function validDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date && $date >= date('Y-m-d');
    }
}
