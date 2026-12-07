<?php $title = 'Pesanan Saya'; ?>
<section class="page-intro compact"><div class="eyebrow">AKUN PELANGGAN</div><h1>Perjalanan <em>tersimpan.</em></h1><p>Periksa status pesanan dan selesaikan pembayaran transfermu.</p></section>
<section class="orders-list">
<?php if (!$orders): ?><div class="empty-state"><span>✦</span><h2>Belum ada pesanan</h2><p>Mulai pilih penginapan atau aktivitas untuk perjalananmu.</p><a class="button primary" href="<?= e(url('/pesan')) ?>">Buat pesanan <span>↗</span></a></div><?php endif; ?>
<?php foreach ($orders as $order): ?>
  <article class="order-card">
    <div><span class="eyebrow"><?= e($order['kode_pesanan']) ?></span><h2><?= date('d M Y', strtotime($order['tanggal_mulai'])) ?> — <?= date('d M Y', strtotime($order['tanggal_selesai'])) ?></h2><p><?= (int) $order['jumlah_orang'] ?> orang</p></div>
    <div class="order-total"><span class="status"><?= e(ucfirst($order['status'])) ?></span><b><?= money($order['total_harga']) ?></b></div>
    <?php if ($order['id_pembayaran']): ?>
      <div class="order-payment">
        <h3>Pembayaran transfer · <?= e($order['nama_bank']) ?></h3>
        <p>Status pembayaran: <strong><?= e(ucfirst($order['status_pembayaran'])) ?></strong></p>
        <?php if ($order['nomor_rekening'] && $order['nama_pemilik']): ?>
          <p>Transfer <?= money($order['total_harga']) ?> ke rekening <strong><?= e($order['nama_bank']) ?> <?= e($order['nomor_rekening']) ?></strong> atas nama <strong><?= e($order['nama_pemilik']) ?></strong>.</p>
        <?php else: ?>
          <p>Detail rekening belum tersedia. Silakan hubungi admin sebelum melakukan transfer.</p>
        <?php endif; ?>
        <?php if ($order['status_pembayaran'] === 'menunggu'): ?>
          <?php if ($order['bukti_pembayaran']): ?><p class="payment-proof-status">Bukti pembayaran sudah diunggah dan menunggu konfirmasi admin.</p><?php endif; ?>
          <?php if (!$order['bukti_pembayaran']): ?>
            <form method="post" action="<?= e(url('/pesanan/pembayaran/bukti')) ?>" enctype="multipart/form-data" class="payment-proof-form"><?= legacy_csrf_field() ?>
              <input type="hidden" name="id_pesanan" value="<?= (int) $order['id_pesanan'] ?>">
              <label>Unggah bukti transfer (JPG, PNG, atau PDF; maks. 5 MB)<input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required></label>
              <button class="button primary">Kirim bukti pembayaran</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    <?php elseif (in_array($order['status'], ['menunggu', 'dikonfirmasi'], true)): ?>
      <div class="order-payment">
        <h3>Pilih metode transfer</h3>
        <?php if ($paymentBanks): ?>
          <form method="post" action="<?= e(url('/pesanan/pembayaran')) ?>" class="payment-proof-form"><?= legacy_csrf_field() ?>
            <input type="hidden" name="id_pesanan" value="<?= (int) $order['id_pesanan'] ?>">
            <label>Bank tujuan<select name="id_rekening" required><option value="">Pilih bank</option><?php foreach ($paymentBanks as $bank): ?><option value="<?= (int) $bank['id_rekening'] ?>"><?= e($bank['nama_bank']) ?> · <?= e($bank['nama_pemilik']) ?></option><?php endforeach; ?></select></label>
            <button class="button primary">Lanjutkan pembayaran</button>
          </form>
        <?php else: ?>
          <p>Rekening transfer belum tersedia. Silakan hubungi admin.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
</section>
