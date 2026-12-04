<?php $action = $row ? url('pelanggan/update/' . $row['id_pelanggan']) : url('pelanggan/store'); ?>
<section class="card form-card">
  <form method="post" action="<?= $action ?>">
    <?= csrf_field() ?>
    <label class="field"><span>Nama pelanggan</span>
      <input type="text" name="nama_pelanggan" maxlength="100" required value="<?= e(old('nama_pelanggan', $row['nama_pelanggan'] ?? '')) ?>"></label>
    <label class="field"><span>Nomor WhatsApp</span>
      <input type="tel" name="no_wa" inputmode="numeric" maxlength="16" required placeholder="08xxxxxxxxxx" value="<?= e(old('no_wa', $row['no_wa'] ?? '')) ?>">
      <small class="muted">Unik per pelanggan, 8–15 digit.</small></label>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="<?= url('pelanggan') ?>">Batal</a>
    </div>
  </form>
</section>