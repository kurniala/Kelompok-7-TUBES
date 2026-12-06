<?php
$scriptName = isset($_SERVER['SCRIPT_NAME']) ? (string) $_SERVER['SCRIPT_NAME'] : '';
$baseUrl = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if (in_array($baseUrl, ['/', '.'], true)) {
    $baseUrl = '';
}

$pageTitle = (isset($title) && (string) $title !== '')
    ? (string) $title
    : 'Masuk · Kue Mama Kembar';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/app.css', ENT_QUOTES, 'UTF-8') ?>?v=3.2">
</head>
<body class="auth-body">
    <?= $content ?? '' ?>
</body>
</html>