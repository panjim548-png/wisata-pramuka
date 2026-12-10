<?php
$title = 'Buat Pesanan';
$unitLabels = [];
foreach ($services as $service) {
    $unitLabels[(int) $service['id_layanan']] = \App\Models\LayananWisata::unitLabel((string) $service['satuan']);
}
$activeBankIds = array_map('intval', array_column($paymentBanks, 'id_rekening'));
?>
<section class="page-intro compact"><div class="eyebrow">PESAN PERJALANAN</div><h1>Rancang liburan<br><em>versi kamu.</em></h1><p>Pilih paket penginapan, aktivitas wisata, satu pemandu untuk seluruh aktivitas, dan bank untuk pembayaran transfer.</p></section>
<form method="post" action="<?= e(url('/pesan')) ?>" class="booking-form" id="booking-form"><?= legacy_csrf_field() ?>
  <div class="form-section"><div class="form-section-title"><span>01</span><div><h2>Jadwal perjalanan</h2><p>Tentukan tanggal masuk, tanggal keluar, dan jumlah peserta.</p></div></div><div class="field-grid"><label>Tanggal masuk<input id="booking-start-date" type="date" name="tanggal_mulai" min="<?= date('Y-m-d') ?>" required></label><label>Tanggal keluar<input id="booking-end-date" type="date" name="tanggal_selesai" min="<?= date('Y-m-d') ?>" required></label><label>Jumlah orang<input type="number" name="jumlah_orang" min="1" max="100" value="1" required></label></div><p class="trip-duration" id="trip-duration" role="status" aria-live="polite">Pilih tanggal masuk dan keluar untuk melihat durasi perjalanan.</p><script>
    (() => {
      const startDate = document.getElementById('booking-start-date');
      const endDate = document.getElementById('booking-end-date');
      const duration = document.getElementById('trip-duration');
      const initialMinimum = endDate.min;
      const updateDuration = () => {
        endDate.min = startDate.value || initialMinimum;
        if (!startDate.value || !endDate.value) {
          duration.textContent = 'Pilih tanggal masuk dan keluar untuk melihat durasi perjalanan.';
          return;
        }
        if (endDate.value < startDate.value) {
          duration.textContent = 'Tanggal keluar harus sama dengan atau setelah tanggal masuk.';
          return;
        }
        const start = Date.parse(startDate.value + 'T00:00:00Z');
        const end = Date.parse(endDate.value + 'T00:00:00Z');
        const difference = Math.round((end - start) / 86400000);
        const days = difference + 1;
        const nights = Math.max(1, difference);
        duration.textContent = `Durasi perjalanan: ${days} hari · ${nights} malam.`;
      };
      startDate.addEventListener('change', updateDuration);
      endDate.addEventListener('change', updateDuration);
      updateDuration();
    })();
  </script></div>
  <div class="form-section"><div class="form-section-title"><span>02</span><div><h2>Paket penginapan</h2><p>Pilih maksimal satu penginapan. Jumlah malam mengikuti tanggal perjalanan; tarif dan tambahan dihitung otomatis.</p></div></div>
  <?php if (!$stays): ?><p class="muted">Belum ada penginapan tersedia.</p><?php endif; ?>
  <div class="choice-grid" id="stay-choice-grid">
  <?php foreach ($stays as $stay): $sid = (int) $stay['id_penginapan']; ?>
    <article class="choice-card" data-stay-card="<?= $sid ?>"><label class="choice-heading"><input type="radio" name="penginapan_pilihan" value="<?= $sid ?>" <?= (int) ($selectedStayId ?? 0) === $sid ? 'checked' : '' ?>><span><strong><?= e($stay['nama_penginapan']) ?></strong><small>Kapasitas <?= (int) $stay['kapasitas'] ?> orang</small></span><b class="package-price"><?= money($stay['harga_per_malam']) ?><small> / malam</small></b></label><input type="hidden" name="penginapan[<?= $sid ?>][id]" value="<?= $sid ?>">
      <?php
      $mealOptions = array_map(
          static fn (array $menu): array => [
              'id' => (int) $menu['id_menu'],
              'name' => (string) $menu['nama_menu'],
              'included' => (bool) $menu['termasuk_paket'],
          ],
          $menusByStay[$sid] ?? []
      );
      ?>
      <?php if ($mealOptions): ?>
      <div class="meal-schedule">
        <h3>Paket makan</h3>
        <p>Menu tersedia dari tanggal masuk sampai tanggal keluar dan otomatis dipilih untuk setiap tanggal. Hapus centang jika menu tidak diperlukan.</p>
        <div class="meal-date-list" data-stay-id="<?= $sid ?>" data-meals="<?= e(json_encode($mealOptions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>">
          <p class="muted">Pilih tanggal masuk dan keluar untuk mengatur menu.</p>
        </div>
        <small>Menu berlabel “Termasuk penginapan” tidak menambah biaya. Menu lain tetap dihitung per orang sesuai tarif yang berlaku.</small>
      </div>
      <?php endif; ?>
      <?php if (!empty($fishByStay[$sid]) || !empty($grillByStay[$sid])): ?><div class="menu-addons"><h3>Tambahan ikan dan BBQ</h3><p>Tanggal penggunaan mengikuti rentang tanggal masuk sampai tanggal keluar. Pilihan ikan dan alat panggang tetap opsional dan akan tercatat dalam pesanan penginapan ini.</p>
        <?php foreach ($fishByStay[$sid] ?? [] as $fish): $fishId = (int) $fish['id_ikan']; ?>
          <div class="dated-addon">
            <label class="check-row"><input class="addon-choice-input" type="checkbox" name="penginapan[<?= $sid ?>][ikan][<?= $fishId ?>]" value="1"><span><?= e($fish['nama_ikan']) ?> · <?= e($fish['berat_kg']) ?> kg</span><b><?= (float) $fish['harga'] > 0 ? money($fish['harga']) : 'Konfirmasi admin' ?></b></label>
            <label class="addon-date-label">Tanggal penggunaan<select class="addon-date-input" name="penginapan[<?= $sid ?>][ikan_tanggal][<?= $fishId ?>]" disabled><option value="">Pilih tanggal penggunaan</option></select></label>
          </div>
        <?php endforeach; ?>
        <?php foreach ($grillByStay[$sid] ?? [] as $grill): $grillId = (int) $grill['id_paket']; ?>
          <div class="dated-addon">
            <label class="check-row"><input class="addon-choice-input" type="radio" name="penginapan[<?= $sid ?>][panggang]" value="<?= $grillId ?>"><span><?= e($grill['nama_paket']) ?></span><b><?= (float) $grill['harga'] > 0 ? money($grill['harga']) : 'Konfirmasi admin' ?></b></label>
            <label class="addon-date-label">Tanggal penggunaan<select class="addon-date-input" name="penginapan[<?= $sid ?>][panggang_tanggal]" disabled><option value="">Pilih tanggal penggunaan</option></select></label>
          </div>
        <?php endforeach; ?>
      </div><?php endif; ?>
    </article>
  <?php endforeach; ?></div>
  <div class="stay-choice-actions">
    <button class="button outline" id="toggle-stay-options" type="button" hidden>Ganti pilihan penginapan</button>
    <button class="button outline" id="clear-stay-choice" type="button" hidden>Hapus pilihan penginapan</button>
  </div>
  <script>
    (() => {
      const grid = document.getElementById('stay-choice-grid');
      const cards = [...grid.querySelectorAll('[data-stay-card]')];
      const toggleButton = document.getElementById('toggle-stay-options');
      const clearButton = document.getElementById('clear-stay-choice');
      const radioFor = (card) => card.querySelector('input[type="radio"]');
      let showAll = !cards.some((card) => radioFor(card).checked);

      const renderChoices = () => {
        const selected = cards.find((card) => radioFor(card).checked);
        cards.forEach((card) => {
          card.hidden = Boolean(selected && !showAll && card !== selected);
        });
        toggleButton.hidden = !selected;
        toggleButton.textContent = showAll ? 'Sembunyikan pilihan lain' : 'Ganti pilihan penginapan';
        clearButton.hidden = !selected;
      };

      cards.forEach((card) => {
        radioFor(card).addEventListener('change', () => {
          showAll = false;
          renderChoices();
        });
      });
      toggleButton.addEventListener('click', () => {
        showAll = !showAll;
        renderChoices();
      });
      clearButton.addEventListener('click', () => {
        const selected = cards.find((card) => radioFor(card).checked);
        if (selected) radioFor(selected).checked = false;
        showAll = true;
        renderChoices();
      });
      renderChoices();
    })();
  </script>
  <script>
    (() => {
      const startInput = document.getElementById('booking-start-date');
      const endInput = document.getElementById('booking-end-date');
      const formatDate = new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC'
      });

      document.querySelectorAll('.meal-date-list').forEach((list) => {
        const stayId = list.dataset.stayId;
        const meals = JSON.parse(list.dataset.meals);
        const unselectedMeals = new Set();

        list.addEventListener('change', (event) => {
          if (!event.target.matches('input[type="checkbox"]')) return;
          if (event.target.checked) {
            unselectedMeals.delete(event.target.name);
          } else {
            unselectedMeals.add(event.target.name);
          }
        });

        const renderDates = () => {
          list.textContent = '';
          if (!startInput.value || !endInput.value) {
            list.textContent = 'Pilih tanggal masuk dan keluar untuk mengatur menu.';
            return;
          }

          const firstDay = Date.parse(startInput.value + 'T00:00:00Z');
          const lastDay = Date.parse(endInput.value + 'T00:00:00Z');
          if (lastDay < firstDay) {
            list.textContent = 'Tanggal keluar harus sama dengan atau setelah tanggal masuk.';
            return;
          }

          const difference = Math.round((lastDay - firstDay) / 86400000);
          if (Math.max(1, difference) > 30) {
            list.textContent = 'Durasi penginapan maksimal 30 malam.';
            return;
          }

          for (let timestamp = firstDay; timestamp <= lastDay; timestamp += 86400000) {
            const date = new Date(timestamp).toISOString().slice(0, 10);
            const day = document.createElement('fieldset');
            day.className = 'meal-date-card';
            const legend = document.createElement('legend');
            legend.textContent = formatDate.format(new Date(timestamp));
            day.appendChild(legend);

            meals.forEach((meal) => {
              const label = document.createElement('label');
              label.className = 'meal-option';
              const checkbox = document.createElement('input');
              checkbox.type = 'checkbox';
              checkbox.name = `penginapan[${stayId}][makan][${date}][${meal.id}]`;
              checkbox.value = '1';
              checkbox.checked = !unselectedMeals.has(checkbox.name);

              const name = document.createElement('span');
              name.className = 'meal-option-name';
              name.textContent = meal.name;

              label.append(checkbox, name);
              if (meal.included) {
                const inclusion = document.createElement('small');
                inclusion.textContent = 'Termasuk penginapan';
                label.appendChild(inclusion);
              }
              day.appendChild(label);
            });
            list.appendChild(day);
          }
        };

        startInput.addEventListener('change', renderDates);
        endInput.addEventListener('change', renderDates);
        renderDates();
      });
    })();
  </script></div>
  <div class="form-section"><div class="form-section-title"><span>03</span><div><h2>Aktivitas wisata</h2><p>Tambahkan layanan untuk pengalaman di Pulau Pramuka.</p></div></div>
  <?php
  $activityServices = [];
  $photographerService = null;
  foreach ($services as $service) {
      if ($service['nama_layanan'] === 'Jasa Fotografer') {
          $photographerService = $service;
      } else {
          $activityServices[] = $service;
      }
  }
  ?>
  <div class="service-choice-list">
  <?php foreach ($activityServices as $i => $service): $idx = (int) $service['id_layanan']; ?>
    <article class="service-choice"><label class="service-select"><input type="checkbox" name="layanan[<?= $idx ?>][pilih]" value="1"><span class="service-index">0<?= $i + 1 ?></span><span><strong><?= e($service['nama_layanan']) ?></strong><small><?= e($service['keterangan']) ?></small></span><b><?= money($service['harga_min']) ?><?= (float) $service['harga_max'] > (float) $service['harga_min'] ? '–' . money($service['harga_max']) : '' ?><small> / <?= e($unitLabels[$idx]) ?></small></b></label>
    <input type="hidden" name="layanan[<?= $idx ?>][id]" value="<?= $idx ?>">
    <div class="service-extra<?= $service['nama_layanan'] === 'Jasa Fotografer' ? ' photographer-extra' : '' ?>">
    <?php if ($service['satuan'] === 'per_orang'): ?><p class="booking-help">Jumlah otomatis mengikuti jumlah peserta. Total = tarif per orang × jumlah peserta.</p><?php else: ?><label><?= $service['satuan'] === 'per_set' ? 'Jumlah set' : ($service['satuan'] === 'per_hari' ? 'Jumlah hari' : 'Jumlah') ?><input type="number" name="layanan[<?= $idx ?>][jumlah]" min="1" max="100" value="1"></label><?php endif; ?>
    <label><?= $service['nama_layanan'] === 'Jasa Fotografer' ? 'Tanggal aktivitas' : ($service['satuan'] === 'per_hari' ? 'Tanggal mulai layanan' : 'Tanggal aktivitas') ?><input class="service-date" type="date" name="layanan[<?= $idx ?>][tanggal]" disabled></label>
    <?php if ($service['nama_layanan'] === 'Penyewaan Kapal'): ?>
    <label>Tarif kapal per perjalanan<input id="boat-rate-<?= $idx ?>" class="boat-rate-field" type="text" value="" placeholder="Pilih tujuan" readonly aria-live="polite"></label>
    <label>Tujuan pulau<select class="boat-destination" data-rate-field="boat-rate-<?= $idx ?>" name="layanan[<?= $idx ?>][tujuan]"><option value="">Pilih tujuan</option><?php foreach (\App\Models\LayananWisata::DESTINATIONS as $destination): ?><option value="<?= e($destination) ?>" data-tarif="<?= e(money(\App\Models\LayananWisata::boatPriceForDestination($destination, (float) $service['harga_min'], (float) $service['harga_max']))) ?>"><?= e($destination) ?></option><?php endforeach; ?></select></label><script>
      (() => {
        const destination = document.currentScript.previousElementSibling.querySelector('.boat-destination');
        const rateField = document.getElementById(destination.dataset.rateField);
        const updateRate = () => {
          const option = destination.options[destination.selectedIndex];
          rateField.value = destination.value ? option.dataset.tarif : '';
        };
        destination.addEventListener('change', updateRate);
        updateRate();
      })();
    </script><label>Jadwal keberangkatan<select name="layanan[<?= $idx ?>][keberangkatan]"><option value="">Pilih jadwal</option><?php foreach (\App\Models\LayananWisata::DEPARTURE_TIMES as $departure): ?><option value="<?= e($departure) ?>"><?= e($departure) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <?php if ($service['nama_layanan'] === 'Penyewaan Alat Renang'): ?><p class="booking-help">Satu set mencakup masker, pelampung, dan life jacket. Atur jumlah set sesuai kebutuhan.</p><?php endif; ?>
    </div></article>
  <?php endforeach; ?></div>
  <script>
  (() => {
    const startInput = document.getElementById('booking-start-date');
    const endInput = document.getElementById('booking-end-date');
    const formatDate = new Intl.DateTimeFormat('id-ID', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
      timeZone: 'UTC'
    });

    document.querySelectorAll('.dated-addon').forEach((addon) => {
      const choice = addon.querySelector('.addon-choice-input');
      const dateInput = addon.querySelector('.addon-date-input');
      const updateDate = () => {
        const selectedDate = dateInput.value;
        const firstDay = startInput.value ? Date.parse(startInput.value + 'T00:00:00Z') : NaN;
        const lastDay = endInput.value ? Date.parse(endInput.value + 'T00:00:00Z') : NaN;
        const nights = Math.round((lastDay - firstDay) / 86400000);
        const hasDateRange = Number.isFinite(firstDay)
          && Number.isFinite(lastDay)
          && nights >= 0
          && nights <= 30;

        dateInput.replaceChildren(new Option(
          hasDateRange
            ? 'Pilih tanggal penggunaan'
            : nights > 30
              ? 'Durasi maksimal 30 malam'
              : nights < 0
                ? 'Tanggal keluar harus setelah tanggal masuk'
                : 'Pilih tanggal masuk dan keluar',
          ''
        ));
        if (hasDateRange) {
          for (let timestamp = firstDay; timestamp <= lastDay; timestamp += 86400000) {
            const date = new Date(timestamp);
            const option = new Option(formatDate.format(date), date.toISOString().slice(0, 10));
            dateInput.add(option);
          }
        }

        const validDates = [...dateInput.options].map((option) => option.value);
        dateInput.value = selectedDate && validDates.includes(selectedDate)
          ? selectedDate
          : choice.checked && hasDateRange ? startInput.value : '';
        dateInput.disabled = !hasDateRange || !choice.checked;
        dateInput.required = choice.checked && hasDateRange;
      };

      choice.addEventListener('change', updateDate);
      startInput.addEventListener('change', updateDate);
      endInput.addEventListener('change', updateDate);
      updateDate();
    });
  })();
  </script>
  <div class="global-guide-choice"><label>Pemandu wisata untuk seluruh aktivitas<select name="id_pemandu"><option value=""><?= $guides ? 'Tanpa pemandu' : 'Belum ada pemandu aktif' ?></option><?php foreach ($guides as $guide): ?><option value="<?= (int) $guide['id_pemandu'] ?>">Pemandu</option><?php endforeach; ?></select></label><p class="booking-help"><?= $guides ? 'Opsional. Pemandu yang dipilih akan ditugaskan ke semua aktivitas wisata yang dipilih.' : 'Pilihan pemandu akan tersedia setelah ada pemandu aktif.' ?></p></div>
  </div>
  <?php if ($photographerService): $photographerId = (int) $photographerService['id_layanan']; ?>
  <div class="form-section photographer-booking-section"><div class="form-section-title"><span>04</span><div><h2>Jasa fotografer</h2><p>Pilih fotografer secara terpisah dari aktivitas wisata lainnya.</p></div></div>
    <div class="service-choice-list"><article class="service-choice photographer-choice" data-service-id="<?= $photographerId ?>"><label class="service-select"><input type="checkbox" name="layanan[<?= $photographerId ?>][pilih]" value="1"><span class="service-index">01</span><span><strong><?= e($photographerService['nama_layanan']) ?></strong><small><?= e($photographerService['keterangan']) ?></small></span><b><?= money($photographerService['harga_min']) ?><small> / <?= e($unitLabels[$photographerId]) ?></small></b></label>
      <input type="hidden" name="layanan[<?= $photographerId ?>][id]" value="<?= $photographerId ?>">
      <div class="service-extra photographer-extra">
        <label>Jumlah hari<input type="number" name="layanan[<?= $photographerId ?>][jumlah]" min="1" max="100" value="1"></label>
        <div class="photographer-date-list" data-date-list="<?= $photographerId ?>"></div>
      </div>
    </article></div>
  </div>
  <?php endif; ?>
  <script>
  (() => {
    const startInput = document.getElementById('booking-start-date');
    const endInput = document.getElementById('booking-end-date');

    document.querySelectorAll('.service-choice').forEach((choice) => {
      const selected = choice.querySelector('.service-select input[type="checkbox"]');
      if (choice.classList.contains('photographer-choice')) {
        const serviceId = choice.dataset.serviceId;
        const quantityInput = choice.querySelector('input[type="number"]');
        const dateList = choice.querySelector('.photographer-date-list');
        const updateDateValidity = () => {
          const dateInputs = [...dateList.querySelectorAll('input[type="date"]:not(:disabled)')];
          const selectedDates = dateInputs.map((input) => input.value).filter(Boolean);
          const hasDuplicateDates = new Set(selectedDates).size !== selectedDates.length;
          dateInputs.forEach((input) => {
            input.setCustomValidity(hasDuplicateDates ? 'Pilih tanggal yang berbeda untuk setiap hari sewa.' : '');
          });
          return hasDuplicateDates;
        };
        const updatePhotographerDates = () => {
          const previousDates = [...dateList.querySelectorAll('input[type="date"]')].map((input) => input.value);
          const hasDateRange = startInput.value && endInput.value && endInput.value >= startInput.value;
          const firstDay = hasDateRange ? Date.parse(startInput.value + 'T00:00:00Z') : NaN;
          const lastDay = hasDateRange ? Date.parse(endInput.value + 'T00:00:00Z') : NaN;
          const dateCount = hasDateRange
            ? Math.round((lastDay - firstDay) / 86400000) + 1
            : 0;
          const dayLimit = Math.min(100, Math.max(1, dateCount));
          quantityInput.max = String(dayLimit);
          quantityInput.setCustomValidity(
            selected.checked && hasDateRange && Number(quantityInput.value) > dateCount
              ? `Jumlah hari fotografer maksimal ${dateCount} hari sesuai rentang perjalanan.`
              : ''
          );
          dateList.replaceChildren();
          dateList.hidden = !selected.checked;

          const quantity = Math.min(100, Math.max(1, Number.parseInt(quantityInput.value, 10) || 1));
          for (let index = 0; index < quantity; index++) {
            const label = document.createElement('label');
            label.textContent = `Tanggal kegiatan hari ke-${index + 1}`;
            const dateInput = document.createElement('input');
            dateInput.type = 'date';
            dateInput.name = `layanan[${serviceId}][tanggal][]`;
            dateInput.className = 'service-date photographer-date';
            dateInput.disabled = !selected.checked || !hasDateRange;
            dateInput.required = selected.checked && hasDateRange;
            dateInput.min = hasDateRange ? startInput.value : '';
            dateInput.max = hasDateRange ? endInput.value : '';
            const previousDate = previousDates[index];
            const suggestedDate = hasDateRange
              ? new Date(firstDay + index * 86400000).toISOString().slice(0, 10)
              : '';
            dateInput.value = previousDate && previousDate >= dateInput.min && previousDate <= dateInput.max
              ? previousDate
              : suggestedDate <= dateInput.max ? suggestedDate : '';
            label.append(dateInput);
            dateList.append(label);
          }
          updateDateValidity();
        };

        quantityInput.addEventListener('input', updatePhotographerDates);
        selected.addEventListener('change', updatePhotographerDates);
        startInput.addEventListener('change', updatePhotographerDates);
        endInput.addEventListener('change', updatePhotographerDates);
        dateList.addEventListener('input', updateDateValidity);
        dateList.addEventListener('change', updateDateValidity);
        updatePhotographerDates();
        document.getElementById('booking-form').addEventListener('submit', (event) => {
          if (updateDateValidity()) {
            event.preventDefault();
            dateList.querySelector('input:invalid')?.reportValidity();
          }
        });
        return;
      }

      const dateInput = choice.querySelector('.service-date');
      const updateDate = () => {
        const hasDateRange = startInput.value && endInput.value && endInput.value >= startInput.value;
        dateInput.disabled = !hasDateRange;
        dateInput.required = selected.checked && hasDateRange;
        dateInput.min = hasDateRange ? startInput.value : '';
        dateInput.max = hasDateRange ? endInput.value : '';
        if (selected.checked && hasDateRange && (!dateInput.value || dateInput.value < startInput.value || dateInput.value > endInput.value)) {
          dateInput.value = startInput.value;
        }
      };

      selected.addEventListener('change', updateDate);
      startInput.addEventListener('change', updateDate);
      endInput.addEventListener('change', updateDate);
      updateDate();
    });
  })();
  </script>
  <div class="form-section"><div class="form-section-title"><span><?= $photographerService ? '05' : '04' ?></span><div><h2>Pembayaran</h2><p>Pilih rekening tujuan transfer. Pesanan akan menunggu bukti pembayaran dan konfirmasi admin.</p></div></div>
    <label class="payment-bank-field">Bank tujuan transfer<select name="id_rekening" required><option value="">Pilih bank</option><?php foreach ($bankOptions as $bank): $bankReady = in_array((int) $bank['id_rekening'], $activeBankIds, true); ?><option value="<?= (int) $bank['id_rekening'] ?>" <?= $bankReady ? '' : 'disabled' ?>><?= e($bank['nama_bank']) ?><?= $bankReady ? ' · ' . e($bank['nama_pemilik']) : ' · belum tersedia' ?></option><?php endforeach; ?></select></label>
    <?php if (!$paymentBanks): ?><p class="booking-help">Bank BCA dan Bank Jakarta akan dapat dipilih setelah admin mengisi nomor rekening serta nama pemilik, lalu mengaktifkannya di menu Rekening Pembayaran.</p><?php else: ?><p class="booking-help">Nomor rekening dan nama pemilik akan ditampilkan setelah pesanan dibuat.</p><?php endif; ?>
  </div>
  <div class="form-section"><div class="form-section-title"><span><?= $photographerService ? '06' : '05' ?></span><div><h2>Catatan tambahan</h2><p>Beritahu kami jika ada hal yang perlu disiapkan.</p></div></div><textarea name="catatan" rows="3" maxlength="2000" placeholder="Tulis catatan (opsional)"></textarea></div>
  <div class="booking-submit"><p>Total dihitung otomatis dari paket, jumlah peserta, dan item yang dipilih.<small>Tarif Rp0 pada pilihan ikan/panggang perlu dikonfirmasi admin dan belum masuk total.</small></p><button class="button primary">Kirim pesanan <span>↗</span></button></div>
</form>
