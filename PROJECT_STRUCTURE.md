Struktur Proyek Surat RT/RW

Dokumen ini adalah peta arsitektur proyek saat ini. Baca dokumen ini sebelum melakukan perubahan agar perubahan ditempatkan pada lapisan yang benar dan tidak melewati alur autentikasi, autorisasi, database, unggahan, PDF, atau deployment.

Snapshot: 11 Desember 2026
Framework: Laravel 13 dengan PHP 8.4
Frontend: Blade, Tailwind CSS 3, Alpine.js 3, dan Vite 8
Database utama: PostgreSQL di production; MySQL (Laragon) untuk development lokal; SQLite untuk testing
Storage file: S3-compatible object storage; optional private local uploads in local development
Deployment: Docker/FrankenPHP dan Vercel Container

## PERINGATAN KHUSUS UNTUK AI: REDESAIN AREA WARGA

Apabila tugas berikutnya meminta perubahan tampilan pada **Dashboard/Beranda warga, Pengajuan Saya, Ajukan Surat, atau Profil Saya**, perlakukan sebagai redesign frontend yang dapat menyentuh visual, layout, responsivitas, dan interaksi, tetapi tidak boleh mengubah logika bisnis tanpa instruksi terpisah yang jelas.

Halaman yang termasuk dalam scope:

- **Beranda/Dashboard warga:** route `dashboard`, view `resources/views/dashboard.blade.php`, dan data dari `app/Http/Controllers/DashboardController.php`.
- **Pengajuan Saya:** route `warga.letter-requests.index` dan `warga.letter-requests.show`, view pada `resources/views/warga/letter-requests/index.blade.php` serta `show.blade.php`, dan controller `app/Http/Controllers/Warga/LetterRequestController.php`.
- **Ajukan Surat:** route `warga.letter-requests.create`, `warga.letter-requests.store`, `warga.letter-requests.edit`, dan `warga.letter-requests.update`, view pada `resources/views/warga/letter-requests/create.blade.php`, `edit.blade.php`, `_form.blade.php`, serta controller dan Form Request terkait.
- **Profil Saya:** route `profile.edit` dan `profile.update`, view pada `resources/views/profile/edit.blade.php` beserta partial `resources/views/profile/partials/`, serta `app/Http/Controllers/ProfileController.php` dan `app/Http/Requests/ProfileUpdateRequest.php`.
- **Navigasi area warga:** `resources/views/layouts/navigation.blade.php`, komponen Blade pada `resources/views/components/`, serta global asset pada `resources/css/app.css`, `resources/js/app.js`, dan `tailwind.config.js`.

Wajib bagi AI sebelum mengubah halaman:

1. Membaca `PROJECT_STRUCTURE.md`, `AGENTS.md`, `LOCAL_DEVELOPMENT.md`, file Blade yang dituju, layout navigasi, komponen terkait, dan test feature yang mencakup halaman tersebut.
2. Memastikan perubahan tetap memakai route, route name, variabel Blade, controller method, policy, middleware, status verifikasi, dan alur unggahan yang sudah ada.
3. Tidak mengubah nama route/view/controller/model/enum, tidak mengubah skema database atau migrasi, tidak mengubah validasi/NIK, dan tidak menghapus `profile_verified`, `role:warga`, atau `active` tanpa instruksi eksplisit.
4. Tidak menganggap alamat email terverifikasi sebagai syarat pengajuan. Syarat pengajuan tetap status profil manual `terverifikasi`, bukan `email_verified_at`.
5. Tidak mengubah proses mengunggah lampiran ke S3, signed URL, promosi unggahan sementara, perubahan status pengajuan, RequestLog, atau perhitungan nomor surat sebagai dampak samping redesign.
6. Menggunakan pola visual yang sudah ada: hijau brand, amber sebagai aksen, ink untuk teks, canvas off-white kehijauan, radius/token shadow dari `:root`, Tailwind utilities, Alpine.js, dan komponen Blade reusable.
7. Tetap mendukung tampilan desktop dan mobile, keyboard, label/atribut aksesibilitas, state loading, state kosong, state error, state verifikasi profil, dan status pengajuan.
8. Tidak menambah dependensi berat; jangan menambah library UI bila perubahan dapat diselesaikan dengan Blade, Tailwind, Alpine.js, dan komponen yang ada.
9. Tidak mengarang data, akun dummy, URL, angka, atau status. Semua isi dinamis harus berasal dari variabel/controller/model yang sudah ada.
10. Menjaga perilaku semua aksi: buka, buat, edit, kirim ulang, batal, lihat lampiran, preview/download PDF, tandai notifikasi dibaca, dan simpan profil.

Urutan kerja yang dianjurkan:

1. Tentukan satu halaman atau satu kelompok komponen yang sedang didesain.
2. Audit file view, layout, komponen, controller, test, dan perilaku interaksi sebelum edit.
3. Tentukan perubahan visual dan struktur HTML tanpa mengubah ekspresi data atau binding form.
4. Terapkan perubahan secara bertahap agar error mudah dilacak.
5. Jalankan test feature halaman terkait, formatter bila menyentuh PHP, build Vite untuk perubahan Blade/CSS/JS, lalu pemeriksaan route/cache/view apabila diperlukan.
6. Laporkan semua file yang diubah, perilaku yang tetap dijaga, test/build yang dijalankan, serta hal yang belum dapat diverifikasi.

AI tidak boleh menjalankan `git push`, mengubah `.env`/secret, mengubah data production, atau menyatakan perubahan siap tayang tanpa persetujuan eksplisit pengguna.

Ringkasan Aplikasi

Aplikasi ini mengelola pengajuan surat RT/RW dengan dua peran utama:

Warga dapat melengkapi profil, diverifikasi oleh pengurus, mengajukan surat, mengunggah lampiran, memantau status, memperbaiki pengajuan, membatalkan pengajuan, dan mengunduh surat yang sudah disetujui.
Admin/Pengurus dapat mengelola warga, verifikasi warga, jenis surat, pengaturan RT/RW, staf, alur pengajuan, nomor surat, pencabutan surat, serta melihat hasil PDF.

Fitur penting lainnya adalah nomor surat otomatis, riwayat perubahan status, verifikasi surat melalui token/QR, perlindungan data NIK, unggahan langsung ke S3 melalui URL bertanda tangan, dan pembersihan unggahan sementara terjadwal.

Peta Direktori Utama
text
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
│   └── database.sqlite            # File SQLite; aplikasi lokal memakai MySQL
├── lang/                          # Terjemahan autentikasi, pagination, password, dan validasi
├── public/
│   ├── build/                     # Hasil build Vite; generated, jangan edit
│   ├── index.php                  # Front controller
│   └── favicon.*, robots.txt
├── resources/
│   ├── css/app.css                # Entry point Tailwind CSS
│   ├── js/app.js                  # Entry point Alpine.js
│   └── views/                     # Template Blade
├── routes/
│   ├── auth.php                   # Login, registrasi, reset, undangan staf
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
├── package-lock.json              # Lock dependency Node.js
├── package.json                   # Dependency frontend dan script Vite
├── vite.config.js                 # Entry frontend dan Laravel Vite plugin
├── tailwind.config.js             # Konfigurasi Tailwind
├── LOCAL_DEVELOPMENT.md           # Panduan kerja, presentasi, dan deployment lokal
├── progres.md                     # Catatan progres perubahan fitur
└── phpunit.xml                    # Konfigurasi test dan environment test
Struktur Aplikasi Backend
Routing dan Middleware
routes/web.php adalah sumber utama route aplikasi.
routes/auth.php berisi seluruh alur autentikasi, reset kata sandi, dan verifikasi email; verifikasi data warga tetap dilakukan manual oleh pengurus.
bootstrap/app.php mendaftarkan alias middleware:
role: membatasi route berdasarkan peran admin atau warga.
active: memastikan akun aktif.
profile_verified: memastikan warga memiliki status verifikasi `terverifikasi` sebelum membuat atau mengubah pengajuan surat.
performance: mencatat/menilai performa request.
Verifikasi email wajib bagi warga sebelum mengakses dashboard, profil, dan area warga. Pengurus tetap memakai alur undangan yang sudah ada. Verifikasi email mengonfirmasi kepemilikan alamat; warga tetap harus melengkapi profil dan menunggu verifikasi manual pengurus sebelum dapat mengajukan surat.
Route admin memakai prefix admin dan nama admin.*.
Route warga memakai prefix warga dan nama warga.*.
Route publik meliputi landing page, kebijakan privasi, syarat dan ketentuan, serta verifikasi surat.

Saat menambah route:

Tentukan apakah route publik, warga, admin, atau autentikasi.
Gunakan middleware auth, active, role, dan performance sesuai kebutuhan.
Gunakan route named dan helper route() pada controller/view.
Tambahkan pengujian feature yang membuktikan akses boleh dan ditolak.
Controller
Lokasi	Tanggung jawab
app/Http/Controllers/LandingController.php	Halaman landing
app/Http/Controllers/DashboardController.php	Statistik dashboard berdasarkan peran
app/Http/Controllers/ProfileController.php	Profil pengguna
app/Http/Controllers/VerificationController.php	Verifikasi publik surat melalui token
app/Http/Controllers/LegalController.php	Kebijakan privasi dan syarat ketentuan
app/Http/Controllers/Auth/	Registrasi, login, reset password, undangan staf, tanpa alur verifikasi email
app/Http/Controllers/Warga/LetterRequestController.php	Siklus pengajuan surat milik warga
app/Http/Controllers/Admin/	Manajemen staf, warga, jenis surat, pengaturan RT/RW, dan pengajuan
app/Http/Controllers/Cron/	Endpoint cron untuk pembersihan unggahan

Controller harus tetap tipis. Validasi ditempatkan pada app/Http/Requests, aturan domain pada model/service/policy, dan query kompleks tetap mudah dibaca serta menghindari N+1.

Form Request

File di app/Http/Requests bertanggung jawab atas validasi dan normalisasi input. Contohnya:

SubmitLetterRequest.php: validasi pengajuan surat dan lampiran.
CreateTemporaryUploadRequest.php: validasi permintaan URL unggahan sementara.
UpdateLetterStatusRequest.php: validasi perubahan status pengajuan.
RtRwSettingRequest.php: validasi pengaturan RT/RW dan aset surat.
ProfileUpdateRequest.php: validasi perubahan profil warga.

Jangan memasukkan aturan validasi penting langsung ke controller jika sudah ada Form Request yang sesuai.

Model dan Relasi
Model	Fungsi utama
User	Akun, peran, profil, status aktif, verifikasi warga, NIK terenkripsi dan hash NIK
LetterType	Template jenis surat, field tambahan, lampiran wajib, masa berlaku
LetterRequest	Pengajuan surat, status, lampiran, nomor surat, metadata verifikasi/pencabutan
RequestLog	Riwayat perubahan status dan catatan admin
RtRwSetting	Pengaturan RT/RW, logo, tanda tangan, stempel, dan jam layanan
TemporaryUpload	Metadata unggahan sementara sebelum dipromosikan menjadi lampiran permanen
AdminInvitation	Undangan pengurus baru
StaffAudit	Audit perubahan posisi/status staf
DatabaseNotification	Notifikasi in-app, status dibaca, dan tautan detail pengajuan

Relasi utama:

text
User 1 ─── N LetterRequest
LetterType 1 ─── N LetterRequest
LetterRequest 1 ─── N RequestLog
User 1 ─── N AdminInvitation
User 1 ─── N StaffAudit
User 1 ─── N TemporaryUpload
User 1 ─── N DatabaseNotification

User menyimpan NIK terenkripsi pada kolom nik dan hash pencarian pada nik_hash. Jangan menghapus masking, hashing, atau fillable yang sengaja mengecualikan role.

Enum dan Status

LetterRequestStatus mengatur alur:

text
Diajukan
  ├── Sedang Ditinjau
  │     ├── Perlu Perbaikan
  │     ├── Disetujui
  │     └── Ditolak
  ├── Perlu Perbaikan
  ├── Disetujui
  ├── Ditolak
  └── Dibatalkan

Perlu Perbaikan
  ├── Diajukan
  └── Dibatalkan

Disetujui -> Selesai

Perubahan status harus melewati canTransitionTo() dan transaksi database. Jangan mengubah status langsung tanpa membuat RequestLog.

UserVerificationStatus memiliki status belum_lengkap, menunggu_verifikasi, terverifikasi, dan ditolak.

Policy dan Autorisasi
LetterRequestPolicy mengatur create/view/update/cancel/process/print/revoke.
UserPolicy mengatur aksi pengelolaan warga dan staf.
Authorization memakai Gate::authorize(...) pada controller.

Setiap perubahan route atau aksi baru harus mempertimbangkan:

Pemilik data (user_id).
Peran pengguna.
Status akun aktif.
Status pengajuan.
Batas akses terhadap RT/RW yang sedang aktif.
Service
Service	Fungsi
LetterNumberGenerator	Membuat nomor surat dengan counter database
LetterPdf	Merender PDF dari template surat dan aset RT/RW
LetterVerificationQr	Membuat QR untuk URL verifikasi surat
TemporaryUploadManager	Membuat URL unggahan, memvalidasi file, mempromosikan, dan menghapus unggahan pada disk pilihan
LetterRequestNotifier	Mengirim notifikasi pengajuan melalui channel terdaftar tanpa mengubah logika status

Service digunakan ketika logika memiliki batas domain yang jelas atau perlu diuji secara terpisah. Hindari membuat service baru untuk satu penggunaan sederhana.

Alur Fitur Penting
Autentikasi dan Registrasi
text
routes/auth.php
  -> Auth Controllers
  -> Form Request
  -> User
  -> email verification (signed link)
  -> middleware active + verifikasi email warga
  -> profile completion
  -> dashboard/profile

Registrasi warga mengirim tautan verifikasi ke alamat email yang didaftarkan. Setelah alamat email diverifikasi, warga melengkapi NIK 16 digit, nomor telepon, alamat, RT/RW, lalu menunggu verifikasi profil manual pengurus. Daftar admin hanya menampilkan warga yang RT/RW-nya sesuai pengaturan aktif.
Pada pengembangan lokal, `MAIL_MAILER=log` mencatat email verifikasi ke `storage/logs/laravel.log` dan tidak mengirimkannya ke inbox; gunakan SMTP atau Mailpit untuk pengiriman email sungguhan.

Pengajuan Surat Warga
text
Warga membuka form
  -> controller mengambil jenis surat aktif
  -> warga meminta signed upload URL
  -> TemporaryUploadManager membuat metadata + URL unggahan bertanda tangan pada disk pilihan
  -> browser mengunggah langsung ke S3; pada mode opt-in lokal, PUT tervalidasi ke route lokal
  -> submit pengajuan
  -> file divalidasi dan dipromosikan
  -> LetterRequest dibuat dalam transaksi
  -> RequestLog dibuat dengan status diajukan

Lampiran hanya boleh berukuran maksimum 2 MB dan tipe yang didukung adalah JPEG, PNG, atau PDF. Validasi dilakukan berdasarkan metadata, ukuran aktual, dan isi file.

Pemrosesan Surat Admin
text
Admin membuka pengajuan
  -> policy memeriksa akses
  -> status baru divalidasi lewat enum/transisi
  -> transaksi database mengunci baris
  -> nomor surat dibuat bila disetujui
  -> metadata verifikasi dibuat
  -> status dan RequestLog disimpan

Nomor surat dibuat melalui LetterNumberGenerator; jangan membuat nomor surat dengan pola acak atau perhitungan tanpa locking.

Notifikasi Perubahan Status
text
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
LetterRequestStatusNotification memakai channel Laravel mail dan database serta diantrekan melalui ShouldQueue.
Channel baru, termasuk WhatsApp, harus mengimplementasikan LetterRequestNotificationChannel dan didaftarkan melalui tag letter-request-notification-channels.
Preferensi email dan in-app tersimpan pada users; perubahan preferensi dikelola pada halaman profil.
Lonceng menampilkan jumlah notifikasi belum dibaca, dengan halaman daftar dan aksi tandai dibaca.
Queue memakai driver database dan diproses oleh cron Vercel sekali sehari melalui /api/cron/process-queue.
PDF dan Verifikasi
text
LetterRequest disetujui
  -> token verifikasi dibuat
  -> LetterPdf memuat data surat dan pengaturan RT/RW
  -> token lama yang hilang dipulihkan saat PDF surat disetujui/selesai dibuat
  -> LetterVerificationQr membuat QR
  -> template resources/views/letters/template.blade.php dirender
  -> PDF dikirim sebagai preview/download

Verifikasi publik memakai token pada URL dan dibatasi throttle. Surat dinyatakan valid bila statusnya disetujui/selesai, belum dicabut, dan belum kedaluwarsa.

Unggahan Sementara dan Cron
`filesystems.uploads_disk` memilih disk seluruh unggahan warga, KTP, aset RT/RW, dan lampiran. Default-nya `s3`; mode `local_private` hanya aktif bila `APP_ENV=local` dan `UPLOADS_DISK=local_private`.
TemporaryUploadManager menyimpan metadata unggahan sementara selama 10 menit.
app/Console/Commands/PruneTemporaryUploads.php menghapus unggahan kedaluwarsa.
Route /api/cron/prune-temporary-uploads dipanggil oleh cron Vercel setiap hari pukul 03:00 dan memproses hingga 500 unggahan kedaluwarsa per run agar storage S3 tidak menumpuk.
Route PUT lokal untuk unggahan sementara hanya didaftarkan pada mode lokal dan memvalidasi tanda tangan URL, pemilik, path, ukuran, MIME, serta isi file sebelum menyimpan di `storage/app/private/uploads`. Disk ini tidak dipublikasikan atau dibuatkan symlink.
Jangan menghapus file permanen atau data pengajuan secara otomatis dalam migration.
Respons lampiran, KTP, dan PDF memakai Cache-Control: private, no-store, max-age=0 agar Vercel tidak menyimpan salinan privat di CDN.
Cache production memakai driver database, bukan filesystem /tmp, agar Vercel Function Storage tidak terisi oleh cache Laravel.
Struktur Frontend
Blade
text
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

Gunakan komponen yang sudah ada di resources/views/components sebelum membuat komponen baru. Pertahankan pola Tailwind dan aksesibilitas yang sudah digunakan.

Sistem tampilan terkini memakai palet hijau tua sebagai warna brand, amber sebagai aksen, warna ink untuk teks, dan canvas off-white kehijauan. Token visual bersama didefinisikan pada CSS variables di `resources/css/app.css` dan warna brand/ink/canvas didefinisikan ulang pada `tailwind.config.js`. Radius kartu, tombol, input, serta token shadow dipakai secara konsisten pada landing page dan area setelah login.

Landing page di `resources/views/welcome.blade.php` menampilkan informasi RT/RW, daftar jenis surat aktif, status/jam layanan, WhatsApp, dan tautan peta. `LandingController` menambahkan metadata kategori, ikon, dan label CTA untuk setiap jenis surat. `RtRwSetting` menyediakan fallback pengaturan bawaan, normalisasi WhatsApp, URL peta, status buka/tutup, dan label pembukaan layanan berikutnya.

Dashboard warga menyajikan status verifikasi dan state dinamis untuk tiga langkah: lengkapi profil, tunggu verifikasi, dan ajukan surat. State langkah memakai atribut aksesibilitas dan warna yang konsisten. Area otentikasi, profil, dashboard, navigasi, dan halaman warga mengikuti pola visual brand yang sama. Hindari mengembalikan warna indigo/ungu bawaan template pada area yang sudah dialihkan ke palet brand.

Aset
resources/css/app.css adalah entry CSS Tailwind.
resources/js/app.js menginisialisasi Alpine.js, feedback loading form, bayangan header saat scroll, highlight navigasi section, tombol kembali ke atas, dan dialog persyaratan jenis surat beserta fallback untuk browser yang tidak mendukung `<dialog>`.
vite.config.js mem-build resources/css/app.css dan resources/js/app.js.
public/build adalah output generated dan tidak boleh diedit manual.
Database dan Migrasi

Migrasi berada pada database/migrations dan disusun secara kronologis. Skema utama mencakup:

users: akun, peran, profil, status aktif, verifikasi, privasi, dan keamanan NIK.
letter_types: template jenis surat dan aturan lampiran.
letter_requests: pengajuan, status, nomor surat, lampiran, serta verifikasi.
request_logs: riwayat status.
rt_rw_settings: pengaturan organisasi dan aset surat.
temporary_uploads: unggahan sementara.
admin_invitations: undangan staf.
staff_audits: audit staf.
letter_number_counters: counter nomor surat.
notifications: notifikasi database untuk lonceng dan badge belum dibaca.
tabel framework: cache, jobs, dan autentikasi bawaan.

Aturan migrasi:

Tambahkan migrasi baru; jangan mengubah migrasi lama yang sudah pernah dijalankan production.
Jangan membuat migrasi yang menghapus akun, pengajuan, jenis surat, atau data nyata secara otomatis.
Tambahkan index untuk query/filter yang benar-benar membutuhkan.
Perbarui model, policy, controller, view, dan test bila kolom baru mengubah perilaku.
Jalankan php artisan migrate pada environment lokal/test sebelum menyelesaikan perubahan.
Konfigurasi dan Secret

File .env tidak boleh dikomit. Gunakan .env.example sebagai referensi nama variabel.

Konfigurasi khusus aplikasi:

config/privacy.php: key HMAC untuk pencarian NIK.
config/seeding.php: akun admin dan data demo.
config/filesystems.php: disk S3 dan disk unggahan privat lokal opsional; `UPLOADS_DISK` tidak boleh diatur ke disk lokal di staging/production.
config/dompdf.php: konfigurasi PDF.
config/app.php, auth.php, session.php, cache.php, queue.php: konfigurasi framework.

Secret wajib disimpan pada environment/secret manager. Jangan menulis kredensial pada kode, migration, test fixture, atau dokumentasi.

Testing

Test berada di tests/Feature dan tests/Unit. phpunit.xml menggunakan SQLite in-memory dan mail/queue/cache in-memory.

Perintah umum:

bash
php artisan test --compact
php artisan test --compact tests/Feature/NamaTest.php
vendor/bin/phpunit tests/Feature/NamaTest.php
vendor/bin/pint --dirty --format agent
npm run build

Saat mengubah fitur:

Tambahkan atau perbarui feature test untuk perilaku HTTP dan autorisasi.
Uji kondisi gagal penting, bukan hanya happy path.
Jangan mengubah data production untuk mengatasi kegagalan test atau cache.
Jalankan test paling kecil terlebih dahulu, lalu seluruh suite jika perubahan berdampak luas.
Deployment dan Production
Dockerfile membangun aset frontend pada stage Node.js lalu menjalankan Laravel dengan FrankenPHP/PHP 8.4.
Caddyfile mengatur reverse proxy dan file statis.
Container menjalankan php artisan migrate --force saat startup.
vercel.json menjalankan container di region sin1 dan cron pembersihan unggahan.
Production memakai log stderr agar tidak menulis file runtime ke filesystem ephemeral Vercel.
Cron Vercel juga memproses queue database setiap hari pukul 04:00 dengan autentikasi CRON_SECRET.
Queue production harus memakai QUEUE_CONNECTION=database; worker berjalan dengan --stop-when-empty dan batas waktu aman untuk request Vercel.
Deployment production harus menggunakan branch deployment yang benar; perubahan harus dikomit dan dipush agar pipeline membentuk deployment baru.
Migrasi production hanya boleh menambah/mengubah struktur secara aman dan tidak boleh menghapus data nyata.

Sebelum perubahan siap tayang:

Jalankan test terkait dan seluruh test bila perlu.
Jalankan Pint untuk PHP yang berubah.
Jalankan build frontend jika ada perubahan Blade/CSS/JS.
Periksa git diff dan pastikan secret/generated file tidak ikut masuk.
Pastikan perubahan tidak merusak alur production atau migrasi yang sudah berjalan.
Matriks Dampak Perubahan
Jenis perubahan	File yang biasanya perlu diperbarui
Route baru	routes/*.php, controller/request, policy, view, test
Field profil/user	migrasi, model, request, controller/view, factory, test
Status pengajuan	enum, model/policy, controller/request, view, test, migration bila nilai database berubah
Jenis surat baru/aturan template	migration/seeder, model, request, controller, view, test
Lampiran/upload	request, TemporaryUploadManager, controller, migration/model, view/JS, test
PDF/verifikasi	service, Blade template PDF, route/controller, policy, test
Pengaturan RT/RW	model, request, controller, view, migration, test
Tampilan	Blade, component, CSS/JS, Tailwind config, build frontend
Redesign halaman warga	Blade/navigasi/komponen pada area warga, CSS/JS/Tailwind, test feature; pertahankan route/controller/policy/middleware/Form Request/lampiran/status
Konfigurasi environment	config/*.php, .env.example, dokumentasi, deployment config
Perintah/background job	app/Console/Commands, service, route cron, vercel.json, test
Notifikasi/status	migration/model, notification channel, notifier, controller/view, route, test
Checklist Sebelum Mengubah Kode
Baca AGENTS.md dan dokumen ini.
Identifikasi lapisan yang terpengaruh dan baca file terkait beserta test-nya.
Ikuti pola yang sudah ada; jangan membuat arsitektur baru tanpa kebutuhan nyata.
Pertahankan autorisasi, validasi, status transition, privacy NIK, dan batas RT/RW.
Tambahkan atau perbarui test untuk perubahan perilaku.
Jalankan test, Pint, dan build frontend sesuai dampak perubahan.
Periksa diff akhir dan jangan menyertakan .env, vendor, node_modules, public/build, log, atau data sensitif.
Jika perubahan akan masuk production, siapkan commit dan push ke branch deployment yang benar.
Pengembangan Lokal dan Presentasi
Ikuti LOCAL_DEVELOPMENT.md untuk menjalankan aplikasi lokal, menyimpan perubahan tanpa deploy, menggunakan database lokal, dan membuat video presentasi.
Perubahan lokal tidak boleh dipush atau dideploy tanpa izin eksplisit pengguna.
