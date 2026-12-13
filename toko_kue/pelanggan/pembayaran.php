<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['pengguna_id'])) { header("Location: masuk.php"); exit; }
$uid = (int)$_SESSION['pengguna_id'];
$pesan_error = "";

// ------------------------------------------------------------------
// Hitung ulang pesanan di server (harga TIDAK diambil dari browser)
// ------------------------------------------------------------------
function susun_pesanan($koneksi, $produk_id, $jumlah, $rasa_mentah) {
    $p = ambil_satu($koneksi, "SELECT * FROM produk WHERE id = ?", "i", [$produk_id]);
    if (!$p) return [null, "Menu tidak ditemukan."];
    if (stripos($p['stok'], 'habis') !== false) return [null, "Maaf, P.O menu ini sedang ditutup."];
    if ($jumlah < 1 || $jumlah > 500) return [null, "Jumlah pesanan tidak valid."];

    $teks_rasa = "Original/Default";
    if ($p['pilih_rasa']) {
        $varian = ambil_semua($koneksi, "SELECT id, nama_varian FROM varian_rasa WHERE produk_id = ?", "i", [$produk_id]);
        if ($varian) {
            $pilihan = is_array($rasa_mentah) ? $rasa_mentah : [];
            $bagian = []; $total = 0;
            foreach ($varian as $v) {
                $q = (int)($pilihan[$v['id']] ?? 0);
                if ($q > 0) { $bagian[] = $q . " pcs " . $v['nama_varian']; $total += $q; }
            }
            if ($total !== $jumlah) return [null, "Jumlah per rasa belum sama dengan total pesanan."];
            $teks_rasa = implode(", ", $bagian);
        }
    }
    $ongkir = ($p['ongkir_min_qty'] > 0 && $jumlah < $p['ongkir_min_qty']) ? (int)$p['ongkir_biaya'] : 0;
    return [[
        'produk_id' => (int)$p['id'], 'nama' => $p['nama_produk'], 'harga' => (int)$p['harga'],
        'jumlah' => $jumlah, 'rasa' => $teks_rasa, 'ongkir' => $ongkir,
        'total' => (int)$p['harga'] * $jumlah + $ongkir,
    ], ""];
}

// 1) Pesanan datang dari halaman toko -> simpan sebagai draf di session
if (isset($_POST['produk_id'])) {
    $rasa = json_decode($_POST['rasa'] ?? '{}', true);
    list($draf, $err) = susun_pesanan($koneksi, (int)$_POST['produk_id'], (int)($_POST['jumlah'] ?? 0), $rasa);
    if (!$draf) {
        echo "<script>alert(" . json_encode($err) . "); window.location='toko.php';</script>"; exit;
    }
    $_SESSION['draf'] = ['produk_id' => $draf['produk_id'], 'jumlah' => $draf['jumlah'], 'rasa' => is_array($rasa) ? $rasa : []];
    header("Location: pembayaran.php"); exit;
}

// 2) Halaman ini dibuka tanpa draf -> kembali ke toko
if (empty($_SESSION['draf'])) {
    echo "<script>alert('Oops! Keranjang belanja kosong.'); window.location='toko.php';</script>"; exit;
}
list($pesanan, $err) = susun_pesanan($koneksi, $_SESSION['draf']['produk_id'], $_SESSION['draf']['jumlah'], $_SESSION['draf']['rasa']);
if (!$pesanan) {
    unset($_SESSION['draf']);
    echo "<script>alert(" . json_encode($err) . "); window.location='toko.php';</script>"; exit;
}

$pengguna = ambil_satu($koneksi, "SELECT Alamat_Rumah FROM form_daftar WHERE id = ?", "i", [$uid]);
$alamat_isi = $_POST['alamat'] ?? ($pengguna['Alamat_Rumah'] ?? '');

// 3) Konfirmasi pesanan -> simpan ke database
if (isset($_POST['konfirmasi'])) {
    $alamat = trim($_POST['alamat'] ?? '');
    $metode = trim($_POST['metode_bank'] ?? '') !== '' ? "Transfer " . trim($_POST['metode_bank']) : trim($_POST['metode'] ?? '');
    $metode_valid = ['Bayar Ditempat (COD)', 'Dana', 'GoPay', 'ShopeePay', 'OVO', 'Transfer BRIVA', 'Transfer BNI', 'Transfer DANAMON'];

    if ($alamat === '') {
        $pesan_error = "Mohon isi alamat lengkap Anda terlebih dahulu!";
    } elseif (!in_array($metode, $metode_valid, true)) {
        $pesan_error = "Pilih metode pembayaran dulu, ya!";
    } else {
        mysqli_begin_transaction($koneksi);
        $ok = false; $kode = "";
        for ($i = 0; $i < 5 && !$ok; $i++) {
            $kode = "ORD-" . random_int(100000, 999999);
            if (ambil_satu($koneksi, "SELECT id FROM pesanan WHERE kode_pesanan = ?", "s", [$kode])) continue;
            $ok = jalankan($koneksi,
                "INSERT INTO pesanan (kode_pesanan, pengguna_id, nama_pelanggan, alamat, metode_pembayaran, ongkir, total, status) VALUES (?,?,?,?,?,?,?, 'diterima')",
                "sisssii", [$kode, $uid, $_SESSION['user'], $alamat, $metode, $pesanan['ongkir'], $pesanan['total']]);
        }
        if ($ok) {
            $id_pesanan = mysqli_insert_id($koneksi);
            $ok = jalankan($koneksi,
                "INSERT INTO detail_pesanan (pesanan_id, produk_id, nama_produk, harga, jumlah, rasa) VALUES (?,?,?,?,?,?)",
                "iisiis", [$id_pesanan, $pesanan['produk_id'], $pesanan['nama'], $pesanan['harga'], $pesanan['jumlah'], $pesanan['rasa']]);
        }
        if ($ok) {
            mysqli_commit($koneksi);
            unset($_SESSION['draf']);
            header("Location: riwayat.php?baru=" . urlencode($kode)); exit;
        }
        mysqli_rollback($koneksi);
        $pesan_error = "Gagal menyimpan pesanan, coba lagi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Metode Pembayaran - My TOKO KUE</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary-red: #bd1111;
      --secondary-red: #ff0000;
      --success-green: #27ae60;
      --dark-bg: rgba(20, 20, 20, 0.95);
      --glass: rgba(255, 255, 255, 0.1);
    }

    body {
      background-image: url("../gambar/merah5.jpg");
      background-repeat: no-repeat;
      background-position: center;
      background-attachment: fixed;
      background-size: cover;
      color: #fff;
      margin: 0;
      font-family: 'Inter', sans-serif;
      overflow-x: hidden;
    }

    body::before {
      content: "";
      position: fixed;
      top: 0; left: 0; width: 100%; height: 100%;
      background: radial-gradient(circle, rgba(0,0,0,0.3) 0%, rgba(0,0,0,0.8) 100%);
      z-index: -1;
    }

    .navbar {
      display: flex;
      justify-content: space-between;
      background-color: rgba(0, 0, 0, 0.8);
      backdrop-filter: blur(10px);
      padding: 15px 5%;
      align-items: center;
      position: sticky;
      top: 0;
      z-index: 100;
      border-bottom: 2px solid var(--primary-red);
    }

    .navbar .logo { font-size: 22px; font-weight: 800; letter-spacing: 1px; color: #fff; }
    .navbar .logo span { color: var(--primary-red); }

    .nav-links a {
      margin-left: 20px;
      text-decoration: none;
      font-size: 14px;
      color: #ddd;
      transition: 0.3s;
      font-weight: 600;
    }

    .nav-links a:hover { color: #fff; }
    .logout-btn { color: #ffeb3b !important; border: 1px solid #ffeb3b; padding: 5px 15px; border-radius: 20px; }

    .container {
      max-width: 500px;
      margin: 40px auto;
      background: var(--dark-bg);
      border-radius: 24px;
      padding: 30px;
      box-shadow: 0 0 35px rgba(255, 0, 0, 0.4);
      border: 1.5px solid var(--primary-red);
      box-sizing: border-box;
    }

    h1 { text-align: center; font-size: 20px; margin-bottom: 30px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }

    .address-group { margin-bottom: 25px; }
    .address-group textarea {
      width: 100%;
      background: rgba(255, 255, 255, 0.05);
      border: 1.5px solid #444;
      border-radius: 12px;
      padding: 15px;
      color: #fff;
      font-family: inherit;
      resize: none;
      box-sizing: border-box;
      transition: 0.3s;
      margin-top: 8px;
    }
    .address-group textarea:focus {
      border-color: var(--secondary-red);
      outline: none;
      background: rgba(255, 255, 255, 0.08);
    }

    .group-label { font-size: 13px; color: #888; margin-bottom: 12px; display: block; font-weight: 600; }

    .payment-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
      margin-bottom: 25px;
    }

    .payment-option {
      position: relative;
      display: flex;
      align-items: center;
      padding: 14px 12px;
      border: 1.5px solid #333;
      border-radius: 16px;
      background: rgba(255, 255, 255, 0.03);
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .payment-option:hover { 
      border-color: var(--secondary-red); 
      background: rgba(255, 0, 0, 0.05); 
      transform: translateY(-2px);
    }

    .payment-option input[type="radio"] {
      appearance: none;
      width: 18px;
      height: 18px;
      border: 2px solid #555;
      border-radius: 50%;
      margin-left: auto;
      flex-shrink: 0;
      position: relative;
      cursor: pointer;
    }

    .payment-option input[type="radio"]:checked { border-color: var(--success-green); background: var(--success-green); }
    .payment-option input[type="radio"]:checked::after {
      content: "✓"; color: white; font-size: 11px; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
    }

    .payment-option label { display: flex; align-items: center; cursor: pointer; font-weight: 600; font-size: 14px; width: 100%; }

    .app-icon {
      width: 32px; height: 32px; border-radius: 8px; margin-right: 10px; background: #444; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 800; flex-shrink: 0;
    }
    .dana { background: #008ced; }
    .gopay { background: #00aade; }
    .shopee { background: #ee4d2d; }
    .ovo { background: #4c2a86; }
    .cod { background: #ff9800; }

    .cod-full {
      grid-column: span 2;
    }

    .virtual-section { 
      background: rgba(255, 255, 255, 0.04); 
      padding: 20px; 
      border-radius: 16px; 
      text-align: center; 
      margin: 25px 0; 
      border: 1.5px solid #333;
    }
    
    .bank-btns { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 10px; }
    .bank-btns button { padding: 10px; border: none; border-radius: 10px; background: #252525; color: #fff; font-weight: bold; cursor: pointer; font-size: 12px; transition: 0.2s; }
    .bank-btns button:hover { background: var(--primary-red); }

    .summary { border-top: 1px dashed #444; margin-top: 25px; padding-top: 20px; }
    .total-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .total-row span { color: #888; font-size: 14px; }
    .total-amount { font-size: 24px; color: #ffeb3b; font-weight: 800; }

    .checkout-btn { width: 100%; padding: 16px; border: none; border-radius: 16px; background: var(--success-green); color: #fff; font-size: 16px; font-weight: 700; cursor: pointer; box-shadow: 0 10px 20px rgba(39, 174, 96, 0.3); transition: 0.3s; }
    .checkout-btn:hover { background: #2ecc71; transform: translateY(-2px); }
    .back-btn { display: block; text-align: center; margin-top: 20px; color: #888; text-decoration: none; font-size: 13px; }
  
    .ringkasan { background: rgba(255,255,255,0.04); border: 1px solid #333; border-radius: 16px; padding: 16px 18px; margin-bottom: 25px; font-size: 13px; line-height: 1.7; }
    .ringkasan h4 { color: #ffeb3b; font-size: 13px; margin-bottom: 6px; }
    .ringkasan .baris { display:flex; justify-content:space-between; gap:10px; color:#ddd; }
    .pesan-error { background: rgba(255,51,51,.15); border:1px solid #ff3333; color:#ffcc00; font-size:13px; padding:10px; border-radius:8px; margin-bottom:18px; text-align:center; }
  </style>
</head>
<body>

  <nav class="navbar">
    <div class="logo">MY<span> TOKO KUE</span></div>
    <div class="nav-links">
      <a href="toko.php">Home</a>
      <a href="riwayat.php">Riwayat P.O</a>
      <a href="keluar.php" class="logout-btn">Log Out</a>
    </div>
  </nav>

  <div class="container">
    <h1>Metode Pembayaran</h1>

    <?php if ($pesan_error): ?><div class="pesan-error"><?= e($pesan_error) ?></div><?php endif; ?>

    <div class="ringkasan">
      <h4>RINGKASAN PESANAN</h4>
      <div class="baris"><span><?= e($pesanan['nama']) ?> &times; <?= (int)$pesanan['jumlah'] ?></span><span><?= rupiah($pesanan['harga'] * $pesanan['jumlah']) ?></span></div>
      <?php if ($pesanan['rasa'] !== 'Original/Default'): ?>
        <div style="color:#aaa; font-size:12px;"><?= e($pesanan['rasa']) ?></div>
      <?php endif; ?>
      <div class="baris"><span>Ongkir</span><span><?= $pesanan['ongkir'] > 0 ? rupiah($pesanan['ongkir']) : 'Gratis' ?></span></div>
    </div>

    <form id="paymentForm" method="post" action="pembayaran.php">
      <input type="hidden" name="konfirmasi" value="1">

      <div class="address-group">
        <span class="group-label">ALAMAT PENGIRIMAN LENGKAP</span>
        <textarea id="alamatLengkap" name="alamat" rows="3" placeholder="Masukkan alamat lengkap (Nama Jalan, No. Rumah, RT/RW, Kec, Kota)"><?= e($alamat_isi) ?></textarea>
      </div>

      <span class="group-label">E-WALLET & TUNAI</span>

      <div class="payment-grid">
        <div class="payment-option cod-full">
          <label for="cod">
            <div class="app-icon cod">COD</div>
            Bayar Ditempat
          </label>
          <input type="radio" id="cod" name="metode" value="Bayar Ditempat (COD)">
        </div>

        <div class="payment-option">
          <label for="dana">
            <div class="app-icon dana">DANA</div>
            Dana
          </label>
          <input type="radio" id="dana" name="metode" value="Dana">
        </div>

        <div class="payment-option">
          <label for="gopay">
            <div class="app-icon gopay">GP</div>
            GoPay
          </label>
          <input type="radio" id="gopay" name="metode" value="GoPay">
        </div>

        <div class="payment-option">
          <label for="shopeepay">
            <div class="app-icon shopee">SP</div>
            ShopeePay
          </label>
          <input type="radio" id="shopeepay" name="metode" value="ShopeePay">
        </div>

        <div class="payment-option">
          <label for="ovo">
            <div class="app-icon ovo">OVO</div>
            OVO
          </label>
          <input type="radio" id="ovo" name="metode" value="OVO">
        </div>
      </div>

      <div class="virtual-section">
        <span class="group-label">TRANSFER BANK (VA)</span>
        <div class="bank-btns">
          <button type="submit" name="metode_bank" value="BRIVA" onclick="return cekAlamat()">BRIVA</button>
          <button type="submit" name="metode_bank" value="BNI" onclick="return cekAlamat()">BNI</button>
          <button type="submit" name="metode_bank" value="DANAMON" onclick="return cekAlamat()">DANAMON</button>
        </div>
      </div>

      <div class="summary">
        <div class="total-row">
          <span>Total Pembayaran</span>
          <div class="total-amount" id="displayTotal"><?= rupiah($pesanan['total']) ?></div>
        </div>
        <button type="submit" class="checkout-btn" onclick="return cekSemua()">KONFIRMASI PESANAN</button>
      </div>
    </form>

    <a href="toko.php" class="back-btn">⬅ Kembali ke Toko</a>
  </div>

  <script>
  function cekAlamat() {
    if (!document.getElementById("alamatLengkap").value.trim()) {
      alert("Mohon isi alamat lengkap Anda terlebih dahulu!");
      return false;
    }
    return true;
  }
  function cekSemua() {
    if (!cekAlamat()) return false;
    if (!document.querySelector('input[name="metode"]:checked')) {
      alert("Pilih metode pembayaran dulu, ya!");
      return false;
    }
    return true;
  }
  </script>
</body>
</html>
