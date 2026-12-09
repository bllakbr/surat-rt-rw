# Progres Deploy Laravel ke Vercel + Supabase

Dokumen ini adalah sumber status untuk pekerjaan deploy lintas sesi. Pada awal sesi baru, baca file ini sebelum melanjutkan. Perbarui checklist hanya setelah pekerjaan atau hasilnya benar-benar dikonfirmasi.

## Status saat ini

- **Tahap aktif:** Tahap 6 — konfigurasi Supabase dan environment Production Vercel sudah disiapkan; picu dan verifikasi deployment dari branch yang benar.
- **Tahap terakhir selesai:** Tahap 5 — proyek Supabase dibuat; pengguna mengonfirmasi bucket private, S3 keys tersimpan, dan detail transaction pooler tersimpan.
- **Tahap berikutnya:** Deploy branch `deploy/vercel-supabase`, cek build/runtime, kemudian lanjutkan migrasi aman dan pembuatan admin pada Tahap 7. Jangan commit secret.
- **Batasan:** Password database dan S3 secret sempat dikirim melalui chat; keduanya hanya dimasukkan ke Vercel Production Secrets, tidak disalin ke repo/progres, dan perlu dirotasi setelah deploy. GitHub Actions run `48321443465` berhasil membangun image dan menjalankan container dengan HTTP `/up` yang lulus. Perubahan non-deployment (konfigurasi/skill agen dan penghapusan file lama) tetap tidak di-stage dan tidak di-commit. Docker Desktop/WSL lokal belum tersedia dan virtualisasi firmware terdeteksi nonaktif.
- **Tahap 6 aktif:** Project Vercel `surat-rt-rw` memakai preset Container dan Production Branch `deploy/vercel-supabase`. Environment Production sudah lengkap, termasuk DB transaction pooler, Supabase S3, dan APP_KEY; nilai sensitif disimpan sebagai Secret. `APP_URL` adalah `https://surat-rt-rw.vercel.app`. Supabase project, bucket private, S3 endpoint/region, dan transaction pooler diverifikasi di dashboard. Belum ada deployment baru dari branch yang benar. Pemilih Function Region tidak muncul pada pengaturan Vercel yang diperiksa; tidak mengaktifkan add-on berbayar.
- **Persetujuan PHP:** Disetujui pengguna; `composer.json` sudah diselaraskan ke `^8.4`.
- **Email:** Belum memilih provider. Mailer `log` tidak mengirim email reset password; provider bisa ditunda.
- **Tes PDF:** Perlu persetujuan sebelum menambahkan tes pembuatan PDF.

### Riwayat yang sudah diverifikasi

- **2026-12-09 — Tahap 1 selesai.** PHP lokal 8.4.27 dan Composer 2.11.1 tersedia; `composer check-platform-reqs --lock` berhasil. Kode dan dokumentasi resmi Vercel/Supabase diperiksa. Belum ada perubahan kode.
- **2026-12-09 — Tahap 2 selesai.** Branch lokal `deploy/vercel-supabase` dibuat. File Docker/Container, Vercel, dan `.dockerignore` disiapkan; `Caddyfile` yang sudah ada dipakai tanpa diubah. Dependensi S3 ditambahkan, requirement PHP diubah ke `^8.4` setelah disetujui, serta konfigurasi PostgreSQL/S3/proxy dan pencarian disesuaikan. Tes terfokus lulus 6/6.
- **2026-12-09 — Tahap 3 sebagian terverifikasi.** `composer install`, `composer check-platform-reqs --lock`, `composer audit`, `vendor/bin/pint --test`, `php artisan test` (31 tes), dan `npm run build` lulus. `npm ci` gagal dengan EPERM karena file native Vite sedang dikunci proses `npm run dev`; `npm install` memulihkan dependency dan build frontend lulus. Build dan boot HTTP Docker belum dijalankan karena Docker CLI tidak tersedia.
- **2026-12-09 — Validasi frontend bersih.** Proses Vite tidak lagi berjalan; `npm ci` berhasil (129 paket ditambahkan, audit npm melaporkan 0 vulnerabilities), lalu `npm run build` lulus. Seluruh pemeriksaan lokal yang tersedia lulus; Docker build dan HTTP smoke test tetap menunggu push branch agar workflow GitHub Actions berjalan.
- **2026-12-09 — Pemeriksaan Docker.** `winget` tersedia, tetapi Docker Desktop dan WSL belum terpasang, serta firmware CPU melaporkan virtualisasi nonaktif. Pengguna meminta panduan BIOS/UEFI terlebih dahulu; belum ada instalasi atau perubahan sistem yang dilakukan.
- **2026-12-09 — Alternatif Docker lokal.** Pengguna memilih GitHub Actions hosted Linux runner. Workflow `.github/workflows/container-smoke.yml` dibuat untuk membangun image dan memeriksa endpoint `/up` dengan environment palsu, tanpa kredensial eksternal. Belum dapat dieksekusi sampai branch `deploy/vercel-supabase` di-push dan workflow selesai.
- **2026-12-09 — Tahap 4 selesai.** Atas persetujuan pengguna, 16 file deployment, tes terkait, dan progres di-stage secara selektif; perubahan konfigurasi/skill agen serta penghapusan `ATURAN.md` dan `progres.md` dibiarkan tidak ter-stage. `.env` dan `database/database.sqlite` terabaikan Git; `git diff --cached --check` lulus; dua feature test terkait lulus 6/6. Commit `0f7dc46e6dbe9bceb335c6afe453a9994a3f53b5` dibuat dan branch `deploy/vercel-supabase` berhasil di-push serta terverifikasi di remote. GitHub Actions run `48321019460` terdeteksi `in_progress`; hasil container smoke test belum diketahui.
- **2026-12-09 — Perbaikan container CI.** Log run `48321019460` menunjukkan `composer install` gagal karena PHP image tidak memiliki `zip` atau `unzip`. Ekstensi `zip` ditambahkan ke daftar `install-php-extensions` di `Dockerfile`; commit `8beb67ae13d4a0e8020b79d74250122861551372` telah di-push. Run terbaru `48321443465` masih `in_progress`; build dan HTTP `/up` belum terkonfirmasi lulus.
- **2026-12-09 — Tahap 3 terverifikasi penuh.** GitHub Actions run [`48321443465`](https://github.com/bllakbr/surat-rt-rw/actions/runs/48321443465) berhasil: Docker image build dan langkah start-container/HTTP `/up` keduanya `success`. Smoke test hanya memakai environment palsu, tanpa koneksi database atau Storage sungguhan.
- **2026-12-09 — Persiapan Tahap 5.** Dokumentasi resmi Supabase terkini diperiksa: region Southeast Asia (Singapore, `ap-southeast-1`) tersedia dan region proyek tidak dapat diubah; proyek Free tercatat $0 dengan batas 2 proyek aktif dan pause setelah 1 minggu tidak aktif (periksa ulang harga/batas di dashboard sebelum membuat); bucket private adalah default; S3 access keys memberi akses penuh lintas bucket dan melewati RLS, sehingga hanya boleh dipakai server-side. Transaction pooler cocok untuk runtime serverless; ambil detail koneksi dari **Connect**, jangan menebak host/user. Lihat tautan resmi pada checklist Tahap 5.
- **2026-12-09 — Pilihan awal Tahap 5.** Pengguna memilih region Southeast Asia (Singapore, `ap-southeast-1`) dan plan Free setelah diarahkan memeriksa harga/batas terbaru. Proyek belum dibuat; jangan menandai Tahap 5 selesai sampai bucket private, kredensial S3, dan parameter koneksi tercatat aman.
- **2026-12-09 — Proyek Supabase dibuat.** Pengguna mengonfirmasi proyek sudah dibuat dan memberikan detail session pooler; nilai password tidak disalin ke progres/repo. Karena password database ditempelkan di chat, pengguna disarankan merotasinya sebelum digunakan. Status bucket private dan S3 credentials belum diketahui.
- **2026-12-09 — Bucket dan S3 dibuat.** Pengguna melaporkan bucket dan S3 sudah dibuat. Nama bucket, access model private, apakah pasangan S3 key sudah dihasilkan/disimpan, dan transaction pooler untuk runtime belum dikonfirmasi; tidak ada kredensial yang dicatat.
- **2026-12-09 — Tahap 5 diverifikasi.** Supabase project ref dan region `ap-southeast-1` dikonfirmasi di dashboard. Bucket `surat-rt-rw-attachments` terverifikasi private, batas ukuran 2 MB aktif, dan filter MIME tidak dibatasi. S3 protocol aktif dengan endpoint `https://dymmyjxmgxlikadsxleb.storage.supabase.co/storage/v1/s3`; transaction pooler menggunakan port `6543`, database `postgres`, dan username dari Connect. Jangan simpan password atau access key di dokumen.
- **2026-12-09 — Persiapan Tahap 6.** Dokumentasi Vercel terkini diperiksa: Container Runtime tersedia dalam Beta di semua plan dan menggunakan Active CPU pricing; region function baru default ke Washington, D.C. (`iad1`), sementara Singapore tersedia sebagai `sin1`. Environment variable perlu dipilih untuk environment yang sesuai dan perubahan baru berlaku setelah deployment baru.
- **2026-12-09 — Tahap 6: environment Vercel siap untuk deploy.** Project `surat-rt-rw` dibuat pada Hobby dengan preset Container. Deploy awal dari `master` gagal karena branch tersebut tidak memiliki Dockerfile; Production Branch kemudian disimpan sebagai `deploy/vercel-supabase`. Environment Production dilengkapi dengan nilai DB/S3, APP_KEY baru, password database, dan pasangan S3 access key; rahasia tidak dicatat di repo/progres. `APP_URL` menggunakan domain project Vercel yang stabil. Supabase bucket private dan endpoint/region dikonfirmasi. Pengaturan Functions tidak menampilkan pemilih region. Deployment baru dari branch yang benar belum dijalankan.
- Setup Laravel Boost juga dijalankan sesuai panduan repo; ini menambahkan dependency dev dan file aturan/skill untuk agen.
- Sebelumnya saat audit, branch aktif `master`; sekarang branch aktif lokal adalah `deploy/vercel-supabase`.
- Saat audit, worktree memuat `ATURAN.md` dan `progres.md` yang terhapus serta `Caddyfile` untracked. Jangan memulihkan dua file terhapus itu atau menimpa Caddyfile tanpa memeriksa perubahan pemiliknya. Jangan gunakan konteks VPS lama.
- Isi `.env` tidak pernah dibaca. Jangan menaruh password, API key, `APP_KEY`, atau kredensial dalam dokumen ini.

### Checklist ringkas

| Tahap | Pemilik | Status |
|---|---|---|
| 1. Audit & rencana | Asisten | Selesai |
| 2. Siapkan file pada branch lokal | Asisten | Selesai |
| 3. Tes lokal tanpa kredensial | Asisten | Selesai; tes lokal lulus, Docker image build dan HTTP `/up` lulus di GitHub Actions |
| 4. Review, commit, dan push branch | Pengguna, dipandu asisten | Selesai; commit `0f7dc46` ada di remote |
| 5. Buat proyek Supabase dan siapkan Storage/DB | Pengguna, dipandu asisten | Selesai menurut konfirmasi pengguna |
| 6. Import repo dan isi environment Vercel | Pengguna, dipandu asisten | Aktif; project/branch/environment siap, deployment belum diverifikasi |
| 7. Migrasi skema dan buat admin | Pengguna, dipandu asisten | Belum dimulai |
| 8. Deploy preview dan uji aplikasi | Pengguna, dipandu asisten | Belum dimulai |
| 9. Domain kustom (opsional) | Pengguna, dipandu asisten | Belum dimulai |

## Rincian tahapan

### Tahap 1 — Audit & rencana

- [x] Verifikasi konfigurasi aplikasi dan kebutuhan deployment.
- [x] Periksa dokumentasi resmi Container Runtime Vercel, Supabase PostgreSQL pooler, dan Supabase S3.
- [x] Catat risiko keamanan, state branch/worktree, dan file yang mungkin perlu diubah.
- [x] Dapatkan persetujuan eksplisit untuk memulai Tahap 2.
- [x] Konfirmasi perubahan `composer.json` PHP ke `^8.4` sebelum mengubahnya.
- [x] Tanyakan provider email atau tandai email sebagai ditunda — provider ditunda; mailer tetap `log`.
- [ ] Pastikan persetujuan tes PDF.

**Temuan penting:** Container Runtime Vercel berstatus Beta. Dokumentasi yang diperiksa tidak memastikan batas body request 4,5 MB secara eksplisit; upload lampiran harus diuji di preview. Supabase S3 access key melewati RLS dan hanya boleh menjadi secret server-side.

### Tahap 2 — Siapkan file pada branch lokal (asisten)

- [x] Buat branch lokal `deploy/vercel-supabase`; tidak melakukan push.
- [x] Pertahankan perubahan worktree yang sudah ada dan tidak memulihkan file lama VPS.
- [x] Siapkan `Dockerfile` berbasis FrankenPHP/PHP 8.4, `vercel.json`, dan `.dockerignore`.
- [x] Periksa dan gunakan `Caddyfile` yang sudah ada tanpa menimpanya.
- [x] Tambahkan `league/flysystem-aws-s3-v3` melalui Composer.
- [x] Selaraskan requirement PHP `composer.json` dan lock setelah mendapat persetujuan.
- [x] Sesuaikan `config/database.php` untuk PostgreSQL Supabase, SSL, dan emulate prepares transaction pooler.
- [x] Sesuaikan disk S3 di `config/filesystems.php`; operasi storage melempar dan melaporkan kegagalan.
- [x] Atur trusted proxies di `bootstrap/app.php` untuk reverse proxy Vercel.
- [x] Ganti operator pencarian `like` menjadi `ilike` pada pencarian warga/admin saja.
- [x] Perbarui `.env.example` dengan nama variabel dan placeholder aman saja; tidak ada kredensial.
- [x] Pertahankan auth Breeze, role, policy, alur aplikasi, migrations, dan SQLite tes.
- [x] Tambah tes terfokus untuk autentikasi/akses warga dan admin, pengajuan, upload/download dengan `Storage::fake`, dan perubahan status/log. Tidak menambah tes PDF karena belum disetujui.

### Tahap 3 — Tes lokal tanpa kredensial (asisten)

Jalankan dan catat hasil nyata dari:

- [x] PHP 8.4: `composer install`
- [x] `php artisan test` — 31 tes lulus.
- [x] `npm ci` — clean install lulus (129 paket; audit npm 0 vulnerabilities).
- [x] `npm run build` — lulus setelah pemulihan dependency.
- [x] `composer audit` — tidak ada advisori.
- [x] `vendor/bin/pint --test`
- [x] `docker build` — lulus di GitHub Actions hosted Linux pada run `48321443465` setelah penambahan ekstensi `zip`.
- [x] Jalankan container dengan environment palsu dan periksa HTTP `/up` — lulus di run yang sama; tidak menggunakan database/storage nyata.
- [x] Laporkan tes yang lulus, gagal, atau belum dapat dijalankan tanpa mengklaim hasil yang tidak diuji.

### Tahap 4 — Review, commit, dan push (pengguna)

- [x] Tinjau perubahan deployment dan `git diff --stat`; `git diff --check` lulus.
- [x] Pastikan branch aktif dengan `git branch --show-current` (`deploy/vercel-supabase`); `.env` dan `database/database.sqlite` terabaikan Git.
- [x] Pastikan perubahan yang akan dipublikasikan hanya yang diinginkan; konfigurasi/skill agen dan penghapusan `ATURAN.md`/`progres.md` tidak ikut.
- [x] Stage file secara selektif; `.env`, rahasia, file database lokal, dan perubahan worktree non-deployment tidak ikut.
- [x] Commit dan push branch `deploy/vercel-supabase` setelah pengguna mengizinkan asisten melakukannya; commit `0f7dc46`.
- [x] Pastikan branch yang tampil di GitHub adalah `deploy/vercel-supabase`, bukan `master`.

### Tahap 5 — Supabase: proyek, bucket, dan koneksi (pengguna, dipandu asisten)

- [x] Buat **proyek Supabase baru khusus surat-rt-rw**, terpisah dari proyek aplikasi lain — pengguna mengonfirmasi proyek sudah dibuat.
- [x] Pilih region dekat pengguna (Southeast Asia/Singapore tersedia sebagai `ap-southeast-1`; region tidak dapat diubah setelah proyek dibuat) dan periksa plan, pilihan, serta biaya yang tampil sebelum membuat proyek — pengguna sebelumnya memilih Singapore dan Free.
- [x] Buat bucket dan setup S3 — pengguna melaporkan keduanya sudah dibuat.
- [x] Pastikan bucket menggunakan access model **PRIVATE** — dashboard mengonfirmasi bucket `surat-rt-rw-attachments` private; batas ukuran 2 MB aktif dan filter MIME tidak dibatasi.
- [x] Pastikan S3 Access Key ID dan Secret Access Key sudah dibuat — pasangan key dimasukkan sebagai Vercel Production Secrets. Karena secret dikirim melalui chat, rotasi setelah deploy.
- [x] Ambil project ref, Storage region, dan S3 endpoint dari Supabase dashboard; masukkan ke Production environment Vercel tanpa mencatat key rahasia.
- [x] Dari tombol **Connect**, ambil parameter koneksi dan jangan menebak host/user; pengguna mengonfirmasi detail transaction pooler sudah disimpan:
  - Transaction pooler port `6543` untuk runtime Vercel.
  - Session pooler port `5432` untuk migrasi bila direct connection tidak dapat digunakan.
- [x] Simpan detail transaction pooler dan S3 keys di password manager/tempat aman — pengguna mengonfirmasi keduanya tersimpan; jangan kirim nilai rahasia ke chat.
- [x] Jangan mengaktifkan add-on berbayar seperti IPv4 tanpa persetujuan dan pemeriksaan biaya — tidak ada add-on yang diaktifkan.

**Dokumentasi resmi yang diperiksa 2026-12-09:**
[Regions](https://supabase.com/docs/guides/platform/regions) ·
[Pricing](https://supabase.com/pricing) ·
[Storage buckets](https://supabase.com/docs/guides/storage/buckets/fundamentals) ·
[S3 authentication](https://supabase.com/docs/guides/storage/s3/authentication) ·
[Postgres connections and pooler](https://supabase.com/docs/guides/database/connecting-to-postgres#connection-pooler).

### Tahap 6 — Vercel: import dan environment (pengguna, dipandu asisten)

- [x] Import repo `bllakbr/surat-rt-rw` dari GitHub.
- [x] Atur branch `deploy/vercel-supabase` sebagai Production Branch.
- [x] Pilih Framework Preset **Container**. Container Runtime berstatus Beta dan menggunakan Active CPU pricing; project dibuat pada Hobby.
- [ ] Di **Settings → Functions**, pilih region dekat Supabase jika tersedia. Singapore adalah `sin1`; panel yang diperiksa tidak menampilkan pemilih region, sehingga konfigurasi dibiarkan pada default.
- [x] Isi environment variables berikut di Vercel untuk Production. Nilai rahasia hanya dimasukkan langsung di dashboard.

| Nama | Nilai / placeholder | Sumber | Wajib |
|---|---|---|---|
| `APP_NAME` | `Surat RT/RW` | Nama aplikasi | Ya |
| `APP_ENV` | `production` | Nilai tetap | Ya |
| `APP_DEBUG` | `false` | Nilai tetap | Ya |
| `APP_URL` | `https://surat-rt-rw.vercel.app` | Domain project Vercel | Ya |
| `APP_KEY` | `<secret baru>` | Dibuat dengan CSPRNG dan disimpan sebagai Vercel Secret | Ya |
| `LOG_CHANNEL` | `stderr` | Nilai runtime container | Ya |
| `DB_CONNECTION` | `pgsql` | Nilai tetap | Ya |
| `DB_HOST` | `aws-0-ap-southeast-1.pooler.supabase.com` | Supabase → Connect, transaction pooler | Ya |
| `DB_PORT` | `6543` | Transaction pooler | Ya |
| `DB_DATABASE` | `postgres` | Supabase → Connect | Ya |
| `DB_USERNAME` | `<username transaction pooler>` | Supabase → Connect | Ya |
| `DB_PASSWORD` | `<password database>` | Saat membuat proyek Supabase | Ya |
| `DB_SSLMODE` | `require` | Nilai koneksi aman | Ya |
| `SESSION_DRIVER` | `database` | Nilai tetap | Ya |
| `CACHE_STORE` | `database` | Nilai tetap | Ya |
| `QUEUE_CONNECTION` | `sync` | Nilai runtime | Ya |
| `FILESYSTEM_DISK` | `s3` | Nilai tetap | Ya |
| `AWS_ACCESS_KEY_ID` | `<secret access key ID>` | Supabase Storage S3 settings | Ya |
| `AWS_SECRET_ACCESS_KEY` | `<secret access key>` | Supabase Storage S3 settings | Ya |
| `AWS_DEFAULT_REGION` | `ap-southeast-1` | Supabase Storage S3 settings | Ya |
| `AWS_BUCKET` | `surat-rt-rw-attachments` | Supabase Storage | Ya |
| `AWS_ENDPOINT` | `https://dymmyjxmgxlikadsxleb.storage.supabase.co/storage/v1/s3` | Supabase Storage S3 settings | Ya |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `true` | Nilai konfigurasi S3 | Ya |
| `MAIL_MAILER` dan variabel `MAIL_*` | Nilai provider; atau `log` bila ditunda | Provider email | Wajib untuk mengirim undangan pengurus dan email reset |
| `ADMIN_EMAIL` | `<email super admin>` | Akun yang dibuat oleh `AdminSeeder` | Ya untuk seeding admin |
| `SEED_ADMIN_PASSWORD` | `<password awal minimal 16 karakter>` | Rahasia akun super admin | Ya untuk seeding admin |

- [x] Set nilai rahasia sebagai **Secret** untuk environment **Production**.
- [x] Jangan beri awalan `NEXT_PUBLIC_`/`VITE_` pada rahasia; DB/storage credentials dan APP_KEY tidak diekspos ke browser.
- [x] Ingat perubahan environment berlaku untuk deployment berikutnya; deploy baru dari branch yang benar masih harus dipicu dan diverifikasi.

**Dokumentasi resmi Vercel yang diperiksa 2026-12-09:**
[Git deployments](https://vercel.com/docs/git) ·
[Container Runtime](https://vercel.com/docs/functions/runtimes/container) ·
[Environment variables](https://vercel.com/docs/environment-variables) ·
[Managing environment variables](https://vercel.com/docs/environment-variables/managing-environment-variables) ·
[Function regions](https://vercel.com/docs/functions/configuring-functions/region) ·
[Region list](https://vercel.com/docs/regions).

### Tahap 7 — Migrasi skema dan akun admin (pengguna, dipandu asisten)

- [ ] Buat file environment migrasi sementara yang tidak di-commit dan menggunakan **session pooler port 5432** (atau direct sesuai konektivitas yang tersedia).
- [ ] Verifikasi file sementara diabaikan Git dan tidak berisi nilai yang dibagikan ke chat.
- [ ] Jalankan hanya `php artisan migrate --env=migrate --force` (sesuaikan sintaks `--env` dengan perintah yang dipandu).
- [ ] Jangan jalankan `migrate:fresh`, `db:wipe`, atau seeder demo pada database ini.
- [ ] Isi `ADMIN_EMAIL` dan `SEED_ADMIN_PASSWORD` secara privat; `SEED_ADMIN_EMAIL` masih didukung sebagai fallback.
- [ ] Jalankan hanya `AdminSeeder`, bukan seeder demo.
- [ ] Hapus file environment sementara setelah migrasi dan seeding terverifikasi.
- [ ] Jika PHP 8.4 tidak tersedia lokal, gunakan Docker dengan image PHP 8.4 tanpa memasukkan kredensial ke image atau command yang tersimpan.

### Tahap 8 — Deploy preview dan uji (pengguna, dipandu asisten)

- [ ] Picu deployment preview dan tinjau Build Logs serta Runtime Logs.
- [ ] Uji login admin; pendaftaran/login warga; lengkapi profil; buat pengajuan dengan lampiran.
- [ ] Uji unduh lampiran melalui aplikasi dan pastikan bucket/object tidak terbuka langsung tanpa autentikasi.
- [ ] Uji status `diajukan` → `diverifikasi` → `disetujui`, log status, dan unduh PDF.
- [ ] Pastikan anonim dan warga lain tidak dapat membuka lampiran/PDF milik warga lain.
- [ ] Uji unggah lampiran 2 MB dan batas request di deployment yang sebenarnya.
- [ ] Laporkan error/log secara redacted; jangan mengirim token, password, data NIK, alamat, atau dokumen warga ke chat.
- [ ] Tandai tahap berhasil hanya setelah pengguna melaporkan hasil uji. Jangan klaim deploy sukses sebelumnya.

### Tahap 9 — Domain kustom (opsional, pengguna dipandu asisten)

- [ ] Tambahkan domain di Vercel dan ikuti nilai DNS yang ditampilkan dashboard.
- [ ] Pengguna mengubah DNS sendiri setelah memeriksa dampak dan registrar.
- [ ] Perbarui `APP_URL` ke `https://<domain-kustom>` dan redeploy.
- [ ] Pastikan HTTPS, URL redirect, dan cookie secure bekerja benar.

## Aturan memperbarui progres

1. Jangan tandai tahap pengguna selesai sampai pengguna mengonfirmasi hasilnya.
2. Pada setiap perubahan progres, catat tanggal, tindakan, hasil verifikasi, dan penghambat; jangan mencatat secret.
3. Pertahankan pola satu tahap per balasan dan tunggu pengguna menyatakan tahap selesai atau mengirim error sebelum memandu tahap dashboard berikutnya.
4. Sebelum instruksi klik dashboard Vercel/Supabase, cek dokumentasi resmi terbaru karena nama menu dapat berubah.
