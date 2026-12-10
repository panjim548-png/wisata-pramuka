<?php $title = 'Kelola Pesanan'; ?>
<section class="admin-heading">
  <div><div class="eyebrow">DASHBOARD ADMIN</div><h1>Kelola <em>pesanan.</em></h1><p>Periksa pesanan, konfirmasi pembayaran, dan perbarui status.</p></div>
  <div class="admin-actions">
    <a class="button outline" href="<?= e(url('/admin/permohonan-akun')) ?>">Permohonan akun</a>
    <a class="button outline" href="<?= e(url('/admin/rekening-pembayaran')) ?>">Rekening pembayaran</a>
    <a class="button outline" href="<?= e(url('/admin/akun-baru')) ?>">Buat akun admin</a>
    <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form"><?= legacy_csrf_field() ?><button class="button outline">Keluar</button></form>
  </div>
</section>
<section class="admin-table-wrap">
  <div class="table-title"><h2>Pengaitan pengelola penginapan</h2><span><?= count($managedProperties) ?> penginapan</span></div>
  <?php if (!$managedProperties): ?>
    <div class="empty-state"><h2>Belum ada data penginapan.</h2></div>
  <?php else: ?>
    <div class="table-scroll"><table>
      <thead><tr><th>Penginapan</th><th>Kapasitas</th><th>Status</th><th>Akun pengelola</th></tr></thead>
      <tbody>
      <?php foreach ($managedProperties as $property): ?>
        <tr>
          <td><b><?= e($property['nama_penginapan']) ?></b><small><?= e(ucfirst($property['jenis'])) ?></small></td>
          <td><?= (int) $property['kapasitas'] ?> orang</td>
          <td><span class="status"><?= e(ucfirst($property['status'])) ?></span></td>
          <td>
            <form method="post" action="<?= e(url('/admin/penginapan/pengelola')) ?>" class="property-manager-form"><?= legacy_csrf_field() ?><input type="hidden" name="id_penginapan" value="<?= (int) $property['id_penginapan'] ?>">
              <select name="id_pengelola" aria-label="Pengelola untuk <?= e($property['nama_penginapan']) ?>">
                <option value="">Tidak ditugaskan</option>
                <?php if (!empty($property['id_pengelola']) && $property['status_pengelola'] !== 'aktif'): ?>
                  <option value="<?= (int) $property['id_pengelola'] ?>" selected disabled><?= e($property['nama_pengelola']) ?> (nonaktif)</option>
                <?php endif; ?>
                <?php foreach ($propertyManagers as $manager): ?>
                  <option value="<?= (int) $manager['id_pengelola'] ?>" <?= (int) ($property['id_pengelola'] ?? 0) === (int) $manager['id_pengelola'] ? 'selected' : '' ?>><?= e($manager['nama']) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="button tiny">Simpan tautan</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</section>
<?php foreach ([
  ['title' => 'Pesanan lunas', 'orders' => $paidOrders, 'empty' => 'Belum ada pesanan lunas.'],
  ['title' => 'Menunggu pelunasan / verifikasi', 'orders' => $pendingOrders, 'empty' => 'Tidak ada pesanan yang menunggu pembayaran atau verifikasi.'],
] as $section): ?>
  <section class="admin-table-wrap">
    <div class="table-title"><h2><?= e($section['title']) ?></h2><span><?= count($section['orders']) ?> pesanan</span></div>
    <?php if (!$section['orders']): ?>
      <div class="empty-state"><h2><?= e($section['empty']) ?></h2></div>
    <?php else: ?>
      <div class="table-scroll"><table>
        <thead><tr><th>Kode pesanan</th><th>Pelanggan</th><th>Perjalanan</th><th>Total</th><th>Status</th><th>Pembayaran</th><th>Aksi / rundown</th></tr></thead>
        <tbody>
        <?php foreach ($section['orders'] as $order): ?>
          <tr>
            <td><b><?= e($order['kode_pesanan']) ?></b></td>
            <td><?= e($order['nama_pelanggan']) ?><small><?= e($order['email']) ?><?= $order['no_telepon'] ? ' · ' . e($order['no_telepon']) : '' ?></small></td>
            <td><?= date('d M Y', strtotime($order['tanggal_mulai'])) ?>–<?= date('d M Y', strtotime($order['tanggal_selesai'])) ?><small><?= (int) $order['jumlah_orang'] ?> orang<?= $order['ringkasan_layanan'] ? ' · ' . e($order['ringkasan_layanan']) : '' ?></small></td>
            <td><?= money($order['total_harga']) ?></td>
            <td><span class="status"><?= e(ucfirst($order['status'])) ?></span></td>
            <td>
              <?php if ($order['id_pembayaran']): ?>
                <b><?= e($order['nama_bank']) ?></b><small><?= e(ucfirst($order['status_pembayaran'])) ?></small>
                <?php if ($order['bukti_pembayaran']): ?>
                  <a class="text-link payment-download" href="<?= e(url('/admin/pembayaran/bukti?id=' . (int) $order['id_pembayaran'])) ?>">Unduh bukti</a>
                <?php endif; ?>
                <?php if ($order['status_pembayaran'] === 'menunggu' && $order['bukti_pembayaran']): ?>
                  <form method="post" action="<?= e(url('/admin/pembayaran/konfirmasi')) ?>"><?= legacy_csrf_field() ?><input type="hidden" name="id_pesanan" value="<?= (int) $order['id_pesanan'] ?>"><button class="button tiny">Konfirmasi bayar</button></form>
                <?php endif; ?>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td>
              <?php $editableStatuses = ['menunggu', 'dibayar', 'dibatalkan']; $statusIsEditable = in_array($order['status'], $editableStatuses, true); ?>
              <form method="post" action="<?= e(url('/admin/pesanan/status')) ?>" class="status-form"><?= legacy_csrf_field() ?><input type="hidden" name="id_pesanan" value="<?= (int) $order['id_pesanan'] ?>"><select name="status" required><?php if (!$statusIsEditable): ?><option value="" selected disabled>Pilih status</option><?php endif; ?><?php foreach ($editableStatuses as $status): ?><option value="<?= $status ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option><?php endforeach; ?></select><button class="button tiny">Simpan</button></form>
              <?php if ((int) $order['jumlah_aktivitas'] > 0): ?>
                <?php if ($guides): ?>
                  <form method="post" action="<?= e(url('/admin/pesanan/pemandu')) ?>" class="guide-assignment-form"><?= legacy_csrf_field() ?><input type="hidden" name="id_pesanan" value="<?= (int) $order['id_pesanan'] ?>">
                    <select name="id_pemandu" required aria-label="Pilih pemandu untuk rundown <?= e($order['kode_pesanan']) ?>">
                      <option value="">Pilih pemandu</option>
                      <?php foreach ($guides as $guide): ?>
                        <option value="<?= (int) $guide['id_pemandu'] ?>" <?= (int) ($order['assigned_guide_id'] ?? 0) === (int) $guide['id_pemandu'] ? 'selected' : '' ?>><?= e($guide['nama']) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button class="button tiny">Bagikan rundown</button>
                  </form>
                  <small>Pemandu terpilih dapat melihat jadwal dari dashboard-nya.</small>
                <?php else: ?>
                  <small>Aktifkan akun pemandu wisata terlebih dahulu untuk membagikan rundown.</small>
                <?php endif; ?>
              <?php else: ?>
                <small>Belum ada aktivitas wisata di pesanan ini.</small>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
