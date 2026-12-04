<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kesalahan server</title>
  <link rel="stylesheet" href="<?= function_exists('asset') ? asset('app.css') : '' ?>">
</head>
<body class="auth-body">
  <div class="auth-card">
    <p class="eyebrow">500</p>
    <h1 class="auth-title">Aplikasi tidak bisa memproses permintaan</h1>
    <p class="muted">Kemungkinan database belum aktif atau pengaturan di <code>config/config.php</code> belum sesuai. Pastikan MySQL berjalan dan <code>database/schema.sql</code> sudah diimpor.</p>
    <?php if (!empty($debug)): ?>
      <pre class="debug"><?= htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') ?></pre>
    <?php endif; ?>
  </div>
</body>
</html>