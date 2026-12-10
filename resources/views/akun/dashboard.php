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
    <section class="manager-dashboard">
      <?php if (!$properties): ?>
        <div class="itinerary-empty">
          <strong>Belum ada penginapan yang ditautkan ke akun ini.</strong>
          <p>Hubungi administrator agar penginapan dapat ditautkan. Setelah itu, jadwal dan pesanan akan tampil di dashboard.</p>
        </div>
      <?php else: ?>
        <div class="manager-stats">
          <article><span>Reservasi mendatang</span><strong><?= (int) $stats['upcoming_reservations'] ?></strong></article>
          <article><span>Check-in hari ini</span><strong><?= (int) $stats['check_ins_today'] ?></strong></article>
          <article><span>Check-out hari ini</span><strong><?= (int) $stats['check_outs_today'] ?></strong></article>
        </div>

        <section class="manager-properties">
          <h2>Penginapan yang dikelola</h2>
          <div class="manager-property-grid">
            <?php foreach ($properties as $property): ?>
              <article>
                <div><strong><?= e($property['nama_penginapan']) ?></strong><span class="status"><?= e(ucfirst($property['status'])) ?></span></div>
                <p><?= e(ucfirst($property['jenis'])) ?> · Kapasitas <?= (int) $property['kapasitas'] ?> orang</p>
                <small><?= money($property['harga_per_malam']) ?> / malam</small>
              </article>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="manager-reservations">
          <div class="manager-section-heading">
            <h2>Jadwal dan pesanan penginapan</h2>
            <span>Menampilkan maksimal 50 pesanan terbaru</span>
          </div>
          <?php if (!$reservations): ?>
            <div class="itinerary-empty"><strong>Belum ada pesanan untuk penginapan ini.</strong></div>
          <?php else: ?>
            <div class="table-scroll">
              <table>
                <thead><tr><th>Perjalanan</th><th>Tamu</th><th>Jumlah</th><th>Menu dipilih</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($reservations as $reservation): ?>
                    <tr>
                      <td>
                        <strong><?= e($reservation['kode_pesanan']) ?></strong>
                        <small><?= e($reservation['nama_penginapan']) ?> · <?= date('d M Y', strtotime($reservation['tanggal_mulai'])) ?>–<?= date('d M Y', strtotime($reservation['tanggal_selesai'])) ?></small>
                        <small><?= (int) $reservation['jumlah_malam'] ?> malam</small>
                      </td>
                      <td><?= e($reservation['nama_pelanggan']) ?><?php if ($reservation['no_telepon']): ?><small><?= e($reservation['no_telepon']) ?></small><?php endif; ?></td>
                      <td><?= (int) $reservation['jumlah_orang'] ?> orang</td>
                      <td><?= $reservation['menu_dipesan'] ? e($reservation['menu_dipesan']) : '—' ?></td>
                      <td><span class="status"><?= e(ucfirst($reservation['status'])) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    </section>
  <?php else: ?>
    <p class="muted">Pelanggan dapat memilih pemandu wisata aktif saat membuat pesanan.</p>
  <?php endif; ?>
</section>
