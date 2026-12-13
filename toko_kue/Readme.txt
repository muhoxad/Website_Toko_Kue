MY TOKO KUE - PHP NATIVE (XAMPP)
================================

CARA PASANG
1. Ekstrak folder "toko_kue" ke  C:\xampp\htdocs\toko_kue
2. Nyalakan Apache + MySQL di XAMPP.
3. Buka http://localhost/phpmyadmin -> tab "SQL" -> salin semua isi file
   sql/database_toko_kue.sql -> tempel -> klik "Kirim/Go".
   (Database "toko_kue" otomatis dibuat. Setelah itu folder "sql" boleh kamu hapus.)
4. Buka http://localhost/toko_kue/  (otomatis ke halaman login)

AKUN ADMIN BAWAAN
   Nama Lengkap : admin
   Password     : admin123
   (login lewat halaman login biasa, otomatis masuk ke dasbor admin; segera ganti passwordnya)
Akun pelanggan: daftar lewat halaman "Daftar Akun Baru".

STRUKTUR
toko_kue/
  index.php            -> arahkan ke login
  koneksi.php          -> pengaturan database (dipakai pelanggan & admin)
  gambar/              -> semua gambar (gambar menu hasil upload admin juga masuk ke sini)
  sql/                 -> file SQL (hapus setelah diimport)
  pelanggan/
    masuk.php  daftar.php  keluar.php
    toko.php           -> katalog + pesan
    detail_menu.php    -> info, varian rasa, ulasan & rating (menggantikan 6 file halaman_*.php lama)
    pembayaran.php     -> alamat + metode bayar, pesanan disimpan ke database
    riwayat.php        -> lacak pesanan (status dari admin), batalkan, konfirmasi diterima
  admin/
    kerangka.php       -> penjaga login admin + menu samping (di-include semua halaman admin)
    dasbor.php  pesanan.php  menu.php  kelola_cerita.php  tampilan_rating.php  keluar.php

CATATAN PERUBAHAN PENTING
- Dulu login memakai database "daftar" dan toko memakai "toko_kue". Sekarang satu database saja: toko_kue.
- Riwayat pesanan dulu disimpan di localStorage browser; sekarang di database (tabel pesanan & detail_pesanan).
- Harga & ongkir dihitung ulang di server, tidak bisa dimanipulasi dari browser.
- Tampilan login & register tidak diubah.
