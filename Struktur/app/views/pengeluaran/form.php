<?php $action = $row ? url('pengeluaran/update/' . $row['id_pengeluaran']) : url('pengeluaran/store'); ?>
<section class="card form-card">
  <form method="post" action="<?= $action ?>">
    <?= csrf_field() ?>
    <label class="field"><span>Tanggal</span>
      <input type="date" name="tgl_pengeluaran" required value="<?= e(old('tgl_pengeluaran', $row['tgl_pengeluaran'] ?? date('Y-m-d'))) ?>"></label>
    <label class="field"><span>Deskripsi</span>
      <input type="text" name="deskripsi" maxlength="255" required placeholder="mis. Tepung terigu, minyak, gas elpiji" value="<?= e(old('deskripsi', $row['deskripsi'] ?? '')) ?>"></label>
    <label class="field"><span>Nominal (Rp)</span>
      <input type="number" name="nominal" min="1" step="1" inputmode="numeric" required value="<?= e(old('nominal', $row['nominal'] ?? '')) ?>">
      <small class="muted">Total belanja sore hari (agregat), seperti yang dicatat pada laporan.</small></label>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="<?= url('pengeluaran') ?>">Batal</a>
    </div>
  </form>
</section>