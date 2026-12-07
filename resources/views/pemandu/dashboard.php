<?php $title = 'Dashboard Pemandu'; ?>
<section class="page-intro compact">
  <div class="eyebrow">DASHBOARD PEMANDU WISATA</div>
  <h1>Jadwal <em>tugasmu.</em></h1>
  <p>Halo, <?= e($account['nama']) ?>. Berikut pesanan yang menugaskanmu sebagai pemandu.</p>
</section>
<section class="orders-list">
  <?php if (!$assignments): ?>
    <div class="empty-state"><h2>Belum ada jadwal tugas</h2><p>Pesanan yang memilih akunmu sebagai pemandu akan tampil di sini.</p></div>
  <?php endif; ?>
  <?php foreach ($assignments as $assignment): ?>
    <article class="order-card guide-assignment">
      <div>
        <span class="eyebrow"><?= e($assignment['kode_pesanan']) ?> · <?= e(ucfirst($assignment['status'])) ?></span>
        <?php foreach ($assignment['activities'] as $activity): ?>
          <div class="guide-activity">
            <h2><?= e($activity['nama_layanan']) ?><?= $activity['tujuan_pulau'] ? ' · ' . e($activity['tujuan_pulau']) : '' ?></h2>
            <p>Jadwal aktivitas: <?= $activity['tanggal_layanan'] ? date('d M Y', strtotime($activity['tanggal_layanan'])) : 'Belum ditentukan' ?><?= $activity['jam_layanan'] ? ' · ' . date('H:i', strtotime($activity['jam_layanan'])) : '' ?> · Jumlah: <?= (int) $activity['jumlah'] ?></p>
          </div>
        <?php endforeach; ?>
        <p class="guide-trip-summary"><?= date('d M Y', strtotime($assignment['tanggal_mulai'])) ?>–<?= date('d M Y', strtotime($assignment['tanggal_selesai'])) ?> · <?= (int) $assignment['jumlah_orang'] ?> orang</p>
      </div>
      <div class="order-total">
        <span><?= e($assignment['nama_pelanggan']) ?></span>
        <?php if ($assignment['no_telepon']): ?><small><?= e($assignment['no_telepon']) ?></small><?php endif; ?>
        <a class="button outline" href="<?= e(url('/pemandu/rundown?pesanan=' . (int) $assignment['id_pesanan'])) ?>">Lihat rundown</a>
      </div>
    </article>
  <?php endforeach; ?>
</section>
