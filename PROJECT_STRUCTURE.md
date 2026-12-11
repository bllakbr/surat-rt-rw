# Struktur Proyek Surat RT/RW

Dokumen ini adalah peta arsitektur proyek saat ini. Baca dokumen ini sebelum melakukan perubahan agar perubahan ditempatkan pada lapisan yang benar dan tidak melewati alur autentikasi, autorisasi, database, unggahan, PDF, atau deployment.

**Snapshot:** 11 Desember 2026
**Framework:** Laravel 13 dengan PHP 8.4
**Frontend:** Blade, Tailwind CSS 3, Alpine.js 3, dan Vite 8
**Database utama:** PostgreSQL di production; SQLite untuk development/testing
**Storage file:** S3-compatible object storage
**Deployment:** Docker/FrankenPHP dan Vercel Container

## Ringkasan Aplikasi

Aplikasi ini mengelola pengajuan surat RT/RW dengan dua peran utama:

- **Warga** dapat melengkapi profil, diverifikasi oleh pengurus, mengajukan surat, mengunggah lampiran, memantau status, memperbaiki pengajuan, membatalkan pengajuan, dan mengunduh surat yang sudah disetujui.
- **Admin/Pengurus** dapat mengelola warga, verifikasi warga, jenis surat, pengaturan RT/RW, staf, alur pengajuan, nomor surat, pencabutan surat, serta melihat hasil PDF.

Fitur penting lainnya adalah nomor surat otomatis, riwayat perubahan status, verifikasi surat melalui token/QR, perlindungan data NIK, unggahan langsung ke S3 melalui URL bertanda tangan, dan pembersihan unggahan sementara terjadwal.

## Peta Direktori Utama

```text
surat-rt-rw/
├── app/
│   ├── Console/Commands/          # Perintah Artisan custom
│   ├── Enums/                     # Status surat dan status verifikasi warga
│   ├── Http/
│   │   ├── Controllers/           # Controller publik, warga, admin, auth, dan cron
│   │   ├── Middleware/           # Role, status aktif, dan performa request
│   │   └── Requests/              # Validasi input berbasis Form Request
│   ├── Mail/                      # Mailable undangan pengurus
│   ├── Models/                    # Eloquent model dan relasi domain
│   ├── Notifications/             # Notifikasi queued dan channel email/in-app
│   ├── Policies/                  # Autorisasi akses data
│   ├── Providers/                 # Registrasi policy dan service Laravel
│   ├── Services/                  # Logika domain yang tidak cocok di controller/model
│   └── View/Components/           # Class untuk Blade component
├── bootstrap/
│   ├── app.php                    # Konfigurasi aplikasi, middleware, routing, exception
│   ├── providers.php              # Registrasi service provider
│   └── cache/                     # Cache framework; jangan edit manual
├── config/                        # Konfigurasi framework dan aplikasi
├── database/
│   ├── factories/                 # Factory untuk data test
│   ├── migrations/                # Evolusi skema database
│   ├── seeders/                   # Data awal dan data demo
│   └── database.sqlite            # Database lokal SQLite
├── public/
│   ├── build/                     # Hasil build Vite; generated, jangan edit
│   ├── index.php                  # Front controller
│   └── favicon.*, robots.txt
├── resources/
│   ├── css/app.css                # Entry point Tailwind CSS
│   ├── js/app.js                  # Entry point Alpine.js
│   └── views/                     # Template Blade
├── routes/
│   ├── auth.php                   # Login, registrasi, reset, verifikasi email
│   ├── console.php                # Perintah console bawaan
│   └── web.php                    # Route aplikasi utama
├── storage/                       # Log, cache, session, dan file runtime
├── tests/
│   ├── Feature/                   # Pengujian alur HTTP dan integrasi
│   └── Unit/                      # Pengujian unit
├── .github/workflows/             # CI/container smoke test
├── Dockerfile                     # Build production container
├── Caddyfile                      # Reverse proxy dan server PHP
├── vercel.json                    # Konfigurasi Vercel Container dan cron
├── composer.json                  # Dependency PHP dan script Composer
├── package.json                   # Dependency frontend dan script Vite
├── vite.config.js                 # Entry frontend dan Laravel Vite plugin
├── tailwind.config.js             # Konfigurasi Tailwind
└── phpunit.xml                    # Konfigurasi test dan environment test
```

## Struktur Aplikasi Backend

### Routing dan Middleware

- `routes/web.php` adalah sumber utama route aplikasi.
- `routes/auth.php` berisi seluruh alur autentikasi dan verifikasi email.
- `bootstrap/app.php` mendaftarkan alias middleware:
  - `role`: membatasi route berdasarkan peran `admin` atau `warga`.
  - `active`: memastikan akun aktif.
  - `performance`: mencatat/menilai performa request.
- Route admin memakai prefix `admin` dan nama `admin.*`.
- Route warga memakai prefix `warga` dan nama `warga.*`.
- Route publik meliputi landing page, kebijakan privasi, syarat dan ketentuan, serta verifikasi surat.

Saat menambah route:

1. Tentukan apakah route publik, warga, admin, atau autentikasi.
2. Gunakan middleware `auth`, `active`, `role`, dan `performance` sesuai kebutuhan.
3. Gunakan route named dan helper `route()` pada controller/view.
4. Tambahkan pengujian feature yang membuktikan akses boleh dan ditolak.

### Controller

| Lokasi | Tanggung jawab |
| --- | --- |
| `app/Http/Controllers/LandingController.php` | Halaman landing |
| `app/Http/Controllers/DashboardController.php` | Statistik dashboard berdasarkan peran |
| `app/Http/Controllers/ProfileController.php` | Profil pengguna |
| `app/Http/Controllers/VerificationController.php` | Verifikasi publik surat melalui token |
| `app/Http/Controllers/LegalController.php` | Kebijakan privasi dan syarat ketentuan |
| `app/Http/Controllers/Auth/` | Registrasi, login, reset password, undangan staf, dan verifikasi email |
| `app/Http/Controllers/Warga/LetterRequestController.php` | Siklus pengajuan surat milik warga |
| `app/Http/Controllers/Admin/` | Manajemen staf, warga, jenis surat, pengaturan RT/RW, dan pengajuan |
| `app/Http/Controllers/Cron/` | Endpoint cron untuk pembersihan unggahan |

Controller harus tetap tipis. Validasi ditempatkan pada `app/Http/Requests`, aturan domain pada model/service/policy, dan query kompleks tetap mudah dibaca serta menghindari N+1.

### Form Request

File di `app/Http/Requests` bertanggung jawab atas validasi dan normalisasi input. Contohnya:

- `SubmitLetterRequest.php`: validasi pengajuan surat dan lampiran.
- `CreateTemporaryUploadRequest.php`: validasi permintaan URL unggahan S3.
- `UpdateLetterStatusRequest.php`: validasi perubahan status pengajuan.
- `RtRwSettingRequest.php`: validasi pengaturan RT/RW dan aset surat.
- `ProfileUpdateRequest.php`: validasi perubahan profil warga.

Jangan memasukkan aturan validasi penting langsung ke controller jika sudah ada Form Request yang sesuai.

### Model dan Relasi

| Model | Fungsi utama |
| --- | --- |
| `User` | Akun, peran, profil, status aktif, verifikasi warga, NIK terenkripsi dan hash NIK |
| `LetterType` | Template jenis surat, field tambahan, lampiran wajib, masa berlaku |
| `LetterRequest` | Pengajuan surat, status, lampiran, nomor surat, metadata verifikasi/pencabutan |
| `RequestLog` | Riwayat perubahan status dan catatan admin |
| `RtRwSetting` | Pengaturan RT/RW, logo, tanda tangan, stempel, dan jam layanan |
| `TemporaryUpload` | Metadata unggahan sementara sebelum dipromosikan menjadi lampiran permanen |
| `AdminInvitation` | Undangan pengurus baru |
| `StaffAudit` | Audit perubahan posisi/status staf |
| `DatabaseNotification` | Notifikasi in-app, status dibaca, dan tautan detail pengajuan |

Relasi utama:

```text
User 1 ─── N LetterRequest
LetterType 1 ─── N LetterRequest
LetterRequest 1 ─── N RequestLog
User 1 ─── N AdminInvitation
User 1 ─── N StaffAudit
User 1 ─── N TemporaryUpload
User 1 ─── N DatabaseNotification
```

`User` menyimpan NIK terenkripsi pada kolom `nik` dan hash pencarian pada `nik_hash`. Jangan menghapus masking, hashing, atau `fillable` yang sengaja mengecualikan `role`.

### Enum dan Status

`LetterRequestStatus` mengatur alur:

```text
Diajukan
  ├── Sedang Ditinjau
  │     ├── Perlu Perbaikan
  │     ├── Disetujui
  │     └── Ditolak
  └── Dibatalkan

Perlu Perbaikan
  ├── Diajukan
  └── Dibatalkan

Disetujui -> Selesai
```

Perubahan status harus melewati `canTransitionTo()` dan transaksi database. Jangan mengubah status langsung tanpa membuat `RequestLog`.

`UserVerificationStatus` memiliki status `belum_lengkap`, `menunggu_verifikasi`, `terverifikasi`, dan `ditolak`.

### Policy dan Autorisasi

- `LetterRequestPolicy` mengatur create/view/update/cancel/process/print/revoke.
- `UserPolicy` mengatur aksi pengelolaan warga dan staf.
- Authorization memakai `Gate::authorize(...)` pada controller.

Setiap perubahan route atau aksi baru harus mempertimbangkan:

- Pemilik data (`user_id`).
- Peran pengguna.
- Status akun aktif.
- Status pengajuan.
- Batas akses terhadap RT/RW yang sedang aktif.

### Service

| Service | Fungsi |
| --- | --- |
| `LetterNumberGenerator` | Membuat nomor surat dengan counter database |
| `LetterPdf` | Merender PDF dari template surat dan aset RT/RW |
| `LetterVerificationQr` | Membuat QR untuk URL verifikasi surat |
| `TemporaryUploadManager` | Membuat URL upload S3, memvalidasi file, mempromosikan, dan menghapus unggahan |
| `LetterRequestNotifier` | Mengirim notifikasi pengajuan melalui channel terdaftar tanpa mengubah logika status |

Service digunakan ketika logika memiliki batas domain yang jelas atau perlu diuji secara terpisah. Hindari membuat service baru untuk satu penggunaan sederhana.

## Alur Fitur Penting

### Autentikasi dan Registrasi

```text
routes/auth.php
  -> Auth Controllers
  -> Form Request
  -> User
  -> middleware active
  -> dashboard/profile
```

Registrasi warga wajib mematuhi aturan NIK 16 digit, normalisasi nomor telepon, normalisasi RT/RW, dan status verifikasi awal.

### Pengajuan Surat Warga

```text
Warga membuka form
  -> controller mengambil jenis surat aktif
  -> warga meminta signed upload URL
  -> TemporaryUploadManager membuat metadata + URL S3
  -> browser mengunggah langsung ke S3
  -> submit pengajuan
  -> file divalidasi dan dipromosikan
  -> LetterRequest dibuat dalam transaksi
  -> RequestLog dibuat dengan status diajukan
```

Lampiran hanya boleh berukuran maksimum 2 MB dan tipe yang didukung adalah JPEG, PNG, atau PDF. Validasi dilakukan berdasarkan metadata, ukuran aktual, dan isi file.

### Pemrosesan Surat Admin

```text
Admin membuka pengajuan
  -> policy memeriksa akses
  -> status baru divalidasi lewat enum/transisi
  -> transaksi database mengunci baris
  -> nomor surat dibuat bila disetujui
  -> metadata verifikasi dibuat
  -> status dan RequestLog disimpan
```

Nomor surat dibuat melalui `LetterNumberGenerator`; jangan membuat nomor surat dengan pola acak atau perhitungan tanpa locking.

### Notifikasi Perubahan Status

```text
Pengajuan dibuat atau dikirim ulang
  -> transaksi menyimpan LetterRequest dan RequestLog
  -> LetterRequestNotifier dipanggil setelah commit
  -> channel email dan database diproses melalui interface
  -> warga menerima status diterima
  -> pengurus pada RT/RW yang sama menerima pengajuan baru

Admin mengubah status menjadi perlu perbaikan, disetujui, atau ditolak
  -> transaksi menyimpan status dan RequestLog
  -> LetterRequestNotifier dipanggil setelah commit
  -> warga menerima email dan/atau notifikasi in-app sesuai preferensi
```

- `LetterRequestStatusNotification` memakai channel Laravel `mail` dan `database` serta diantrekan melalui `ShouldQueue`.
- Channel baru, termasuk WhatsApp, harus mengimplementasikan `LetterRequestNotificationChannel` dan didaftarkan melalui tag `letter-request-notification-channels`.
- Preferensi email dan in-app tersimpan pada `users`; perubahan preferensi dikelola pada halaman profil.
- Lonceng menampilkan jumlah notifikasi belum dibaca, dengan halaman daftar dan aksi tandai dibaca.
- Queue memakai driver database dan diproses oleh cron Vercel sekali sehari melalui `/api/cron/process-queue`.

### PDF dan Verifikasi

```text
LetterRequest disetujui
  -> token verifikasi dibuat
  -> LetterPdf memuat data surat dan pengaturan RT/RW
  -> LetterVerificationQr membuat QR
  -> template resources/views/letters/template.blade.php dirender
  -> PDF dikirim sebagai preview/download
```

Verifikasi publik memakai token pada URL dan dibatasi throttle. Surat dinyatakan valid bila statusnya disetujui/selesai, belum dicabut, dan belum kedaluwarsa.

### Unggahan Sementara dan Cron

- `TemporaryUploadManager` menyimpan metadata unggahan sementara selama 10 menit.
- `app/Console/Commands/PruneTemporaryUploads.php` menghapus unggahan kedaluwarsa.
- Route `/api/cron/prune-temporary-uploads` dipanggil oleh cron Vercel setiap hari pukul 03:00 dan memproses hingga 500 unggahan kedaluwarsa per run agar storage S3 tidak menumpuk.
- Jangan menghapus file permanen atau data pengajuan secara otomatis dalam migration.
- Respons lampiran, KTP, dan PDF memakai `Cache-Control: private, no-store, max-age=0` agar Vercel tidak menyimpan salinan privat di CDN.
- Cache production memakai driver database, bukan filesystem `/tmp`, agar Vercel Function Storage tidak terisi oleh cache Laravel.

## Struktur Frontend

### Blade

```text
resources/views/
├── layouts/
│   ├── app.blade.php
│   ├── guest.blade.php
│   └── navigation.blade.php
├── components/                  # Komponen reusable
├── admin/                        # Halaman admin
├── warga/                        # Halaman warga
├── auth/                         # Halaman autentikasi
├── profile/                      # Halaman profil
├── letters/template.blade.php    # Template PDF
├── mail/admin-invitation.blade.php
├── verification/show.blade.php
└── legal/
```

Gunakan komponen yang sudah ada di `resources/views/components` sebelum membuat komponen baru. Pertahankan pola Tailwind dan aksesibilitas yang sudah digunakan.

### Aset

- `resources/css/app.css` adalah entry CSS Tailwind.
- `resources/js/app.js` menginisialisasi Alpine.js dan feedback loading form.
- `vite.config.js` mem-build `resources/css/app.css` dan `resources/js/app.js`.
- `public/build` adalah output generated dan tidak boleh diedit manual.

## Database dan Migrasi

Migrasi berada pada `database/migrations` dan disusun secara kronologis. Skema utama mencakup:

- `users`: akun, peran, profil, status aktif, verifikasi, privasi, dan keamanan NIK.
- `letter_types`: template jenis surat dan aturan lampiran.
- `letter_requests`: pengajuan, status, nomor surat, lampiran, serta verifikasi.
- `request_logs`: riwayat status.
- `rt_rw_settings`: pengaturan organisasi dan aset surat.
- `temporary_uploads`: unggahan sementara.
- `admin_invitations`: undangan staf.
- `staff_audits`: audit staf.
- `letter_number_counters`: counter nomor surat.
- `notifications`: notifikasi database untuk lonceng dan badge belum dibaca.
- tabel framework: `cache`, `jobs`, dan autentikasi bawaan.

Aturan migrasi:

- Tambahkan migrasi baru; jangan mengubah migrasi lama yang sudah pernah dijalankan production.
- Jangan membuat migrasi yang menghapus akun, pengajuan, jenis surat, atau data nyata secara otomatis.
- Tambahkan index untuk query/filter yang benar-benar membutuhkan.
- Perbarui model, policy, controller, view, dan test bila kolom baru mengubah perilaku.
- Jalankan `php artisan migrate` pada environment lokal/test sebelum menyelesaikan perubahan.

## Konfigurasi dan Secret

File `.env` tidak boleh dikomit. Gunakan `.env.example` sebagai referensi nama variabel.

Konfigurasi khusus aplikasi:

- `config/privacy.php`: key HMAC untuk pencarian NIK.
- `config/seeding.php`: akun admin dan data demo.
- `config/filesystems.php`: disk S3 untuk lampiran dan aset.
- `config/dompdf.php`: konfigurasi PDF.
- `config/app.php`, `auth.php`, `session.php`, `cache.php`, `queue.php`: konfigurasi framework.

Secret wajib disimpan pada environment/secret manager. Jangan menulis kredensial pada kode, migration, test fixture, atau dokumentasi.

## Testing

Test berada di `tests/Feature` dan `tests/Unit`. `phpunit.xml` menggunakan SQLite in-memory dan mail/queue/cache in-memory.

Perintah umum:

```bash
php artisan test --compact
php artisan test --compact tests/Feature/NamaTest.php
vendor/bin/phpunit tests/Feature/NamaTest.php
vendor/bin/pint --dirty --format agent
npm run build
```

Saat mengubah fitur:

- Tambahkan atau perbarui feature test untuk perilaku HTTP dan autorisasi.
- Uji kondisi gagal penting, bukan hanya happy path.
- Jangan mengubah data production untuk mengatasi kegagalan test atau cache.
- Jalankan test paling kecil terlebih dahulu, lalu seluruh suite jika perubahan berdampak luas.

## Deployment dan Production

- `Dockerfile` membangun aset frontend pada stage Node.js lalu menjalankan Laravel dengan FrankenPHP/PHP 8.4.
- `Caddyfile` mengatur reverse proxy dan file statis.
- Container menjalankan `php artisan migrate --force` saat startup.
- `vercel.json` menjalankan container di region `sin1` dan cron pembersihan unggahan.
- Production memakai log `stderr` agar tidak menulis file runtime ke filesystem ephemeral Vercel.
- Cron Vercel juga memproses queue database setiap hari pukul 04:00 dengan autentikasi `CRON_SECRET`.
- Queue production harus memakai `QUEUE_CONNECTION=database`; worker berjalan dengan `--stop-when-empty` dan batas waktu aman untuk request Vercel.
- Deployment production harus menggunakan branch deployment yang benar; perubahan harus dikomit dan dipush agar pipeline membentuk deployment baru.
- Migrasi production hanya boleh menambah/mengubah struktur secara aman dan tidak boleh menghapus data nyata.

Sebelum perubahan siap tayang:

1. Jalankan test terkait dan seluruh test bila perlu.
2. Jalankan Pint untuk PHP yang berubah.
3. Jalankan build frontend jika ada perubahan Blade/CSS/JS.
4. Periksa `git diff` dan pastikan secret/generated file tidak ikut masuk.
5. Pastikan perubahan tidak merusak alur production atau migrasi yang sudah berjalan.

## Matriks Dampak Perubahan

| Jenis perubahan | File yang biasanya perlu diperbarui |
| --- | --- |
| Route baru | `routes/*.php`, controller/request, policy, view, test |
| Field profil/user | migrasi, model, request, controller/view, factory, test |
| Status pengajuan | enum, model/policy, controller/request, view, test, migration bila nilai database berubah |
| Jenis surat baru/aturan template | migration/seeder, model, request, controller, view, test |
| Lampiran/upload | request, `TemporaryUploadManager`, controller, migration/model, view/JS, test |
| PDF/verifikasi | service, Blade template PDF, route/controller, policy, test |
| Pengaturan RT/RW | model, request, controller, view, migration, test |
| Tampilan | Blade, component, CSS/JS, Tailwind config, build frontend |
| Konfigurasi environment | `config/*.php`, `.env.example`, dokumentasi, deployment config |
| Perintah/background job | `app/Console/Commands`, service, route cron, `vercel.json`, test |
| Notifikasi/status | migration/model, notification channel, notifier, controller/view, route, test |

## Checklist Sebelum Mengubah Kode

1. Baca `AGENTS.md` dan dokumen ini.
2. Identifikasi lapisan yang terpengaruh dan baca file terkait beserta test-nya.
3. Ikuti pola yang sudah ada; jangan membuat arsitektur baru tanpa kebutuhan nyata.
4. Pertahankan autorisasi, validasi, status transition, privacy NIK, dan batas RT/RW.
5. Tambahkan atau perbarui test untuk perubahan perilaku.
6. Jalankan test, Pint, dan build frontend sesuai dampak perubahan.
7. Periksa diff akhir dan jangan menyertakan `.env`, `vendor`, `node_modules`, `public/build`, log, atau data sensitif.
8. Jika perubahan akan masuk production, siapkan commit dan push ke branch deployment yang benar.
