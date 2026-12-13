<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['pengguna_id'])) {
    header("Location: masuk.php");
    exit();
}
$username = $_SESSION['user'];

// Ambil semua menu + rata-rata rating
$daftar_produk = ambil_semua($koneksi,
    "SELECT p.*, COALESCE(AVG(u.rating),0) AS rata_rating, COUNT(u.id) AS jml_ulasan
     FROM produk p LEFT JOIN ulasan u ON u.produk_id = p.id
     GROUP BY p.id ORDER BY p.id ASC");

// Data untuk JavaScript (checkout)
$data_js = [];
foreach ($daftar_produk as $p) {
    $varian = [];
    if ($p['pilih_rasa']) {
        foreach (ambil_semua($koneksi, "SELECT id, nama_varian, warna_teks FROM varian_rasa WHERE produk_id = ? ORDER BY id", "i", [$p['id']]) as $v) {
            $varian[] = ['id' => (int)$v['id'], 'nama' => $v['nama_varian'], 'warna' => $v['warna_teks']];
        }
    }
    $data_js[$p['id']] = [
        'id' => (int)$p['id'], 'nama' => $p['nama_produk'], 'harga' => (int)$p['harga'],
        'minGratis' => (int)$p['ongkir_min_qty'], 'ongkir' => (int)$p['ongkir_biaya'],
        'pilihRasa' => (bool)$p['pilih_rasa'] && count($varian) > 0, 'varian' => $varian,
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MY TOKO KUE - Premium Bakery</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary: #ff3838;
      --accent: #ffcc00;
      --success: #2ec771;
      --glass: rgba(255, 255, 255, 0.1);
    }

    * { 
      margin: 0; 
      padding: 0; 
      box-sizing: border-box; 
    }

    body {
      background-image: url('../gambar/baground_toko.jpg');
      background-attachment: fixed;
      background-size: cover;
      background-position: center;
      color: #fff;
      font-family: 'Plus Jakarta Sans', sans-serif;
      overflow-x: hidden;
    }

    body::before {
      content: "";
      position: fixed;
      top: 0; 
      left: 0; 
      width: 100%; 
      height: 100%;
      background: radial-gradient(circle, rgba(0,0,0,0.3) 0%, rgba(0,0,0,0.85) 100%);
      z-index: -1;
    }

    /* NAVBAR */
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: rgba(0, 0, 0, 0.7);
      backdrop-filter: blur(15px);
      padding: 15px 8%;
      position: sticky;
      top: 0;
      z-index: 1000;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .logo { 
      font-size: 22px; 
      font-weight: 800; 
      text-transform: uppercase; 
      letter-spacing: 1px; 
    }
    .logo span { 
      color: var(--primary); 
    }

    .nav-links { 
      display: flex; 
      align-items: center; 
      gap: 20px; 
    }
    .nav-links a { 
      text-decoration: none; 
      color: #fff; 
      font-size: 14px; 
      font-weight: 600; 
      transition: 0.3s; 
    }
    
    .user-profile {
      font-size: 14px;
      font-weight: 700;
      color: var(--accent);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .logout-btn {
      background: #fff;
      color: #000 !important;
      padding: 8px 18px;
      border-radius: 10px;
      font-weight: 800 !important;
    }

    /* HERO SECTION */
    .hero { 
      text-align: center; 
      padding: 70px 20px 30px; 
      max-width: 850px;
      margin: 0 auto;
    }
    .hero-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(255, 56, 56, 0.2);
      border: 1px solid var(--primary);
      color: #ff6b6b;
      padding: 6px 16px;
      border-radius: 30px;
      font-size: 13px;
      font-weight: 700;
      margin-bottom: 20px;
      animation: pulse 2s infinite;
    }
    .hero h1 { 
      font-size: 2.8rem; 
      font-weight: 800; 
      line-height: 1.2;
      margin-bottom: 15px; 
      letter-spacing: -0.5px;
    }
    .hero h1 span {
      color: var(--primary);
      text-shadow: 0 0 20px rgba(255, 56, 56, 0.6);
    }
    .hero h3 {
      font-size: 1.2rem;
      font-weight: 600;
      color: #f1f1f1;
      margin-bottom: 12px;
    }
    .hero p { 
      opacity: 0.85; 
      font-size: 15px;
      font-weight: 300; 
      line-height: 1.6;
      margin-bottom: 25px;
    }
    .hero-features {
      display: flex;
      justify-content: center;
      gap: 15px;
      flex-wrap: wrap;
    }
    .feature-tag {
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(5px);
      border: 1px solid rgba(255, 255, 255, 0.15);
      padding: 8px 16px;
      border-radius: 12px;
      font-size: 12px;
      font-weight: 600;
      color: var(--accent);
      display: flex;
      align-items: center;
      gap: 6px;
    }

    @keyframes pulse {
      0% { box-shadow: 0 0 0 0 rgba(255, 56, 56, 0.4); }
      70% { box-shadow: 0 0 0 10px rgba(255, 56, 56, 0); }
      100% { box-shadow: 0 0 0 0 rgba(255, 56, 56, 0); }
    }

    /* PRODUCTS GRID */
    .container {
      max-width: 1200px;
      margin: 20px auto 0;
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 30px;
      padding: 0 25px 40px;
    }

    .card {
      background: var(--glass);
      backdrop-filter: blur(10px);
      border-radius: 30px;
      overflow: hidden;
      border: 1px solid rgba(255, 255, 255, 0.1);
      transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    .card:hover { 
      transform: translateY(-10px); 
      border-color: var(--accent); 
      box-shadow: 0 20px 40px rgba(0,0,0,0.4); 
    }

    .image-container { 
      position: relative; 
      height: 220px; 
      overflow: hidden; 
    }
    .card img { 
      width: 100%; 
      height: 100%; 
      object-fit: cover; 
      transition: 0.6s; 
    }
    .card:hover img { 
      transform: scale(1.1); 
    }

    .po-badge {
      position: absolute;
      top: 15px; 
      right: 15px;
      background: var(--accent);
      color: #000;
      padding: 5px 12px;
      border-radius: 8px;
      font-size: 10px;
      font-weight: 800;
      z-index: 2;
    }

    .po-badge.tutup {
      background: var(--primary);
      color: #fff;
    }

    .best-seller-badge {
      position: absolute;
      top: 15px; 
      left: 15px;
      background: linear-gradient(45deg, #ffcc00, #ff9500);
      color: #000;
      padding: 5px 12px;
      border-radius: 8px;
      font-size: 10px;
      font-weight: 800;
      z-index: 2;
      box-shadow: 0 4px 10px rgba(0,0,0,0.3);
    }

    .card-body { 
      padding: 25px; 
    }
    .card h3 { 
      font-size: 18px; 
      font-weight: 700; 
      margin-bottom: 5px; 
      letter-spacing: 0.5px; 
    }

    .ongkir-badge {
      display: inline-block;
      background: rgba(46, 199, 113, 0.2);
      color: var(--success);
      border: 1px solid var(--success);
      font-size: 10px;
      font-weight: 800;
      padding: 3px 8px;
      border-radius: 6px;
      margin-bottom: 5px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .ongkir-note {
      font-size: 11px; 
      color: var(--accent); 
      display: block; 
      margin-bottom: 10px; 
      font-weight: 600;
    }

    .po-info {
      background: rgba(255, 204, 0, 0.1);
      border: 1px dashed var(--accent);
      padding: 10px 15px;
      border-radius: 12px;
      margin: 10px 0 15px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .po-info.tutup {
      background: rgba(255, 56, 56, 0.1);
      border: 1px dashed var(--primary);
    }

    .po-status { 
      font-size: 11px; 
      font-weight: 700; 
      color: var(--accent); 
    }

    .po-info.tutup .po-status {
      color: var(--primary);
    }

    .po-time { 
      font-size: 10px; 
      color: #bbb; 
    }

    .price { 
      font-size: 24px; 
      font-weight: 800; 
      color: #fff; 
      margin-bottom: 15px; 
      display: block; 
    }

    .btn-group { 
      display: flex; 
      gap: 10px; 
    }

    .btn-buy {
      flex: 1;
      background: #fff;
      color: #000;
      border: none;
      padding: 15px;
      border-radius: 15px;
      font-weight: 800;
      cursor: pointer;
      transition: 0.3s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      text-transform: uppercase;
      text-decoration: none;
      font-size: 13px;
    }

    .btn-buy:hover { 
      background: var(--accent); 
      color: #000; 
    }

    .btn-info {
      background: rgba(255, 255, 255, 0.1);
      color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.2);
      padding: 15px 18px;
      border-radius: 15px;
      font-weight: 700;
      cursor: pointer;
      transition: 0.3s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      text-decoration: none;
      font-size: 13px;
    }

    .btn-info:hover {
      background: rgba(255, 255, 255, 0.25);
      border-color: #fff;
    }

    .btn-buy.disabled {
      background: #444 !important;
      color: #888 !important;
      cursor: not-allowed;
      pointer-events: none;
    }

    /* MODAL CHECKOUT */
    .checkout {
      display: none; 
      position: fixed; 
      top: 0; 
      left: 0; 
      width: 100%; 
      height: 100%;
      background: rgba(0,0,0,0.9); 
      backdrop-filter: blur(10px);
      justify-content: center; 
      align-items: center; 
      z-index: 2000;
    }

    .checkout-box {
      background: #1a1a1a; 
      padding: 22px; 
      border-radius: 35px; 
      width: 92%;
      max-width: 450px; 
      text-align: center; 
      border: 1px solid rgba(255,255,255,0.1);
      max-height: 98vh; 
      overflow-y: auto;
      scrollbar-width: none;
      -ms-overflow-style: none;
    }

    .checkout-box::-webkit-scrollbar { 
      display: none; 
    }

    .main-counter-wrapper {
      display: flex;
      justify-content: center;
      margin: 15px 0 10px 0;
    }

    .main-counter {
      display: flex;
      align-items: center;
      background: #333;
      border-radius: 15px;
      overflow: hidden;
      width: 150px;
      height: 45px;
    }

    .main-counter-btn {
      background: #444;
      color: #fff;
      border: none;
      flex: 1;
      height: 100%;
      font-size: 20px;
      font-weight: 800;
      cursor: pointer;
      transition: 0.2s;
    }
    .main-counter-btn:hover { 
      background: #555; 
    }

    .main-qty {
      width: 60px;
      height: 100%;
      border: none;
      background: transparent;
      color: #fff;
      text-align: center;
      font-size: 18px;
      font-weight: 800;
      outline: none;
    }

    .flavor-section {
      text-align: left;
      margin: 10px 0 15px;
      background: rgba(255,255,255,0.03);
      padding: 12px 15px;
      border-radius: 20px;
      border: 1px solid rgba(255,255,255,0.05);
    }
    .flavor-section h4 {
      font-size: 13px;
      font-weight: 700;
      margin-bottom: 4px;
      color: #ddd;
      letter-spacing: 0.5px;
    }
    .flavor-section .flavor-hint {
      font-size: 11px;
      color: var(--accent);
      margin-bottom: 10px;
      font-weight: 500;
    }
    .flavor-list {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .flavor-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #222;
      padding: 8px 15px;
      border-radius: 14px;
    }
    .flavor-item.matcha { border-left: 4px solid #2ec771; }
    .flavor-item.redvelvet { border-left: 4px solid #ff3838; }
    .flavor-item.banana { border-left: 4px solid #ffcc00; }
    .flavor-item.chocolate { border-left: 4px solid #a020f0; }

    .flavor-title { 
      font-size: 13px; 
      font-weight: 600; 
    }
    
    .counter-input {
      display: flex;
      align-items: center;
      background: #333;
      border-radius: 8px;
      overflow: hidden;
    }
    .counter-btn {
      background: #444;
      color: #fff;
      border: none;
      width: 28px;
      height: 28px;
      font-size: 16px;
      font-weight: 700;
      cursor: pointer;
      transition: 0.2s;
    }
    .counter-btn:hover { 
      background: #555; 
    }
    .flavor-qty {
      width: 35px;
      border: none;
      background: transparent;
      color: #fff;
      text-align: center;
      font-size: 13px;
      font-weight: 700;
      outline: none;
    }

    .confirm-btn { 
      background: var(--primary); 
      color: white; 
      border: none; 
      padding: 15px; 
      border-radius: 15px; 
      width: 100%; 
      font-weight: 800; 
      cursor: pointer; 
      text-transform: uppercase; 
      letter-spacing: 0.5px;
    }
    .total-price { 
      font-size: 24px; 
      font-weight: 800; 
      color: var(--accent); 
      margin-bottom: 15px; 
    }
    
    .min-order-note { 
      font-size: 11px; 
      font-weight: 600; 
      margin-top: 5px; 
      margin-bottom: 10px; 
    }
    .ongkir-info-display { 
      font-size: 13px; 
      font-weight: 700; 
      margin-bottom: 8px; 
      display: block; 
    }

    /* FOOTER */
    .footer {
      background: rgba(0, 0, 0, 0.9);
      backdrop-filter: blur(15px);
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      padding: 40px 20px 30px;
      margin-top: 60px;
    }
    .footer-content { 
      max-width: 800px; 
      margin: 0 auto; 
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 20px;
    }
    
    .footer-address {
      background: rgba(255, 56, 56, 0.08);
      border: 1px solid var(--primary);
      padding: 20px 24px;
      border-radius: 20px;
      width: 100%;
      text-align: left;
      box-shadow: 0 0 20px rgba(255, 56, 56, 0.7);
    }
    .footer-address h4 {
      color: #ff4d4d;
      font-size: 15px;
      font-weight: 800;
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 8px;
      text-transform: uppercase;
    }
    .footer-address p {
      font-size: 13px;
      color: #ddd;
      line-height: 1.5;
    }
    .footer-contacts { 
      display: flex; 
      justify-content: center; 
      gap: 25px; 
      flex-wrap: wrap; 
    }
    .footer-item { 
      color: #e0e0e0; 
      text-decoration: none; 
      font-size: 14px; 
      font-weight: 600; 
      display: flex; 
      align-items: center; 
      gap: 8px; 
      transition: 0.3s; 
    }
    .footer-item i { 
      font-size: 18px; 
    }
    .footer-item.phone i { 
      color: var(--success); 
    }
    .footer-item.instagram i { 
      color: #f94646; 
    }
    .footer-item:hover { 
      color: var(--accent); 
    }
    .footer-copyright { 
      font-size: 12px; 
      color: #777; 
      text-align: center; 
    }
  
    .rating-kecil { font-size: 12px; color: var(--accent); margin-bottom: 6px; display:block; }
    .rating-kecil small { color:#aaa; }
    .nav-links a:hover { color: var(--accent); }
    .kosong { grid-column: 1 / -1; text-align:center; padding: 60px 20px; opacity:.7; }
  </style>
</head>
<body>

  <!-- NAVBAR -->
  <nav class="navbar">
    <div class="logo">MY TOKO <span>KUE</span></div>
    <div class="nav-links">
      <span class="user-profile"><i class="fas fa-user-circle"></i> <?= e($username) ?></span>
      <?php if ($_SESSION['peran'] === 'admin'): ?><a href="../admin/dasbor.php"><i class="fas fa-user-shield"></i> Admin</a><?php endif; ?>
      <a href="riwayat.php"><i class="fas fa-history"></i> Riwayat Pesanan</a>
      <a href="keluar.php" class="logout-btn">Keluar</a>
    </div>
  </nav>

  <!-- HERO SECTION -->
  <div class="hero">
    <div class="hero-badge">
      <i class="fas fa-fire"></i> Fresh From Oven Setiap Hari
    </div>
    <h1>
      Di Sini, Setiap Rasa Punya <span>Cerita</span>
    </h1>
    <h3>Kehangatan Oven yang Menjelma Jadi Kebahagiaan</h3>
    <p>
      Sajikan kelezatan premium untuk momen spesial Anda! Dikreasikan dengan bahan baku bermutu tinggi dan dibuat secara <strong>segar</strong> sesuai pesanan. Pilih kue favoritmu sekarang sebelum slot Pre-Order hari ini penuh!
    </p>
    <div class="hero-features">
      <div class="feature-tag"><i class="fas fa-shield-alt"></i> 100% Halal & Higienis</div>
      <div class="feature-tag"><i class="fas fa-box-open"></i> Tanpa Bahan Pengawet</div>
      <div class="feature-tag"><i class="fas fa-truck-fast"></i> Pengiriman H+1 Rapih & Aman</div>
    </div>
  </div>

  <!-- CONTAINER PRODUK -->
  <div class="container">
    <?php if (!$daftar_produk): ?>
      <div class="kosong"><i class="fas fa-cookie-bite" style="font-size:40px"></i><p style="margin-top:10px">Belum ada menu tersedia.</p></div>
    <?php endif; ?>
    <?php foreach ($daftar_produk as $row):
        $is_habis  = (stripos($row['stok'], 'habis') !== false);
        $perlu_min = ((int)$row['ongkir_min_qty'] > 0);
    ?>
    <div class="card">
      <div class="image-container">
        <?php if ($row['terlaris']): ?>
          <div class="best-seller-badge"><i class="fas fa-crown"></i> TERLARIS</div>
        <?php endif; ?>

        <?php if ($is_habis): ?>
          <div class="po-badge tutup">TUTUP</div>
        <?php else: ?>
          <div class="po-badge">BUKA</div>
        <?php endif; ?>

        <img src="../gambar/<?= e($row['gambar']) ?>" alt="<?= e($row['nama_produk']) ?>">
      </div>
      <div class="card-body">
        <h3><?= e($row['nama_produk']) ?></h3>
        <?php if ($row['jml_ulasan'] > 0): ?>
          <span class="rating-kecil"><i class="fas fa-star"></i> <?= number_format($row['rata_rating'], 1) ?> <small>(<?= (int)$row['jml_ulasan'] ?> ulasan)</small></span>
        <?php endif; ?>
        <div class="ongkir-badge">
            <i class="fas fa-truck"></i> <?= $perlu_min ? "Order " . (int)$row['ongkir_min_qty'] . " Pcs Gratis Ongkir" : "Gratis Ongkir" ?>
        </div>
        <span class="ongkir-note"><?= $perlu_min ? "*Order di bawah " . (int)$row['ongkir_min_qty'] . " Pcs dikenakan Ongkir " . rupiah($row['ongkir_biaya']) : "&nbsp;" ?></span>

        <div class="po-info <?= $is_habis ? 'tutup' : '' ?>">
          <span class="po-status"><i class="fas <?= $is_habis ? 'fa-ban' : 'fa-sync-alt fa-spin' ?>"></i> STATUS: <?= $is_habis ? 'TUTUP (HABIS)' : 'TERSEDIA' ?></span>
          <span class="po-time">Estimasi: 1 Hari</span>
        </div>

        <span class="price"><?= rupiah($row['harga']) ?></span>

        <div class="btn-group">
          <a href="detail_menu.php?id=<?= (int)$row['id'] ?>" class="btn-info" title="Lihat Info, Sejarah & Ulasan">
            <i class="fas fa-info-circle"></i> Info
          </a>

          <?php if ($is_habis): ?>
            <button class="btn-buy disabled" disabled>
              <i class="fas fa-ban"></i> TUTUP
            </button>
          <?php else: ?>
            <button class="btn-buy" onclick="checkout(<?= (int)$row['id'] ?>)">
              <i class="fas fa-shopping-cart"></i> Pesan
            </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- FOOTER -->
  <footer class="footer">
    <div class="footer-content">
      <div class="footer-address">
        <h4><i class="fas fa-map-marker-alt"></i> Lokasi Outlet Kami</h4>
        <p>
          Jl. Manglid Gg. Mesjid Al-Wasy RT 06/RW 10 No. 75<br>
          <em>(Dekat SDN 10 Margahayu, Sebelah Warung Tante Kris - Gerbang Putih)</em>
        </p>
      </div>

      <div class="footer-contacts">
        <a href="https://wa.me/6288218579845" target="_blank" class="footer-item phone">
          <i class="fas fa-phone-alt"></i> 088218579845
        </a>
        <a href="https://instagram.com/mytokokue_30" target="_blank" class="footer-item instagram">
          <i class="fab fa-instagram"></i> @mytokokue_30
        </a>
      </div>
      <p class="footer-copyright">&copy; Ada pertanyaan seputar pemesanan? Hubungi kami via WhatsApp atau Instagram!</p>
    </div>
  </footer>

  <!-- MODAL CHECKOUT -->
  <div class="checkout" id="checkout">
    <div class="checkout-box">
      <h2 id="productName" style="margin-bottom: 3px;"></h2>
      <p style="opacity: 0.6; font-size: 13px;">Produk dikirim besok (1 Hari)</p>

      <div class="main-counter-wrapper">
        <div class="main-counter">
          <button type="button" class="main-counter-btn" onclick="ubahJumlah(-1)">-</button>
          <input type="number" id="quantity" class="main-qty" value="1" readonly>
          <button type="button" class="main-counter-btn" onclick="ubahJumlah(1)">+</button>
        </div>
      </div>

      <div class="min-order-note" id="minOrderNote" style="color: var(--accent);"></div>

      <div class="flavor-section" id="flavorSection">
        <h4>Tentukan Jumlah Per Rasa:</h4>
        <div class="flavor-hint" id="flavorHint"></div>
        <div class="flavor-list" id="flavorList"></div>
      </div>

      <span class="ongkir-info-display" id="ongkirDisplay"></span>
      <div class="total-price" id="totalDisplay">Rp 0</div>

      <button type="button" class="confirm-btn" onclick="konfirmasiPesanan()">KONFIRMASI PESANAN</button>
      <p onclick="tutupCheckout()" style="margin-top:15px; cursor:pointer; opacity:0.5; font-size: 13px;">Kembali</p>
    </div>
  </div>

  <!-- Form tersembunyi: kirim pesanan ke halaman pembayaran -->
  <form id="formPesan" action="pembayaran.php" method="post" style="display:none">
    <input type="hidden" name="produk_id" id="f_produk">
    <input type="hidden" name="jumlah" id="f_jumlah">
    <input type="hidden" name="rasa" id="f_rasa">
  </form>

  <script>
  const DATA_PRODUK = <?= json_encode($data_js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  let produkAktif = null;
  let jumlahRasa = {};   // { idVarian: jumlah }
  let biayaOngkir = 0;

  function rp(n) { return "Rp " + n.toLocaleString('id-ID'); }
  function totalRasa() { return Object.values(jumlahRasa).reduce((a, b) => a + b, 0); }

  function checkout(id) {
    produkAktif = DATA_PRODUK[id];
    jumlahRasa = {};
    document.getElementById("productName").innerText = produkAktif.nama;

    const qty = document.getElementById("quantity");
    const note = document.getElementById("minOrderNote");
    qty.value = produkAktif.minGratis > 0 ? produkAktif.minGratis : 1;

    if (produkAktif.minGratis > 0) {
      note.style.display = "block";
      note.innerText = "*Pesan di bawah " + produkAktif.minGratis + " pcs dikenakan biaya ongkir " + rp(produkAktif.ongkir);
    } else {
      note.style.display = "none";
    }

    const sec = document.getElementById("flavorSection");
    const list = document.getElementById("flavorList");
    list.innerHTML = "";
    if (produkAktif.pilihRasa) {
      sec.style.display = "block";
      produkAktif.varian.forEach(v => {
        jumlahRasa[v.id] = 0;
        const item = document.createElement("div");
        item.className = "flavor-item";
        item.style.borderLeft = "4px solid " + v.warna;
        item.innerHTML = '<span class="flavor-title"></span>' +
          '<div class="counter-input">' +
          '<button type="button" class="counter-btn" data-d="-1">-</button>' +
          '<input type="number" class="flavor-qty" value="0" min="0" readonly>' +
          '<button type="button" class="counter-btn" data-d="1">+</button></div>';
        item.querySelector(".flavor-title").innerText = v.nama;
        item.querySelectorAll(".counter-btn").forEach(b => {
          b.onclick = () => ubahRasa(v.id, parseInt(b.dataset.d), item.querySelector(".flavor-qty"));
        });
        list.appendChild(item);
      });
    } else {
      sec.style.display = "none";
    }
    hitung();
    document.getElementById("checkout").style.display = "flex";
  }

  function ubahJumlah(d) {
    const qty = document.getElementById("quantity");
    const sekarang = parseInt(qty.value) || 1;
    if (d === -1) {
      if (sekarang <= 1) return;
      if (produkAktif.pilihRasa && totalRasa() > sekarang - 1) {
        alert("Kurangi jumlah varian rasa di bawah terlebih dahulu sebelum mengurangi total pesanan!");
        return;
      }
    }
    qty.value = sekarang + d;
    hitung();
  }

  function ubahRasa(id, d, input) {
    const utama = parseInt(document.getElementById("quantity").value) || 0;
    if (d === 1) {
      if (totalRasa() >= utama) {
        alert("Jumlah varian rasa sudah pas dengan total pesanan utama (" + utama + " pcs)!");
        return;
      }
      jumlahRasa[id]++;
    } else if (jumlahRasa[id] > 0) {
      jumlahRasa[id]--;
    }
    input.value = jumlahRasa[id];
    perbaruiPetunjukRasa();
  }

  function perbaruiPetunjukRasa() {
    if (!produkAktif || !produkAktif.pilihRasa) return;
    const sisa = (parseInt(document.getElementById("quantity").value) || 0) - totalRasa();
    const h = document.getElementById("flavorHint");
    if (sisa > 0) { h.innerText = "Sisa yang harus diatur: " + sisa + " pcs"; h.style.color = "#ffcc00"; }
    else if (sisa === 0) { h.innerText = "Semua kue sudah ditentukan rasanya! Sempurna. 👍"; h.style.color = "#2ec771"; }
    else { h.innerText = "Kelebihan rasa! Tolong kurangi " + Math.abs(sisa) + " pcs."; h.style.color = "#ff3838"; }
  }

  function hitung() {
    const q = parseInt(document.getElementById("quantity").value) || 0;
    const disp = document.getElementById("ongkirDisplay");
    if (produkAktif.minGratis > 0 && q < produkAktif.minGratis) {
      biayaOngkir = produkAktif.ongkir;
      disp.innerText = "+ Ongkir Pengiriman: " + rp(biayaOngkir);
      disp.style.color = "#ff3838";
    } else if (produkAktif.minGratis > 0) {
      biayaOngkir = 0;
      disp.innerText = "Ongkir Pengiriman: Gratis ✨";
      disp.style.color = "#2ec771";
    } else {
      biayaOngkir = 0;
      disp.innerText = "";
    }
    document.getElementById("totalDisplay").innerText = rp(produkAktif.harga * q + biayaOngkir);
    perbaruiPetunjukRasa();
  }

  function tutupCheckout() { document.getElementById("checkout").style.display = "none"; }

  function konfirmasiPesanan() {
    const qty = parseInt(document.getElementById("quantity").value);
    if (produkAktif.pilihRasa && totalRasa() !== qty) {
      alert("Jumlah varian rasa belum pas! Anda memesan " + qty + " pcs, tetapi baru mengatur rasa untuk " + totalRasa() + " pcs.");
      return;
    }
    document.getElementById("f_produk").value = produkAktif.id;
    document.getElementById("f_jumlah").value = qty;
    document.getElementById("f_rasa").value = JSON.stringify(jumlahRasa);
    document.getElementById("formPesan").submit();
  }
  </script>
</body>
</html>
