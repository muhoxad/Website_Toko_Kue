<?php
require_once __DIR__ . '/kerangka.php';

// ---------- Aksi ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'ubah') {
        $nama   = trim($_POST['nama_produk'] ?? '');
        $harga  = (int)($_POST['harga'] ?? 0);
        $stok   = ($_POST['stok'] ?? 'Ada') === 'Habis' ? 'Habis' : 'Ada';
        $desk   = trim($_POST['deskripsi'] ?? '');
        $min    = max(0, (int)($_POST['ongkir_min_qty'] ?? 0));
        $biaya  = max(0, (int)($_POST['ongkir_biaya'] ?? 0));
        $rasa   = isset($_POST['pilih_rasa']) ? 1 : 0;
        $laris  = isset($_POST['terlaris']) ? 1 : 0;
        $gambar = upload_gambar('gambar', 'menu_');

        if ($nama === '' || $harga <= 0) {
            flash_set("Nama menu dan harga wajib diisi dengan benar.", true);
        } elseif ($aksi === 'tambah') {
            if (!$gambar) {
                flash_set("Gambar menu wajib diupload (jpg/png/webp, maks 5 MB).", true);
            } elseif (jalankan($koneksi,
                "INSERT INTO produk (nama_produk, harga, stok, gambar, deskripsi, ongkir_min_qty, ongkir_biaya, pilih_rasa, terlaris) VALUES (?,?,?,?,?,?,?,?,?)",
                "sisssiiii", [$nama, $harga, $stok, $gambar, $desk, $min, $biaya, $rasa, $laris])) {
                $baru_id = mysqli_insert_id($koneksi);
                jalankan($koneksi, "INSERT INTO cerita_produk (produk_id) VALUES (?)", "i", [$baru_id]);
                flash_set("Menu baru \"$nama\" berhasil ditambahkan dan langsung tampil di toko.");
            } else {
                flash_set("Gagal menyimpan menu.", true);
            }
        } else {
            $id = (int)$_POST['id'];
            if ($gambar) {
                $ok = jalankan($koneksi, "UPDATE produk SET nama_produk=?, harga=?, stok=?, gambar=?, deskripsi=?, ongkir_min_qty=?, ongkir_biaya=?, pilih_rasa=?, terlaris=? WHERE id=?",
                    "sisssiiiii", [$nama, $harga, $stok, $gambar, $desk, $min, $biaya, $rasa, $laris, $id]);
            } else {
                $ok = jalankan($koneksi, "UPDATE produk SET nama_produk=?, harga=?, stok=?, deskripsi=?, ongkir_min_qty=?, ongkir_biaya=?, pilih_rasa=?, terlaris=? WHERE id=?",
                    "sissiiiii", [$nama, $harga, $stok, $desk, $min, $biaya, $rasa, $laris, $id]);
            }
            flash_set($ok ? "Menu berhasil diperbarui." : "Gagal memperbarui menu.", !$ok);
        }
    } elseif ($aksi === 'hapus') {
        $ok = jalankan($koneksi, "DELETE FROM produk WHERE id = ?", "i", [(int)$_POST['id']]);
        flash_set($ok ? "Menu dihapus (riwayat pesanan lama tetap tersimpan)." : "Gagal menghapus menu.", !$ok);
    } elseif ($aksi === 'toggle') {
        jalankan($koneksi, "UPDATE produk SET stok = IF(stok='Habis','Ada','Habis') WHERE id = ?", "i", [(int)$_POST['id']]);
        flash_set("Status P.O menu diperbarui.");
    }
    header("Location: menu.php"); exit;
}

$daftar = ambil_semua($koneksi, "SELECT * FROM produk ORDER BY id DESC");

kepala_admin('Kelola Menu', 'menu');
?>
<div class="judul-halaman">
  <div><h1>Kelola Menu</h1><p>Tambah menu baru, upload gambar, atur harga, ongkir, dan buka/tutup P.O.</p></div>
  <button class="tombol" onclick="bukaForm()"><i class="fas fa-plus"></i> Tambah Menu Baru</button>
</div>
<?php flash_tampil(); ?>

<div class="kartu">
  <h2><i class="fas fa-list"></i> Daftar Menu (<?= count($daftar) ?>)</h2>
  <div class="gulir">
  <table>
    <thead><tr><th>Gambar</th><th>Nama Menu</th><th>Harga</th><th>Ongkir</th><th>Status P.O</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($daftar as $p): $habis = stripos($p['stok'], 'habis') !== false; ?>
      <tr>
        <td><img class="mini" src="../gambar/<?= e($p['gambar']) ?>" alt=""></td>
        <td><b><?= e($p['nama_produk']) ?></b>
          <?php if ($p['terlaris']): ?><span class="lencana" style="margin-left:6px">TERLARIS</span><?php endif; ?>
          <br><small style="color:#888"><?= e($p['deskripsi']) ?></small></td>
        <td style="color:var(--accent)"><?= rupiah($p['harga']) ?></td>
        <td><?= $p['ongkir_min_qty'] > 0 ? "Gratis min. " . (int)$p['ongkir_min_qty'] . " pcs<br><small style='color:#888'>kurang: " . rupiah($p['ongkir_biaya']) . "</small>" : "Selalu gratis" ?></td>
        <td>
          <form method="post" style="display:inline"><?= csrf_input() ?>
            <input type="hidden" name="aksi" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button class="tombol kecil <?= $habis ? 'merah' : 'hijau' ?>" title="Klik untuk ganti"><?= $habis ? 'Tutup (Habis)' : 'Buka P.O' ?></button>
          </form>
        </td>
        <td style="white-space:nowrap">
          <button class="tombol kecil kuning" onclick='bukaForm(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'><i class="fas fa-pen"></i> Edit</button>
          <form method="post" style="display:inline" onsubmit="return confirm('Hapus menu <?= e(addslashes($p['nama_produk'])) ?>?')"><?= csrf_input() ?>
            <input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button class="tombol kecil merah"><i class="fas fa-trash"></i></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="6" class="kosong">Belum ada menu. Klik "Tambah Menu Baru".</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<!-- MODAL TAMBAH / EDIT -->
<div class="modal" id="modalMenu">
  <div class="modal-isi">
    <h3 id="judulForm"><i class="fas fa-plus-circle"></i> Tambah Menu Baru</h3>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_input() ?>
      <input type="hidden" name="aksi" id="f_aksi" value="tambah">
      <input type="hidden" name="id" id="f_id" value="">
      <div class="form-grid">
        <div class="fg penuh"><label>Nama Menu / Kue</label><input class="input" type="text" name="nama_produk" id="f_nama" required></div>
        <div class="fg"><label>Harga (Rp)</label><input class="input" type="number" min="1" name="harga" id="f_harga" required></div>
        <div class="fg"><label>Status P.O</label>
          <select class="input" name="stok" id="f_stok"><option value="Ada">Buka P.O (Ada)</option><option value="Habis">Tutup P.O (Habis)</option></select></div>
        <div class="fg penuh"><label>Gambar Menu <small id="ketGambar">(wajib, jpg/png/webp maks 5 MB)</small></label>
          <input class="input" type="file" name="gambar" id="f_gambar" accept="image/*" onchange="pratinjau(this)">
          <img id="pratinjauGambar" src="" alt="" style="display:none; margin-top:10px; width:120px; height:120px; object-fit:cover; border-radius:12px; border:1px solid var(--garis-merah)"></div>
        <div class="fg penuh"><label>Deskripsi Singkat</label><input class="input" type="text" maxlength="250" name="deskripsi" id="f_desk" placeholder="contoh: Gratis Ongkir"></div>
        <div class="fg"><label>Gratis ongkir mulai (pcs)</label><input class="input" type="number" min="0" name="ongkir_min_qty" id="f_min" value="0"><small>0 = selalu gratis ongkir</small></div>
        <div class="fg"><label>Ongkir jika kurang (Rp)</label><input class="input" type="number" min="0" name="ongkir_biaya" id="f_biaya" value="2000"></div>
        <div class="fg penuh">
          <label class="centang"><input type="checkbox" name="pilih_rasa" id="f_rasa"> Pelanggan wajib memilih jumlah per varian rasa (varian diatur di menu "Cerita & Varian")</label>
          <label class="centang"><input type="checkbox" name="terlaris" id="f_laris"> Tampilkan lencana "TERLARIS"</label>
        </div>
      </div>
      <div style="display:flex; gap:10px; margin-top:12px">
        <button class="tombol" style="flex:1; justify-content:center"><i class="fas fa-floppy-disk"></i> Simpan</button>
        <button type="button" class="tombol abu" onclick="tutupForm()">Batal</button>
      </div>
    </form>
  </div>
</div>

<script>
  function bukaForm(p) {
    const f = id => document.getElementById(id);
    f('pratinjauGambar').style.display = 'none';
    f('f_gambar').value = '';
    if (p) {
      f('judulForm').innerHTML = '<i class="fas fa-pen"></i> Edit Menu';
      f('f_aksi').value = 'ubah'; f('f_id').value = p.id;
      f('f_nama').value = p.nama_produk; f('f_harga').value = p.harga;
      f('f_stok').value = (p.stok || '').toLowerCase().includes('habis') ? 'Habis' : 'Ada';
      f('f_desk').value = p.deskripsi; f('f_min').value = p.ongkir_min_qty; f('f_biaya').value = p.ongkir_biaya;
      f('f_rasa').checked = p.pilih_rasa == 1; f('f_laris').checked = p.terlaris == 1;
      f('f_gambar').required = false; f('ketGambar').innerText = '(kosongkan jika tidak ingin mengganti)';
      f('pratinjauGambar').src = '../gambar/' + p.gambar; f('pratinjauGambar').style.display = 'block';
    } else {
      f('judulForm').innerHTML = '<i class="fas fa-plus-circle"></i> Tambah Menu Baru';
      f('f_aksi').value = 'tambah'; f('f_id').value = '';
      ['f_nama','f_harga','f_desk'].forEach(i => f(i).value = '');
      f('f_stok').value = 'Ada'; f('f_min').value = 0; f('f_biaya').value = 2000;
      f('f_rasa').checked = false; f('f_laris').checked = false;
      f('f_gambar').required = true; f('ketGambar').innerText = '(wajib, jpg/png/webp maks 5 MB)';
    }
    f('modalMenu').classList.add('tampil');
  }
  function tutupForm() { document.getElementById('modalMenu').classList.remove('tampil'); }
  function pratinjau(input) {
    const img = document.getElementById('pratinjauGambar');
    if (input.files && input.files[0]) { img.src = URL.createObjectURL(input.files[0]); img.style.display = 'block'; }
  }
</script>
<?php kaki_admin(); ?>
