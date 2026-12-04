<?php $po = $t['tipe_transaksi'] === 'PO'; ?>
<div class="page-head no-print">
  <div><p class="eyebrow">Transaksi #<?= (int) $t['id_transaksi'] ?></p>
    <h2 class="h2"><?= e($t['nama_pelanggan'] ?? 'Pelanggan walk-in etalase') ?></h2></div>
  <div class="head-actions">
    <button class="btn btn-ghost" type="button" data-print><?= icon('print') ?>Cetak nota</button>
    <a class="btn btn-ghost" href="<?= url('transaksi/edit/' . $t['id_transaksi']) ?>"><?= icon('edit') ?>Ubah</a>
    <?php if ($t['status_bayar'] === 'Belum Lunas'): ?>
      <form method="post" action="<?= url('transaksi/lunasi/' . $t['id_transaksi']) ?>" data-confirm="Catat pelunasan <?= e(rupiah($t['sisa'])) ?>?">
        <?= csrf_field() ?><input type="hidden" name="next" value="show">
        <button class="btn btn-primary" type="submit"><?= icon('check') ?>Lunasi <?= rupiah($t['sisa']) ?></button></form>
      <form method="post" action="<?= url('transaksi/delete/' . $t['id_transaksi']) ?>" data-confirm="Batalkan dan hapus transaksi ini? Tindakan tidak bisa dibatalkan.">
        <?= csrf_field() ?><button class="btn btn-danger" type="submit"><?= icon('trash') ?>Batalkan</button></form>
    <?php endif; ?>
  </div>
</div>

<section class="card nota">
  <header class="nota-head">
    <div><strong class="nota-brand">Kue Mama Kembar</strong><br><span class="muted small">Balikpapan · Nota transaksi #<?= (int) $t['id_transaksi'] ?></span></div>
    <div class="nota-badges"><?= badge_tipe($t['tipe_transaksi']) ?> <?= badge_status($t['status_bayar']) ?></div>
  </header>

  <dl class="meta">
    <div><dt>Tanggal<?= $po ? ' ambil' : '' ?></dt><dd><?= e(hari($t['tgl_transaksi'])) ?>, <?= e(tgl($t['tgl_transaksi'], true)) ?></dd></div>
    <?php if ($po): ?><div><dt>Jam ambil</dt><dd><?= e(jam($t['jam_ambil'])) ?></dd></div><?php endif; ?>
    <?php if (!empty($t['nama_pelanggan'])): ?>
      <div><dt>Pelanggan</dt><dd><?= e($t['nama_pelanggan']) ?> · <a href="<?= e(wa_link($t['no_wa'])) ?>" target="_blank" rel="noopener"><?= e($t['no_wa']) ?></a></dd></div>
    <?php endif; ?>
  </dl>

  <div class="table-wrap"><table class="table">
    <thead><tr><th>Menu</th><th class="num">Harga</th><th class="num">Qty</th><th class="num">Subtotal</th></tr></thead>
    <tbody>
    <?php $qty = 0; foreach ($items as $it): $qty += $it['qty']; ?>
      <tr><td><?= e($it['nama_menu']) ?></td><td class="num"><?= rupiah($it['harga']) ?></td>
        <td class="num"><?= num($it['qty']) ?></td><td class="num"><?= rupiah($it['subtotal']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="2"></td><td class="num"><?= num($qty) ?> pcs</td><td class="num"><?= rupiah($t['total_tagihan']) ?></td></tr>
    </tfoot>
  </table></div>

  <dl class="sum">
    <div><dt>Total kue</dt><dd><?= rupiah($t['total_tagihan']) ?></dd></div>
    <?php if ((int) $t['biaya_antar'] > 0): ?><div><dt>Biaya antar</dt><dd><?= rupiah($t['biaya_antar']) ?></dd></div><?php endif; ?>
    <div class="sum-grand"><dt>Total tagihan</dt><dd><?= rupiah($t['grand']) ?></dd></div>
    <?php if ($po): ?>
      <div><dt>DP / dibayar</dt><dd><?= rupiah($t['nominal_dp']) ?></dd></div>
      <div class="<?= $t['sisa'] > 0 ? 'sum-warn' : '' ?>"><dt>Sisa tagihan</dt><dd><?= rupiah($t['sisa']) ?></dd></div>
    <?php endif; ?>
  </dl>
</section>