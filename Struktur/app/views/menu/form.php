<?php $action = $row ? url('menu/update/' . $row['id_menu']) : url('menu/store'); ?>
<section class="card form-card">
  <form method="post" action="<?= $action ?>">
    <?= csrf_field() ?>
    <label class="field"><span>Nama kue</span>
      <input type="text" name="nama_menu" maxlength="100" required value="<?= e(old('nama_menu', $row['nama_menu'] ?? '')) ?>"></label>
    <label class="field"><span>Harga satuan (Rp)</span>
      <input type="number" name="harga" min="100" step="100" required value="<?= e(old('harga', $row['harga'] ?? '')) ?>">
      <small class="muted">Varian harga pada laporan: 2.000 · 2.500 · 3.000 · 5.000. Mengubah harga tidak mengubah transaksi lama.</small></label>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="<?= url('menu') ?>">Batal</a>
    </div>
  </form>
</section>