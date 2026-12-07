<?php
$roleNames = [
    'pengelola' => 'Pengelola penginapan',
    'pemandu' => 'Pemandu wisata',
];
$roleName = $roleNames[$account['role']] ?? 'Akun';
$title = 'Dashboard ' . $roleName;
?>
<section class="page-intro compact">
  <div class="eyebrow">DASHBOARD <?= e(strtoupper($roleName)) ?></div>
  <h1>Selamat datang,<br><em><?= e($account['nama']) ?>.</em></h1>
  <p>Akun <?= e(strtolower($roleName)) ?> kamu sudah aktif. Kamu dapat menggunakan email terdaftar untuk masuk kapan saja.</p>
</section>
<section class="orders-list">
  <article class="order-card">
    <div>
      <span class="eyebrow">INFORMASI AKUN</span>
      <h2><?= e($roleName) ?></h2>
      <p><?= e($account['email']) ?></p>
    </div>
    <div class="order-total">
      <span class="status">Aktif</span>
    </div>
  </article>
  <?php if ($account['role'] === 'pengelola'): ?>
    <p class="muted">Pengaitan akun ke data penginapan dikelola oleh administrator.</p>
  <?php else: ?>
    <p class="muted">Pelanggan dapat memilih pemandu wisata aktif saat membuat pesanan.</p>
  <?php endif; ?>
</section>
