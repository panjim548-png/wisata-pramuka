# Wisata Pramuka

Aplikasi Laravel 11 untuk pemesanan penginapan dan aktivitas wisata Pulau Pramuka, dengan database MySQL/MariaDB yang dapat dikelola melalui phpMyAdmin.

## Menjalankan dengan Laravel 11

Persyaratan: PHP 8.2+, Composer, ekstensi `pdo_mysql`, dan MySQL/MariaDB.

1. Jalankan `composer install` dari folder proyek.
2. Salin `.env.example` menjadi `.env`, lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan MySQL lokal.
3. Buat kunci aplikasi dengan `php artisan key:generate`.
4. Jika database belum tersedia, impor migrasi `001` sampai `010` secara berurutan melalui phpMyAdmin.
5. Jika database lama sudah memiliki tabel dari migrasi `001`, impor migrasi `002` untuk akun pengelola, `003` untuk rekening bank dan pembayaran transfer, `004` untuk jadwal makan per tanggal, `005` untuk tanggal pilihan ikan dan paket panggang, `006` untuk permohonan role pengelola dan pemandu, `007` untuk jasa fotografer, `008` untuk mengaitkan penginapan ke akun pengelola, `009` untuk master penyedia dan menu catering, lalu `010` untuk akun pengelola catering.
6. Jalankan `php artisan serve`, lalu buka `http://127.0.0.1:8000`.

Di Windows PowerShell, salin konfigurasi awal dengan `Copy-Item .env.example .env`. Laragon Apache juga dapat digunakan melalui `http://localhost/wisata-pramuka/` dengan `mod_rewrite` aktif.

Laravel 11 menangani bootstrap dan routing aplikasi. Controller, model PDO, dan tampilan PHP yang sudah ada dipertahankan melalui rute kompatibilitas agar fitur dan database saat ini tetap berfungsi.

## Akun admin

Login pelanggan, pengelola penginapan, pemandu, dan admin tersedia di satu halaman `/login`; sistem mengenali role dari email dan kata sandi. Pendaftar publik dapat membuat akun pelanggan atau mengajukan akun pengelola/pemandu. Permohonan role kerja perlu disetujui admin; akun admin hanya dapat dibuat oleh admin yang sudah masuk.

Akun admin dibuat terpisah melalui Artisan. Jalankan dari folder proyek setelah database tersedia:

```powershell
php artisan admin:create
```

Ikuti prompt untuk memasukkan nama, email, dan kata sandi admin. Kata sandi diminta secara tersembunyi di terminal dan harus minimal 12 karakter. Admin masuk melalui halaman yang sama, `/login`.

## Fitur

- Registrasi dan login pelanggan dengan kata sandi yang di-hash.
- Formulir pendaftaran publik dengan pilihan pelanggan, pengelola penginapan, atau pemandu wisata. Permohonan role pengelola dan pemandu harus disetujui admin melalui menu **Permohonan akun** sebelum dapat masuk.
- Katalog penginapan, pilihan makan pagi/siang/malam, ikan, dan paket panggang dengan tanggal penggunaan pada perjalanan, serta layanan wisata (`/wisata`).
- Pemesanan multi-item dengan hitung harga di server: layanan per orang mengikuti jumlah peserta, sedangkan kapal dan alat renang dihitung sesuai satuan.
- Pilihan tujuan kapal (Pulau Ayer, Pulau Dolphin, dan Pulau Semak Daun) serta jadwal keberangkatan 08.00, 10.00, 13.00, atau 15.00. Sesuaikan pilihan jam ini dengan jadwal operator yang berlaku.
- Tarif kapal ditentukan otomatis di server berdasarkan tujuan dan rentang harga layanan; pengguna tidak dapat mengubah nominalnya.
- Riwayat pesanan pelanggan, dashboard admin untuk memperbarui status dan melihat ringkasan layanan, serta dashboard pemandu untuk melihat tugas dan rundown terperinci hanya pada pesanan yang menugaskannya.
- Satu pilihan pemandu untuk semua aktivitas wisata terpilih.
- Pembayaran transfer bank melalui Bank BCA atau Bank Jakarta dengan rekening yang dikelola admin, unggah bukti pembayaran, dan konfirmasi pembayaran oleh admin. Kedua rekening perlu diisi serta diaktifkan melalui menu **Rekening pembayaran** sebelum dipilih pelanggan.
- Itinerary pelanggan yang menampilkan jadwal perjalanan, tujuan, pemandu, penginapan, dan pilihan tambahan pada tanggal yang dipilih.
- Token CSRF untuk formulir yang mengubah data.
- Tampilan responsif dengan foto penginapan dan aktivitas dari lampiran proyek.

Tarif ikan/paket panggang yang bernilai Rp0 pada data awal ditampilkan sebagai **Konfirmasi admin** dan tidak menambah total pesanan. Pembayaran transfer dikonfirmasi manual oleh admin; aplikasi ini tidak terhubung ke payment gateway.
