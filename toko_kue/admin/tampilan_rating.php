<?php
require_once __DIR__ . '/kerangka.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $ok = jalankan($koneksi, "DELETE FROM ulasan WHERE id = ?", "i", [(int)$_POST['id']]);
    flash_set($ok ? "Ulasan dihapus." : "Gagal menghapus ulasan.", !$ok);
    header("Location: tampilan_rating.php" . (!empty($_POST['kembali']) ? "?menu=" . (int)$_POST['kembali'] : "")); exit;
}

$filter_menu = (int)($_GET['menu'] ?? 0);

$ringkasan = ambil_semua($koneksi, "SELECT p.id, p.nama_produk, p.gambar, COALESCE(AVG(u.rating),0) AS rata, COUNT(u.id) AS jml,
    SUM(u.rating=5) AS b5, SUM(u.rating=4) AS b4, SUM(u.rating=3) AS b3, SUM(u.rating=2) AS b2, SUM(u.rating=1) AS b1
    FROM produk p LEFT JOIN ulasan u ON u.produk_id = p.id GROUP BY p.id ORDER BY rata DESC, jml DESC");

$sql = "SELECT u.*, p.nama_produk FROM ulasan u JOIN produk p ON p.id = u.produk_id";
$par = []; $tipe = "";
if ($filter_menu) { $sql .= " WHERE u.produk_id = ?"; $tipe = "i"; $par[] = $filter_menu; }
$sql .= " ORDER BY u.tanggal DESC";
$ulasan = ambil_semua($koneksi, $sql, $tipe, $par);

kepala_admin('Rating & Ulasan', 'rating');
?>
<div class="judul-halaman">
  <div><h1>Rating & Ulasan</h1><p>Penilaian pelanggan untuk tiap menu. Ulasan yang tidak pantas bisa dihapus.</p></div>
</div>
<?php flash_tampil(); ?>

<div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:18px; margin-bottom:22px">
<?php foreach ($ringkasan as $r): ?>
  <div class="kartu" style="margin:0; padding:18px">
    <div style="display:flex; gap:12px; align-items:center; margin-bottom:12px">
      <img class="mini" src="../gambar/<?= e($r['gambar']) ?>" alt="">
      <div style="min-width:0">
        <div style="font-weight:700; font-size:14px"><?= e($r['nama_produk']) ?></div>
        <div style="color:var(--accent); font-size:13px"><i class="fas fa-star"></i> <b><?= number_format($r['rata'], 1) ?></b> <span style="color:#888">(<?= (int)$r['jml'] ?> ulasan)</span></div>
      </div>
    </div>
    <?php for ($b = 5; $b >= 1; $b--): $n = (int)$r["b$b"]; $pct = $r['jml'] ? round($n / $r['jml'] * 100) : 0; ?>
      <div style="display:flex; align-items:center; gap:8px; font-size:12px; margin-bottom:4px; color:#aaa">
        <span style="width:22px"><?= $b ?> <i class="fas fa-star" style="font-size:10px; color:var(--accent)"></i></span>
        <div style="flex:1; height:7px; background:rgba(255,255,255,.08); border-radius:6px; overflow:hidden"><div style="height:100%; width:<?= $pct ?>%; background:var(--accent)"></div></div>
        <span style="width:24px; text-align:right"><?= $n ?></span>
      </div>
    <?php endfor; ?>
    <a href="?menu=<?= (int)$r['id'] ?>" class="tombol kecil kuning" style="margin-top:10px">Lihat ulasannya</a>
  </div>
<?php endforeach; ?>
</div>

<div class="kartu">
  <h2><i class="fas fa-comments"></i> Daftar Ulasan <?= $filter_menu ? '' : '(semua menu)' ?>
    <?php if ($filter_menu): ?><a href="tampilan_rating.php" class="tombol kecil abu" style="margin-left:auto">Tampilkan semua</a><?php endif; ?></h2>
  <div class="gulir">
  <table>
    <thead><tr><th>Tanggal</th><th>Menu</th><th>Pelanggan</th><th>Rating</th><th>Ulasan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($ulasan as $u): ?>
      <tr>
        <td style="white-space:nowrap"><?= e(tanggal_indo($u['tanggal'])) ?></td>
        <td><?= e($u['nama_produk']) ?></td>
        <td><b><?= e($u['nama_lengkap']) ?></b></td>
        <td style="white-space:nowrap; color:var(--accent)">
          <?php for ($i = 1; $i <= 5; $i++) echo $i <= $u['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star" style="color:#555"></i>'; ?></td>
        <td style="max-width:360px"><?= e($u['isi_ulasan']) ?></td>
        <td>
          <form method="post" onsubmit="return confirm('Hapus ulasan ini?')"><?= csrf_input() ?>
            <input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="kembali" value="<?= $filter_menu ?>">
            <button class="tombol kecil merah"><i class="fas fa-trash"></i></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$ulasan): ?><tr><td colspan="6" class="kosong">Belum ada ulasan.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php kaki_admin(); ?>
