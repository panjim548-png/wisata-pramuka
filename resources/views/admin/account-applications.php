<?php $title = 'Permohonan Akun'; ?>
<section class="admin-heading">
  <div><div class="eyebrow">PENINJAUAN ADMIN</div><h1>Permohonan <em>akun.</em></h1><p>Pengelola dan pemandu baru hanya mendapat akses setelah permohonan disetujui.</p></div>
  <a class="button outline" href="<?= e(url('/admin')) ?>">Kembali ke pesanan</a>
</section>
<section class="admin-table-wrap">
  <div class="table-title"><h2>Permohonan menunggu</h2><span><?= count($applications) ?> permohonan</span></div>
  <?php if (!$applications): ?>
    <div class="empty-state"><h2>Tidak ada permohonan baru</h2><p>Permohonan pengelola, pemandu, dan catering akan muncul di sini.</p></div>
  <?php else: ?>
    <div class="table-scroll"><table>
      <thead><tr><th>Nama</th><th>Role</th><th>Kontak</th><th>Alamat</th><th>Tanggal daftar</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($applications as $application): ?>
        <tr>
          <td><b><?= e($application['nama']) ?></b></td>
          <td><?= $application['role'] === 'pengelola' ? 'Pengelola penginapan' : 'Pemandu wisata / Tour guide' ?></td>
          <td><?= e($application['email']) ?><small><?= e((string) $application['no_telepon']) ?></small></td>
          <td><?= e((string) ($application['alamat'] ?? '—')) ?></td>
          <td><?= date('d M Y H:i', strtotime($application['created_at'])) ?></td>
          <td>
            <div class="account-application-actions">
              <form method="post" action="<?= e(url('/admin/permohonan-akun')) ?>"><?= legacy_csrf_field() ?><input type="hidden" name="id_permohonan" value="<?= (int) $application['id_permohonan'] ?>"><input type="hidden" name="keputusan" value="approve"><button class="button tiny">Setujui</button></form>
              <form method="post" action="<?= e(url('/admin/permohonan-akun')) ?>"><?= legacy_csrf_field() ?><input type="hidden" name="id_permohonan" value="<?= (int) $application['id_permohonan'] ?>"><input type="hidden" name="keputusan" value="reject"><button class="button tiny outline">Tolak</button></form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</section>
