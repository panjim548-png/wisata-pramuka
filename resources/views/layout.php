<?php
$title = $title ?? 'PramukTravel';
$account = $view === 'errors/database' ? null : current_account();
$customer = $account && $account['role'] === 'pelanggan' ? current_customer() : null;
$success = flash('success');
$error = flash('error');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · PramukTravel</title>
  <link rel="stylesheet" href="<?= e(url('/assets/app.css?v=' . filemtime(ROOT_PATH . '/public/assets/app.css'))) ?>">
  <?php if ($view === 'wisata/index'): ?><link rel="stylesheet" href="<?= e(url('/assets/activities.css?v=' . filemtime(ROOT_PATH . '/public/assets/activities.css'))) ?>"><?php endif; ?>
  <link rel="stylesheet" href="<?= e(url('/assets/redesign.css?v=' . filemtime(ROOT_PATH . '/public/assets/redesign.css'))) ?>">
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= e(url('/')) ?>"><span class="brand-mark"><svg viewBox="0 0 40 40" aria-hidden="true"><path d="M4 25c4-5 8-5 12 0s8 5 12 0 8-5 12 0M4 32c4-5 8-5 12 0s8 5 12 0 8-5 12 0"/><path d="M20 21V6l11 15M20 9h7"/></svg></span><span>PramukTravel</span></a>
  <nav>
    <a class="<?= $view === 'penginapan/index' ? 'active' : '' ?>" href="<?= e(url('/penginapan')) ?>">Penginapan</a>
    <a class="<?= $view === 'wisata/index' ? 'active' : '' ?>" href="<?= e(url('/wisata')) ?>">Aktivitas</a>
    <a class="customer-orders <?= $view === 'itinerary/index' ? 'active' : '' ?>" href="<?= e(url('/itinerary')) ?>">Rundown Kegiatan</a>
    <?php if ($account): ?>
      <?php if ($account['role'] === 'pelanggan'): ?>
        <a class="customer-orders <?= $view === 'pesanan/index' ? 'active' : '' ?>" href="<?= e(url('/pesanan')) ?>">Pesanan saya</a>
      <?php endif; ?>
      <a class="customer-orders" href="<?= e(url(account_home($account['role']))) ?>">Dashboard <?= e(match ($account['role']) { 'admin' => 'admin', 'pelanggan' => 'pelanggan', 'pengelola' => 'pengelola', 'pemandu' => 'pemandu', 'catering' => 'catering', default => 'akun' }) ?></a>
      <span class="nav-user">Halo, <?= e($account['nama']) ?></span>
      <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form"><?= legacy_csrf_field() ?><button class="nav-button">Keluar</button></form>
    <?php else: ?>
      <a class="nav-login" href="<?= e(url('/login')) ?>">Masuk</a><a class="nav-cta" href="<?= e(url('/register')) ?>">Mulai perjalanan <span>↗</span></a>
    <?php endif; ?>
  </nav>
</header>
<main>
  <?php if ($success): ?><div class="notice success"><?= e($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
  <?php require ROOT_PATH . '/resources/views/' . $view . '.php'; ?>
</main>
<footer><div class="footer-main"><div><a class="brand footer-brand" href="<?= e(url('/')) ?>"><span class="brand-mark"><svg viewBox="0 0 40 40" aria-hidden="true"><path d="M4 25c4-5 8-5 12 0s8 5 12 0 8-5 12 0M4 32c4-5 8-5 12 0s8 5 12 0 8-5 12 0"/><path d="M20 21V6l11 15M20 9h7"/></svg></span><span>PramukTravel</span></a><p>Pulau kecil, cerita besar.<br>Temukan jedamu di Kepulauan Seribu.</p></div><div class="footer-links"><a href="<?= e(url('/penginapan')) ?>">Penginapan</a><a href="<?= e(url('/wisata')) ?>">Aktivitas</a><a href="<?= e(url('/pesan')) ?>">Buat pesanan</a></div><div class="footer-location"><span class="eyebrow">TEMUKAN KAMI</span><p>Pulau Pramuka<br>Kepulauan Seribu, Jakarta</p></div></div><div class="footer-bottom"><span>© <?= date('Y') ?> PramukTravel</span><span>Dibuat untuk momen yang berarti <b>✳</b></span></div></footer>
</body>
</html>
