<?php
declare(strict_types=1);

namespace App\Http\Controllers;

final class AkunController
{
    public function dashboard(): void
    {
        $account = \current_account();
        if (!$account) {
            \legacy_redirect('/login');
        }

        if ($account['role'] === 'admin') {
            \legacy_redirect('/admin');
        }
        if ($account['role'] === 'pelanggan') {
            \legacy_redirect('/pesanan');
        }
        if ($account['role'] === 'catering') {
            \legacy_redirect('/catering/master');
        }

        if ($account['role'] === 'pemandu') {
            $assignments = \App\Models\PemanduWisata::assignedOrders((int) $_SESSION['auth_id']);
            $ordersById = [];
            foreach ($assignments as $assignment) {
                $orderId = (int) $assignment['id_pesanan'];
                if (!isset($ordersById[$orderId])) {
                    $ordersById[$orderId] = $assignment;
                    $ordersById[$orderId]['activities'] = [];
                }
                $ordersById[$orderId]['activities'][] = $assignment;
            }
            \render('pemandu/dashboard', [
                'account' => $account,
                'assignments' => array_values($ordersById),
            ]);
            return;
        }

        if ($account['role'] === 'pengelola') {
            $dashboard = \App\Models\PengelolaPenginapan::dashboard((int) $_SESSION['auth_id']);
            \render('akun/dashboard', array_merge($dashboard, ['account' => $account]));
            return;
        }

        \render('akun/dashboard', ['account' => $account]);
    }
}
