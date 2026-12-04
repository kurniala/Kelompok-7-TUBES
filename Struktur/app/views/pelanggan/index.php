<div class="page-head">
  <div><p class="eyebrow">Kontak PO via WhatsApp</p><h2 class="h2"><?= count($rows) ?> pelanggan</h2></div>
  <div class="head-actions"><a class="btn btn-primary" href="<?= url('pelanggan/create') ?>"><?= icon('plus') ?>Tambah pelanggan</a></div>
</div>

<form class="filters" method="get">
  <label class="field"><span>Cari nama / nomor</span><input type="search" name="q" value="<?= e($q) ?>"></label>
  <button class="btn btn-ghost" type="submit"><?= icon('search') ?>Cari</button>
</form>

<section class="card">
<?php if (!$rows): ?>
  <p class="empty">Belum ada pelanggan<?= $q !== '' ? ' yang cocok' : '' ?>.</p>
<?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Nama</th><th>WhatsApp</th><th class="num">Transaksi</th><th class="num">Total belanja</th><th class="num">Sisa tagihan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><a href="<?= url('pelanggan/show/' . $r['id_pelanggan']) ?>"><?= e($r['nama_pelanggan']) ?></a></td>
        <td><a href="<?= e(wa_link($r['no_wa'])) ?>" target="_blank" rel="noopener"><?= e($r['no_wa']) ?></a></td>
        <td class="num"><?= num($r['jml_transaksi']) ?></td>
        <td class="num"><?= rupiah($r['total_belanja']) ?></td>
        <td class="num"><?= $r['sisa_tagihan'] > 0 ? '<strong class="warn-text">' . rupiah($r['sisa_tagihan']) . '</strong>' : '—' ?></td>
        <td class="actions">
          <a class="btn btn-ghost btn-sm" href="<?= url('pelanggan/edit/' . $r['id_pelanggan']) ?>"><?= icon('edit') ?>Ubah</a>
          <form method="post" action="<?= url('pelanggan/delete/' . $r['id_pelanggan']) ?>" data-confirm="Hapus pelanggan &quot;<?= e($r['nama_pelanggan']) ?>&quot;?">
            <?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?>Hapus</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>