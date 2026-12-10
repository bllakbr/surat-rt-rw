## Progres sesi — 10 Desember 2026

- Konfirmasi: branch aktif `deploy/vercel-supabase` dan sinkron dengan origin (0 commit ahead, 0 behind).
- Perubahan lokal awal hanya pengosongan catatan progres lama oleh pengguna; konten lama tidak dipulihkan.
- Pemeriksaan menemukan dashboard menghitung semua jenis surat, pilihan warga belum membatasi jenis nonaktif, dan edit pengajuan memanggil helper yang belum ada.

## Perubahan selesai

- Migration `2026_12_10_115730_extend_letter_types_and_requests.php` menambah slug unik, status aktif, template surat, field tambahan JSON, lampiran wajib JSON, data formulir JSON, dan daftar file unggahan; slug lama diisi agar baris lama tetap dapat dipakai.
- `LetterTypeSeeder` menggunakan `updateOrCreate`, mengisi sembilan nama surat resmi dalam keadaan aktif, menetapkan template/field/lampiran, serta memetakan nama lama KTP, SKCK, dan SKTM agar data pengajuan lama tetap terhubung.
- CRUD admin kini dapat menambah/mengubah dan mengaktifkan/nonaktifkan jenis, menampilkan jumlah pengajuan dan pratinjau template; penghapusan ditolak untuk jenis yang telah dipakai.
- Form warga menampilkan pilihan aktif saja, merender field dan unggahan wajib menurut jenis, memvalidasi serta menyimpan nilai/file secara server-side, dan menampilkan/mengunduh lampiran pada detail pengajuan.
- Template PDF mendukung placeholder `{{nama}}`, `{{nik}}`, `{{alamat}}`, `{{keperluan}}`, `{{nomor_surat}}`, `{{tanggal}}`; output tetap di-escape.
- Dashboard kini menghitung jenis yang aktif tanpa cache lama.

## Verifikasi

- `vendor/bin/pint --dirty --format agent` — lulus.
- `php artisan test --compact` — 61 tes, 61 lulus.
- `php artisan view:cache` — lulus.
- `npm run build` — lulus.
- `git diff --check` — lulus; branch tetap 0 commit ahead / 0 behind dari origin.
- Tidak ada commit atau push yang dilakukan.

## Menjalankan di production

Jalankan setelah versi kode baru tersedia di environment production:

```powershell
php artisan migrate --force
php artisan db:seed --class="Database\Seeders\LetterTypeSeeder" --force
```

## Commit dan push oleh pengguna

Setelah meninjau perubahan:

```powershell
git add -A
git commit -m "Add configurable letter types and dynamic requests"
git push origin deploy/vercel-supabase
```