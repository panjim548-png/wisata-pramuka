<?php $title = 'Buat Akun Admin'; ?>
<section class="auth-wrap admin-auth">
  <div class="auth-aside">
    <div class="eyebrow">AKSES ADMIN TERBATAS</div>
    <h1>Buat akun<br><em>administrator.</em></h1>
    <p>Hanya admin yang sudah masuk yang dapat membuat akun admin baru.</p>
  </div>
  <form method="post" class="form-card">
    <?= legacy_csrf_field() ?>
    <h2>Buat akun admin</h2>
    <p class="muted">Gunakan alamat email yang belum terdaftar.</p>
    <label>Nama lengkap<input required name="nama" maxlength="100" autocomplete="name"></label>
    <label>Email<input required type="email" name="email" maxlength="100" autocomplete="email"></label>
    <label>Kata sandi<input required type="password" name="password" minlength="12" autocomplete="new-password"><small>Minimal 12 karakter.</small></label>
    <label>Ulangi kata sandi<input required type="password" name="password_confirmation" minlength="12" autocomplete="new-password"></label>
    <button class="button primary full">Buat akun admin <span>↗</span></button>
    <p class="form-foot"><a href="<?= e(url('/admin')) ?>">Kembali ke dashboard</a></p>
  </form>
</section>