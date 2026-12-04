<div class="page-head">
  <div><p class="eyebrow">Master data</p><h2 class="h2"><?= count($rows) ?> varian kue</h2></div>
  <div class="head-actions"><a class="btn btn-primary" href="<?= url('menu/create') ?>"><?= icon('plus') ?>Tambah menu</a></div>
</div>

<form class="filters" method="get">
  <label class="field"><span>Cari nama</span><input type="search" name="q" value="<?= e($q) ?>" placeholder="mis. risol"></label>
  <label class="field"><span>Harga</span>
    <select name="harga"><option value="0">Semua</option>
      <?php foreach ($hargaOp as $h): ?><option value="<?= (int) $h ?>" <?= (int) $h === $harga ? 'selected' : '' ?>><?= rupiah($h) ?></option><?php endforeach; ?>
    </select></label>
  <button class="btn btn-ghost" type="submit"><?= icon('search') ?>Filter</button>
</form>

<section class="card">
<?php if (!$rows): ?>
  <p class="empty">Tidak ada menu yang cocok.</p>
<?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Nama kue</th><th class="num">Harga</th><th class="num">Terjual (pcs)</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['nama_menu']) ?></td>
        <td class="num"><?= rupiah($r['harga']) ?></td>
        <td class="num"><?= num($r['terjual']) ?></td>
        <td class="actions">
          <a class="btn btn-ghost btn-sm" href="<?= url('menu/edit/' . $r['id_menu']) ?>"><?= icon('edit') ?>Ubah</a>
          <form method="post" action="<?= url('menu/delete/' . $r['id_menu']) ?>" data-confirm="Hapus menu &quot;<?= e($r['nama_menu']) ?>&quot;?">
            <?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?>Hapus</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>