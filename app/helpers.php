<?php
declare(strict_types=1);

use App\Models\Akun;
use App\Models\Pelanggan;
use App\LegacyRedirectException;

function legacy_redirect(string $path): never
{
    throw new LegacyRedirectException(url($path));
}

function legacy_csrf_token(): string
{
    if (!isset($_SESSION['_token'])) {
        $_SESSION['_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_token'];
}

function legacy_csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(legacy_csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(legacy_csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Sesi formulir tidak berlaku. Muat ulang halaman dan coba kembali.');
    }
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['_flash'][$key] = $value;
        return null;
    }
    $message = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $message;
}

function current_customer(): ?array
{
    return isset($_SESSION['customer_id'])
        ? Pelanggan::find((int) $_SESSION['customer_id'])
        : null;
}

function current_account(): ?array
{
    $role = $_SESSION['auth_role'] ?? null;
    $id = $_SESSION['auth_id'] ?? null;

    if ($role === null && isset($_SESSION['admin_id'])) {
        $role = 'admin';
        $id = $_SESSION['admin_id'];
    } elseif ($role === null && isset($_SESSION['customer_id'])) {
        $role = 'pelanggan';
        $id = $_SESSION['customer_id'];
    }

    return is_string($role) && is_numeric($id)
        ? Akun::find($role, (int) $id)
        : null;
}

function sign_in_account(array $account): void
{
    session_regenerate_id(true);
    unset(
        $_SESSION['customer_id'],
        $_SESSION['admin_id'],
        $_SESSION['pengelola_id'],
        $_SESSION['pemandu_id'],
        $_SESSION['catering_id']
    );

    $role = (string) $account['role'];
    $id = (int) ($account['id'] ?? match ($role) {
        'admin' => $account['id_admin'] ?? 0,
        'pelanggan' => $account['id_pelanggan'] ?? 0,
        'pengelola' => $account['id_pengelola'] ?? 0,
        'pemandu' => $account['id_pemandu'] ?? 0,
        'catering' => $account['id_pengelola_catering'] ?? 0,
        default => 0,
    });
    $_SESSION['auth_role'] = $role;
    $_SESSION['auth_id'] = $id;

    $legacyKey = match ($role) {
        'admin' => 'admin_id',
        'pelanggan' => 'customer_id',
        'pengelola' => 'pengelola_id',
        'pemandu' => 'pemandu_id',
        'catering' => 'catering_id',
        default => null,
    };
    if ($legacyKey !== null) {
        $_SESSION[$legacyKey] = $id;
    }
}

function account_home(string $role): string
{
    return match ($role) {
        'admin' => '/admin',
        'pelanggan' => '/pesanan',
        'pengelola', 'pemandu' => '/akun',
        'catering' => '/catering/master',
        default => '/',
    };
}

function require_customer(): array
{
    $customer = current_customer();
    if (!$customer) {
        flash('error', 'Silakan masuk terlebih dahulu untuk membuat pesanan.');
        legacy_redirect('/login');
    }
    return $customer;
}

function is_admin(): bool
{
    return ($_SESSION['auth_role'] ?? null) === 'admin' || isset($_SESSION['admin_id']);
}

function is_catering(): bool
{
    return ($_SESSION['auth_role'] ?? null) === 'catering' || isset($_SESSION['catering_id']);
}

function money(int|float|string $amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $titles = [
        'home' => 'Liburan Pulau Pramuka',
        'penginapan/index' => 'Penginapan',
        'wisata/index' => 'Aktivitas Wisata',
        'itinerary/index' => 'Itinerary',
        'auth/login' => 'Masuk',
        'auth/register' => 'Daftar',
        'pelanggan/login' => 'Masuk',
        'pelanggan/register' => 'Daftar',
        'pesanan/create' => 'Buat Pesanan',
        'pesanan/index' => 'Pesanan Saya',
        'admin/login' => 'Admin',
        'admin/index' => 'Kelola Pesanan',
        'admin/create-account' => 'Buat Akun Admin',
        'akun/dashboard' => 'Dashboard Akun',
        'errors/404' => 'Halaman tidak ditemukan',
        'errors/database' => 'Koneksi database',
    ];
    $title = $title ?? ($titles[$view] ?? 'PramukTravel');
    require ROOT_PATH . '/resources/views/layout.php';
}
