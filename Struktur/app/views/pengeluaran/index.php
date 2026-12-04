<div class="page-head">
  <div><p class="eyebrow">Belanja bahan &amp; operasional</p><h2 class="h2"><?= rupiah($data['sum']) ?></h2>
    <p class="muted small"><?= num($data['total']) ?> catatan<?= ($dari || $sampai || $q) ? ' sesuai filter' : '' ?></p></div>
  <div class="head-actions"><a class="btn btn-primary" href="<?= url('pengeluaran/create') ?>"><?= icon('plus') ?>Catat pengeluaran</a></div>
</div>

<form class="filters" method="get">
  <label class="field"><span>Dari</span><input type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label class="field"><span>Sampai</span><input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
  <label class="field"><span>Cari deskripsi</span><input type="search" name="q" value="<?= e($q) ?>" placeholder="mis. tepung"></label>
  <button class="btn btn-ghost" type="submit"><?= icon('search') ?>Filter</button>
</form>

<section class="card">
<?php if (!$data['rows']): ?>
  <p class="empty">Belum ada pengeluaran yang tercatat.</p>
<?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Tanggal</th><th>Deskripsi</th><th class="num">Nominal</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($data['rows'] as $r): ?>
      <tr>
        <td><?= e(tgl($r['tgl_pengeluaran'])) ?></td>
        <td><?= e($r['deskripsi']) ?></td>
        <td class="num"><?= rupiah($r['nominal']) ?></td>
        <td class="actions">
          <a class="btn btn-ghost btn-sm" href="<?= url('pengeluaran/edit/' . $r['id_pengeluaran']) ?>"><?= icon('edit') ?>Ubah</a>
          <form method="post" action="<?= url('pengeluaran/delete/' . $r['id_pengeluaran']) ?>" data-confirm="Hapus catatan ini?">
            <?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?>Hapus</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= paginate($page, $data['pages'], ['dari' => $dari, 'sampai' => $sampai, 'q' => $q]) ?>
<?php endif; ?>
</section>