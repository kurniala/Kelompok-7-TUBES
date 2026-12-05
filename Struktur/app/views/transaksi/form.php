<?php
$editing = $t !== null;
$action = $editing ? url('transaksi/update/' . $t['id_transaksi']) : url('transaksi/store');

$tipe   = old('tipe_transaksi', $t['tipe_transaksi'] ?? (isset($_GET['pelanggan']) ? 'PO' : 'Harian'));
$tgl    = old('tgl_transaksi', $t['tgl_transaksi'] ?? date('Y-m-d'));
$jamV   = old('jam_ambil', isset($t['jam_ambil']) ? jam($t['jam_ambil']) : '');
$pelV   = (int) old('id_pelanggan', $t['id_pelanggan'] ?? (int) ($_GET['pelanggan'] ?? 0));
$antarV = old('biaya_antar', $t['biaya_antar'] ?? 0);
$dpV    = old('nominal_dp', ($t['tipe_transaksi'] ?? '') === 'PO' ? ($t['nominal_dp'] ?? 0) : 0);

$rows = [];
if (isset($_SESSION['_old']['id_menu'])) {
    foreach ((array) $_SESSION['_old']['id_menu'] as $i => $mid) {
        $rows[] = ['id_menu' => (int) $mid, 'qty' => (int) ($_SESSION['_old']['qty'][$i] ?? 0)];
    }
} elseif ($items) {
    foreach ($items as $it) {
        $rows[] = ['id_menu' => (int) $it['id_menu'], 'qty' => (int) $it['qty']];
    }
}
if (!$rows) {
    $rows[] = ['id_menu' => 0, 'qty' => 1];
}

$groups = [];
foreach ($menus as $m) {
    $groups[(int) $m['harga']][] = $m;
}
ksort($groups);

$menuOptions = function (int $selected) use ($groups): string {
    $h = '<option value="">— pilih kue —</option>';
    foreach ($groups as $harga => $list) {
        $h .= '<optgroup label="' . e(rupiah($harga)) . '">';
        foreach ($list as $m) {
            $h .= '<option value="' . (int) $m['id_menu'] . '" data-harga="' . (int) $m['harga'] . '"'
                . ((int) $m['id_menu'] === $selected ? ' selected' : '') . '>' . e($m['nama_menu']) . '</option>';
        }
        $h .= '</optgroup>';
    }
    return $h;
};
?>
<form method="post" action="<?= $action ?>" class="trx-form" id="trx-form"
      data-min-qty="<?= (int) $rules['min_qty'] ?>" data-dp-threshold="<?= (int) $rules['dp'] ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="po_min_baru">
  <input type="hidden" name="trx_id" value="<?= (int) ($t['id_transaksi'] ?? 0) ?>">

  <div class="trx-layout">
    <div class="trx-main">
      <section class="card">
        <h3 class="h3">Jenis &amp; jadwal</h3>
        <fieldset class="seg" aria-label="Tipe transaksi">
          <label><input type="radio" name="tipe_transaksi" value="Harian" <?= $tipe === 'Harian' ? 'checked' : '' ?>><span>Harian (etalase)</span></label>
          <label><input type="radio" name="tipe_transaksi" value="PO" <?= $tipe === 'PO' ? 'checked' : '' ?>><span>Pre-Order (PO)</span></label>
        </fieldset>

        <div class="form-grid">
          <label class="field"><span data-label-tgl>Tanggal</span>
            <input type="date" name="tgl_transaksi" value="<?= e($tgl) ?>" required></label>
          <label class="field po-only"><span>Jam ambil</span>
            <input type="time" name="jam_ambil" value="<?= e($jamV) ?>"></label>
          <label class="field span-2"><span>Pelanggan <em class="muted harian-only">(opsional untuk penjualan harian)</em></span>
            <select name="id_pelanggan">
              <option value="0">— walk-in / tanpa pelanggan —</option>
              <?php foreach ($pelanggan as $p): ?>
                <option value="<?= (int) $p['id_pelanggan'] ?>" <?= $pelV === (int) $p['id_pelanggan'] ? 'selected' : '' ?>><?= e($p['nama_pelanggan']) ?> · <?= e($p['no_wa']) ?></option>
              <?php endforeach; ?>
            </select>
            <small class="muted po-only">Belum terdaftar? <a href="<?= url('pelanggan/create') ?>" target="_blank">Tambah pelanggan</a>, lalu muat ulang halaman ini.</small>
          </label>
        </div>
      </section>

      <section class="card">
        <div class="card-head"><h3 class="h3">Item kue</h3>
          <button class="btn btn-ghost btn-sm" type="button" data-add-row><?= icon('plus') ?>Tambah baris</button></div>
        <div class="items" id="items">
          <?php foreach ($rows as $r): ?>
            <div class="item-row" data-row>
              <label class="field"><span class="sr-only">Menu</span>
                <select name="id_menu[]" data-menu><?= $menuOptions($r['id_menu']) ?></select></label>
              <label class="field"><span class="sr-only">Jumlah</span>
                <input type="number" name="qty[]" min="1" step="1" inputmode="numeric" value="<?= (int) $r['qty'] ?>" data-qty></label>
              <output class="item-sub" data-sub>Rp0</output>
              <button class="icon-btn" type="button" data-del-row aria-label="Hapus baris"><?= icon('trash') ?></button>
            </div>
          <?php endforeach; ?>
        </div>
        <template id="row-tpl">
          <div class="item-row" data-row>
            <label class="field"><span class="sr-only">Menu</span>
              <select name="id_menu[]" data-menu><?= $menuOptions(0) ?></select></label>
            <label class="field"><span class="sr-only">Jumlah</span>
              <input type="number" name="qty[]" min="1" step="1" inputmode="numeric" value="1" data-qty></label>
            <output class="item-sub" data-sub>Rp0</output>
            <button class="icon-btn" type="button" data-del-row aria-label="Hapus baris"><?= icon('trash') ?></button>
          </div>
        </template>
        <p class="muted small">Harga mengikuti master menu dan dihitung ulang di server saat disimpan.</p>
      </section>
    </div>

    <aside class="trx-side">
      <section class="card sticky">
        <h3 class="h3">Ringkasan</h3>
        <dl class="sum">
          <div><dt>Jumlah kue</dt><dd data-out-qty>0 pcs</dd></div>
          <div><dt>Total kue</dt><dd data-out-total>Rp0</dd></div>
        </dl>
        <label class="field po-only"><span>Biaya antar (Rp)</span>
          <input type="number" name="biaya_antar" min="0" step="1" value="<?= (int) $antarV ?>" data-antar></label>
        <dl class="sum">
          <div class="sum-grand"><dt>Total tagihan</dt><dd data-out-grand>Rp0</dd></div>
        </dl>
        <label class="field po-only"><span>DP / dibayar (Rp)</span>
          <input type="number" name="nominal_dp" min="0" step="1" value="<?= (int) $dpV ?>" data-dp></label>
        <dl class="sum po-only">
          <div data-sisa-row><dt>Sisa tagihan</dt><dd data-out-sisa>Rp0</dd></div>
        </dl>

        <ul class="rules po-only" aria-live="polite">
          <li data-rule-qty>PO minimal <?= (int) $rules['min_qty'] ?> pcs
            <button class="btn btn-ghost btn-sm" type="button" data-ubah-min="<?= url('transaksi/minpo') ?>"
            style="min-height:24px;padding:1px 8px;font-size:12px;margin-left:8px">Ubah</button>
          </li>
          <li data-rule-dp>DP wajib jika total di atas <?= e(rupiah($rules['dp'])) ?></li>
        </ul>
        <p class="muted small harian-only">Penjualan harian dibayar tunai dan langsung berstatus Lunas.</p>

        <div class="form-actions">
          <button class="btn btn-primary btn-block" type="submit"><?= $editing ? 'Simpan perubahan' : 'Simpan transaksi' ?></button>
          <a class="btn btn-ghost btn-block" href="<?= url($editing ? 'transaksi/show/' . $t['id_transaksi'] : 'transaksi') ?>">Batal</a>
        </div>
      </section>
    </aside>
  </div>
</form>
