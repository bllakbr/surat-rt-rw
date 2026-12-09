# Progres Proyek Surat RT/RW

Catatan diperbarui: 9 Desember 2026.

## Riwayat sesi

### 8 Desember 2026 — Push ke GitHub

- Proyek berhasil dipush ke repository `bllakbr/surat-rt-rw` pada branch `master`.
- Pada akhir sesi, commit lokal dan remote cocok dan working tree bersih.

### 9 Desember 2026 — Dampak jika repository dibuat private

- Dijelaskan bahwa website yang sudah berjalan dari file di VPS biasanya tidak langsung offline saat visibilitas GitHub diubah.
- Deploy atau `git pull` berikutnya dapat gagal jika akun/integrasi deploy tidak memiliki akses ke repository private.

### 9 Desember 2026 — Hardening repository publik

- Memperketat `.gitignore` agar variasi `.env.*` tidak ikut ter-push, sambil tetap mengizinkan `.env.example`.
- Mengubah `APP_DEBUG` pada `.env.example` menjadi `false` dan membuat cookie sesi otomatis `Secure` ketika `APP_ENV=production`.
- Menghapus kredensial demo dari halaman login dan beranda.
- Mengubah seeder admin agar menggunakan `SEED_ADMIN_EMAIL` dan `SEED_ADMIN_PASSWORD` yang dikonfigurasi secara privat; password minimal 16 karakter.
- Membatasi seeder utama agar di production hanya mengisi jenis surat. Data demo kini opt-in, dilarang di production, dan menggunakan identitas sintetis.
- Menambahkan konfigurasi seeder di `config/seeding.php`.
- Memperbarui paket Symfony di `composer.lock` untuk memperbaiki advisori keamanan.
- Memeriksa file Git dan riwayat nama file: `.env` dan database SQLite lokal tidak ditemukan sebagai file yang dilacak.
- Validasi: `composer audit` bersih, Blade berhasil dikompilasi, Pint dan pemeriksaan sintaks PHP lulus, serta 25 tes lulus dengan ekstensi PDO SQLite diaktifkan.

## Yang perlu dilakukan selanjutnya

1. Periksa konfigurasi `.env` di VPS secara privat. Pastikan `APP_ENV=production` dan `APP_DEBUG=false`; jangan pernah mengunggah `.env`.
2. Segera ganti password admin VPS. Jika akun/data demo lama pernah dibuat, hapus atau ganti datanya secara aman di database production. Perubahan seeder tidak menghapus data yang sudah tersimpan.
3. Untuk membuat super admin awal melalui seeder, isi `ADMIN_EMAIL` dan `SEED_ADMIN_PASSWORD` secara privat di server (password minimal 16 karakter), segarkan config cache, lalu jalankan `php artisan db:seed --class=AdminSeeder --force`. `SEED_ADMIN_EMAIL` masih didukung sebagai fallback. Setelah itu, pengurus dapat dikelola melalui menu **Pengurus**. Jangan aktifkan `SEED_DEMO_DATA` di production.
4. Tinjau perubahan lokal, lalu commit dan push ke GitHub. Setelah itu deploy dan pastikan akun/integrasi deploy milik teman tetap punya akses repository.
5. Commit lama yang sudah dipush tetap berisi versi kode sebelumnya. Jika data pribadi di versi lama benar-benar nyata, koordinasikan pembersihan riwayat Git dengan pemilik/deployer; rotasi password tetap wajib.
6. Setelah perubahan di-push dan dideploy, uji login, proses surat, dan deploy berikutnya.

## Catatan validasi

Suite lengkap lulus 25/25 setelah ekstensi `pdo_sqlite` diaktifkan untuk proses tes. Ekstensi tersebut belum aktif secara default pada PHP CLI yang digunakan.
