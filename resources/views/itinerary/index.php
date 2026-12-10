<?php $title = 'Itinerary'; ?>
<section class="page-intro compact">
  <div class="eyebrow">RENCANA PERJALANAN PER HARI</div>
  <h1><?= !empty($isGuide) ? 'Rundown <em>tugasmu.</em>' : 'Susun perjalanan<br><em>bahari impianmu.</em>' ?></h1>
  <p><?= !empty($isGuide) ? 'Rundown ini hanya dapat dilihat oleh pemandu yang ditugaskan pada pesanan.' : 'Pilih pesanan yang sudah dibuat untuk melihat aktivitas dan rincian perjalanan dalam satu jadwal.' ?></p>
</section>
<section class="itinerary-content">
  <?php if ($orders): ?>
    <form method="get" action="<?= e(url('/itinerary')) ?>" class="itinerary-order-picker">
      <label for="itinerary-order">Pilih pesanan perjalanan</label>
      <div>
        <select id="itinerary-order" name="pesanan" required>
          <option value="">Pilih pesanan</option>
          <?php foreach ($orders as $order): ?>
            <option value="<?= (int) $order['id_pesanan'] ?>" <?= $selectedOrderId === (int) $order['id_pesanan'] ? 'selected' : '' ?>>
              <?= e($order['kode_pesanan']) ?> · <?= date('d M Y', strtotime($order['tanggal_mulai'])) ?> – <?= date('d M Y', strtotime($order['tanggal_selesai'])) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button class="button primary" type="submit">Lihat itinerary <span>↗</span></button>
      </div>
    </form>
  <?php elseif ($customer): ?>
    <div class="itinerary-empty">
      <strong>Belum ada pesanan untuk dijadwalkan.</strong>
      <p>Pesanan perjalananmu akan muncul di sini setelah dibuat.</p>
      <a class="text-link" href="<?= e(url('/pesan')) ?>">Buat pesanan <span>↗</span></a>
    </div>
  <?php endif; ?>

  <?php if ($selectedOrder): ?>
    <?php
    $order = $selectedOrder['order'];
    $servicesByDate = [];
    $unscheduledServices = [];
    foreach ($selectedOrder['services'] as $service) {
      if (in_array($service['nama_layanan'], ['Penyewaan Alat Renang', 'Jasa Fotografer'], true)) {
        continue;
      }
      $service['quantity_label'] = $service['nama_layanan'] === 'Sepeda Listrik Seharian'
        ? (int) $service['jumlah'] . ' sepeda listrik'
        : ($service['nama_layanan'] === 'Jasa Fotografer'
            ? (int) $service['jumlah'] . ' hari'
            : 'Jumlah: ' . (int) $service['jumlah']);
      $serviceDate = (string) ($service['tanggal_layanan'] ?? '');
      if ($serviceDate === '') {
        $unscheduledServices[] = $service;
      } else {
        $servicesByDate[$serviceDate][] = $service;
      }
    }
    $mealSlots = [
      'pagi' => ['time' => '07:00', 'label' => 'Sarapan'],
      'siang' => ['time' => '12:30', 'label' => 'Makan siang'],
      'malam' => ['time' => '19:00', 'label' => 'Makan malam'],
    ];
    $mealItems = [];
    $addonItems = [];
    $bbqItemsByDate = [];
    foreach ($selectedOrder['stays'] as $stay) {
      foreach ($stay['items'] as $item) {
        $itemName = $item['item_name'] === 'Bronang' ? 'Baronang' : $item['item_name'];
        if ($item['item_type'] !== 'menu') {
          if ($item['item_date'] !== null) {
            if ($item['item_type'] === 'ikan' || $item['item_type'] === 'panggang') {
              $date = (string) $item['item_date'];
              $eventKey = (int) $stay['id_detail'] . ':' . $date;
              if (!isset($bbqItemsByDate[$eventKey])) {
                $bbqItemsByDate[$eventKey] = [
                  'date' => $date,
                  'stay' => $stay['nama_penginapan'],
                  'fish' => [],
                  'grill' => [],
                ];
              }
              if ($item['item_type'] === 'ikan') {
                $bbqItemsByDate[$eventKey]['fish'][] = $itemName . ' × ' . (int) $item['quantity'];
              } else {
                $bbqItemsByDate[$eventKey]['grill'][] = $itemName;
              }
              continue;
            }
            $addonItems[] = [
              'time' => null,
              'name' => $itemName,
              'date' => (string) $item['item_date'],
              'details' => ($item['item_type'] === 'ikan' ? 'Ikan' : 'Paket panggang')
                . ' · ' . $stay['nama_penginapan']
                . ' × ' . (int) $item['quantity'],
            ];
          }
          continue;
        }
        $menuName = strtolower((string) $itemName);
        $mealDate = $item['item_date'] ? (string) $item['item_date'] : null;
        foreach ($mealSlots as $mealType => $slot) {
          if (str_contains($menuName, $mealType) || ($mealType === 'pagi' && str_contains($menuName, 'sarapan'))) {
            $mealItems[] = [
              'time' => $slot['time'],
              'name' => $slot['label'],
              'date' => $mealDate,
              'details' => $itemName . ' · ' . $stay['nama_penginapan'] . ' × ' . (int) $item['quantity'],
            ];
            break;
          }
        }
      }
    }
    foreach ($bbqItemsByDate as $bbq) {
      $details = [];
      if ($bbq['fish']) {
        $details[] = 'Ikan: ' . implode(', ', $bbq['fish']);
      }
      if ($bbq['grill']) {
        $details[] = 'Paket panggang: ' . implode(', ', $bbq['grill']);
      }
      $details[] = $bbq['stay'];
      $addonItems[] = [
        'time' => '20:00',
        'name' => 'BBQ Malam',
        'date' => $bbq['date'],
        'details' => implode(' · ', $details),
      ];
    }
    $startDate = new DateTimeImmutable($order['tanggal_mulai']);
    $endDate = new DateTimeImmutable($order['tanggal_selesai']);
    $weekdayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    ?>
    <section class="itinerary-order" aria-labelledby="selected-itinerary-title">
      <div class="itinerary-order-heading">
        <div>
          <span class="eyebrow"><?= e($order['kode_pesanan']) ?> · PESANAN <?= e(strtoupper($order['status'])) ?></span>
          <h2 id="selected-itinerary-title">Jadwal perjalananmu.</h2>
          <p><?= $startDate->format('d M Y') ?> – <?= $endDate->format('d M Y') ?> · <?= (int) $order['jumlah_orang'] ?> orang</p>
        </div>
        <a class="text-link" href="<?= e(url(!empty($isGuide) ? '/akun' : '/pesanan')) ?>"><?= !empty($isGuide) ? 'Kembali ke jadwal tugas' : 'Lihat pesanan' ?> <span>↗</span></a>
      </div>

      <?php if ($selectedOrder['stays']): ?>
        <section class="itinerary-stays" aria-labelledby="itinerary-stays-title">
          <h3 id="itinerary-stays-title">Penginapan dan pesanan tambahan</h3>
          <?php foreach ($selectedOrder['stays'] as $stay): ?>
            <article>
              <strong><?= e($stay['nama_penginapan']) ?></strong>
              <span><?= (int) $stay['jumlah_malam'] ?> malam · <?= money($stay['subtotal']) ?></span>
              <?php if ($stay['items']): ?>
                <ul>
                  <?php foreach ($stay['items'] as $item): ?>
                    <li><?= e($item['item_name'] === 'Bronang' ? 'Baronang' : $item['item_name']) ?><?= $item['item_type'] === 'menu' ? ' · Menu' : ($item['item_type'] === 'ikan' ? ' · Ikan' : ' · Paket panggang') ?> × <?= (int) $item['quantity'] ?><?= !empty($item['item_date']) ? ' · ' . date('d M Y', strtotime($item['item_date'])) : '' ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php else: ?>
                <p>Tidak ada menu atau tambahan yang dipilih.</p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>

      <section class="itinerary-schedule" aria-labelledby="itinerary-schedule-title">
        <h3 id="itinerary-schedule-title">Rundown kegiatan harian</h3>
        <p class="itinerary-no-activity">Aktivitas mengikuti tanggal dan jam pada pesanan. Waktu makan yang ditampilkan merupakan perkiraan berdasarkan menu yang dipilih.</p>
        <?php for ($day = $startDate; $day <= $endDate; $day = $day->modify('+1 day')): ?>
          <?php
          $dayKey = $day->format('Y-m-d');
          $dayEvents = [];
          foreach ($mealItems as $meal) {
            if ($meal['date'] !== null && $meal['date'] !== $dayKey) {
              continue;
            }
            if ($dayKey === $endDate->format('Y-m-d') && $meal['time'] !== '07:00') {
              continue;
            }
            $dayEvents[] = $meal;
          }
          foreach ($addonItems as $addon) {
            if ($addon['date'] === $dayKey) {
              $dayEvents[] = $addon;
            }
          }
          foreach ($servicesByDate[$dayKey] ?? [] as $service) {
            $dayEvents[] = [
              'time' => $service['nama_layanan'] === 'Penyewaan Kapal' && $service['jam_layanan']
                ? date('H:i', strtotime($service['jam_layanan']))
                : null,
              'timeLabel' => $service['nama_layanan'] === 'Penyewaan Kapal' && $service['jam_layanan']
                ? 'Keberangkatan ' . date('H:i', strtotime($service['jam_layanan']))
                : 'Waktu belum ditentukan',
              'name' => $service['nama_layanan'],
              'details' => trim(
                ($service['tujuan_pulau'] ? $service['tujuan_pulau'] . ' · ' : '')
                  . $service['quantity_label']
                  . ($service['durasi_jam'] ? ' · ' . (int) $service['durasi_jam'] . ' jam' : '')
                  . ($service['nama_pemandu'] ? ' · Pemandu: ' . $service['nama_pemandu'] : '')
              ),
            ];
          }
          if ($dayKey === $endDate->format('Y-m-d') && $selectedOrder['stays']) {
            $hasBreakfast = false;
            foreach ($dayEvents as $event) {
              if ($event['name'] === 'Sarapan') {
                $hasBreakfast = true;
                break;
              }
            }
            if (!$hasBreakfast) {
              $dayEvents[] = [
                'time' => '07:00',
                'name' => 'Sarapan',
                'details' => 'Sarapan sebelum check-out',
              ];
            }
            $dayEvents[] = [
              'time' => '11:30',
              'name' => 'Check-out',
              'details' => 'Waktu check-out penginapan',
            ];
          }
          usort($dayEvents, static fn(array $a, array $b): int => strcmp($a['time'] ?? '99:99', $b['time'] ?? '99:99'));
          ?>
          <article class="itinerary-schedule-day">
            <h4>Hari <?= (int) $startDate->diff($day)->days + 1 ?> · <?= $weekdayNames[(int) $day->format('w')] ?>, <?= $day->format('d M Y') ?></h4>
            <?php if ($dayEvents): ?>
              <div class="schedule-table-wrap">
                <table class="schedule-table itinerary-service-table">
                  <thead>
                    <tr>
                      <th>Jadwal</th>
                      <th>Kegiatan</th>
                      <th>Rincian pesanan</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($dayEvents as $event): ?>
                      <tr>
                        <td><?= e($event['timeLabel'] ?? ($event['time'] ?? 'Waktu belum ditentukan')) ?></td>
                        <td><strong><?= e($event['name']) ?></strong></td>
                        <td><?= e($event['details']) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <p class="itinerary-no-activity">Belum ada aktivitas atau menu yang dijadwalkan pada tanggal ini.</p>
            <?php endif; ?>
          </article>
        <?php endfor; ?>
        <?php if ($unscheduledServices): ?>
          <article class="itinerary-schedule-day itinerary-unscheduled">
            <h4>Aktivitas tanpa tanggal</h4>
            <ul>
              <?php foreach ($unscheduledServices as $service): ?>
                <li><strong><?= e($service['nama_layanan']) ?></strong><?php if ($service['tujuan_pulau']): ?> · <?= e($service['tujuan_pulau']) ?><?php endif; ?> · <?= e($service['quantity_label']) ?><?php if ($service['nama_pemandu']): ?> · Pemandu: <?= e($service['nama_pemandu']) ?><?php endif; ?></li>
              <?php endforeach; ?>
            </ul>
            <p>Tanggal dan jam aktivitas ini belum ditentukan saat pesanan dibuat.</p>
          </article>
        <?php endif; ?>
      </section>
    </section>
  <?php else: ?>
    <?php if ($selectedOrderId !== null): ?>
      <p class="itinerary-order-error"><?= !empty($isGuide) ? 'Pesanan tidak ditemukan atau tidak ditugaskan kepada akun pemandu ini.' : 'Pesanan tidak ditemukan pada akun ini.' ?></p>
    <?php endif; ?>
  <?php endif; ?>
</section>