<?php
// File koneksi database (dipakai bersama oleh folder pelanggan & admin)
// Sesuaikan jika user/password MySQL XAMPP kamu berbeda.
$host   = "localhost";
$user   = "root";
$pass   = "";
$nama_db = "toko_kue";

mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = mysqli_connect($host, $user, $pass, $nama_db);
if (!$koneksi) {
    die("Koneksi ke database gagal: " . mysqli_connect_error() . "<br>Pastikan MySQL di XAMPP sudah jalan dan database 'toko_kue' sudah diimport.");
}
mysqli_set_charset($koneksi, "utf8mb4");
date_default_timezone_set('Asia/Jakarta');

// ---------- Fungsi bantu ----------
function e($teks) { return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8'); }
function rupiah($angka) { return "Rp " . number_format((int)$angka, 0, ',', '.'); }

// Tanggal Indonesia, contoh: 11 Des 2026, 14:30
function tanggal_indo($waktu) {
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($waktu);
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y, H:i', $t);
}

// Query prepared statement singkat: ambil semua baris
function ambil_semua($koneksi, $sql, $tipe = "", $param = []) {
    $st = mysqli_prepare($koneksi, $sql);
    if (!$st) return [];
    if ($tipe !== "") mysqli_stmt_bind_param($st, $tipe, ...$param);
    mysqli_stmt_execute($st);
    $hasil = mysqli_stmt_get_result($st);
    $baris = $hasil ? mysqli_fetch_all($hasil, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($st);
    return $baris;
}
function ambil_satu($koneksi, $sql, $tipe = "", $param = []) {
    $b = ambil_semua($koneksi, $sql, $tipe, $param);
    return $b ? $b[0] : null;
}
// Jalankan INSERT/UPDATE/DELETE, kembalikan true/false
function jalankan($koneksi, $sql, $tipe = "", $param = []) {
    $st = mysqli_prepare($koneksi, $sql);
    if (!$st) return false;
    if ($tipe !== "") mysqli_stmt_bind_param($st, $tipe, ...$param);
    $ok = mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
    return $ok;
}

// Upload gambar menu -> kembalikan nama file baru, atau null kalau gagal
function upload_gambar($kolom, $prefix = 'menu_') {
    if (empty($_FILES[$kolom]['name']) || $_FILES[$kolom]['error'] !== UPLOAD_ERR_OK) return null;
    $ext = strtolower(pathinfo($_FILES[$kolom]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) return null;
    if ($_FILES[$kolom]['size'] > 5 * 1024 * 1024) return null; // maks 5 MB
    if (@getimagesize($_FILES[$kolom]['tmp_name']) === false) return null; // harus benar-benar gambar
    $nama_baru = uniqid($prefix) . '.' . $ext;
    $tujuan = __DIR__ . '/gambar/' . $nama_baru;
    return move_uploaded_file($_FILES[$kolom]['tmp_name'], $tujuan) ? $nama_baru : null;
}

// Daftar status pesanan (urutan alur)
$DAFTAR_STATUS = [
    'diterima'   => 'P.O Diterima',
    'dipanggang' => 'Sedang Dipanggang',
    'diantar'    => 'Sedang Diantar',
    'selesai'    => 'Selesai',
    'dibatalkan' => 'Dibatalkan',
];
