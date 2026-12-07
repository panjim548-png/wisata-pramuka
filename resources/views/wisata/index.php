<?php $title = 'Aktivitas Wisata'; ?>
<section class="page-intro"><div class="eyebrow">JELAJAHI PULAU PRAMUKA</div><h1>Hari-hari yang<br><em>penuh cerita.</em></h1><p>Pilih aktivitas laut atau darat untuk melengkapi liburanmu. Tarif kapal mengikuti tujuan dan kesepakatan sewa.</p></section>
<section class="activity-grid">
<?php foreach ($services as $i => $service): ?>
  <article class="activity-card"><div class="activity-photo activity-photo-<?= $i % 4 ?>"><span>0<?= $i + 1 ?> / <?= e(strtoupper(\App\Models\LayananWisata::unitLabel((string) $service['satuan']))) ?></span></div><div class="activity-content"><div class="activity-card-top"><span class="eyebrow">PENGALAMAN LOKAL</span><div class="activity-price"><b><?= money($service['harga_min']) ?><?= (float) $service['harga_max'] > (float) $service['harga_min'] ? '–' . money($service['harga_max']) : '' ?></b><small> / <?= e(\App\Models\LayananWisata::unitLabel((string) $service['satuan'])) ?></small></div></div><h2><?= e($service['nama_layanan']) ?></h2><p><?= e($service['keterangan']) ?></p><a href="<?= e(url('/pesan')) ?>" class="activity-action">Tambahkan ke perjalanan <span>↗</span></a></div></article>
<?php endforeach; ?>
</section>
<div class="activity-cta"><p>Perjalananmu, caramu.</p><a href="<?= e(url('/pesan')) ?>" class="button primary">Rancang perjalanan <span>↗</span></a></div>
