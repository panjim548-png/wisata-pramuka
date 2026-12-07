<?php $title = 'Liburan Pulau Pramuka'; ?>
<section class="hero">
  <div class="hero-copy">
    <div class="eyebrow"><span></span> 06°34′ LS &nbsp;·&nbsp; JAKARTA, INDONESIA</div>
    <h1>Waktunya<br>kembali ke<br><em>biru.</em></h1>
    <p>Tinggalkan bising sebentar. Temukan pulau, laut, dan waktu yang berjalan lebih pelan di Pramuka.</p>
    <div class="hero-actions"><a class="button primary" href="<?= e(url('/pesan')) ?>">Rencanakan perjalanan <span>↗</span></a><a class="text-link" href="<?= e(url('/penginapan')) ?>">Jelajahi pulau <span>↓</span></a></div>
    <div class="hero-note"><span class="note-avatars"><i>✦</i><i>✦</i><i>✦</i></span><span><b>Liburan yang terasa dekat.</b><br>Penginapan & pengalaman lokal di satu tempat.</span></div>
  </div>
  <div class="hero-photo" role="img" aria-label="Penginapan tepi laut di Kepulauan Seribu"><div class="photo-shade"></div><span class="photo-kicker">KEPULAUAN SERIBU <i>✳</i> 05°44′ BT</span><div class="photo-caption"><span>01 / PULAU PRAMUKA</span><b>Di sini, hari terasa<br>lebih panjang.</b><a href="<?= e(url('/penginapan')) ?>" aria-label="Lihat pilihan penginapan">↗</a></div><div class="photo-index">LAUT JAWA <span>—</span> 12 KM DARI JAKARTA</div></div>
</section>
<section class="trust-row"><div class="trust-intro"><span class="eyebrow">PULAU KECIL. RASA BESAR.</span><p>Semua yang kamu butuhkan<br>untuk liburan yang pas.</p></div><span class="trust-item"><b>01</b><span>Tempat menginap<br><small>Apung atau homestay</small></span></span><i></i><span class="trust-item"><b>02</b><span>Hal baru dicoba<br><small>Laut, pulau, dan aktivitas</small></span></span><i></i><span class="trust-item"><b>03</b><span>Pesan tanpa repot<br><small>Semua dalam satu rencana</small></span></span><div class="trust-rating">✳ &nbsp; RITME PULAU, CARA KAMU</div></section>
<section class="section">
  <div class="section-head"><div><div class="eyebrow">TIDUR DEKAT DENGAN LAUT</div><h2>Tempat pulang<br><em>selama di pulau.</em></h2></div><div class="section-note">Pilih suasana yang paling kamu suka.<br>Yang lainnya, biar kami bantu.</div></div>
  <div class="stay-grid">
  <?php foreach ($stays as $index => $stay): ?>
    <article class="stay-card stay-card-<?= $index % 2 ?>">
      <a class="stay-photo stay-photo-<?= $index % 2 ?>" href="<?= e(url('/penginapan')) ?>" aria-label="Lihat <?= e($stay['nama_penginapan']) ?>"><span class="stay-number">0<?= $index + 1 ?> / 02</span><span class="stay-type"><?= e(strtoupper($stay['jenis'])) ?></span><span class="stay-photo-arrow">↗</span></a>
      <div class="stay-info"><div><h3><?= e($stay['nama_penginapan']) ?></h3><p><?= e($stay['deskripsi']) ?></p></div><div class="stay-price"><?= money($stay['harga_per_malam']) ?><small> / malam</small></div></div>
      <a class="stay-card-link" href="<?= e(url('/penginapan')) ?>">Temukan penginapan <span>↗</span></a>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<section class="experience">
  <div class="experience-intro"><div class="eyebrow">BIARKAN HARI MEMBAWA KAMU</div><h2>Bukan cuma<br>pergi. Tapi <em>merasakan.</em></h2><p>Berlayar ke pulau kecil, bermain di air, atau keliling santai. Pilih pengalaman yang ingin kamu bawa pulang.</p><a class="button light" href="<?= e(url('/wisata')) ?>">Lihat semua aktivitas <span>↗</span></a><div class="experience-coordinates">05°44′ BT <span>·</span> SELATAN JAKARTA</div></div>
  <div class="experience-list">
    <?php foreach ($services as $i => $service): ?>
      <div class="experience-item"><span class="service-index">0<?= $i + 1 ?></span><div><h3><?= e($service['nama_layanan']) ?></h3><p><?= e($service['keterangan']) ?></p></div><b><?= money($service['harga_min']) ?><?= (float) $service['harga_max'] > (float) $service['harga_min'] ? '–' . money($service['harga_max']) : '' ?><small> / <?= e(\App\Models\LayananWisata::unitLabel((string) $service['satuan'])) ?></small></b></div>
    <?php endforeach; ?>
  </div>
</section>
<section class="closing"><div class="closing-orbit">✳</div><span>TAK PERLU JAUH UNTUK MERASA JAUH</span><h2>Ruang untuk bernapas.<br><em>Waktu untuk menikmati.</em></h2><a href="<?= e(url('/pesan')) ?>" class="button primary">Mulai rencanakan <span>↗</span></a><p>Pulau Pramuka, Kepulauan Seribu</p></section>
