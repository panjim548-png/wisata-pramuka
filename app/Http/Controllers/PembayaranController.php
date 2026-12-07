<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Pembayaran;

final class PembayaranController
{
    public function bankAccounts(): void
    {
        if (!\is_admin()) {
            \legacy_redirect('/admin/login');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            \render('admin/rekening-pembayaran', ['banks' => Pembayaran::banks()]);
            return;
        }

        \verify_csrf();
        $idInput = $_POST['id_rekening'] ?? null;
        $numberInput = $_POST['nomor_rekening'] ?? null;
        $nameInput = $_POST['nama_pemilik'] ?? null;
        $id = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $accountNumber = is_string($numberInput) ? trim($numberInput) : '';
        $accountName = is_string($nameInput) ? trim($nameInput) : '';
        $active = isset($_POST['aktif']) && $_POST['aktif'] === '1';

        if (
            !$id
            || !is_string($numberInput)
            || !is_string($nameInput)
            || strlen($accountNumber) > 34
            || preg_match('/^[0-9 -]*$/', $accountNumber) !== 1
            || mb_strlen($accountName) > 100
            || ($active && ($accountNumber === '' || $accountName === ''))
        ) {
            \flash('error', 'Periksa nomor rekening dan nama pemilik. Rekening aktif harus memiliki keduanya.');
            \legacy_redirect('/admin/rekening-pembayaran');
        }

        if (!Pembayaran::updateBank($id, $accountNumber, $accountName, $active)) {
            \flash('error', 'Rekening bank tidak ditemukan.');
            \legacy_redirect('/admin/rekening-pembayaran');
        }

        \flash('success', 'Rekening pembayaran berhasil diperbarui.');
        \legacy_redirect('/admin/rekening-pembayaran');
    }

    public function startPayment(): void
    {
        $customer = \require_customer();
        \verify_csrf();
        $orderInput = $_POST['id_pesanan'] ?? null;
        $bankInput = $_POST['id_rekening'] ?? null;
        $orderId = is_string($orderInput) ? filter_var($orderInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $bankId = is_string($bankInput) ? filter_var($bankInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

        if (!$orderId || !$bankId || !Pembayaran::startForOrder($orderId, (int) $customer['id_pelanggan'], $bankId)) {
            \flash('error', 'Pesanan tidak dapat memulai pembayaran. Periksa status pesanan dan rekening yang dipilih.');
            \legacy_redirect('/pesanan');
        }

        \flash('success', 'Instruksi pembayaran berhasil dibuat.');
        \legacy_redirect('/pesanan');
    }

    public function uploadProof(): void
    {
        $customer = \require_customer();
        \verify_csrf();
        $orderInput = $_POST['id_pesanan'] ?? null;
        $orderId = is_string($orderInput) ? filter_var($orderInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $file = $_FILES['bukti'] ?? null;
        if (
            !$orderId
            || !is_array($file)
            || !is_string($file['tmp_name'] ?? null)
            || !is_int($file['size'] ?? null)
            || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        ) {
            \flash('error', 'Pilih bukti pembayaran yang valid untuk diunggah.');
            \legacy_redirect('/pesanan');
        }
        if (!is_uploaded_file($file['tmp_name']) || $file['size'] <= 0 || $file['size'] > 5 * 1024 * 1024) {
            \flash('error', 'Bukti pembayaran harus berukuran maksimal 5 MB.');
            \legacy_redirect('/pesanan');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
        ];
        if (!is_string($mime) || !isset($extensions[$mime])) {
            \flash('error', 'Format bukti pembayaran harus berupa JPG, PNG, atau PDF.');
            \legacy_redirect('/pesanan');
        }

        $directory = ROOT_PATH . '/storage/app/payment-proofs';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException('Direktori penyimpanan bukti pembayaran tidak dapat dibuat.');
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $absolutePath = $directory . DIRECTORY_SEPARATOR . $fileName;
        if (!move_uploaded_file((string) $file['tmp_name'], $absolutePath)) {
            throw new \RuntimeException('Bukti pembayaran gagal disimpan.');
        }

        try {
            $saved = Pembayaran::attachProof($orderId, (int) $customer['id_pelanggan'], 'payment-proofs/' . $fileName);
        } catch (\Throwable $exception) {
            unlink($absolutePath);
            throw $exception;
        }

        if (!$saved) {
            unlink($absolutePath);
            \flash('error', 'Pesanan tidak ditemukan atau pembayaran sudah diproses.');
            \legacy_redirect('/pesanan');
        }

        \flash('success', 'Bukti pembayaran berhasil diunggah dan menunggu konfirmasi admin.');
        \legacy_redirect('/pesanan');
    }

    public function confirmPayment(): void
    {
        if (!\is_admin()) {
            \legacy_redirect('/admin/login');
        }
        \verify_csrf();
        $orderInput = $_POST['id_pesanan'] ?? null;
        $orderId = is_string($orderInput) ? filter_var($orderInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if (!$orderId || !Pembayaran::confirmForOrder($orderId)) {
            \flash('error', 'Pembayaran belum memiliki bukti yang dapat dikonfirmasi.');
            \legacy_redirect('/admin');
        }

        \flash('success', 'Pembayaran dikonfirmasi dan status pesanan diperbarui.');
        \legacy_redirect('/admin');
    }

    public function downloadProof(): void
    {
        if (!\is_admin()) {
            \legacy_redirect('/admin/login');
        }
        $paymentInput = $_GET['id'] ?? null;
        $paymentId = is_string($paymentInput) ? filter_var($paymentInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $relativePath = $paymentId ? Pembayaran::proofPath($paymentId) : null;
        $base = realpath(ROOT_PATH . '/storage/app/payment-proofs');
        $path = $relativePath ? realpath(ROOT_PATH . '/storage/app/' . $relativePath) : false;
        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            http_response_code(404);
            exit('Bukti pembayaran tidak ditemukan.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'][$mime] ?? 'bin';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="bukti-pembayaran-' . (int) $paymentId . '.' . $extension . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}
