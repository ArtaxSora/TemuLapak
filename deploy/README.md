# Deployment TemuLapak

Status 24 November 2026: sudah dideploy dan diverifikasi.

- Website: https://temulapak-artax-sora.vercel.app
- Vercel: https://vercel.com/artax-sora/temulapak
- Supabase: https://supabase.com/dashboard/project/puwfivrvfhzujynbiokc
- Database dan runtime berada di Singapura. Supabase memakai paket Free, Vercel Hobby.
- 20 tabel aplikasi memiliki RLS dan tanpa akses langsung anon/authenticated.
- Data lokal tersalin: 6 pengguna, 5 tempat, 6 foto, 4 booking. Tiga foto lokal dipindahkan ke Storage. Sesi lama, cache, dan jobs tidak disalin.
- 45 tes lokal lulus (285 assertion). Tes live: login tiga peran, 8 unggahan foto, simpan listing, verifikasi admin, estimasi harian, booking, pembatalan, logout. Data tes telah dibersihkan.
- Link utama menggunakan deployment dpl_xck9Wh5iqekdrn8jWCrtbjKMgehi. Deployment awal sebelum konfigurasi database tidak dipakai lagi.
- File .env.deploy menyimpan token management lokal. File .env.deploy.runtime menyimpan konfigurasi produksi. Keduanya diabaikan Git dan upload; jangan dibagikan.
- Foto maksimal 10 MB dikirim satu per request. Foto di atas 3 MB diunggah langsung ke Supabase lewat URL bertanda tangan. Model PendingPhoto mengikat unggahan ke pemilik. Cron harian membersihkan unggahan batal.
- Perubahan lokal tidak otomatis terbit: jalankan vercel deploy --prod dari root proyek setelah pengujian. Integrasi Git belum disambungkan.

## Vercel

Gunakan preset Container dan Dockerfile.vercel. Image PHP 8.5 memuat ekstensi PostgreSQL. Web root hanya public; environment, database lokal, unggahan lokal, log, dan dependensi development dikecualikan dari build. Asset Blade sudah tersedia di public sehingga build React tidak diperlukan untuk halaman TemuLapak.

Build container PHP 8.5 sudah berhasil di Vercel. Endpoint /up dan halaman publik terverifikasi HTTP 200.

## Supabase

1. Pilih atau buat project TemuLapak; jangan menimpa project berisi data lain.
2. Gunakan transaction pooler port 6543 untuk aplikasi, SSL require, dan DB_EMULATE_PREPARES=true. Migrasi dan import memakai session pooler port 5432 atau direct connection.
3. Salin data aplikasi dari PostgreSQL lokal ke project target yang kosong, pertahankan ID dan sequence. Jangan gunakan migrate:fresh. Jangan menyalin schema internal Supabase (auth/storage), sesi aktif, cache, atau jobs lama.
4. Nonaktifkan Data API untuk tabel aplikasi atau aktifkan RLS tanpa public policies sebelum website diterbitkan. Autentikasi tetap memakai Laravel, bukan Supabase Auth.
5. Buat bucket publik lapak-photos untuk foto listing, ukuran maksimum 10 MB dan tipe image/jpeg,image/png. Gunakan service-role key di server untuk mengunggah, membuat URL unggah bertanda tangan, dan menghapus foto.
6. Pindahkan file uploads/lapak ke bucket, lalu ubah URL model FotoTempat pada database TARGET. Simpan file sumber lokal sampai verifikasi selesai. Media bawaan di public/media tetap dibundel.

## Environment

Gunakan deploy/production.env.example sebagai daftar variabel, bukan nilai siap pakai. APP_KEY harus stabil dan dibuat khusus produksi. Password database serta service-role key dimasukkan ke secret environment Vercel. Jangan memindahkan .env lokal atau kredensial demo ke repositori.

Supabase Storage dipilih hanya saat LAPAK_PHOTO_STORAGE=supabase. Local development tetap memakai direktori uploads/lapak. Koneksi DB, sesi, dan cache menggunakan environment masing-masing.

## Pemeriksaan sebelum publish

- Login pemilik/penyewa/admin, logout, dan validasi CSRF di HTTPS.
- Filter harga, tanggal, estimasi, booking dan verifikasi listing.
- Foto lama tampil; foto baru tersimpan, bisa diperiksa admin, dan dihapus.
- Total data dan ID cocok setelah import. Reset akses akun demo yang tidak dimaksudkan untuk publik.
- Pastikan URL preview tidak membocorkan .env, composer.lock, log, dan backup.
- Publish produksi setelah build dan alur aplikasi terbukti berjalan.

Referensi: https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker dan https://supabase.com/docs/guides/getting-started/quickstarts/laravel
