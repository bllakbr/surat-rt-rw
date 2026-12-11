
```
## Catatan produksi — 11 Desember 2026

- Commit perbaikan NIK: `7840e32` (`Fix resident NIK validation`), dipush ke branch `deploy/vercel-supabase`.
- Deployment production paksa yang berhasil: `dpl_Ajf4mL5bxEprLd43EGvgvz9D6yW9`, URL deployment `https://surat-rt-8ye7oxe47-xblast.vercel.app`, alias production `https://surat-rt-rw.vercel.app`.
- Deployment production saat ini menggunakan Vercel dengan branch `deploy/vercel-supabase`; perubahan harus di-commit dan di-push ke branch tersebut agar deployment baru terbentuk.
- Container production menjalankan `php artisan migrate --force` saat startup. Migration memperbarui struktur database secara otomatis, tetapi tidak menghapus atau membersihkan data lama.
- Penghapusan data produksi harus dilakukan secara manual dan terkontrol. Jangan membuat migration yang menghapus akun, pengajuan, jenis surat, atau data nyata secara otomatis.
- Validasi NIK kini menerima tepat 16 digit angka. Aturan lama yang memaksakan struktur tanggal/bulan di dalam NIK telah dihapus.
- Pengaturan RT/RW production dipulihkan ke RT `005` dan RW `004`. Pengaturan tersebut harus ada agar daftar warga dan pengajuan terfilter dengan benar.
- Data uji berikut telah dihapus dari production:
  - akun `stage8-*` dan `tesakun12`;
  - surat uji tahap 8 serta surat dengan tujuan `TEST QA`;
  - jenis surat `UJI TAHAP 8 - JANGAN DIPAKAI`.
- Setelah pembersihan, data production tersisa berupa akun nyata Bilal dan Asep, dua akun pengurus, serta data surat yang bukan merupakan data uji.
- Perbaikan NIK sudah divalidasi melalui 148 tes otomatis, build frontend, dan pengujian browser production dengan `2222222222222222`.
- Pengujian browser production memastikan `2222222222222222` tersimpan tanpa error, status profil tetap **Menunggu Verifikasi**, dan akun Bilal terlihat pada scope RT `005` / RW `004`.
- Pemeriksaan database production terakhir memastikan jumlah data uji bernama `UJI TAHAP 8 - JANGAN DIPAKAI` adalah nol untuk pengajuan maupun jenis surat.
- Perubahan `.github/workflows/container-smoke.yml` dan `Dockerfile` dipisahkan dari commit perbaikan NIK dan disiapkan sebagai commit deployment terpisah.
- Jika deployment berbasis Git tidak memperbarui alias production, periksa deployment terbaru di Vercel dan lakukan deployment production ulang dari branch yang benar. Jangan mengubah database hanya untuk mengatasi cache atau versi aplikasi lama.

## Notifikasi perubahan status — 11 Desember 2026

- Menambahkan notification queued untuk email dan notifikasi in-app.
- Warga menerima pembaruan saat pengajuan diterima, perlu perbaikan, disetujui, atau ditolak.
- Pengurus pada RT/RW yang sama menerima notifikasi pengajuan baru atau pengajuan yang dikirim ulang.
- Channel dibangun melalui interface agar WhatsApp atau channel lain dapat ditambahkan tanpa mengubah logika status.
- Preferensi email dan in-app tersedia pada halaman profil.
- Lonceng menampilkan badge belum dibaca; pengguna dapat membuka daftar dan menandai satu atau semua notifikasi sebagai dibaca.
- Queue database diproses melalui cron Vercel setiap lima menit dengan `CRON_SECRET`.
- Migrasi menambah tabel `notifications` dan dua preferensi pada `users`.

## Mitigasi penggunaan storage Vercel — 11 Desember 2026

- File pengguna tetap disimpan pada Supabase S3; aplikasi tidak memakai Vercel Blob atau Image Optimization.
- Respons lampiran, KTP, dan PDF diberi header `private, no-store, max-age=0` agar tidak disimpan pada CDN.
- Cleanup unggahan sementara dijalankan setiap 15 menit dengan batas 500 file per eksekusi.
- Log production diarahkan ke stderr dan Docker image mengecualikan test, dokumentasi, serta cache lokal.
- Penggunaan `Images Storage` pada dashboard akun tetap merupakan agregat akun/tim dan harus diperiksa melalui filter proyek.
