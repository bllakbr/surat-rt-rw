Konteks Deployment Proyek:
1. Repository proyek ini terhubung ke akun GitHub saya sebagai sumber utama (https://github.com/bllakbr/surat-rt-rw.git).
2. Aplikasi ini sudah live di VPS dan menggunakan Cloudflare, serta sudah dikonfigurasi dengan pipeline auto-deploy yang terhubung langsung ke branch utama GitHub.
3. Setiap kali kode di-push ke branch utama GitHub, server production akan otomatis melakukan pull dan memperbarui aplikasi secara live.

Aturan Kerja untuk Agent:
- Jangan anggap perubahan lokal ini hanya untuk environment development; semua perubahan pada akhirnya akan masuk ke production.
- Pastikan setiap perubahan kode sudah dites dan tidak merusak build/runtime (zero breaking changes).
- Jaga agar file sensitif (seperti .env, kredensial database, atau API key) tetap di-ignore di .gitignore dan jangan pernah di-commit ke repository.
- Setiap kali tugas selesai dan siap tayang, bantu saya menyiapkan perintah git add, git commit (dengan pesan yang jelas), dan git push agar auto-deploy berjalan lancar.