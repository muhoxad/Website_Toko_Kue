<?php
require_once __DIR__ . '/kerangka.php';

$semua = ambil_semua($koneksi, "SELECT id, nama_produk FROM produk ORDER BY id");
$id = (int)($_GET['id'] ?? ($_POST['produk_id'] ?? ($semua[0]['id'] ?? 0)));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)$_POST['produk_id'];

    if ($aksi === 'cerita') {
        $gambar = upload_gambar('gambar_cerita', 'cerita_');
        $ada = ambil_satu($koneksi, "SELECT produk_id FROM cerita_produk WHERE produk_id = ?", "i", [$id]);
        if (!$ada) jalankan($koneksi, "INSERT INTO cerita_produk (produk_id) VALUES (?)", "i", [$id]);
        $ok = jalankan($koneksi, "UPDATE cerita_produk SET sub_judul_1=?, isi_cerita_1=?, sub_judul_2=?, isi_cerita_2=?, sub_judul_3=?, isi_cerita_3=? WHERE produk_id=?",
            "ssssssi", [trim($_POST['sub_judul_1']), trim($_POST['isi_cerita_1']), trim($_POST['sub_judul_2']), trim($_POST['isi_cerita_2']),
                        trim($_POST['sub_judul_3']), trim($_POST['isi_cerita_3']), $id]);
        if ($gambar) jalankan($koneksi, "UPDATE cerita_produk SET gambar_cerita=? WHERE produk_id=?", "si", [$gambar, $id]);
        flash_set($ok ? "Cerita menu berhasil diperbarui." : "Gagal menyimpan cerita.", !$ok);

    } elseif ($aksi === 'varian_simpan') {
        $vid   = (int)($_POST['id_varian'] ?? 0);
        $data  = [trim($_POST['nama_varian']), trim($_POST['deskripsi_varian']), trim($_POST['warna_border']), trim($_POST['warna_teks']), trim($_POST['icon_class'])];
        if ($vid) {
            $ok = jalankan($koneksi, "UPDATE varian_rasa SET nama_varian=?, deskripsi_varian=?, warna_border=?, warna_teks=?, icon_class=? WHERE id=? AND produk_id=?",
                "sssssii", array_merge($data, [$vid, $id]));
        } else {
            $ok = jalankan($koneksi, "INSERT INTO varian_rasa (nama_varian, deskripsi_varian, warna_border, warna_teks, icon_class, produk_id) VALUES (?,?,?,?,?,?)",
                "sssssi", array_merge($data, [$id]));
        }
        flash_set($ok ? "Varian berhasil disimpan." : "Gagal menyimpan varian.", !$ok);

    } elseif ($aksi === 'varian_hapus') {
        $ok = jalankan($koneksi, "DELETE FROM varian_rasa WHERE id=? AND produk_id=?", "ii", [(int)$_POST['id_varian'], $id]);
        flash_set($ok ? "Varian dihapus." : "Gagal menghapus varian.", !$ok);
    }
    header("Location: kelola_cerita.php?id=$id"); exit;
}

$produk  = $id ? ambil_satu($koneksi, "SELECT * FROM produk WHERE id = ?", "i", [$id]) : null;
$cerita  = $produk ? (ambil_satu($koneksi, "SELECT * FROM cerita_produk WHERE produk_id = ?", "i", [$id]) ?: []) : [];
$varian  = $produk ? ambil_semua($koneksi, "SELECT * FROM varian_rasa WHERE produk_id = ? ORDER BY id", "i", [$id]) : [];

kepala_admin('Cerita & Varian', 'cerita');
?>
<div class="judul-halaman">
  <div><h1>Cerita & Varian</h1><p>Teks sejarah, gambar cerita, dan varian rasa yang tampil di halaman detail tiap menu.</p></div>
  <form method="get"><select class="input" name="id" onchange="this.form.submit()" style="min-width:240px">
    <?php foreach ($semua as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $s['id'] == $id ? 'selected' : '' ?>><?= e($s['nama_produk']) ?></option><?php endforeach; ?>
  </select></form>
</div>
<?php flash_tampil(); ?>

<?php if (!$produk): ?>
  <div class="kartu"><div class="kosong">Belum ada menu. Tambahkan menu dulu di halaman Kelola Menu.</div></div>
<?php else: ?>

<div class="kartu">
  <h2><i class="fas fa-book-open"></i> Cerita: <?= e($produk['nama_produk']) ?></h2>
  <form method="post" enctype="multipart/form-data"><?= csrf_input() ?>
    <input type="hidden" name="aksi" value="cerita"><input type="hidden" name="produk_id" value="<?= $id ?>">
    <div class="form-grid">
      <div class="fg penuh"><label>Ganti Gambar Cerita (opsional, kosong = pakai gambar menu)</label><input class="input" type="file" name="gambar_cerita" accept="image/*"></div>
      <?php for ($n = 1; $n <= 3; $n++): ?>
        <div class="fg penuh"><label>Sub Judul <?= $n ?></label><input class="input" type="text" name="sub_judul_<?= $n ?>" value="<?= e($cerita["sub_judul_$n"] ?? '') ?>"></div>
        <div class="fg penuh"><label>Isi Cerita <?= $n ?></label><textarea class="input" rows="3" name="isi_cerita_<?= $n ?>"><?= e($cerita["isi_cerita_$n"] ?? '') ?></textarea></div>
      <?php endfor; ?>
    </div>
    <button class="tombol" style="margin-top:10px"><i class="fas fa-floppy-disk"></i> Simpan Cerita</button>
  </form>
</div>

<div class="kartu">
  <h2><i class="fas fa-layer-group"></i> Varian Rasa / Keunggulan
    <button class="tombol kecil" style="margin-left:auto" onclick="bukaVarian()"><i class="fas fa-plus"></i> Tambah Varian</button></h2>
  <?php if ($produk['pilih_rasa']): ?>
    <p style="font-size:12.5px; color:var(--ok); margin-bottom:12px"><i class="fas fa-circle-check"></i> Menu ini memakai varian di bawah sebagai pilihan rasa saat pelanggan memesan.</p>
  <?php endif; ?>
  <div class="gulir">
  <table>
    <thead><tr><th>Varian</th><th>Warna</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($varian as $v): ?>
      <tr>
        <td><i class="<?= e($v['icon_class']) ?>" style="color:<?= e($v['warna_teks']) ?>"></i> <b><?= e($v['nama_varian']) ?></b><br><small style="color:#888"><?= e(mb_strimwidth($v['deskripsi_varian'], 0, 80, '...')) ?></small></td>
        <td>Border: <span style="color:<?= e($v['warna_teks']) ?>"><?= e($v['warna_border']) ?></span><br>Teks: <span style="color:<?= e($v['warna_teks']) ?>"><?= e($v['warna_teks']) ?></span></td>
        <td style="white-space:nowrap">
          <button class="tombol kecil kuning" onclick='bukaVarian(<?= json_encode($v, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'><i class="fas fa-pen"></i> Edit</button>
          <form method="post" style="display:inline" onsubmit="return confirm('Hapus varian ini?')"><?= csrf_input() ?>
            <input type="hidden" name="aksi" value="varian_hapus"><input type="hidden" name="produk_id" value="<?= $id ?>"><input type="hidden" name="id_varian" value="<?= (int)$v['id'] ?>">
            <button class="tombol kecil merah"><i class="fas fa-trash"></i></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$varian): ?><tr><td colspan="3" class="kosong">Belum ada varian untuk menu ini.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="modal" id="modalVarian">
  <div class="modal-isi">
    <h3 id="judulVarian">Tambah Varian</h3>
    <form method="post"><?= csrf_input() ?>
      <input type="hidden" name="aksi" value="varian_simpan"><input type="hidden" name="produk_id" value="<?= $id ?>">
      <input type="hidden" name="id_varian" id="v_id" value="">
      <div class="fg"><label>Nama Varian</label><input class="input" type="text" name="nama_varian" id="v_nama" required></div>
      <div class="fg"><label>Deskripsi</label><textarea class="input" rows="3" name="deskripsi_varian" id="v_desk" required></textarea></div>
      <div class="fg"><label>Warna Border <small>(contoh: rgba(74, 222, 128, 0.35) atau #4ade80)</small></label><input class="input" type="text" name="warna_border" id="v_border" required></div>
      <div class="fg"><label>Warna Teks & Ikon <small>(contoh: #4ade80)</small></label><input class="input" type="text" name="warna_teks" id="v_teks" required></div>
      <div class="fg"><label>Ikon FontAwesome <small>(contoh: fas fa-leaf)</small></label><input class="input" type="text" name="icon_class" id="v_icon" required></div>
      <div style="display:flex; gap:10px; margin-top:12px">
        <button class="tombol" style="flex:1; justify-content:center"><i class="fas fa-floppy-disk"></i> Simpan</button>
        <button type="button" class="tombol abu" onclick="document.getElementById('modalVarian').classList.remove('tampil')">Batal</button>
      </div>
    </form>
  </div>
</div>
<script>
  function bukaVarian(v) {
    const f = i => document.getElementById(i);
    f('judulVarian').innerText = v ? 'Edit Varian' : 'Tambah Varian';
    f('v_id').value = v ? v.id : '';
    f('v_nama').value = v ? v.nama_varian : '';
    f('v_desk').value = v ? v.deskripsi_varian : '';
    f('v_border').value = v ? v.warna_border : 'rgba(74, 222, 128, 0.35)';
    f('v_teks').value = v ? v.warna_teks : '#4ade80';
    f('v_icon').value = v ? v.icon_class : 'fas fa-star';
    f('modalVarian').classList.add('tampil');
  }
</script>
<?php endif; ?>
<?php kaki_admin(); ?>
