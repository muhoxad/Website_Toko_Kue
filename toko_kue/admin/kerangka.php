<?php
// Kerangka halaman admin (penjaga login + tampilan sidebar). Dipakai semua halaman admin.
session_start();
require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['pengguna_id']) || ($_SESSION['peran'] ?? '') !== 'admin') {
    header("Location: ../pelanggan/masuk.php");
    exit;
}

// ---- Perlindungan CSRF sederhana untuk form admin ----
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
function csrf_input() { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function cek_csrf() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die("Sesi tidak valid. Muat ulang halaman lalu coba lagi.");
    }
}
cek_csrf();

// Pesan singkat (flash) antar halaman
function flash_set($teks, $galat = false) { $_SESSION['flash'] = [$teks, $galat]; }
function flash_tampil() {
    if (empty($_SESSION['flash'])) return;
    list($t, $g) = $_SESSION['flash']; unset($_SESSION['flash']);
    echo '<div class="flash ' . ($g ? 'galat' : '') . '"><i class="fas ' . ($g ? 'fa-circle-exclamation' : 'fa-circle-check') . '"></i> ' . e($t) . '</div>';
}

function kelas_status($s) { return 'st-' . $s; }

function kepala_admin($judul, $aktif) {
    global $koneksi, $DAFTAR_STATUS;
    $baru = ambil_satu($koneksi, "SELECT COUNT(*) AS n FROM pesanan WHERE status='diterima'")['n'] ?? 0;
    $menu = [
        'dasbor'   => ['dasbor.php', 'fa-gauge-high', 'Dashboard'],
        'pesanan'  => ['pesanan.php', 'fa-truck-ramp-box', 'Pesanan'],
        'menu'     => ['menu.php', 'fa-utensils', 'Kelola Menu'],
        'cerita'   => ['kelola_cerita.php', 'fa-book-open', 'Cerita & Varian'],
        'rating'   => ['tampilan_rating.php', 'fa-star', 'Rating & Ulasan'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($judul) ?> - Admin Toko Kue</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary: #ff3838; --primary-glow: rgba(255,56,56,.35); --accent: #ffcc00;
      --ok: #2ec771; --biru: #38bdf8; --ungu: #a855f7;
      --kartu: rgba(20,20,22,.88); --garis: rgba(255,255,255,.08); --garis-merah: rgba(255,56,56,.28);
    }
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family:'Plus Jakarta Sans', system-ui, sans-serif; color:#fff; min-height:100vh;
      background:#0b0b0c url('../gambar/baground_toko.jpg') center/cover fixed; }
    body::before { content:""; position:fixed; inset:0; background:linear-gradient(135deg, rgba(0,0,0,.88), rgba(14,6,6,.96)); z-index:-1; }
    a { color:inherit; }

    .tata { display:flex; min-height:100vh; }
    .sisi { width:250px; flex-shrink:0; background:rgba(10,10,11,.92); backdrop-filter:blur(14px); border-right:1px solid var(--garis-merah);
      padding:24px 16px; position:sticky; top:0; height:100vh; display:flex; flex-direction:column; }
    .merek { font-size:19px; font-weight:800; letter-spacing:.5px; padding:0 10px 22px; border-bottom:1px solid var(--garis); margin-bottom:18px; }
    .merek span { color:var(--primary); }
    .merek small { display:block; font-size:11px; color:#888; font-weight:600; letter-spacing:1px; margin-top:4px; text-transform:uppercase; }
    .sisi nav { display:flex; flex-direction:column; gap:6px; flex:1; }
    .sisi nav a { display:flex; align-items:center; gap:12px; padding:12px 14px; border-radius:12px; text-decoration:none; color:#b5b5b5; font-weight:600; font-size:14px; transition:.2s; }
    .sisi nav a i { width:18px; text-align:center; }
    .sisi nav a:hover { background:rgba(255,255,255,.06); color:#fff; }
    .sisi nav a.aktif { background:var(--primary); color:#fff; box-shadow:0 0 20px var(--primary-glow); }
    .lencana { margin-left:auto; background:var(--accent); color:#000; font-size:11px; font-weight:800; padding:2px 8px; border-radius:20px; }
    .sisi .bawah { border-top:1px solid var(--garis); padding-top:14px; display:flex; flex-direction:column; gap:6px; }
    .sisi .bawah a { display:flex; gap:10px; align-items:center; padding:10px 14px; font-size:13px; color:#999; text-decoration:none; border-radius:10px; }
    .sisi .bawah a:hover { color:#fff; background:rgba(255,255,255,.05); }
    .sisi .bawah .nama { font-size:12px; color:#777; padding:0 14px 6px; }

    main { flex:1; padding:30px 34px 60px; min-width:0; }
    .judul-halaman { display:flex; justify-content:space-between; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:24px; }
    .judul-halaman h1 { font-size:26px; font-weight:800; }
    .judul-halaman p { color:#999; font-size:13px; margin-top:4px; }

    .kartu { background:var(--kartu); border:1px solid var(--garis-merah); border-radius:20px; padding:24px; margin-bottom:22px; box-shadow:0 10px 30px rgba(0,0,0,.45); }
    .kartu h2 { font-size:17px; font-weight:700; color:var(--accent); margin-bottom:16px; display:flex; align-items:center; gap:10px; }

    .statistik { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:16px; margin-bottom:22px; }
    .stat { background:var(--kartu); border:1px solid var(--garis-merah); border-radius:18px; padding:20px; display:flex; gap:14px; align-items:center; }
    .stat .ik { width:46px; height:46px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:19px; background:rgba(255,56,56,.15); color:var(--primary); flex-shrink:0; }
    .stat .ik.k { background:rgba(255,204,0,.15); color:var(--accent); } .stat .ik.h { background:rgba(46,199,113,.15); color:var(--ok); } .stat .ik.b { background:rgba(56,189,248,.15); color:var(--biru); }
    .stat b { display:block; font-size:22px; font-weight:800; line-height:1.1; }
    .stat span { font-size:12px; color:#999; }

    .form-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(240px,1fr)); gap:14px; }
    .fg { margin-bottom:6px; } .fg.penuh { grid-column:1/-1; }
    .fg label { display:block; font-size:12.5px; font-weight:600; color:#bbb; margin-bottom:6px; }
    .fg small { color:#777; font-size:11.5px; }
    .input { width:100%; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.12); border-radius:10px; padding:11px 14px; color:#fff; font-family:inherit; font-size:14px; transition:.2s; }
    .input:focus { outline:none; border-color:var(--primary); box-shadow:0 0 10px var(--primary-glow); background:rgba(255,255,255,.08); }
    .input option { background:#181818; }
    input[type=file].input { padding:9px 12px; }
    .centang { display:flex; align-items:center; gap:10px; font-size:13.5px; color:#ddd; padding:10px 0; cursor:pointer; }
    .centang input { width:18px; height:18px; accent-color:var(--primary); }

    .tombol { background:var(--primary); color:#fff; border:none; padding:11px 20px; border-radius:11px; font-weight:700; font-family:inherit; font-size:13.5px; cursor:pointer; display:inline-flex; align-items:center; gap:8px; text-decoration:none; box-shadow:0 0 14px var(--primary-glow); transition:.2s; }
    .tombol:hover { transform:translateY(-2px); }
    .tombol.abu { background:#3a3a3d; box-shadow:none; }
    .tombol.kuning { background:rgba(255,204,0,.16); color:var(--accent); border:1px solid var(--accent); box-shadow:none; }
    .tombol.merah { background:rgba(255,56,56,.15); color:#ff6b6b; border:1px solid #ff6b6b; box-shadow:none; }
    .tombol.hijau { background:var(--ok); box-shadow:none; }
    .tombol.kecil { padding:7px 12px; font-size:12px; border-radius:9px; }

    .gulir { overflow-x:auto; }
    table { width:100%; border-collapse:collapse; font-size:13.5px; }
    th { text-align:left; background:rgba(255,56,56,.14); padding:13px 14px; font-weight:700; border-bottom:2px solid var(--garis-merah); white-space:nowrap; }
    td { padding:13px 14px; border-bottom:1px solid var(--garis); color:#ddd; vertical-align:middle; }
    tr:hover td { background:rgba(255,255,255,.02); }
    .mini { width:54px; height:54px; object-fit:cover; border-radius:10px; border:1px solid var(--garis-merah); }

    .status { display:inline-flex; align-items:center; gap:6px; padding:5px 12px; border-radius:20px; font-size:11.5px; font-weight:700; border:1px solid; white-space:nowrap; }
    .st-diterima { color:var(--accent); background:rgba(255,204,0,.12); border-color:var(--accent); }
    .st-dipanggang { color:#ff9f43; background:rgba(255,159,67,.12); border-color:#ff9f43; }
    .st-diantar { color:var(--biru); background:rgba(56,189,248,.12); border-color:var(--biru); }
    .st-selesai { color:var(--ok); background:rgba(46,199,113,.12); border-color:var(--ok); }
    .st-dibatalkan { color:#ff6b6b; background:rgba(255,56,56,.12); border-color:#ff6b6b; }
    .buka { color:var(--ok); } .tutup { color:#ff6b6b; }

    .flash { background:rgba(46,199,113,.14); border:1px solid var(--ok); padding:12px 16px; border-radius:12px; margin-bottom:20px; font-size:14px; }
    .flash.galat { background:rgba(255,56,56,.14); border-color:var(--primary); }

    .modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,.85); backdrop-filter:blur(8px); justify-content:center; align-items:center; z-index:3000; padding:16px; }
    .modal.tampil { display:flex; }
    .modal-isi { background:#181818; padding:26px; border-radius:20px; width:100%; max-width:620px; max-height:92vh; overflow-y:auto; border:1px solid var(--garis-merah); }
    .modal-isi h3 { color:var(--accent); margin-bottom:16px; }

    .tab-bar { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px; }
    .tab-bar a { padding:9px 16px; border-radius:30px; text-decoration:none; font-size:13px; font-weight:700; color:#aaa; border:1px solid var(--garis); background:rgba(255,255,255,.03); }
    .tab-bar a.aktif { background:var(--primary); color:#fff; border-color:var(--primary); }
    .tab-bar a span { opacity:.7; margin-left:4px; }

    .kosong { text-align:center; color:#777; padding:34px 10px; font-style:italic; }
    @media (max-width: 860px) {
      .tata { flex-direction:column; }
      .sisi { width:100%; height:auto; position:static; padding:14px; }
      .sisi nav { flex-direction:row; flex-wrap:wrap; }
      .sisi .bawah { flex-direction:row; flex-wrap:wrap; }
      main { padding:20px 14px 50px; }
    }
  </style>
</head>
<body>
<div class="tata">
  <aside class="sisi">
    <div class="merek">MY TOKO <span>KUE</span><small>Panel Admin</small></div>
    <nav>
      <?php foreach ($menu as $kunci => $m): ?>
        <a href="<?= $m[0] ?>" class="<?= $aktif === $kunci ? 'aktif' : '' ?>">
          <i class="fas <?= $m[1] ?>"></i> <?= $m[2] ?>
          <?php if ($kunci === 'pesanan' && $baru > 0): ?><span class="lencana"><?= (int)$baru ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="bawah">
      <div class="nama"><i class="fas fa-user-shield"></i> <?= e($_SESSION['user']) ?></div>
      <a href="../pelanggan/toko.php" target="_blank"><i class="fas fa-store"></i> Lihat Toko</a>
      <a href="keluar.php"><i class="fas fa-right-from-bracket"></i> Keluar</a>
    </div>
  </aside>
  <main>
<?php
}

function kaki_admin() {
    ?>
  </main>
</div>
</body>
</html>
<?php
}
