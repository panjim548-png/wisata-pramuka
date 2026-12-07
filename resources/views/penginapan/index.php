<?php $title = 'Penginapan'; ?>
<section class="page-intro"><div class="eyebrow">PILIH TEMPAT MENGINAP</div><h1>Bangun pagi<br><em>di tepi laut.</em></h1><p>Dua pilihan penginapan untuk menemani waktu istirahatmu di Pulau Pramuka.</p></section>
<section class="stay-grid listing-grid">
<?php foreach ($stays as $index => $stay): ?>
  <?php $bookingUrl = url('/pesan?penginapan=' . (int) $stay['id_penginapan']); ?>
  <article class="stay-card stay-card-<?= $index % 2 ?>">
    <a class="stay-photo stay-photo-<?= $index % 2 ?>" href="<?= e($bookingUrl) ?>" aria-label="Pilih <?= e($stay['nama_penginapan']) ?>"><span class="stay-number">0<?= $index + 1 ?> / 02</span><span class="stay-type"><?= e(strtoupper($stay['jenis'])) ?></span><span class="stay-photo-arrow">↗</span></a>
    <div class="stay-info"><div><h3><?= e($stay['nama_penginapan']) ?></h3><p><?= e($stay['deskripsi']) ?></p><p>Paket makan dan menu tambahan dapat dipilih saat pemesanan.</p></div><div class="stay-price"><small>Tarif penginapan</small><?= money($stay['harga_per_malam']) ?><small> / malam</small></div></div>
    <a class="stay-card-link" href="<?= e($bookingUrl) ?>">Pilih penginapan <span>↗</span></a>
  </article>
<?php endforeach; ?>
</section>
