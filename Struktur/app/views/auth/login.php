<form class="auth-card" method="post" action="<?= url('login') ?>" autocomplete="on">
  <?= csrf_field() ?>
  <span class="brand-mark brand-mark-lg" aria-hidden="true">KMK</span>
  <p class="eyebrow">Admin UMKM</p>
  <h1 class="auth-title">Kue Mama Kembar</h1>
  <p class="muted">Masuk untuk melihat penjualan, pesanan PO, dan laba harian.</p>

  <label class="field"><span>Username</span>
    <input type="text" name="username" value="<?= e(old('username')) ?>" autocomplete="username" required autofocus></label>
  <label class="field"><span>Password</span>
    <input type="password" name="password" autocomplete="current-password" required></label>
  <button class="btn btn-primary btn-block" type="submit">Masuk</button>
</form>