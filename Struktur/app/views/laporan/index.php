<?php
$q = http_build_query(['dari' => $dari, 'sampai' => $sampai]);
$maxMenu = max(1, (int) ($terlaris[0]['qty'] ?? 1));
$sumKomp = max(1, $komposisi['Harian']['nilai'] + $komposisi['PO']['nilai']);
$pctPo = round($komposisi['PO']['nilai'] / $sumKomp * 100);
?>
<div class="page-head">
  <div><p class="eyebrow">Omzet − belanja bahan</p>
    <h2 class="h2"><?= e(tgl($dari)) ?> – <?= e(tgl($sampai)) ?></h2></div>
  <div class="head-actions">
    <a class="btn btn-ghost" href="<?= url('laporan/export?' . $q) ?>"><?= icon('download') ?>Unduh CSV</a>
    <button class="btn btn-ghost" type="button" data-print><?= icon('print') ?>Cetak</button>
  </div>
</div>

<form class="filters no-print" method="get">
  <label class="field"><span>Dari</span><input type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label class="field"><span>Sampai</span><input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
  <button class="btn btn-ghost" type="submit">Terapkan</button>
  <?php $bln = date('Y-m-01'); ?>
  <a class="btn btn-link" href="<?= url('laporan?dari=' . $bln . '&sampai=' . date('Y-m-d')) ?>">Bulan ini</a>
  <a class="btn btn-link" href="<?= url('laporan?dari=' . date('Y-m-d', strtotime('-6 days')) . '&sampai=' . date('Y-m-d')) ?>">7 hari terakhir</a>
</form>

<section class="kpis kpis-3">
  <article class="kpi"><p class="kpi-label">Omzet masuk</p><p class="kpi-value"><?= rupiah($total['omzet']) ?></p><p class="kpi-note"><?= num($total['hari']) ?> hari tercatat</p></article>
  <article class="kpi"><p class="kpi-label">Belanja bahan</p><p class="kpi-value"><?= rupiah($total['belanja']) ?></p></article>
  <article class="kpi kpi-hero"><p class="kpi-label">Laba kotor</p><p class="kpi-value <?= $total['laba'] < 0 ? 'neg' : '' ?>"><?= rupiah($total['laba']) ?></p>
    <p class="kpi-note">Rata-rata <?= rupiah($total['hari'] ? intdiv($total['laba'], $total['hari']) : 0) ?>/hari</p></article>
</section>

<section class="card">
  <div class="card-head"><h3 class="h3">Grafik harian</h3>
    <span class="legend"><i class="sw sw-in"></i>Pemasukan <i class="sw sw-out"></i>Pengeluaran</span></div>
  <?= svg_bars($seri) ?>
</section>

<div class="grid-2">
  <section class="card">
    <h3 class="h3">Rekap harian</h3>
    <?php if (!$rekap): ?>
      <p class="empty">Tidak ada data pada rentang ini.</p>
    <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Tanggal</th><th class="num">Trx lunas</th><th class="num">Omzet</th><th class="num">Belanja</th><th class="num">Laba kotor</th></tr></thead>
      <tbody>
      <?php foreach ($rekap as $r): ?>
        <tr>
          <td><?= e(hari($r['tgl'])) ?>, <?= e(tgl($r['tgl'])) ?></td>
          <td class="num"><?= num($r['jml_transaksi']) ?></td>
          <td class="num"><?= rupiah($r['omzet']) ?></td>
          <td class="num"><?= rupiah($r['belanja']) ?></td>
          <td class="num"><strong class="<?= $r['laba'] < 0 ? 'neg' : '' ?>"><?= rupiah($r['laba']) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td>Total</td><td></td><td class="num"><?= rupiah($total['omzet']) ?></td><td class="num"><?= rupiah($total['belanja']) ?></td>
        <td class="num"><?= rupiah($total['laba']) ?></td></tr></tfoot>
    </table></div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h3 class="h3">Kue terlaris</h3>
    <?php if (!$terlaris): ?><p class="empty">Belum ada penjualan.</p>
    <?php else: ?>
      <ol class="rank">
        <?php foreach ($terlaris as $r): ?>
          <li><div class="rank-top"><span><?= e($r['nama_menu']) ?></span><strong><?= num($r['qty']) ?> pcs</strong></div>
            <div class="meter"><span style="width:<?= round($r['qty'] / $maxMenu * 100) ?>%"></span></div></li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <div class="split">
      <div class="split-head"><span>Etalase harian</span><span>Pre-Order</span></div>
      <div class="split-bar"><span class="split-po" style="width:<?= $pctPo ?>%"></span></div>
      <div class="split-foot"><span><?= rupiah($komposisi['Harian']['nilai']) ?></span><span><?= rupiah($komposisi['PO']['nilai']) ?></span></div>
    </div>
  </section>
</div>