# Document Sharing

Aplikasi web arsip dan berbagi dokumen (surat masuk dan surat keluar) berbasis PHP dan MySQL.

**Demo statis:** https://document-sharing-demo.vercel.app (data hanya tersimpan di browser Anda, bukan versi PHP).

## Fitur

- Login dengan peran Admin dan Pengguna
- Tambah, ubah, dan hapus dokumen beserta lampiran PDF, DOC, atau DOCX
- Nomor dokumen, kategori surat (masuk/keluar), dan pengelompokan per bidang
- Ringkasan jumlah dokumen di dashboard
- Bagikan dokumen lewat link tanpa perlu login
- Kelola pengguna (khusus Admin)

## Cara menjalankan (XAMPP)

1. Pasang XAMPP (PHP 7.4 atau lebih baru).
2. Salin seluruh folder proyek ke `htdocs/document_sharing`.
3. Nyalakan Apache dan MySQL.
4. Buka phpMyAdmin, buat database `odss_db`, lalu impor `database/odss_db.sql`.
5. Buka `http://localhost/document_sharing/login.php`.

Akun awal: `admin@gmail.com` / `admin1234`. Segera ganti passwordnya lewat menu **Kelola Akun**.

Pustaka tampilan (jQuery, Font Awesome, DataTables, dan lainnya) dimuat dari CDN jsDelivr, jadi perlu koneksi internet.

Jika database Anda memakai pengaturan lain, isi variabel lingkungan `DB_HOST`, `DB_USER`, `DB_PASS`, dan `DB_NAME`.

## Mengubah nama bidang

Edit fungsi `bidang_list()` di `helpers.php`. Untuk demo statis, edit `BIDANG` di `index.html`.

## Catatan

- Database dari versi lama diperbarui otomatis (kolom `nomor` dan `bidang` ditambahkan).
- Folder `assets/uploads` dibuat otomatis. Pastikan server bisa menulis ke folder proyek.
- Jangan unggah isi `assets/uploads` ke GitHub: berisi dokumen pengguna dan kunci link berbagi.
- File `.htaccess` di folder upload hanya berlaku di Apache.
