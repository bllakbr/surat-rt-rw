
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
