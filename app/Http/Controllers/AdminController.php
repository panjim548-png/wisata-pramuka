<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Akun;
use App\Models\PengelolaPenginapan;
use App\Models\Penginapan;
use App\Models\Pesanan;
use App\Models\PemanduWisata;
use App\Models\PermohonanAkun;
use PDOException;

final class AdminController
{
    public function login(): void
    {
        \legacy_redirect('/login');
    }

    public function dashboard(): void
    {
        if (!\is_admin()) {
            \legacy_redirect('/admin/login');
        }
        \render('admin/index', [
            'paidOrders' => Pesanan::forAdmin(true),
            'pendingOrders' => Pesanan::forAdmin(false),
            'guides' => PemanduWisata::active(),
            'managedProperties' => Penginapan::forAdmin(),
            'propertyManagers' => PengelolaPenginapan::active(),
        ]);
    }

    public function createAccount(): void
    {
        if (!\is_admin()) {
            \legacy_redirect('/admin/login');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            \render('admin/create-account');
            return;
        }

        \verify_csrf();
        $name = trim((string) ($_POST['nama'] ?? ''));
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');

        if (
            $name === '' || mb_strlen($name) > 100 || !$email || strlen((string) $email) > 100
            || strlen($password) < 12 || !hash_equals($password, $confirmation)
        ) {
            \flash('error', 'Periksa nama dan email. Kata sandi minimal 12 karakter dan kedua isian harus sama.');
            \legacy_redirect('/admin/akun-baru');
        }

        $email = strtolower((string) $email);
        if (Akun::byEmail($email)) {
            \flash('error', 'Email tersebut sudah dipakai akun lain.');
            \legacy_redirect('/admin/akun-baru');
        }

        try {
            Admin::create($name, $email, $password);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            \flash('error', 'Email tersebut sudah dipakai akun lain.');
            \legacy_redirect('/admin/akun-baru');
        }

        \flash('success', 'Akun admin berhasil dibuat.');
        \legacy_redirect('/admin');
    }

    public function updateOrder(): void
    {
        if (!\is_admin()) {
            \legacy_redirect('/admin/login');
        }
        \verify_csrf();
        $allowed = ['menunggu', 'dikonfirmasi', 'dibayar', 'berjalan', 'selesai', 'dibatalkan'];
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, $allowed, true)) {
            \flash('error', 'Status pesanan tidak valid.');
            \legacy_redirect('/admin');
        }
        Pesanan::updateStatus((int) ($_POST['id_pesanan'] ?? 0), $status);
        \flash('success', 'Status pesanan diperbarui.');
        \legacy_redirect('/admin');
    }

    public function assignGuide(): void
    {
        if (!\is_admin()) {
            \legacy_redirect('/admin/login');
        }
        \verify_csrf();

        $orderId = filter_var($_POST['id_pesanan'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $guideId = filter_var($_POST['id_pemandu'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$orderId || !$guideId) {
            \flash('error', 'Pilih pesanan dan pemandu wisata yang valid.');
            \legacy_redirect('/admin');
        }

        try {
            if (!Pesanan::assignGuide($orderId, $guideId)) {
                \flash('error', 'Pesanan ini belum memiliki aktivitas wisata untuk dibagikan.');
                \legacy_redirect('/admin');
            }
        } catch (\DomainException $exception) {
            \flash('error', $exception->getMessage());
            \legacy_redirect('/admin');
        }

        \flash('success', 'Rundown pesanan berhasil dibagikan kepada pemandu wisata.');
        \legacy_redirect('/admin');
    }

    public function assignPropertyManager(): void
    {
        if (!\is_admin()) {
            \legacy_redirect('/admin/login');
        }
        \verify_csrf();

        $propertyId = filter_var($_POST['id_penginapan'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $managerInput = $_POST['id_pengelola'] ?? '';
        $managerId = $managerInput === ''
            ? null
            : filter_var($managerInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if (!$propertyId || ($managerInput !== '' && !$managerId)) {
            \flash('error', 'Pilih penginapan dan akun pengelola yang valid.');
            \legacy_redirect('/admin');
        }

        try {
            if (!Penginapan::assignManager($propertyId, $managerId)) {
                \flash('error', 'Data penginapan tidak ditemukan.');
                \legacy_redirect('/admin');
            }
        } catch (\DomainException $exception) {
            \flash('error', $exception->getMessage());
            \legacy_redirect('/admin');
        }

        \flash('success', $managerId === null
            ? 'Pengelola berhasil dilepas dari data penginapan.'
            : 'Penginapan berhasil ditautkan ke akun pengelola.');
        \legacy_redirect('/admin');
    }

    public function accountApplications(): void
    {
        if (!\is_admin()) {
            \legacy_redirect('/admin/login');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            \render('admin/account-applications', [
                'applications' => PermohonanAkun::pending(),
            ]);
            return;
        }

        \verify_csrf();
        $id = filter_var($_POST['id_permohonan'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $decision = (string) ($_POST['keputusan'] ?? '');
        if (!$id || !in_array($decision, ['approve', 'reject'], true)) {
            \flash('error', 'Permohonan atau keputusan tidak valid.');
            \legacy_redirect('/admin/permohonan-akun');
        }

        try {
            if (!PermohonanAkun::decide($id, $decision)) {
                \flash('error', 'Permohonan tidak ditemukan atau sudah diproses.');
                \legacy_redirect('/admin/permohonan-akun');
            }
        } catch (\DomainException $exception) {
            \flash('error', $exception->getMessage());
            \legacy_redirect('/admin/permohonan-akun');
        }

        \flash('success', $decision === 'approve'
            ? 'Permohonan disetujui. Akun sudah aktif dan dapat digunakan untuk masuk.'
            : 'Permohonan akun ditolak.');
        \legacy_redirect('/admin/permohonan-akun');
    }
}
