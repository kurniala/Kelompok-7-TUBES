<div class="page-head">
  <div><p class="eyebrow">Penjualan harian &amp; Pre-Order</p><h2 class="h2"><?= num($data['total']) ?> transaksi</h2></div>
  <div class="head-actions"><a class="btn btn-primary" href="<?= url('transaksi/create') ?>"><?= icon('plus') ?>Transaksi baru</a></div>
</div>

<form class="filters" method="get">
  <label class="field"><span>Tipe</span>
    <select name="tipe"><option value="">Semua</option>
      <?php foreach (['Harian', 'PO'] as $o): ?><option <?= $filter['tipe'] === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></label>
  <label class="field"><span>Status</span>
    <select name="status"><option value="">Semua</option>
      <?php foreach (['Lunas', 'Belum Lunas'] as $o): ?><option <?= $filter['status'] === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></label>
  <label class="field"><span>Dari</span><input type="date" name="dari" value="<?= e($filter['dari']) ?>"></label>
  <label class="field"><span>Sampai</span><input type="date" name="sampai" value="<?= e($filter['sampai']) ?>"></label>
  <label class="field"><span>Pelanggan</span><input type="search" name="q" value="<?= e($filter['q']) ?>" placeholder="nama / WA"></label>
  <button class="btn btn-ghost" type="submit"><?= icon('search') ?>Filter</button>
</form>

<section class="card">
<?php if (!$data['rows']): ?>
  <p class="empty">Tidak ada transaksi yang cocok dengan filter.</p>
<?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>#</th><th>Tanggal</th><th>Pembeli</th><th>Tipe</th><th class="num">Qty</th><th class="num">Total</th><th class="num">Sisa</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($data['rows'] as $r): ?>
      <tr>
        <td><a href="<?= url('transaksi/show/' . $r['id_transaksi']) ?>">#<?= (int) $r['id_transaksi'] ?></a></td>
        <td><?= e(tgl($r['tgl_transaksi'])) ?><?= $r['jam_ambil'] ? '<br><span class="muted small">' . e(jam($r['jam_ambil'])) . '</span>' : '' ?></td>
        <td><?= e($r['nama_pelanggan'] ?? 'Walk-in etalase') ?></td>
        <td><?= badge_tipe($r['tipe_transaksi']) ?></td>
        <td class="num"><?= num($r['total_qty']) ?></td>
        <td class="num"><?= rupiah($r['grand']) ?></td>
        <td class="num"><?= $r['sisa'] > 0 ? '<strong class="warn-text">' . rupiah($r['sisa']) . '</strong>' : '—' ?></td>
        <td><?= badge_status($r['status_bayar']) ?></td>
        <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= url('transaksi/show/' . $r['id_transaksi']) ?>">Rincian</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= paginate($page, $data['pages'], $filter) ?>
<?php endif; ?>
</section>