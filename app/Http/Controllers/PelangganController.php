<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\Pelanggan;
use App\Models\PermohonanAkun;
use App\Models\PengelolaCatering;

final class PelangganController
{
    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            \render('pelanggan/register');
            return;
        }
        \verify_csrf();
        $name = trim((string) ($_POST['nama'] ?? ''));
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $password = (string) ($_POST['password'] ?? '');
        $phone = trim((string) ($_POST['no_telepon'] ?? ''));
        $address = trim((string) ($_POST['alamat'] ?? ''));
        $role = (string) ($_POST['role'] ?? 'pelanggan');
        if (
            $name === '' || mb_strlen($name) > 100 || !$email || strlen((string) $email) > 100
            || strlen($password) < 8 || strlen($phone) > 20
            || !in_array($role, ['pelanggan', 'pengelola', 'pemandu', 'catering'], true)
        ) {
            \flash('error', 'Periksa nama, email, nomor telepon, role, dan kata sandi minimal 8 karakter.');
            \legacy_redirect('/register');
        }
        $email = strtolower((string) $email);

        if (Akun::byEmail($email) || PermohonanAkun::emailExists($email)) {
            \flash('error', 'Email tersebut sudah terdaftar. Gunakan satu email untuk satu akun.');
            \legacy_redirect('/register');
        }

        try {
            if ($role === 'pelanggan') {
                $id = Pelanggan::create($name, $email, $password, $phone, $address);
            } else {
                PermohonanAkun::create($role, $name, $email, $password, $phone, $address);
                \flash('success', 'Permohonan akun berhasil dikirim. Admin akan meninjau sebelum akses diberikan.');
                \legacy_redirect('/login');
            }
        } catch (\PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                \flash('error', 'Email tersebut sudah terdaftar.');
                \legacy_redirect('/register');
            }
            throw $exception;
        }

        \sign_in_account(['role' => 'pelanggan', 'id' => $id]);
        \flash('success', 'Akun pelanggan berhasil dibuat. Selamat datang!');
        \legacy_redirect(\account_home('pelanggan'));
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            \render('pelanggan/login');
            return;
        }
        \verify_csrf();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $accounts = filter_var($email, FILTER_VALIDATE_EMAIL) ? Akun::byEmail($email) : [];
        $account = count($accounts) === 1 ? $accounts[0] : null;
        if (
            !$account || $account['status'] !== 'aktif'
            || !password_verify((string) ($_POST['password'] ?? ''), $account['password'])
        ) {
            \flash('error', 'Email atau kata sandi tidak sesuai, atau akun belum aktif.');
            \legacy_redirect('/login');
        }

        \sign_in_account($account);
        \legacy_redirect(\account_home($account['role']));
    }

    public function logout(): void
    {
        \verify_csrf();
        unset(
            $_SESSION['customer_id'],
            $_SESSION['admin_id'],
            $_SESSION['pengelola_id'],
            $_SESSION['pemandu_id'],
            $_SESSION['catering_id'],
            $_SESSION['auth_role'],
            $_SESSION['auth_id']
        );
        session_regenerate_id(true);
        \legacy_redirect('/');
    }

}
