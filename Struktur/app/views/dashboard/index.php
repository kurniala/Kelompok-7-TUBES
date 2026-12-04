<?php
$isToday = $tanggal === date('Y-m-d');
$omzetNow = $ringkas['omzet'];
$omzetPrev = $kemarin['omzet'];
if ($omzetPrev > 0) {
    $pct = round(($omzetNow - $omzetPrev) / $omzetPrev * 100);
    $delta = ($pct >= 0 ? '+' : '') . $pct . '% dibanding kemarin';
    $deltaCls = $pct >= 0 ? 'up' : 'down';
} else {
    $delta = 'Kemarin belum ada pemasukan';
    $deltaCls = '';
}
$labaCls = $ringkas['laba'] < 0 ? 'neg' : '';
$maxMenu = max(1, (int) ($terlaris[0]['qty'] ?? 1));
$sumKomp = max(1, $komposisi['Harian']['nilai'] + $komposisi['PO']['nilai']);
$pctPo = round($komposisi['PO']['nilai'] / $sumKomp * 100);
?>
<div class="page-head">
  <div>
    <p class="eyebrow"><?= $isToday ? 'Hari ini' : 'Tanggal dipilih' ?></p>
    <h2 class="h2"><?= e(hari($tanggal)) ?>, <?= e(tgl($tanggal, true)) ?></h2>
  </div>
  <div class="head-actions">
    <form method="get" class="inline-form">
      <label class="sr-only" for="tanggal">Pilih tanggal</label>
      <input id="tanggal" type="date" name="tanggal" value="<?= e($tanggal) ?>">
      <button class="btn btn-ghost" type="submit">Lihat</button>
    </form>
    <a class="btn btn-primary" href="<?= url('transaksi/create') ?>"><?= icon('plus') ?>Transaksi baru</a>
  </div>
</div>

<section class="kpis" aria-label="Ringkasan keuangan">
  <article class="kpi">
    <p class="kpi-label">Omzet masuk</p>
    <p class="kpi-value"><?= rupiah($ringkas['omzet']) ?></p>
    <p class="kpi-note <?= $deltaCls ?>"><?= e($delta) ?></p>
  </article>
  <article class="kpi">
    <p class="kpi-label">Belanja bahan</p>
    <p class="kpi-value"><?= rupiah($ringkas['belanja']) ?></p>
    <p class="kpi-note"><a href="<?= url('pengeluaran?dari=' . $tanggal . '&sampai=' . $tanggal) ?>">Lihat catatan belanja</a></p>
  </article>
  <article class="kpi kpi-hero">
    <p class="kpi-label">Laba kotor harian</p>
    <p class="kpi-value <?= $labaCls ?>"><?= rupiah($ringkas['laba']) ?></p>
    <p class="kpi-note">Bulan ini: <strong><?= rupiah($bulan['laba']) ?></strong></p>
  </article>
  <article class="kpi">
    <p class="kpi-label">Sisa tagihan PO</p>
    <p class="kpi-value"><?= rupiah($piutang['sisa']) ?></p>
    <p class="kpi-note"><?= num($piutang['jml']) ?> pesanan belum lunas</p>
  </article>
</section>

<div class="grid-2">
  <section class="card">
    <div class="card-head">
      <h3 class="h3">Pemasukan vs pengeluaran, 14 hari</h3>
      <span class="legend"><i class="sw sw-in"></i>Pemasukan <i class="sw sw-out"></i>Pengeluaran</span>
    </div>
    <?= svg_bars($seri) ?>
    <p class="muted small">Pemasukan dihitung dari transaksi berstatus Lunas, sesuai definisi laba kotor pada laporan.</p>
  </section>

  <section class="card">
    <h3 class="h3">Kue terlaris <span class="muted small">(14 hari)</span></h3>
    <?php if (!$terlaris): ?>
      <p class="empty">Belum ada penjualan pada periode ini.</p>
    <?php else: ?>
      <ol class="rank">
        <?php foreach ($terlaris as $r): ?>
          <li>
            <div class="rank-top"><span><?= e($r['nama_menu']) ?></span><strong><?= num($r['qty']) ?> pcs</strong></div>
            <div class="meter"><span style="width:<?= round($r['qty'] / $maxMenu * 100) ?>%"></span></div>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <div class="split">
      <div class="split-head"><span>Etalase harian</span><span>Pre-Order</span></div>
      <div class="split-bar" role="img" aria-label="Porsi pemasukan PO <?= $pctPo ?> persen">
        <span class="split-po" style="width:<?= $pctPo ?>%"></span>
      </div>
      <div class="split-foot"><span><?= rupiah($komposisi['Harian']['nilai']) ?></span><span><?= rupiah($komposisi['PO']['nilai']) ?></span></div>
    </div>
  </section>
</div>

<section class="card">
  <div class="card-head">
    <div>
      <h3 class="h3">Jadwal Pre-Order 7 hari ke depan</h3>
      <p class="muted small">Mulai menggoreng <?= (int) config('goreng_lead_hours') ?> jam sebelum jam ambil. Hubungi pelanggan lewat WhatsApp untuk penagihan sisa.</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= url('transaksi?tipe=PO&status=Belum+Lunas') ?>">Semua PO belum lunas</a>
  </div>
  <?php if (!$jadwal): ?>
    <p class="empty">Tidak ada PO terjadwal pada <?= e(tgl($tanggal)) ?> s.d. <?= e(tgl(date('Y-m-d', strtotime("$tanggal +7 days")))) ?>.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr>
        <th>Ambil</th><th>Goreng</th><th>Pelanggan</th><th class="num">Qty</th>
        <th class="num">Total</th><th class="num">DP</th><th class="num">Sisa</th><th>Status</th><th></th>
      </tr></thead>
      <tbody>
      <?php foreach ($jadwal as $j): ?>
        <tr>
          <td><strong><?= e(tgl($j['tgl_transaksi'])) ?></strong><br><span class="muted small"><?= e(jam($j['jam_ambil'])) ?></span></td>
          <td><?= $j['mulai_goreng'] ? '<span class="chip">' . icon('fire') . e($j['mulai_goreng']) . '</span>' : '-' ?></td>
          <td><?= e($j['nama_pelanggan'] ?? '—') ?>
            <?php if (!empty($j['no_wa'])): ?><br><a class="small" href="<?= e(wa_link($j['no_wa'])) ?>" target="_blank" rel="noopener"><?= e($j['no_wa']) ?></a><?php endif; ?></td>
          <td class="num"><?= num($j['total_qty']) ?></td>
          <td class="num"><?= rupiah($j['total_biaya']) ?></td>
          <td class="num"><?= rupiah($j['nominal_dp']) ?></td>
          <td class="num"><strong><?= rupiah($j['sisa']) ?></strong></td>
          <td><?= badge_status($j['status_bayar']) ?></td>
          <td class="actions">
            <a class="btn btn-ghost btn-sm" href="<?= url('transaksi/show/' . $j['id_transaksi']) ?>">Nota</a>
            <?php if ($j['status_bayar'] === 'Belum Lunas'): ?>
              <form method="post" action="<?= url('transaksi/lunasi/' . $j['id_transaksi']) ?>" data-confirm="Catat pelunasan <?= e(rupiah($j['sisa'])) ?> dari <?= e($j['nama_pelanggan'] ?? 'pelanggan') ?>?">
                <?= csrf_field() ?><input type="hidden" name="next" value="dashboard">
                <button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?>Lunasi</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<section class="card">
  <div class="card-head">
    <h3 class="h3">Transaksi terbaru</h3>
    <a class="btn btn-ghost btn-sm" href="<?= url('transaksi') ?>">Lihat semua</a>
  </div>
  <?php if (!$terbaru): ?>
    <p class="empty">Belum ada transaksi. Catat penjualan pertama lewat tombol “Transaksi baru”.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>#</th><th>Tanggal</th><th>Pembeli</th><th>Tipe</th><th class="num">Total</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($terbaru as $r): ?>
        <tr>
          <td><a href="<?= url('transaksi/show/' . $r['id_transaksi']) ?>">#<?= (int) $r['id_transaksi'] ?></a></td>
          <td><?= e(tgl($r['tgl_transaksi'])) ?></td>
          <td><?= e($r['nama_pelanggan'] ?? 'Walk-in etalase') ?></td>
          <td><?= badge_tipe($r['tipe_transaksi']) ?></td>
          <td class="num"><?= rupiah($r['grand']) ?></td>
          <td><?= badge_status($r['status_bayar']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>