<?php
declare(strict_types=1);

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItineraryController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PenginapanController;
use App\Http\Controllers\PemanduWisataController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\CateringController;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = BASE_URL;
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base)) ?: '/';
}
$path = '/' . trim($path, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($path === '/' && $method === 'GET') {
        (new HomeController())->index();
    } elseif ($path === '/penginapan' && $method === 'GET') {
        (new PenginapanController())->index();
    } elseif ($path === '/wisata' && $method === 'GET') {
        (new PemanduWisataController())->services();
    } elseif ($path === '/itinerary' && $method === 'GET') {
        (new ItineraryController())->index();
    } elseif ($path === '/pemandu/rundown' && $method === 'GET') {
        (new ItineraryController())->guideRundown();
    } elseif ($path === '/register' && in_array($method, ['GET', 'POST'], true)) {
        (new PelangganController())->register();
    } elseif ($path === '/login' && in_array($method, ['GET', 'POST'], true)) {
        (new PelangganController())->login();
    } elseif ($path === '/akun' && $method === 'GET') {
        (new AkunController())->dashboard();
    } elseif ($path === '/logout' && $method === 'POST') {
        (new PelangganController())->logout();
    } elseif ($path === '/pesan' && $method === 'GET') {
        (new PenginapanController())->bookingForm();
    } elseif ($path === '/pesan' && $method === 'POST') {
        (new PenginapanController())->storeBooking();
    } elseif ($path === '/pesanan' && $method === 'GET') {
        (new PesananController())->index();
    } elseif ($path === '/pesanan/pembayaran' && $method === 'POST') {
        (new PembayaranController())->startPayment();
    } elseif ($path === '/pesanan/pembayaran/bukti' && $method === 'POST') {
        (new PembayaranController())->uploadProof();
    } elseif ($path === '/admin/rekening-pembayaran' && in_array($method, ['GET', 'POST'], true)) {
        (new PembayaranController())->bankAccounts();
    } elseif ($path === '/admin/pembayaran/konfirmasi' && $method === 'POST') {
        (new PembayaranController())->confirmPayment();
    } elseif ($path === '/admin/pembayaran/bukti' && $method === 'GET') {
        (new PembayaranController())->downloadProof();
    } elseif ($path === '/admin/login' && in_array($method, ['GET', 'POST'], true)) {
        (new AdminController())->login();
    } elseif ($path === '/admin' && $method === 'GET') {
        (new AdminController())->dashboard();
    } elseif ($path === '/admin/akun-baru' && in_array($method, ['GET', 'POST'], true)) {
        (new AdminController())->createAccount();
    } elseif ($path === '/catering/master' && in_array($method, ['GET', 'POST'], true)) {
        (new CateringController())->index();
    } elseif ($path === '/catering/update-status' && $method === 'POST') {
        (new CateringController())->updateStatus();
    } elseif ($path === '/catering/menu/update-status' && $method === 'POST') {
        (new CateringController())->updateMenuStatus();
    } elseif ($path === '/admin/permohonan-akun' && in_array($method, ['GET', 'POST'], true)) {
        (new AdminController())->accountApplications();
    } elseif ($path === '/admin/pesanan/pemandu' && $method === 'POST') {
        (new AdminController())->assignGuide();
    } elseif ($path === '/admin/penginapan/pengelola' && $method === 'POST') {
        (new AdminController())->assignPropertyManager();
    } elseif ($path === '/admin/pesanan/status' && $method === 'POST') {
        (new AdminController())->updateOrder();
    } else {
        http_response_code(404);
        \render('errors/404');
    }
} catch (PDOException $exception) {
    error_log((string) $exception);
    http_response_code(500);
    \render('errors/database');
}
