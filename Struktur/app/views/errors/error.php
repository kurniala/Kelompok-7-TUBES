<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ups · <?= e(config('app_name')) ?></title>
  <link rel="stylesheet" href="<?= asset('app.css') ?>">
</head>
<body class="auth-body">
  <div class="auth-card" style="text-align:center">
    <p class="eyebrow"><?= (int) http_response_code() ?></p>
    <h1 class="auth-title"><?= e($message ?? 'Terjadi kesalahan.') ?></h1>
    <p><a class="btn btn-primary" href="<?= url('') ?>">Kembali ke dashboard</a></p>
  </div>
</body>
</html>