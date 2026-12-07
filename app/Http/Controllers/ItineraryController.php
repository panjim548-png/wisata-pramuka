<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Pesanan;

final class ItineraryController
{
    public function guideRundown(): void
    {
        $account = \current_account();
        if (!$account || $account['role'] !== 'pemandu') {
            \legacy_redirect('/login');
        }

        $rawOrderId = $_GET['pesanan'] ?? null;
        $orderId = is_scalar($rawOrderId)
            ? filter_var((string) $rawOrderId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        $selectedOrderId = $orderId === false ? null : $orderId;
        $selectedOrder = $selectedOrderId !== null
            ? Pesanan::itineraryForGuide($selectedOrderId, (int) $_SESSION['auth_id'])
            : null;

        \render('itinerary/index', [
            'customer' => null,
            'orders' => [],
            'selectedOrder' => $selectedOrder,
            'selectedOrderId' => $selectedOrderId,
            'isGuide' => true,
        ]);
    }

    public function index(): void
    {
        $customer = \current_customer();
        $orders = $customer ? Pesanan::forCustomer((int) $customer['id_pelanggan']) : [];
        $rawOrderId = $_GET['pesanan'] ?? null;
        $orderId = is_scalar($rawOrderId)
            ? filter_var((string) $rawOrderId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        $selectedOrderId = $orderId === false ? null : $orderId;
        $selectedOrder = $customer && $selectedOrderId !== null
            ? Pesanan::itineraryForCustomer($selectedOrderId, (int) $customer['id_pelanggan'])
            : null;

        \render('itinerary/index', [
            'customer' => $customer,
            'orders' => $orders,
            'selectedOrder' => $selectedOrder,
            'selectedOrderId' => $selectedOrderId,
            'isGuide' => false,
        ]);
    }
}
