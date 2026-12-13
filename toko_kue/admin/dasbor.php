<?php
require_once __DIR__ . '/kerangka.php';

$s = ambil_satu($koneksi, "SELECT
    COUNT(*) AS total,
    SUM(status='diterima') AS baru,
    SUM(status IN ('dipanggang','diantar')) AS proses,
    COALESCE(SUM(CASE WHEN status='selesai' THEN total END),0) AS pendapatan,
    COALESCE(SUM(CASE WHEN status='selesai' AND DATE_FORMAT(dibuat,'%Y-%m')=DATE_FORMAT(NOW(),'%Y-%m') THEN total END),0) AS bulan_ini
  FROM pesanan");
$jml_menu  = ambil_satu($koneksi, "SELECT COUNT(*) AS n FROM produk")['n'];
$jml_user  = ambil_satu($koneksi, "SELECT COUNT(*) AS n FROM form_daftar WHERE peran='pelanggan'")['n'];
$rating    = ambil_satu($koneksi, "SELECT COALESCE(AVG(rating),0) AS r, COUNT(*) AS n FROM ulasan");
$terbaru   = ambil_semua($koneksi, "SELECT * FROM pesanan ORDER BY id DESC LIMIT 8");
$terlaris  = ambil_semua($koneksi, "SELECT d.nama_produk, SUM(d.jumlah) AS terjual
    FROM detail_pesanan d JOIN pesanan p ON p.id = d.pesanan_id
    WHERE p.status <> 'dibatalkan' GROUP BY d.nama_produk ORDER BY terjual DESC LIMIT 5");
$maks = $terlaris ? max(array_column($terlaris, 'terjual')) : 1;

kepala_admin('Dasbor', 'dasbor');
?>
<div class="judul-halaman">
  <div><h1>Dashboard</h1><p>Ringkasan toko hari ini, <?= e(tanggal_indo(date('Y-m-d H:i:s'))) ?></p></div>
  <a class="tombol" href="pesanan.php"><i class="fas fa-truck-ramp-box"></i> Kelola Pesanan</a>
</div>
<?php flash_tampil(); ?>

<div class="statistik">
  <div class="stat"><div class="ik k"><i class="fas fa-bell"></i></div><div><b><?= (int)$s['baru'] ?></b><span>Pesanan baru (belum diproses)</span></div></div>
  <div class="stat"><div class="ik b"><i class="fas fa-motorcycle"></i></div><div><b><?= (int)$s['proses'] ?></b><span>Sedang dipanggang / diantar</span></div></div>
  <div class="stat"><div class="ik h"><i class="fas fa-sack-dollar"></i></div><div><b><?= rupiah($s['bulan_ini']) ?></b><span>Pendapatan bulan ini</span></div></div>
  <div class="stat"><div class="ik h"><i class="fas fa-coins"></i></div><div><b><?= rupiah($s['pendapatan']) ?></b><span>Total pendapatan (selesai)</span></div></div>
  <div class="stat"><div class="ik"><i class="fas fa-receipt"></i></div><div><b><?= (int)$s['total'] ?></b><span>Total semua pesanan</span></div></div>
  <div class="stat"><div class="ik"><i class="fas fa-utensils"></i></div><div><b><?= (int)$jml_menu ?></b><span>Menu di toko</span></div></div>
  <div class="stat"><div class="ik b"><i class="fas fa-users"></i></div><div><b><?= (int)$jml_user ?></b><span>Pelanggan terdaftar</span></div></div>
  <div class="stat"><div class="ik k"><i class="fas fa-star"></i></div><div><b><?= number_format($rating['r'], 1) ?> <small style="font-size:12px;color:#999">/ 5</small></b><span><?= (int)$rating['n'] ?> ulasan</span></div></div>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(340px,1fr)); gap:22px;">
  <div class="kartu" style="grid-column: span 2; min-width:0">
    <h2><i class="fas fa-clock-rotate-left"></i> Pesanan Terbaru</h2>
    <div class="gulir">
    <table>
      <thead><tr><th>ID</th><th>Pelanggan</th><th>Waktu</th><th>Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($terbaru as $p): ?>
        <tr>
          <td><b><?= e($p['kode_pesanan']) ?></b></td>
          <td><?= e($p['nama_pelanggan']) ?></td>
          <td><?= e(tanggal_indo($p['dibuat'])) ?></td>
          <td style="color:var(--accent)"><?= rupiah($p['total']) ?></td>
          <td><span class="status <?= kelas_status($p['status']) ?>"><?= e($DAFTAR_STATUS[$p['status']]) ?></span></td>
          <td><a class="tombol kecil kuning" href="pesanan.php?q=<?= urlencode($p['kode_pesanan']) ?>">Kelola</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$terbaru): ?><tr><td colspan="6" class="kosong">Belum ada pesanan masuk.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>

  <div class="kartu">
    <h2><i class="fas fa-crown"></i> Menu Terlaris</h2>
    <?php foreach ($terlaris as $t): ?>
      <div style="margin-bottom:14px">
        <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:5px"><span><?= e($t['nama_produk']) ?></span><b><?= (int)$t['terjual'] ?> pcs</b></div>
        <div style="height:8px; background:rgba(255,255,255,.08); border-radius:8px; overflow:hidden"><div style="height:100%; width:<?= round($t['terjual'] / $maks * 100) ?>%; background:linear-gradient(90deg,var(--primary),var(--accent))"></div></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$terlaris): ?><div class="kosong">Belum ada penjualan.</div><?php endif; ?>
  </div>
</div>
<?php kaki_admin(); ?>
