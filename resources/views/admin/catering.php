<?php $title = 'Master Catering Makanan'; ?>
<section class="admin-heading">
  <div><div class="eyebrow">MASTER DATA</div><h1>Catering <em>makanan.</em></h1><p>Kelola penyedia catering dan menu/paket yang tersedia.</p></div>
  <div class="admin-actions"><a class="button outline" href="<?= e(url('/akun')) ?>">Kembali ke dashboard</a></div>
</section>

<section class="admin-table-wrap">
  <div class="table-title"><h2>Penyedia catering</h2><span><?= count($providers) ?> penyedia</span></div>
  <form method="post" action="<?= e(url('/catering/master')) ?>" class="catering-form">
    <?= legacy_csrf_field() ?>
    <input type="hidden" name="type" value="provider">
    <input type="hidden" name="action" value="create">
    <div class="form-grid">
      <label>Nama penyedia<input type="text" name="nama_catering" maxlength="100" required></label>
      <label>Nomor telepon<input type="text" name="no_telepon" maxlength="20"></label>
      <label>Alamat<input type="text" name="alamat" maxlength="255"></label>
      <label>Status<select name="status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></label>
    </div>
    <button class="button">Tambah penyedia</button>
  </form>
  <?php if (!$providers): ?>
    <div class="empty-state"><h2>Belum ada penyedia catering.</h2></div>
  <?php else: ?>
    <div class="table-scroll"><table>
      <thead><tr><th>Penyedia</th><th>Kontak</th><th>Jumlah menu</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($providers as $provider): ?>
        <tr>
          <td><b><?= e($provider['nama_catering']) ?></b><small><?= e($provider['alamat'] ?: '-') ?></small></td>
          <td><?= e($provider['no_telepon'] ?: '-') ?></td>
          <td><?= (int) $provider['jumlah_menu'] ?> menu</td>
          <td><span class="status"><?= e(ucfirst($provider['status'])) ?></span></td>
          <td>
            <details class="inline-edit">
              <summary class="text-link">Edit</summary>
              <form method="post" action="<?= e(url('/catering/master')) ?>" class="catering-form">
                <?= legacy_csrf_field() ?>
                <input type="hidden" name="type" value="provider">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id_catering" value="<?= (int) $provider['id_catering'] ?>">
                <label>Nama penyedia<input type="text" name="nama_catering" maxlength="100" value="<?= e($provider['nama_catering']) ?>" required></label>
                <label>Nomor telepon<input type="text" name="no_telepon" maxlength="20" value="<?= e($provider['no_telepon']) ?>"></label>
                <label>Alamat<input type="text" name="alamat" maxlength="255" value="<?= e($provider['alamat']) ?>"></label>
                <label>Status<select name="status"><option value="aktif" <?= $provider['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= $provider['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select></label>
                <button class="button tiny">Simpan</button>
              </form>
            </details>
            <form method="post" action="<?= e(url('/catering/update-status')) ?>" class="inline-form">
              <?= legacy_csrf_field() ?>
              <input type="hidden" name="id_catering" value="<?= (int) $provider['id_catering'] ?>">
              <input type="hidden" name="status" value="<?= $provider['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
              <button class="button tiny"><?= $provider['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form>
            <form method="post" action="<?= e(url('/catering/master')) ?>" class="inline-form" onsubmit="return confirm('Hapus penyedia catering beserta menu terkait?')">
              <?= legacy_csrf_field() ?>
              <input type="hidden" name="type" value="provider">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id_catering" value="<?= (int) $provider['id_catering'] ?>">
              <button class="button tiny danger">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</section>

<section class="admin-table-wrap">
  <div class="table-title"><h2>Menu dan paket catering</h2><span><?= count($menus) ?> menu</span></div>
  <?php if (!$providers): ?>
    <div class="empty-state"><h2>Tambahkan penyedia catering terlebih dahulu.</h2></div>
  <?php else: ?>
    <form method="post" action="<?= e(url('/catering/master')) ?>" class="catering-form">
      <?= legacy_csrf_field() ?>
      <input type="hidden" name="type" value="menu">
      <input type="hidden" name="action" value="create">
      <div class="form-grid">
        <label>Penyedia
          <select name="id_catering" required>
            <?php foreach ($providers as $provider): ?>
              <option value="<?= (int) $provider['id_catering'] ?>" <?= $provider['status'] === 'nonaktif' ? 'disabled' : '' ?>><?= e($provider['nama_catering']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Nama menu/paket<input type="text" name="nama_menu" maxlength="100" required></label>
        <label>Harga (Rp)<input type="number" name="harga" min="0" step="100" value="0" required></label>
        <label>Status<select name="status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></label>
      </div>
      <label>Keterangan<input type="text" name="keterangan" maxlength="255"></label>
      <button class="button">Tambah menu catering</button>
    </form>
  <?php endif; ?>
  <?php if ($menus): ?>
    <div class="table-scroll"><table>
      <thead><tr><th>Penyedia</th><th>Menu/paket</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($menus as $menu): ?>
        <tr>
          <td><?= e($menu['nama_catering']) ?></td>
          <td><b><?= e($menu['nama_menu']) ?></b><small><?= e($menu['keterangan'] ?: '-') ?></small></td>
          <td><?= money($menu['harga']) ?></td>
          <td><span class="status"><?= e(ucfirst($menu['status'])) ?></span></td>
          <td>
            <details class="inline-edit">
              <summary class="text-link">Edit</summary>
              <form method="post" action="<?= e(url('/catering/master')) ?>" class="catering-form">
                <?= legacy_csrf_field() ?>
                <input type="hidden" name="type" value="menu">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id_menu_catering" value="<?= (int) $menu['id_menu_catering'] ?>">
                <label>Penyedia
                  <select name="id_catering" required>
                    <?php foreach ($providers as $provider): ?>
                      <option value="<?= (int) $provider['id_catering'] ?>" <?= (int) $provider['id_catering'] === (int) $menu['id_catering'] ? 'selected' : '' ?>><?= e($provider['nama_catering']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label>Nama menu/paket<input type="text" name="nama_menu" maxlength="100" value="<?= e($menu['nama_menu']) ?>" required></label>
                <label>Harga (Rp)<input type="number" name="harga" min="0" step="100" value="<?= (int) $menu['harga'] ?>" required></label>
                <label>Keterangan<input type="text" name="keterangan" maxlength="255" value="<?= e($menu['keterangan']) ?>"></label>
                <label>Status<select name="status"><option value="aktif" <?= $menu['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= $menu['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select></label>
                <button class="button tiny">Simpan</button>
              </form>
            </details>
            <form method="post" action="<?= e(url('/catering/menu/update-status')) ?>" class="inline-form">
              <?= legacy_csrf_field() ?>
              <input type="hidden" name="id_menu_catering" value="<?= (int) $menu['id_menu_catering'] ?>">
              <input type="hidden" name="status" value="<?= $menu['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
              <button class="button tiny"><?= $menu['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form>
            <form method="post" action="<?= e(url('/catering/master')) ?>" class="inline-form" onsubmit="return confirm('Hapus menu catering ini?')">
              <?= legacy_csrf_field() ?>
              <input type="hidden" name="type" value="menu">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id_menu_catering" value="<?= (int) $menu['id_menu_catering'] ?>">
              <button class="button tiny danger">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php else: ?>
    <div class="empty-state"><h2>Belum ada menu catering.</h2></div>
  <?php endif; ?>
</section>
