<?php
require_once __DIR__ . '/kerangka.php';

// ---------- Ubah status pesanan (termasuk atur pengantaran) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'status') {
    $id      = (int)$_POST['id'];
    $status  = $_POST['status'] ?? '';
    $kurir   = trim($_POST['nama_kurir'] ?? '');
    $no      = trim($_POST['no_kurir'] ?? '');
    $catatan = trim($_POST['catatan_admin'] ?? '');
    if (!isset($DAFTAR_STATUS[$status])) {
        flash_set("Status tidak valid.", true);
    } elseif ($status === 'diantar' && $kurir === '') {
        flash_set("Isi nama kurir dulu sebelum mengubah status menjadi Sedang Diantar.", true);
    } else {
        $ok = jalankan($koneksi,
            "UPDATE pesanan SET status=?, nama_kurir=?, no_kurir=?, catatan_admin=? WHERE id=?",
            "ssssi", [$status, $kurir !== '' ? $kurir : null, $no !== '' ? $no : null, $catatan !== '' ? $catatan : null, $id]);
        flash_set($ok ? "Status pesanan diperbarui menjadi \"" . $DAFTAR_STATUS[$status] . "\"." : "Gagal memperbarui status.", !$ok);
    }
    header("Location: pesanan.php?" . http_build_query(array_filter(['s' => $_POST['kembali_s'] ?? '', 'q' => $_POST['kembali_q'] ?? '']))); exit;
}

$filter = $_GET['s'] ?? '';
$cari   = trim($_GET['q'] ?? '');

$hitung = [];
foreach (ambil_semua($koneksi, "SELECT status, COUNT(*) AS n FROM pesanan GROUP BY status") as $h) $hitung[$h['status']] = (int)$h['n'];
$total_semua = array_sum($hitung);

$sql = "SELECT * FROM pesanan WHERE 1=1"; $tipe = ""; $par = [];
if (isset($DAFTAR_STATUS[$filter])) { $sql .= " AND status = ?"; $tipe .= "s"; $par[] = $filter; }
if ($cari !== '') { $sql .= " AND (kode_pesanan LIKE ? OR nama_pelanggan LIKE ?)"; $tipe .= "ss"; $par[] = "%$cari%"; $par[] = "%$cari%"; }
$sql .= " ORDER BY FIELD(status,'diterima','dipanggang','diantar','selesai','dibatalkan'), id DESC";
$daftar = ambil_semua($koneksi, $sql, $tipe, $par);

kepala_admin('Pesanan', 'pesanan');
?>
<div class="judul-halaman">
  <div><h1>Pesanan Masuk</h1><p>Atur status pesanan: diterima &rarr; dipanggang &rarr; diantar &rarr; selesai. Pelanggan melihat perubahannya langsung di halaman riwayat.</p></div>
  <form method="get" style="display:flex; gap:8px">
    <?php if ($filter): ?><input type="hidden" name="s" value="<?= e($filter) ?>"><?php endif; ?>
    <input class="input" type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari ID / nama pelanggan" style="min-width:220px">
    <button class="tombol"><i class="fas fa-search"></i></button>
  </form>
</div>
<?php flash_tampil(); ?>

<div class="tab-bar">
  <a href="pesanan.php<?= $cari ? '?q=' . urlencode($cari) : '' ?>" class="<?= $filter === '' ? 'aktif' : '' ?>">Semua<span><?= $total_semua ?></span></a>
  <?php foreach ($DAFTAR_STATUS as $k => $label): ?>
    <a href="pesanan.php?s=<?= $k ?><?= $cari ? '&q=' . urlencode($cari) : '' ?>" class="<?= $filter === $k ? 'aktif' : '' ?>"><?= e($label) ?><span><?= $hitung[$k] ?? 0 ?></span></a>
  <?php endforeach; ?>
</div>

<?php foreach ($daftar as $p):
    $items = ambil_semua($koneksi, "SELECT * FROM detail_pesanan WHERE pesanan_id = ?", "i", [$p['id']]);
    $akhir = in_array($p['status'], ['selesai', 'dibatalkan']);
?>
<div class="kartu">
  <div style="display:flex; justify-content:space-between; gap:14px; flex-wrap:wrap; align-items:flex-start; margin-bottom:14px">
    <div>
      <div style="font-size:18px; font-weight:800"><?= e($p['kode_pesanan']) ?></div>
      <div style="color:#999; font-size:12.5px; margin-top:3px"><i class="far fa-calendar"></i> <?= e(tanggal_indo($p['dibuat'])) ?> &middot; <i class="fas fa-user"></i> <?= e($p['nama_pelanggan']) ?></div>
    </div>
    <span class="status <?= kelas_status($p['status']) ?>"><?= e($DAFTAR_STATUS[$p['status']]) ?></span>
  </div>

  <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:18px">
    <div>
      <div style="color:var(--accent); font-weight:700; font-size:13px; margin-bottom:6px"><i class="fas fa-cookie-bite"></i> Item Pesanan</div>
      <?php foreach ($items as $it): ?>
        <div style="font-size:13.5px; margin-bottom:4px"><b><?= e($it['nama_produk']) ?></b> &times; <?= (int)$it['jumlah'] ?> pcs
          <?php if ($it['rasa'] !== 'Original/Default'): ?><br><small style="color:#999">Rasa: <?= e($it['rasa']) ?></small><?php endif; ?></div>
      <?php endforeach; ?>
      <div style="font-size:13px; color:#bbb; margin-top:8px">Ongkir: <?= $p['ongkir'] > 0 ? rupiah($p['ongkir']) : 'Gratis' ?><br>Bayar: <?= e($p['metode_pembayaran']) ?></div>
      <div style="font-size:18px; font-weight:800; color:var(--accent); margin-top:6px"><?= rupiah($p['total']) ?></div>
    </div>
    <div>
      <div style="color:var(--accent); font-weight:700; font-size:13px; margin-bottom:6px"><i class="fas fa-location-dot"></i> Alamat Pengantaran</div>
      <div style="font-size:13.5px; line-height:1.6"><?= nl2br(e($p['alamat'])) ?></div>
      <?php if ($p['nama_kurir']): ?>
        <div style="margin-top:10px; font-size:13px; color:var(--biru)"><i class="fas fa-motorcycle"></i> Kurir: <b><?= e($p['nama_kurir']) ?></b> <?= e($p['no_kurir'] ?? '') ?></div>
      <?php endif; ?>
    </div>

    <form method="post" style="background:rgba(255,255,255,.03); border:1px solid var(--garis); border-radius:14px; padding:14px">
      <?= csrf_input() ?>
      <input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
      <input type="hidden" name="kembali_s" value="<?= e($filter) ?>"><input type="hidden" name="kembali_q" value="<?= e($cari) ?>">
      <div class="fg"><label>Ubah Status</label>
        <select class="input" name="status" onchange="tampilKurir(this)">
          <?php foreach ($DAFTAR_STATUS as $k => $label): ?>
            <option value="<?= $k ?>" <?= $p['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="kotak-kurir" style="display:<?= $p['status'] === 'diantar' ? 'block' : 'none' ?>">
        <div class="fg"><label>Nama Kurir</label><input class="input" type="text" name="nama_kurir" value="<?= e($p['nama_kurir'] ?? '') ?>" placeholder="contoh: Pak Budi"></div>
        <div class="fg"><label>No. WhatsApp Kurir</label><input class="input" type="text" name="no_kurir" value="<?= e($p['no_kurir'] ?? '') ?>" placeholder="08xxxxxxxxxx"></div>
      </div>
      <div class="fg"><label>Catatan untuk pelanggan (opsional)</label><input class="input" type="text" name="catatan_admin" maxlength="250" value="<?= e($p['catatan_admin'] ?? '') ?>"></div>
      <button class="tombol" style="margin-top:6px"><i class="fas fa-floppy-disk"></i> Simpan Status</button>
    </form>
  </div>
</div>
<?php endforeach; ?>
<?php if (!$daftar): ?><div class="kartu"><div class="kosong">Tidak ada pesanan<?= $filter || $cari ? ' dengan filter ini' : ' masuk' ?>.</div></div><?php endif; ?>

<script>
  function tampilKurir(sel) {
    const kotak = sel.closest('form').querySelector('.kotak-kurir');
    kotak.style.display = sel.value === 'diantar' ? 'block' : 'none';
  }
</script>
<?php kaki_admin(); ?>
