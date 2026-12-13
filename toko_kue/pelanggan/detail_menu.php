<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['pengguna_id'])) { header("Location: masuk.php"); exit; }
$uid = (int)$_SESSION['pengguna_id'];

$id = (int)($_GET['id'] ?? 0);
$produk = ambil_satu($koneksi, "SELECT * FROM produk WHERE id = ?", "i", [$id]);
if (!$produk) { header("Location: toko.php"); exit; }

$flash = ""; $flash_galat = false;

// Kirim ulasan (nama diambil dari akun yang login)
if (isset($_POST['kirim_ulasan'])) {
    $rating = (int)($_POST['rating_value'] ?? 0);
    $isi    = trim($_POST['isi_ulasan'] ?? '');
    if ($rating >= 1 && $rating <= 5 && $isi !== '') {
        if (jalankan($koneksi, "INSERT INTO ulasan (produk_id, pengguna_id, nama_lengkap, rating, isi_ulasan) VALUES (?,?,?,?,?)",
                     "iisis", [$id, $uid, $_SESSION['user'], $rating, $isi])) {
            header("Location: detail_menu.php?id=$id&tab=ulasan-tab&ok=1"); exit;
        }
        $flash = "Gagal menyimpan ulasan."; $flash_galat = true;
    } else {
        $flash = "Harap isi ulasan dan pilih rating bintang."; $flash_galat = true;
    }
}
if (isset($_GET['ok'])) $flash = "Terima kasih! Ulasan Anda berhasil disimpan.";

$cerita = ambil_satu($koneksi, "SELECT * FROM cerita_produk WHERE produk_id = ?", "i", [$id]) ?: [];
$varian = ambil_semua($koneksi, "SELECT * FROM varian_rasa WHERE produk_id = ? ORDER BY id", "i", [$id]);
$ulasan = ambil_semua($koneksi, "SELECT * FROM ulasan WHERE produk_id = ? ORDER BY tanggal DESC", "i", [$id]);
$rata = $ulasan ? array_sum(array_column($ulasan, 'rating')) / count($ulasan) : 0;
$gambar_besar = !empty($cerita['gambar_cerita']) ? $cerita['gambar_cerita'] : $produk['gambar'];
$tab_awal = in_array($_GET['tab'] ?? '', ['penjelasan', 'rasa', 'ulasan-tab']) ? $_GET['tab'] : 'penjelasan';
$habis = stripos($produk['stok'], 'habis') !== false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Produk - <?= e($produk['nama_produk']) ?></title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary: #ff3838;
      --primary-glow: rgba(255, 56, 56, 0.6);
      --accent: #ffcc00;
      --bg-card: rgba(15, 15, 15, 0.75);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      background-image: url('../gambar/baground_toko.jpg');
      background-attachment: fixed;
      background-size: cover;
      background-position: center;
      color: #fff;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
      padding: 40px 20px;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }

    body::before {
      content: "";
      position: fixed;
      top: 0; left: 0; width: 100%; height: 100%;
      background: linear-gradient(135deg, rgba(0,0,0,0.6) 0%, rgba(10,5,5,0.95) 100%);
      z-index: -1;
    }

    .detail-container {
      width: 100%;
      max-width: 850px;
      background: var(--bg-card);
      backdrop-filter: blur(25px);
      -webkit-backdrop-filter: blur(25px);
      border-radius: 24px;
      border: 1px solid rgba(255, 56, 56, 0.25);
      padding: 40px;
      box-shadow: 0 0 30px rgba(255, 56, 56, 0.15), 0 15px 40px rgba(0, 0, 0, 0.7);
      transition: border-color 0.4s ease, box-shadow 0.4s ease;
    }
    .detail-container:hover {
      border-color: rgba(255, 56, 56, 0.4);
      box-shadow: 0 0 40px rgba(255, 56, 56, 0.25), 0 15px 40px rgba(0, 0, 0, 0.8);
    }

    .top-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      padding-bottom: 20px;
    }

    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      color: #ccc;
      text-decoration: none;
      font-weight: 600;
      font-size: 14px;
      padding: 10px 16px;
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.05);
      transition: all 0.3s ease;
    }
    .back-btn:hover { 
      color: #fff; 
      background: rgba(255, 56, 56, 0.1);
      border-color: var(--primary);
      box-shadow: 0 0 15px var(--primary-glow);
      transform: translateX(-3px);
    }

    .product-info {
      display: flex;
      align-items: center;
      gap: 18px;
    }
    .product-info img {
      width: 55px;
      height: 55px;
      object-fit: cover;
      border-radius: 14px;
      border: 2px solid rgba(255, 56, 56, 0.3);
      box-shadow: 0 0 15px rgba(255, 56, 56, 0.2);
    }
    .product-info h2 { font-size: 20px; font-weight: 800; letter-spacing: -0.3px; }
    .product-info p { color: var(--accent); font-weight: 800; font-size: 15px; margin-top: 3px; }

    .top-navigation {
      display: flex;
      gap: 12px;
      background: rgba(0, 0, 0, 0.4);
      padding: 8px;
      border-radius: 16px;
      margin-bottom: 35px;
      border: 1px solid rgba(255, 255, 255, 0.05);
    }

    .nav-tab-btn {
      flex: 1;
      background: transparent;
      border: none;
      color: #999;
      padding: 14px;
      border-radius: 12px;
      font-family: inherit;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      transition: all 0.3s ease;
    }
    .nav-tab-btn:hover { color: #fff; background: rgba(255, 255, 255, 0.03); }
    .nav-tab-btn.active {
      background: var(--primary);
      color: #fff;
      box-shadow: 0 0 20px var(--primary-glow);
    }

    .tab-panel { display: none; animation: tabFadeIn 0.5s ease forwards; }
    .tab-panel.active { display: block; }

    @keyframes tabFadeIn {
      from { opacity: 0; transform: translateY(12px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .panel-title {
      font-size: 22px;
      font-weight: 800;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .panel-title i { color: var(--primary); text-shadow: 0 0 10px var(--primary-glow); }

    .story-section { margin-bottom: 25px; }
    .story-section h3 {
      font-size: 16px;
      font-weight: 700;
      color: var(--accent);
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .desc {
      color: #dddddd;
      line-height: 1.8;
      font-size: 15px;
      text-align: justify;
    }

    .big-img {
      width: 100%;
      max-height: 300px;
      object-fit: cover;
      border-radius: 16px;
      margin-bottom: 25px;
      border: 1px solid rgba(255, 56, 56, 0.2);
      box-shadow: 0 0 20px rgba(255, 56, 56, 0.1);
    }

    .taste-grid { 
      display: grid; 
      grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); 
      gap: 20px; 
    }
    .taste-card {
      background: rgba(20, 10, 10, 0.4);
      padding: 30px 20px;
      border-radius: 16px;
      border: 1px solid rgba(255, 255, 255, 0.04);
      text-align: center;
      transition: all 0.3s ease;
    }
    .taste-card:hover { 
      border-color: rgba(255, 56, 56, 0.4); 
      background: rgba(255, 56, 56, 0.03);
      box-shadow: 0 0 20px rgba(255, 56, 56, 0.15);
      transform: translateY(-4px);
    }
    .taste-card i { font-size: 30px; margin-bottom: 15px; }
    .taste-card h4 { font-size: 17px; font-weight: 700; margin-bottom: 10px; }
    .taste-card p { font-size: 13.5px; color: #b3b3b3; line-height: 1.6; }

    .review-form-box {
      background: rgba(0, 0, 0, 0.3);
      border: 1px solid rgba(255, 255, 255, 0.05);
      padding: 25px;
      border-radius: 18px;
      margin-bottom: 35px;
    }
    .form-group {
      margin-bottom: 15px;
    }
    .form-group label {
      display: block;
      font-size: 14px;
      font-weight: 600;
      color: #ccc;
      margin-bottom: 6px;
    }
    .form-control {
      width: 100%;
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 10px;
      padding: 12px 16px;
      color: #fff;
      font-family: inherit;
      font-size: 14px;
      transition: all 0.3s ease;
    }
    .form-control:focus {
      outline: none;
      border-color: var(--primary);
      background: rgba(255, 255, 255, 0.08);
      box-shadow: 0 0 10px rgba(255, 56, 56, 0.2);
    }
    .star-rating-input {
      display: flex;
      gap: 8px;
      font-size: 22px;
      margin-top: 5px;
    }
    .star-rating-input i {
      color: #444;
      cursor: pointer;
      transition: color 0.2s ease;
    }
    .star-rating-input i.active,
    .star-rating-input i:hover {
      color: var(--accent);
    }
    .submit-btn {
      background: var(--primary);
      color: #fff;
      border: none;
      padding: 12px 24px;
      font-weight: 700;
      border-radius: 10px;
      cursor: pointer;
      font-family: inherit;
      box-shadow: 0 0 15px var(--primary-glow);
      transition: all 0.3s ease;
    }
    .submit-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 0 22px var(--primary-glow);
    }

    .review-container {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }
    .review-card {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.04);
      padding: 20px;
      border-radius: 16px;
      animation: tabFadeIn 0.4s ease forwards;
    }
    .review-header {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
    }
    .reviewer-name { font-weight: 700; font-size: 14px; color: #fff; }
    .stars { color: var(--accent); font-size: 12px; }
    .review-text { font-size: 13.5px; color: #cccccc; line-height: 1.6; font-style: italic; }
  
    .btn-pesan-detail { margin-left:auto; background:#fff; color:#000; text-decoration:none; font-weight:800; font-size:13px; padding:10px 16px; border-radius:12px; }
    .btn-pesan-detail:hover { background: var(--accent); }
    .ringkas-rating { color: var(--accent); font-size: 13px; margin-top: 4px; }
    .pesan-flash { background: rgba(46,204,113,.15); border:1px solid #2ecc71; padding:10px 14px; border-radius:10px; margin-bottom:15px; font-size:13px; }
    .pesan-flash.galat { background: rgba(255,56,56,.15); border-color:#ff3838; }
  </style>
</head>
<body>

  <div class="detail-container">

    <div class="top-header">
      <a href="toko.php" class="back-btn"><i class="fas fa-arrow-left"></i> Kembali</a>
      <div class="product-info">
        <img src="../gambar/<?= e($produk['gambar']) ?>" alt="<?= e($produk['nama_produk']) ?>">
        <div>
          <h2><?= e($produk['nama_produk']) ?></h2>
          <p><?= rupiah($produk['harga']) ?></p>
          <?php if ($ulasan): ?><div class="ringkas-rating"><i class="fas fa-star"></i> <?= number_format($rata, 1) ?> (<?= count($ulasan) ?> ulasan)</div><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="top-navigation">
      <button class="nav-tab-btn <?= $tab_awal === 'penjelasan' ? 'active' : '' ?>" onclick="switchTab(event, 'penjelasan')">
        <i class="fas fa-file-alt"></i> Penjelasan & Sejarah
      </button>
      <button class="nav-tab-btn <?= $tab_awal === 'rasa' ? 'active' : '' ?>" onclick="switchTab(event, 'rasa')">
        <i class="fas fa-utensils"></i> Varian Rasa
      </button>
      <button class="nav-tab-btn <?= $tab_awal === 'ulasan-tab' ? 'active' : '' ?>" onclick="switchTab(event, 'ulasan-tab')">
        <i class="fas fa-comment-dots"></i> Ulasan & Rating
      </button>
    </div>

    <div class="content-body">

      <!-- TAB 1: PENJELASAN -->
      <div id="penjelasan" class="tab-panel <?= $tab_awal === 'penjelasan' ? 'active' : '' ?>">
        <div class="panel-title"><i class="fas fa-book-open"></i> Cerita di Balik Rasa</div>
        <img src="../gambar/<?= e($gambar_besar) ?>" class="big-img" alt="<?= e($produk['nama_produk']) ?>">

        <?php
        $ikon = [1 => 'fa-history', 2 => 'fa-lightbulb', 3 => 'fa-heartbeat'];
        $ada = false;
        for ($n = 1; $n <= 3; $n++):
            if (empty($cerita["sub_judul_$n"]) && empty($cerita["isi_cerita_$n"])) continue;
            $ada = true; ?>
        <div class="story-section">
          <h3><i class="fas <?= $ikon[$n] ?>"></i> <?= e($cerita["sub_judul_$n"]) ?></h3>
          <p class="desc"><?= nl2br(e($cerita["isi_cerita_$n"])) ?></p>
        </div>
        <?php endfor; ?>
        <?php if (!$ada): ?>
          <p style="color:#888; font-style:italic;"><?= e($produk['deskripsi']) ?></p>
        <?php endif; ?>

        <?php if (!$habis): ?>
          <p style="margin-top:20px"><a href="toko.php" class="btn-pesan-detail" style="margin:0">Pesan di Halaman Toko</a></p>
        <?php endif; ?>
      </div>

      <!-- TAB 2: VARIAN RASA -->
      <div id="rasa" class="tab-panel <?= $tab_awal === 'rasa' ? 'active' : '' ?>">
        <div class="panel-title"><i class="fas fa-layer-group"></i> Eksplorasi Pilihan Varian Rasa</div>
        <div class="taste-grid">
          <?php foreach ($varian as $v): ?>
          <div class="taste-card" style="border-color: <?= e($v['warna_border']) ?>; background: rgba(255,255,255,0.02);">
            <i class="<?= e($v['icon_class']) ?>" style="color: <?= e($v['warna_teks']) ?>;"></i>
            <h4 style="color: <?= e($v['warna_teks']) ?>;"><?= e($v['nama_varian']) ?></h4>
            <p><?= e($v['deskripsi_varian']) ?></p>
          </div>
          <?php endforeach; ?>
          <?php if (!$varian): ?><p style="color:#888; font-style:italic;">Belum ada informasi varian.</p><?php endif; ?>
        </div>
      </div>

      <!-- TAB 3: ULASAN & INPUT RATING -->
      <div id="ulasan-tab" class="tab-panel <?= $tab_awal === 'ulasan-tab' ? 'active' : '' ?>">
        <div class="panel-title"><i class="fas fa-pen-fancy"></i> Tulis Ulasan Anda</div>

        <?php if ($flash): ?><div class="pesan-flash <?= $flash_galat ? 'galat' : '' ?>"><?= e($flash) ?></div><?php endif; ?>

        <form action="" method="POST" class="review-form-box" onsubmit="return validasiForm()">
          <div class="form-group">
            <label>Nama</label>
            <input type="text" class="form-control" value="<?= e($_SESSION['user']) ?>" readonly>
          </div>
          <div class="form-group">
            <label>Berikan Rating</label>
            <input type="hidden" name="rating_value" id="ratingValue" value="0">
            <div class="star-rating-input" id="starInput">
              <i class="fas fa-star" onclick="setRating(1)"></i>
              <i class="fas fa-star" onclick="setRating(2)"></i>
              <i class="fas fa-star" onclick="setRating(3)"></i>
              <i class="fas fa-star" onclick="setRating(4)"></i>
              <i class="fas fa-star" onclick="setRating(5)"></i>
            </div>
          </div>
          <div class="form-group">
            <label for="reviewText">Isi Ulasan</label>
            <textarea name="isi_ulasan" id="reviewText" rows="3" class="form-control" placeholder="Bagikan pengalaman rasa kue kami..." required></textarea>
          </div>
          <button type="submit" name="kirim_ulasan" class="submit-btn">Kirim Ulasan</button>
        </form>

        <div class="panel-title" style="font-size: 18px; color: var(--accent);"><i class="fas fa-comments"></i> Ulasan Pengunjung</div>

        <div class="review-container" id="reviewContainer">
          <?php if ($ulasan): ?>
            <?php foreach ($ulasan as $row): ?>
              <div class="review-card">
                <div class="review-header">
                  <span class="reviewer-name"><?= e($row['nama_lengkap']) ?></span>
                  <span class="stars">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                      <?= $i <= $row['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star" style="color: #444;"></i>' ?>
                    <?php endfor; ?>
                  </span>
                </div>
                <p class="review-text">"<?= e($row['isi_ulasan']) ?>"</p>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p style="text-align: center; color: #888; font-style: italic;">Belum ada ulasan untuk produk ini. Jadilah yang pertama!</p>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>

  <script>
    function switchTab(evt, tabId) {
      let panels = document.getElementsByClassName("tab-panel");
      for (let i = 0; i < panels.length; i++) panels[i].classList.remove("active");
      let tabs = document.getElementsByClassName("nav-tab-btn");
      for (let i = 0; i < tabs.length; i++) tabs[i].classList.remove("active");
      document.getElementById(tabId).classList.add("active");
      evt.currentTarget.classList.add("active");
    }
    function setRating(rating) {
      document.getElementById("ratingValue").value = rating;
      let stars = document.getElementById("starInput").getElementsByTagName("i");
      for (let i = 0; i < stars.length; i++) stars[i].classList.toggle("active", i < rating);
    }
    function validasiForm() {
      if (document.getElementById("ratingValue").value == 0) {
        alert("Harap berikan rating bintang sebelum mengirim.");
        return false;
      }
      return true;
    }
  </script>

</body>
</html>
