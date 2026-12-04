<?php $user = Auth::user(); ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Dashboard') ?> · <?= e(config('app_name')) ?></title>
  <link rel="stylesheet" href="<?= asset('app.css') ?>">
</head>
<body>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= url('') ?>">
      <span class="brand-mark" aria-hidden="true">KMK</span>
      <span><strong>Kue Mama Kembar</strong><small>Admin UMKM</small></span>
    </a>
    <nav class="nav" aria-label="Menu utama">
      <a class="<?= is_active('dashboard') ?>" href="<?= url('') ?>"><?= icon('home') ?>Dashboard</a>
      <a class="<?= is_active('transaksi') ?>" href="<?= url('transaksi') ?>"><?= icon('receipt') ?>Transaksi</a>
      <a class="<?= is_active('menu') ?>" href="<?= url('menu') ?>"><?= icon('cake') ?>Menu &amp; Harga</a>
      <a class="<?= is_active('pelanggan') ?>" href="<?= url('pelanggan') ?>"><?= icon('users') ?>Pelanggan</a>
      <a class="<?= is_active('pengeluaran') ?>" href="<?= url('pengeluaran') ?>"><?= icon('wallet') ?>Pengeluaran</a>
      <a class="<?= is_active('laporan') ?>" href="<?= url('laporan') ?>"><?= icon('chart') ?>Laporan Laba</a>
    </nav>
    <div class="sidebar-foot">
      <div class="who"><span class="avatar"><?= e(mb_strtoupper(mb_substr($user['nama'] ?? 'A', 0, 1))) ?></span>
        <span><strong><?= e($user['nama'] ?? '') ?></strong><small>@<?= e($user['username'] ?? '') ?></small></span></div>
      <?php if (config('require_login')): ?>
      <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?>
        <button class="btn btn-ghost btn-sm" type="submit"><?= icon('logout') ?>Keluar</button></form>
      <?php endif; ?>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-toggle" type="button" aria-label="Buka menu" aria-controls="sidebar" data-toggle-nav><?= icon('menu') ?></button>
      <h1 class="page-title"><?= e($title ?? '') ?></h1>
      <span class="today"><?= e(hari(date('Y-m-d'))) ?>, <?= e(tgl(date('Y-m-d'), true)) ?></span>
    </header>

    <main class="content">
      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['msg']) ?></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<div class="scrim" data-toggle-nav></div>
<script src="<?= asset('app.js') ?>"></script>
</body>
</html>