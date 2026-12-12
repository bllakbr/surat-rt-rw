# Panduan Pengembangan Lokal dan Presentasi

Dokumen ini ditujukan untuk pengguna dan AI pada sesi baru. Ikuti dokumen ini untuk mengubah tampilan atau fitur tanpa mengirim perubahan ke production Vercel.

## Prinsip Utama

- Semua perubahan dikerjakan pada komputer lokal.
- Jangan menjalankan `git push` selama perubahan belum siap dipublikasikan.
- Jangan mengubah `.env`, kredensial, atau database production.
- Jangan mengubah branch `deploy/vercel-supabase` jika tujuan hanya membuat video presentasi.
- Jangan menghapus deployment production di Vercel.
- File `.env` tidak boleh dikomit atau dibagikan.

## Lokasi Proyek

Proyek berada di:

```text
C:\laragon\www\surat-rt-rw
```

Buka folder tersebut melalui VS Code atau Terminal.

## Database Lokal

Konfigurasi lokal saat ini memakai MySQL Laragon:

```text
DB_CONNECTION=mysql
DB_DATABASE=surat_rt_rw
```

Database lokal terpisah dari database production. Jangan mengganti nilai database dengan kredensial production.

Sebelum mengubah skema atau data, buat backup database lokal. Dari Laragon, buka Database atau phpMyAdmin, lalu ekspor database `surat_rt_rw`.

Jika database lokal belum tersedia:

1. Nyalakan MySQL dari Laragon.
2. Buat database bernama `surat_rt_rw`.
3. Pastikan `.env` memakai database tersebut.
4. Jalankan migrasi:

```powershell
php artisan migrate
```

Jika ingin data contoh untuk presentasi:

```powershell
php artisan db:seed
```

Jangan jalankan seeder production atau mengisi kredensial production ke `.env` lokal.

## Persiapan Pertama Kali

Jalankan perintah berikut dari folder proyek:

```powershell
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm run build
```

Karena proyek ini sudah memiliki `.env`, `vendor`, dan `node_modules`, biasanya perintah instalasi tidak perlu dijalankan ulang. Jika dependency hilang atau diperbarui, jalankan ulang perintah yang sesuai.

Jika `.env` belum dibuat, salin `.env.example` lalu sesuaikan nilai lokal. Jika `.env` sudah ada, jangan mengubahnya hanya untuk mengikuti contoh ini tanpa alasan. Nilai yang umum dipakai untuk pengembangan lokal adalah:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
DB_CONNECTION=mysql
DB_DATABASE=surat_rt_rw
FILESYSTEM_DISK=local
CACHE_STORE=database
QUEUE_CONNECTION=database
SESSION_DRIVER=database
```

Nilai tersebut hanya contoh. Jangan menyalin atau membagikan nilai secret dari `.env` nyata.

## Menjalankan Aplikasi dengan Laragon

1. Buka Laragon.
2. Klik **Start All** agar Apache/Nginx dan MySQL aktif.
3. Buka terminal di folder proyek.
4. Jalankan:

```powershell
npm run dev
```

5. Buka alamat lokal aplikasi, biasanya:

```text
http://surat-rt-rw.test
```

Jika alamat `.test` tidak tersedia, gunakan cara `php artisan serve` di bawah.

Laragon tidak wajib digunakan untuk menjalankan PHP jika `php artisan serve` dipakai, tetapi MySQL Laragon tetap diperlukan jika database lokal memakai MySQL.

### Memastikan Perubahan Lokal Terlihat

Perubahan yang sudah disimpan di repository lokal tidak otomatis muncul pada `https://surat-rt-rw.vercel.app`. URL tersebut tetap menampilkan deployment production terakhir dari Vercel.

Untuk melihat perubahan di komputer sendiri:

1. Pastikan MySQL Laragon sudah aktif dan database `surat_rt_rw` dapat dibuka.
2. Jalankan server Laravel:

   ```powershell
   php artisan serve
   ```

3. Buka terminal kedua pada folder proyek yang sama, lalu jalankan aset frontend:

   ```powershell
   npm run dev
   ```

4. Buka:

   ```text
   http://127.0.0.1:8000
   ```

5. Login menggunakan akun lokal atau akun demo yang ada pada database lokal.

Jika aplikasi dibuka melalui Laragon dengan alamat `http://surat-rt-rw.test`, tetap jalankan `npm run dev` agar perubahan Blade, CSS, dan JavaScript terbaca. Jangan membuka URL production untuk menguji perubahan lokal.

### Siklus Presentasi dan Deployment

Untuk presentasi atau pembuatan video:

1. Kerjakan dan uji perubahan pada branch lokal.
2. Simpan perubahan sebagai commit lokal apabila sudah siap.
3. Jalankan aplikasi melalui `php artisan serve` dan `npm run dev`.
4. Gunakan data lokal/demo, bukan data production.
5. Jangan menjalankan `git push` sebelum perubahan benar-benar siap dipublikasikan.

Ketika perubahan sudah disetujui untuk tayang:

1. Pastikan perubahan telah diuji dan dicatat pada `progres.md`.
2. Commit perubahan pada branch yang akan dipublikasikan.
3. Push ke branch `deploy/vercel-supabase` agar pipeline membentuk deployment baru.
4. Periksa deployment dan alias production di Vercel setelah proses selesai.

Sampai langkah push dilakukan, URL production tidak akan memuat perubahan lokal. Tidak perlu menghapus deployment production atau membuat deployment baru saat kuota storage Vercel penuh.

### Alur Push dan Deployment Vercel

Perubahan lokal tidak otomatis masuk ke production. Alur yang benar adalah:

1. Kerjakan perubahan pada aplikasi lokal dan gunakan database lokal.
2. Jalankan test, Pint, dan build yang diperlukan.
3. Simpan perubahan dengan `git add` dan `git commit`.
4. Push commit ke branch `deploy/vercel-supabase`.
5. Push tersebut memicu Vercel untuk membuat deployment baru secara otomatis.
6. Vercel membangun container, aset frontend, dan versi aplikasi terbaru.
7. Setelah deployment berhasil, alias production `https://surat-rt-rw.vercel.app` menggunakan deployment terbaru.

Kondisi yang perlu dipahami:

- Commit yang belum dipush tidak akan muncul pada URL production.
- Push ke branch lain yang tidak terhubung dengan project Vercel tidak akan memperbarui production.
- Database lokal tidak ikut dipush. Akun dummy dan data presentasi tetap berada di database lokal.
- Database production tetap menggunakan konfigurasi environment production dan tidak menerima isi database lokal.
- Jika commit berisi migration baru, container production menjalankan migration tersebut secara otomatis. Ini bukan proses pemindahan data lokal.
- Jika commit tidak berisi migration baru, deployment memperbarui kode aplikasi tanpa menambah skema database.
- Jangan menjalankan `git push` sebelum pengguna menyatakan perubahan siap dipublikasikan.

## Menjalankan Aplikasi Tanpa Laragon

1. Pastikan MySQL Laragon aktif.
2. Buka terminal di folder proyek.
3. Jalankan server Laravel:

```powershell
php artisan serve
```

4. Buka terminal kedua di folder yang sama.
5. Jalankan Vite:

```powershell
npm run dev
```

6. Buka:

```text
http://127.0.0.1:8000
```

Biarkan kedua terminal tetap berjalan selama presentasi atau pengembangan.

## Menyimpan Perubahan Secara Lokal

Perubahan akan tersimpan pada disk lokal tanpa otomatis masuk production.

Periksa perubahan:

```powershell
git status --short
git diff
```

Simpan perubahan sebagai commit lokal:

```powershell
git add .
git commit -m "Deskripsi perubahan lokal"
```

Commit lokal aman karena belum dikirim ke GitHub atau Vercel.

Jangan menjalankan:

```powershell
git push
```

sebelum pengguna menyatakan perubahan siap dipublikasikan. Jika ingin tambahan perlindungan, buat branch lokal:

```powershell
git switch -c local/ui-presentation
```

Branch ini hanya ada di komputer lokal. Jangan menjalankan `git push` dari branch tersebut tanpa izin.

## Melihat Perubahan UI

1. Jalankan `npm run dev`.
2. Jalankan aplikasi menggunakan Laragon atau `php artisan serve`.
3. Buka aplikasi melalui browser.
4. Refresh halaman setelah mengubah Blade, CSS, atau JavaScript.
5. Jika perubahan tampilan tidak muncul:

```powershell
php artisan view:clear
php artisan cache:clear
npm run build
```

Kemudian refresh browser dengan `Ctrl+F5`.

## Membuat Video Presentasi

1. Pastikan aplikasi lokal berjalan.
2. Gunakan akun lokal atau akun demo.
3. Pastikan data presentasi tidak berisi NIK atau data pribadi nyata.
4. Buka halaman yang akan ditampilkan.
5. Gunakan browser dalam mode normal atau layar penuh.
6. Jangan membuka `.env`, database, terminal dengan secret, atau dashboard Vercel saat merekam.
7. Setelah selesai, matikan terminal `npm run dev` dan `php artisan serve` dengan `Ctrl+C`.

## Perintah Verifikasi Sebelum Menyimpan Perubahan

Untuk perubahan PHP:

```powershell
vendor/bin/pint --dirty --format agent
php artisan test --compact
```

Untuk perubahan Blade, CSS, atau JavaScript:

```powershell
npm run build
php artisan test --compact
```

Jika perubahan hanya dokumentasi, tidak perlu menjalankan build atau test.

## Aturan untuk AI pada Sesi Baru

AI harus:

1. Membaca dokumen ini sebelum mengubah kode.
2. Membaca `PROJECT_STRUCTURE.md` untuk arsitektur dan alur aplikasi.
3. Bekerja pada branch lokal saat ini dan tidak melakukan push tanpa izin eksplisit.
4. Menggunakan database lokal, bukan database production.
5. Tidak menulis atau mencetak secret `.env`.
6. Tidak mengubah data production untuk mengatasi masalah lokal.
7. Menjalankan test dan formatter yang relevan.
8. Menjelaskan apakah perubahan sudah disimpan lokal atau siap dipublikasikan.
9. Tidak membuat deployment Vercel saat kuota Image Storage atau Function Storage penuh.
10. Menjelaskan bahwa perubahan lokal hanya terlihat melalui server lokal dan belum tersedia pada URL production.
11. Tidak menjalankan `git push` kecuali pengguna secara eksplisit menyatakan perubahan siap dipublikasikan.

AI tidak boleh:

- Menjalankan `git push`.
- Menghapus deployment production.
- Mengubah kredensial production.
- Menggunakan database production untuk pengujian lokal.
- Menganggap perubahan lokal sudah tayang.
- Menganggap URL production otomatis memuat commit lokal yang belum dipush.

## Mode Unggahan Lokal Tanpa S3 (Opt-in)

Mode ini memungkinkan unggahan lampiran pengajuan, foto KTP, serta logo/TTD/stempel RT/RW tersimpan pada disk privat lokal untuk development. File berada di `storage/app/private/uploads`; direktori tersebut tidak dipublikasikan dan tidak memakai symlink.

Aktifkan hanya pada `.env` lokal dengan:

```env
APP_ENV=local
UPLOADS_DISK=local_private
```

Setelah mengubah `.env`, jalankan:

```powershell
php artisan optimize:clear
```

Mode lokal hanya aktif jika kedua nilai tersebut cocok persis. Konfigurasi `UPLOADS_DISK` kosong/tidak ada tetap memilih S3. Route PUT khusus lokal hanya tersedia saat mode aktif; kontrak upload browser tetap sama, dan file tetap divalidasi maksimum 2 MB serta JPEG/PNG/PDF sesuai aturan fitur.

**JANGAN mengisi `UPLOADS_DISK` di environment production/Vercel.** Environment selain `local` menolak disk selain S3. Production tetap memerlukan konfigurasi AWS/S3 yang saat ini dipakai.

Untuk mematikan mode lokal, hapus `UPLOADS_DISK` dari `.env` atau set `UPLOADS_DISK=s3`, lalu jalankan `php artisan optimize:clear`. File yang telah diunggah ke `local_private` tidak otomatis disalin ke S3; sebelum beralih disk, pindahkan/arsipkan file tersebut secara terencana agar path database lokal tetap dapat dibaca.

### Checklist Sebelum Deploy

- Pertahankan konfigurasi S3 yang sudah digunakan production: `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, serta `AWS_ENDPOINT`, `AWS_URL`, dan `AWS_USE_PATH_STYLE_ENDPOINT` sesuai provider. Untuk konfigurasi Supabase S3-compatible, pertahankan fallback `SUPABASE_S3_ACCESS_KEY_ID`, `SUPABASE_S3_SECRET_ACCESS_KEY`, dan `SUPABASE_S3_REGION` yang saat ini tersedia.
- Pastikan `UPLOADS_DISK` **tidak ada** di environment production/Vercel. Jangan memasang `local_private` pada staging, production, atau container.
- Setelah deployment, lakukan smoke test dengan akun yang sesuai: unggah lampiran satu pengajuan, buka lampiran sebagai warga dan admin, unggah/lihat foto KTP melalui tautan bertanda tangan, lalu perbarui aset RT/RW dan pratinjau PDF. Pastikan PDF memuat aset terbaru dan cache-control tetap privat.
- Tidak ada migrasi baru untuk mode ini. Jangan menjalankan migrasi atau seeder hanya untuk mengaktifkan disk.

## Jika Aplikasi Tidak Bisa Dibuka

1. Periksa Laragon: MySQL dan web server harus berjalan.
2. Periksa terminal `php artisan serve` atau `npm run dev` apakah masih aktif.
3. Jalankan:

```powershell
php artisan config:clear
php artisan cache:clear
php artisan migrate
```

4. Periksa apakah `.env` masih ada dan `APP_KEY` sudah terisi.
5. Jangan menyalin konfigurasi production ke lokal.

Jika muncul error database, pastikan MySQL Laragon aktif dan database `surat_rt_rw` tersedia.
