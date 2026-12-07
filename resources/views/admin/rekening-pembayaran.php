<?php $title = 'Rekening Pembayaran'; ?>
<section class="admin-heading">
  <div><div class="eyebrow">PENGATURAN ADMIN</div><h1>Rekening <em>pembayaran.</em></h1><p>Atur rekening transfer yang tersedia saat pelanggan membuat pesanan.</p></div>
  <a class="button outline" href="<?= e(url('/admin')) ?>">Kembali ke pesanan</a>
</section>
<section class="bank-accounts-list">
  <?php foreach ($banks as $bank): ?>
    <form method="post" action="<?= e(url('/admin/rekening-pembayaran')) ?>" class="bank-account-card"><?= legacy_csrf_field() ?>
      <input type="hidden" name="id_rekening" value="<?= (int) $bank['id_rekening'] ?>">
      <h2><?= e($bank['nama_bank']) ?></h2>
      <label>Nomor rekening<input name="nomor_rekening" maxlength="34" value="<?= e((string) $bank['nomor_rekening']) ?>" inputmode="numeric" placeholder="Masukkan nomor rekening"></label>
      <label>Nama pemilik rekening<input name="nama_pemilik" maxlength="100" value="<?= e((string) $bank['nama_pemilik']) ?>" placeholder="Nama sesuai rekening"></label>
      <label class="bank-account-active"><input type="checkbox" name="aktif" value="1" <?= (bool) $bank['aktif'] ? 'checked' : '' ?>> Tampilkan untuk pembayaran</label>
      <button class="button primary">Simpan rekening</button>
    </form>
  <?php endforeach; ?>
</section>
