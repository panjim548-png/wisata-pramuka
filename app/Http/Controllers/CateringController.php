<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Catering;

final class CateringController
{
    public function index(): void
    {
        if (!\is_catering()) {
            \legacy_redirect('/login');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            \verify_csrf();
            $type = (string) ($_POST['type'] ?? '');
            if ($type === 'provider') {
                $this->saveProvider();
            }
            if ($type === 'menu') {
                $this->saveMenu();
            }
            \flash('error', 'Jenis data catering tidak valid.');
            \legacy_redirect('/catering/master');
        }

        \render('admin/catering', [
            'providers' => Catering::providers(),
            'menus' => Catering::menus(),
        ]);
    }

    public function updateStatus(): void
    {
        if (!\is_catering()) {
            \legacy_redirect('/login');
        }
        \verify_csrf();
        $id = filter_var($_POST['id_catering'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = (string) ($_POST['status'] ?? '');
        if (!$id || !in_array($status, ['aktif', 'nonaktif'], true)) {
            \flash('error', 'Data penyedia catering tidak valid.');
            \legacy_redirect('/catering/master');
        }
        $provider = array_values(array_filter(Catering::providers(), static fn(array $row): bool => (int) $row['id_catering'] === $id));
        if (!$provider) {
            \flash('error', 'Data penyedia catering tidak ditemukan.');
            \legacy_redirect('/catering/master');
        }
        $row = $provider[0];
        Catering::updateProvider($id, (string) $row['nama_catering'], (string) ($row['alamat'] ?? ''), (string) ($row['no_telepon'] ?? ''), $status);
        \flash('success', 'Status penyedia catering diperbarui.');
        \legacy_redirect('/catering/master');
    }

    public function updateMenuStatus(): void
    {
        if (!\is_catering()) {
            \legacy_redirect('/login');
        }
        \verify_csrf();
        $id = filter_var($_POST['id_menu_catering'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = (string) ($_POST['status'] ?? '');
        $menu = array_values(array_filter(Catering::menus(), static fn(array $row): bool => (int) $row['id_menu_catering'] === $id));
        if (!$id || !in_array($status, ['aktif', 'nonaktif'], true) || !$menu) {
            \flash('error', 'Data menu catering tidak valid.');
            \legacy_redirect('/catering/master');
        }
        $row = $menu[0];
        Catering::updateMenu($id, (int) $row['id_catering'], (string) $row['nama_menu'], (string) ($row['keterangan'] ?? ''), (float) $row['harga'], $status);
        \flash('success', 'Status menu catering diperbarui.');
        \legacy_redirect('/catering/master');
    }

    private function saveProvider(): void
    {
        $action = (string) ($_POST['action'] ?? 'create');
        $id = filter_var($_POST['id_catering'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = trim((string) ($_POST['nama_catering'] ?? ''));
        $address = trim((string) ($_POST['alamat'] ?? ''));
        $phone = trim((string) ($_POST['no_telepon'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'aktif');
        if ($name === '' || mb_strlen($name) > 100 || mb_strlen($address) > 255 || mb_strlen($phone) > 20 || !in_array($status, ['aktif', 'nonaktif'], true)) {
            \flash('error', 'Lengkapi data penyedia catering dengan benar.');
            \legacy_redirect('/catering/master');
        }
        if ($action === 'delete') {
            if (!$id || !Catering::deleteProvider($id)) {
                \flash('error', 'Penyedia catering tidak ditemukan atau masih digunakan.');
                \legacy_redirect('/catering/master');
            }
            \flash('success', 'Penyedia catering dihapus.');
            \legacy_redirect('/catering/master');
        }
        if ($action === 'update') {
            if (!$id || !Catering::updateProvider($id, $name, $address, $phone, $status)) {
                \flash('error', 'Penyedia catering tidak ditemukan.');
                \legacy_redirect('/catering/master');
            }
            \flash('success', 'Penyedia catering diperbarui.');
            \legacy_redirect('/catering/master');
        }
        Catering::createProvider($name, $address, $phone, $status);
        \flash('success', 'Penyedia catering ditambahkan.');
        \legacy_redirect('/catering/master');
    }

    private function saveMenu(): void
    {
        $action = (string) ($_POST['action'] ?? 'create');
        $id = filter_var($_POST['id_menu_catering'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $providerId = filter_var($_POST['id_catering'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = trim((string) ($_POST['nama_menu'] ?? ''));
        $description = trim((string) ($_POST['keterangan'] ?? ''));
        $priceInput = trim((string) ($_POST['harga'] ?? ''));
        $price = filter_var(str_replace(',', '.', $priceInput), FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0]]);
        $status = (string) ($_POST['status'] ?? 'aktif');
        if (!$providerId || $name === '' || mb_strlen($name) > 100 || mb_strlen($description) > 255 || $price === false || !in_array($status, ['aktif', 'nonaktif'], true)) {
            \flash('error', 'Lengkapi penyedia, nama menu, harga, dan status menu catering.');
            \legacy_redirect('/catering/master');
        }
        if ($action === 'delete') {
            if (!$id || !Catering::deleteMenu($id)) {
                \flash('error', 'Menu catering tidak ditemukan.');
                \legacy_redirect('/catering/master');
            }
            \flash('success', 'Menu catering dihapus.');
            \legacy_redirect('/catering/master');
        }
        if ($action === 'update') {
            if (!$id || !Catering::updateMenu($id, $providerId, $name, $description, (float) $price, $status)) {
                \flash('error', 'Menu catering tidak ditemukan.');
                \legacy_redirect('/catering/master');
            }
            \flash('success', 'Menu catering diperbarui.');
            \legacy_redirect('/catering/master');
        }
        Catering::createMenu($providerId, $name, $description, (float) $price, $status);
        \flash('success', 'Menu catering ditambahkan.');
        \legacy_redirect('/catering/master');
    }
}
