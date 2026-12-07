<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\Pembayaran;

final class PesananController
{
    public function index(): void
    {
        $customer = \require_customer();
        \render('pesanan/index', [
            'orders' => Pesanan::forCustomer((int) $customer['id_pelanggan']),
            'paymentBanks' => Pembayaran::activeBanks(),
        ]);
    }
}
