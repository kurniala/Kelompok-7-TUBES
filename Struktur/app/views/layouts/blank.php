<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? '') ?> · <?= e(config('app_name')) ?></title>
  <link rel="stylesheet" href="<?= asset('app.css') ?>">
</head>
<body class="auth-body">
  <?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?> auth-alert" role="alert"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</body>
</html>