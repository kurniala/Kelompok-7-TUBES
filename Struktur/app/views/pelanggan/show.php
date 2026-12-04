<div class="page-head">
  <div><p class="eyebrow">Pelanggan</p><h2 class="h2"><?= e($row['nama_pelanggan']) ?></h2>
    <p><a href="<?= e(wa_link($row['no_wa'])) ?>" target="_blank" rel="noopener"><?= icon('wa') ?> <?= e($row['no_wa']) ?></a></p></div>
  <div class="head-actions">
    <a class="btn btn-ghost" href="<?= url('pelanggan/edit/' . $row['id_pelanggan']) ?>"><?= icon('edit') ?>Ubah</a>
    <a class="btn btn-primary" href="<?= url('transaksi/create?pelanggan=' . $row['id_pelanggan']) ?>"><?= icon('plus') ?>PO baru</a>
  </div>
</div>

<section class="card">
  <h3 class="h3">Riwayat pesanan</h3>
<?php if (!$riwayat): ?>
  <p class="empty">Belum ada pesanan dari pelanggan ini.</p>
<?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>#</th><th>Tanggal</th><th>Jam</th><th>Tipe</th><th class="num">Total</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($riwayat as $r): ?>
      <tr>
        <td><a href="<?= url('transaksi/show/' . $r['id_transaksi']) ?>">#<?= (int) $r['id_transaksi'] ?></a></td>
        <td><?= e(tgl($r['tgl_transaksi'])) ?></td><td><?= e(jam($r['jam_ambil'])) ?></td>
        <td><?= badge_tipe($r['tipe_transaksi']) ?></td>
        <td class="num"><?= rupiah($r['grand']) ?></td><td><?= badge_status($r['status_bayar']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>