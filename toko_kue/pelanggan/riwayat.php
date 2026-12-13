<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['pengguna_id'])) { header("Location: masuk.php"); exit; }
$uid = (int)$_SESSION['pengguna_id'];
$nama_user = $_SESSION['user'];
$nomor_owner = "6288218579845";

// Aksi pelanggan: batalkan pesanan (hanya saat masih "diterima") / konfirmasi pesanan sudah tiba
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'], $_POST['id'])) {
    $id = (int)$_POST['id'];
    if ($_POST['aksi'] === 'batal') {
        jalankan($koneksi, "UPDATE pesanan SET status='dibatalkan' WHERE id=? AND pengguna_id=? AND status='diterima'", "ii", [$id, $uid]);
    } elseif ($_POST['aksi'] === 'terima') {
        jalankan($koneksi, "UPDATE pesanan SET status='selesai' WHERE id=? AND pengguna_id=? AND status='diantar'", "ii", [$id, $uid]);
    }
    header("Location: riwayat.php"); exit;
}

$daftar = ambil_semua($koneksi, "SELECT * FROM pesanan WHERE pengguna_id = ? ORDER BY id DESC", "i", [$uid]);
$item_per_pesanan = [];
foreach ($daftar as $ps) {
    $item_per_pesanan[$ps['id']] = ambil_semua($koneksi, "SELECT * FROM detail_pesanan WHERE pesanan_id = ?", "i", [$ps['id']]);
}

// Pesanan yang baru saja dibuat (untuk banner + tombol kirim WhatsApp)
$baru = null;
if (!empty($_GET['baru'])) {
    foreach ($daftar as $ps) if ($ps['kode_pesanan'] === $_GET['baru']) $baru = $ps;
}
function teks_wa_pesanan($ps, $items) {
    $t = "*PESANAN BARU - MY TOKO KUE*\n----------------------------------\n";
    foreach ($items as $it) {
        $t .= "🍰 *Produk:* {$it['nama_produk']} x {$it['jumlah']} pcs\n";
        if ($it['rasa'] !== 'Original/Default') $t .= "🔍 *Rasa:* {$it['rasa']}\n";
    }
    $t .= "🧾 *ID Pesanan:* {$ps['kode_pesanan']}\n💳 *Metode:* {$ps['metode_pembayaran']}\n💰 *Total:* " . rupiah($ps['total']) .
          "\n----------------------------------\n📍 *Alamat Pengiriman:*\n{$ps['alamat']}\n----------------------------------\nMohon segera diproses, ya!";
    return $t;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat P.O & Lacak Pengantaran - MY TOKO KUE</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary-red: #bd1111;
      --secondary-red: #ff3838;
      --accent-yellow: #ffcc00;
      --success-green: #2ecc71;
      --dark-card: rgba(18, 18, 18, 0.85);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      background-image: url("../gambar/riwayatmerah.jpg");
      background-repeat: no-repeat;
      background-position: center;
      background-attachment: fixed;
      background-size: cover;
      color: #fff;
      font-family: 'Inter', sans-serif;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      padding-bottom: 50px;
    }

    body::before {
      content: "";
      position: fixed;
      top: 0; left: 0; width: 100%; height: 100%;
      background: radial-gradient(circle, rgba(0,0,0,0.4) 0%, rgba(0,0,0,0.85) 100%);
      z-index: -1;
    }

    /* Navbar */
    .navbar {
      display: flex;
      justify-content: space-between;
      background-color: rgba(0, 0, 0, 0.85);
      backdrop-filter: blur(12px);
      padding: 15px 8%;
      align-items: center;
      position: sticky;
      top: 0;
      z-index: 100;
      border-bottom: 2px solid var(--primary-red);
    }

    .navbar .logo { font-size: 20px; font-weight: 800; letter-spacing: 1px; color: #fff; }
    .navbar .logo span { color: var(--secondary-red); }

    .nav-links a {
      margin-left: 20px;
      text-decoration: none;
      font-size: 14px;
      color: #ddd;
      transition: 0.3s;
      font-weight: 600;
    }
    .nav-links a:hover { color: #fff; }

    /* Main Container */
    .main-container {
      max-width: 850px;
      margin: 40px auto 0 auto;
      width: 90%;
      flex: 1;
    }

    .page-title {
      text-align: center;
      color: var(--accent-yellow);
      font-size: 24px;
      font-weight: 800;
      margin-bottom: 30px;
      text-transform: uppercase;
      letter-spacing: 1px;
      text-shadow: 0 0 15px rgba(255, 204, 0, 0.3);
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
    }

    /* Kartu Pesanan */
    .order-card-item {
      background: var(--dark-card);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border-radius: 24px;
      border: 1px solid rgba(255, 56, 56, 0.3);
      padding: 35px;
      margin-bottom: 35px;
      box-shadow: 0 0 30px rgba(255, 0, 0, 0.2), 0 15px 35px rgba(0, 0, 0, 0.8);
      transition: transform 0.3s ease, border-color 0.3s ease;
    }

    .order-card-item:hover {
      border-color: rgba(255, 56, 56, 0.5);
      transform: translateY(-3px);
    }

    .header-order {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      padding-bottom: 20px;
      margin-bottom: 25px;
      flex-wrap: wrap;
      gap: 15px;
    }

    .order-id-box h2 { font-size: 20px; font-weight: 800; color: #fff; }
    .order-id-box p { font-size: 13px; color: #aaa; margin-top: 4px; }

    .status-badge {
      background: rgba(255, 204, 0, 0.15);
      border: 1px solid var(--accent-yellow);
      color: var(--accent-yellow);
      padding: 8px 16px;
      border-radius: 20px;
      font-size: 12.5px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .po-tag {
      display: inline-block;
      background: var(--primary-red);
      color: #fff;
      font-size: 11px;
      font-weight: 800;
      padding: 3px 10px;
      border-radius: 6px;
      text-transform: uppercase;
      margin-bottom: 6px;
    }

    /* Stepper Tracking */
    .tracking-title {
      font-size: 15px;
      font-weight: 700;
      margin-bottom: 25px;
      color: var(--accent-yellow);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .stepper {
      display: flex;
      justify-content: space-between;
      position: relative;
      margin-bottom: 35px;
    }

    .stepper::before {
      content: "";
      position: absolute;
      top: 20px;
      left: 10%;
      right: 10%;
      height: 4px;
      background: rgba(255, 255, 255, 0.1);
      z-index: 1;
    }

    .stepper-progress {
      position: absolute;
      top: 20px;
      left: 10%;
      height: 4px;
      background: linear-gradient(90deg, var(--secondary-red), var(--accent-yellow));
      z-index: 1;
      transition: width 0.5s ease;
    }

    .step-item {
      position: relative;
      z-index: 2;
      text-align: center;
      flex: 1;
    }

    .step-icon {
      width: 42px;
      height: 42px;
      border-radius: 50%;
      background: #222;
      border: 2px solid #555;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 10px;
      color: #888;
      font-size: 15px;
      transition: all 0.3s ease;
    }

    .step-item.completed .step-icon {
      background: var(--secondary-red);
      border-color: var(--secondary-red);
      color: #fff;
      box-shadow: 0 0 15px rgba(255, 56, 56, 0.6);
    }

    .step-item.active .step-icon {
      background: var(--accent-yellow);
      border-color: var(--accent-yellow);
      color: #000;
      box-shadow: 0 0 20px rgba(255, 204, 0, 0.8);
      animation: pulse 1.5s infinite;
    }

    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.1); }
      100% { transform: scale(1); }
    }

    .step-label { font-size: 12px; font-weight: 700; color: #aaa; }
    .step-sublabel { font-size: 10px; color: #777; margin-top: 2px; }
    .step-item.active .step-label,
    .step-item.completed .step-label { color: #fff; }

    /* Ringkasan Informasi */
    .info-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 15px;
    }

    .info-box {
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 16px;
      padding: 18px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .info-box h4 {
      font-size: 13.5px;
      color: var(--accent-yellow);
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .info-box p {
      font-size: 13px;
      color: #ddd;
      line-height: 1.6;
    }

    .delivery-schedule {
      background: rgba(255, 204, 0, 0.08);
      border: 1px solid rgba(255, 204, 0, 0.3);
      border-radius: 12px;
      padding: 12px;
      margin-top: 10px;
      margin-bottom: 15px;
    }

    .delivery-schedule div {
      font-size: 11px;
      color: var(--accent-yellow);
      font-weight: 700;
    }

    .delivery-schedule span {
      font-size: 13.5px;
      color: #fff;
      font-weight: 800;
    }

    /* Tombol Hubungi Owner WA */
    .btn-contact-owner {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      background: #25d366;
      color: #fff;
      padding: 10px 16px;
      border-radius: 12px;
      text-decoration: none;
      font-size: 12.5px;
      font-weight: 700;
      transition: all 0.3s ease;
      box-shadow: 0 4px 12px rgba(37, 211, 102, 0.3);
      border: none;
      cursor: pointer;
    }

    .btn-contact-owner:hover {
      background: #20ba5a;
      transform: translateY(-2px);
      box-shadow: 0 6px 18px rgba(37, 211, 102, 0.5);
    }

    .no-data {
      text-align: center;
      padding: 50px 20px;
      background: var(--dark-card);
      border-radius: 24px;
      border: 1px solid rgba(255, 56, 56, 0.3);
    }
    .no-data i { font-size: 60px; color: #555; margin-bottom: 20px; }
    .no-data h3 { font-size: 20px; color: #aaa; margin-bottom: 10px; }
    .btn-shop {
      display: inline-block;
      margin-top: 15px;
      background: var(--secondary-red);
      color: #fff;
      padding: 12px 25px;
      border-radius: 12px;
      text-decoration: none;
      font-weight: 700;
      box-shadow: 0 0 15px rgba(255, 56, 56, 0.4);
    }

    .back-link {
      display: block;
      text-align: center;
      margin-top: 30px;
      color: #aaa;
      text-decoration: none;
      font-size: 14px;
      font-weight: 600;
      transition: 0.3s;
    }
    .back-link:hover { color: #fff; }
  
    .status-badge.batal { background: rgba(255,56,56,.15); border-color: var(--secondary-red); color: #ff7b7b; }
    .status-badge.selesai { background: rgba(46,204,113,.15); border-color: var(--success-green); color: var(--success-green); }
    .banner-sukses { background: rgba(46,204,113,.15); border: 1px solid var(--success-green); border-radius: 16px; padding: 18px 22px; margin-bottom: 25px; font-size: 14px; line-height: 1.6; }
    .banner-sukses strong { color: var(--success-green); }
    .kurir-box { background: rgba(37,211,102,.08); border: 1px solid rgba(37,211,102,.35); border-radius: 12px; padding: 10px 12px; margin-top: 10px; font-size: 12.5px; }
    .aksi-bar { display:flex; gap:10px; flex-wrap:wrap; margin-top: 22px; padding-top: 18px; border-top: 1px solid rgba(255,255,255,.08); }
    .btn-aksi { border:none; cursor:pointer; padding: 10px 16px; border-radius: 12px; font-size: 12.5px; font-weight: 700; font-family: inherit; text-decoration:none; display:inline-flex; align-items:center; gap:8px; }
    .btn-terima { background: var(--success-green); color:#fff; }
    .btn-batal { background: transparent; color:#ff7b7b; border:1px solid #ff7b7b; }
    .btn-ulas { background: var(--accent-yellow); color:#000; }
    .item-baris { padding: 4px 0; font-size: 13px; color:#ddd; }
  </style>
</head>
<body>

  <nav class="navbar">
    <div class="logo">MY<span> TOKO KUE</span></div>
    <div class="nav-links">
      <a href="toko.php">Home</a>
      <a href="riwayat.php" style="color: var(--accent-yellow);">Riwayat P.O</a>
      <a href="keluar.php" style="color: #ffeb3b; border: 1px solid #ffeb3b; padding: 5px 15px; border-radius: 20px;">Logout</a>
    </div>
  </nav>

  <div class="main-container" id="contentArea">
<?php if ($baru): ?>
    <div class="banner-sukses">
      <strong><i class="fas fa-check-circle"></i> Pesanan berhasil dibuat!</strong><br>
      ID pesanan kamu <b><?= e($baru['kode_pesanan']) ?></b>. Pesanan sudah tercatat di sistem toko. Agar lebih cepat diproses, kamu juga bisa mengirim rincian pesanan ke WhatsApp owner:<br>
      <a class="btn-contact-owner" style="margin-top:10px" target="_blank"
         href="https://wa.me/<?= $nomor_owner ?>?text=<?= rawurlencode(teks_wa_pesanan($baru, $item_per_pesanan[$baru['id']])) ?>">
        <i class="fab fa-whatsapp" style="font-size:16px;"></i> Kirim ke WhatsApp Owner</a>
    </div>
<?php endif; ?>

<?php if ($daftar): ?>
    <div class="page-title"><i class="fas fa-history"></i> Riwayat Pesanan Pre-Order (<?= e($nama_user) ?>)</div>

  <?php foreach ($daftar as $no => $ps):
      $st = $ps['status'];
      $nomor_urut = count($daftar) - $no;
      $langkah = ['diterima' => 1, 'dipanggang' => 2, 'diantar' => 3, 'selesai' => 4][$st] ?? 0;
      $lebar = [0 => '0%', 1 => '0%', 2 => '33%', 3 => '66%', 4 => '100%'][$langkah];
      $teks_status = [
          'diterima' => 'P.O Diterima - Menunggu Diproses',
          'dipanggang' => 'Sedang Dipanggang (Fresh Oven)',
          'diantar' => 'Kue Siap - Dalam Pengantaran Kurir',
          'selesai' => 'Pesanan P.O Telah Diterima',
          'dibatalkan' => 'Pesanan Dibatalkan',
      ][$st];
      $kelas_badge = $st === 'dibatalkan' ? 'batal' : ($st === 'selesai' ? 'selesai' : '');
      $ikon_status = ['diterima' => 'fa-file-invoice', 'dipanggang' => 'fa-fire', 'diantar' => 'fa-motorcycle', 'selesai' => 'fa-check-circle', 'dibatalkan' => 'fa-ban'][$st];
      $langkah_kelas = function($n) use ($langkah, $st) {
          if ($st === 'selesai') return 'completed';
          return $n < $langkah ? 'completed' : ($n === $langkah ? 'active' : '');
      };
      $estimasi = date('l, j F Y', strtotime($ps['dibuat'] . ' +1 day'));
      $hari = ['Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu','Sunday'=>'Minggu'];
      $bln = ['January'=>'Januari','February'=>'Februari','March'=>'Maret','April'=>'April','May'=>'Mei','June'=>'Juni','July'=>'Juli','August'=>'Agustus','September'=>'September','October'=>'Oktober','November'=>'November','December'=>'Desember'];
      $estimasi = strtr($estimasi, $hari + $bln);
      $items = $item_per_pesanan[$ps['id']];
      $pesan_tanya = "Halo Owner My Toko Kue, saya ($nama_user) ingin bertanya terkait status pesanan saya:\n\n📌 *ID Pesanan:* {$ps['kode_pesanan']}\n💰 *Total:* " . rupiah($ps['total']) . "\n\nMohon infonya ya, terima kasih!";
  ?>
    <div class="order-card-item">
      <div class="header-order">
        <div class="order-id-box">
          <span class="po-tag"><i class="fas fa-clock"></i> Pesanan P.O #<?= $nomor_urut ?></span>
          <h2>ID Pesanan: <?= e($ps['kode_pesanan']) ?></h2>
          <p><i class="far fa-calendar-alt"></i> Tanggal Pesan: <?= e(tanggal_indo($ps['dibuat'])) ?></p>
        </div>
        <div class="status-badge <?= $kelas_badge ?>">
          <i class="fas <?= $ikon_status ?>"></i> <?= e($teks_status) ?>
        </div>
      </div>

<?php if ($st !== 'dibatalkan'): ?>
      <div class="tracking-title"><i class="fas fa-truck-loading"></i> Status Alur Pre-Order (H+1)</div>
      <div class="stepper">
        <div class="stepper-progress" style="width: <?= $lebar ?>;"></div>
        <div class="step-item <?= $langkah_kelas(1) ?>">
          <div class="step-icon"><i class="fas fa-file-invoice"></i></div>
          <div class="step-label">P.O Diterima</div>
          <div class="step-sublabel">Hari ini</div>
        </div>
        <div class="step-item <?= $langkah_kelas(2) ?>">
          <div class="step-icon"><i class="fas fa-fire"></i></div>
          <div class="step-label">Fresh Oven</div>
          <div class="step-sublabel">Besok Pagi</div>
        </div>
        <div class="step-item <?= $langkah_kelas(3) ?>">
          <div class="step-icon"><i class="fas fa-motorcycle"></i></div>
          <div class="step-label">Pengiriman</div>
          <div class="step-sublabel">Besok Siang</div>
        </div>
        <div class="step-item <?= $langkah_kelas(4) ?>">
          <div class="step-icon"><i class="fas fa-check-circle"></i></div>
          <div class="step-label">Selesai</div>
          <div class="step-sublabel">Tiba di Lokasi</div>
        </div>
      </div>
<?php endif; ?>

      <div class="info-grid">
        <div class="info-box">
          <div>
            <h4><i class="fas fa-cookie-bite"></i> Rincian Pesanan</h4>
            <?php foreach ($items as $it): ?>
              <div class="item-baris">
                <strong><?= e($it['nama_produk']) ?></strong> &times; <?= (int)$it['jumlah'] ?> pcs
                <?php if ($it['rasa'] !== 'Original/Default'): ?><br><span style="color:#aaa">Rasa: <?= e($it['rasa']) ?></span><?php endif; ?>
              </div>
            <?php endforeach; ?>
            <p style="margin-top:8px"><strong>Ongkir:</strong> <?= $ps['ongkir'] > 0 ? rupiah($ps['ongkir']) : 'Gratis' ?></p>
            <p><strong>Metode Pembayaran:</strong> <?= e($ps['metode_pembayaran']) ?></p>
          </div>
          <p style="margin-top: 12px; color: var(--accent-yellow); font-size: 15px; font-weight: 800;">
            Total: <?= rupiah($ps['total']) ?>
          </p>
        </div>

        <div class="info-box">
          <div>
            <h4><i class="fas fa-map-marker-alt"></i> Alamat & Jadwal Tiba</h4>
            <p><strong>Tujuan:</strong><br><?= nl2br(e($ps['alamat'])) ?></p>

            <?php if ($st !== 'dibatalkan' && $st !== 'selesai'): ?>
            <div class="delivery-schedule">
              <div><i class="fas fa-calendar-check"></i> ESTIMASI PENGANTARAN P.O:</div>
              <span><?= e($estimasi) ?></span>
              <p style="font-size: 10.5px; color: #ddd; margin-top: 2px;">(Sesuai antrean pemanggangan fresh oven)</p>
            </div>
            <?php endif; ?>

            <?php if ($st === 'diantar' && $ps['nama_kurir']): ?>
            <div class="kurir-box">
              <i class="fas fa-motorcycle"></i> Kurir: <b><?= e($ps['nama_kurir']) ?></b>
              <?php if ($ps['no_kurir']): ?> &middot; <a style="color:#25d366" target="_blank" href="https://wa.me/<?= e(preg_replace('/^0/', '62', preg_replace('/\D/', '', $ps['no_kurir']))) ?>"><?= e($ps['no_kurir']) ?></a><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if ($ps['catatan_admin']): ?>
              <p style="margin-top:10px; font-size:12px; color:#ffcc00"><i class="fas fa-comment-dots"></i> Catatan toko: <?= e($ps['catatan_admin']) ?></p>
            <?php endif; ?>
          </div>

          <a href="https://wa.me/<?= $nomor_owner ?>?text=<?= rawurlencode($pesan_tanya) ?>" target="_blank" class="btn-contact-owner" style="margin-top:14px">
            <i class="fab fa-whatsapp" style="font-size: 16px;"></i> Hubungi Owner
          </a>
        </div>
      </div>

<?php if ($st === 'diterima' || $st === 'diantar' || ($st === 'selesai' && $items && $items[0]['produk_id'])): ?>
      <div class="aksi-bar">
        <?php if ($st === 'diantar'): ?>
          <form method="post" onsubmit="return confirm('Pesanan sudah kamu terima?')">
            <input type="hidden" name="id" value="<?= (int)$ps['id'] ?>"><input type="hidden" name="aksi" value="terima">
            <button class="btn-aksi btn-terima"><i class="fas fa-check"></i> Pesanan Sudah Saya Terima</button>
          </form>
        <?php endif; ?>
        <?php if ($st === 'diterima'): ?>
          <form method="post" onsubmit="return confirm('Yakin batalkan pesanan ini?')">
            <input type="hidden" name="id" value="<?= (int)$ps['id'] ?>"><input type="hidden" name="aksi" value="batal">
            <button class="btn-aksi btn-batal"><i class="fas fa-times"></i> Batalkan Pesanan</button>
          </form>
        <?php endif; ?>
        <?php if ($st === 'selesai' && $items && $items[0]['produk_id']): ?>
          <a class="btn-aksi btn-ulas" href="detail_menu.php?id=<?= (int)$items[0]['produk_id'] ?>&tab=ulasan-tab"><i class="fas fa-star"></i> Beri Ulasan & Rating</a>
        <?php endif; ?>
      </div>
<?php endif; ?>
    </div>
  <?php endforeach; ?>

    <a href="toko.php" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke Katalog Toko</a>

<?php else: ?>
    <div class="no-data">
      <i class="fas fa-shopping-bag"></i>
      <h3>Belum Ada Riwayat Pesanan P.O</h3>
      <p style="color: #777; font-size: 14px;">Halo <strong><?= e($nama_user) ?></strong>, Anda belum melakukan pemesanan Pre-Order kue.</p>
      <a href="toko.php" class="btn-shop">Pesan P.O Sekarang</a>
    </div>
<?php endif; ?>
  </div>

  <script>
    // Muat ulang otomatis tiap 60 detik supaya status dari admin ter-update
    setTimeout(function () { if (!document.hidden) location.href = 'riwayat.php'; }, 60000);
  </script>
</body>
</html>
