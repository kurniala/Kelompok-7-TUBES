<?php
$scriptName = isset($_SERVER['SCRIPT_NAME']) ? (string) $_SERVER['SCRIPT_NAME'] : '';
$scriptDir = str_replace('\\', '/', dirname($scriptName));
$baseUrl = rtrim($scriptDir, '/');
if (in_array($baseUrl, ['/', '.'], true)) {
    $baseUrl = '';
}

if (!function_exists('kmk_url')) {
    function kmk_url(string $path, string $base): string
    {
        $clean = '/' . ltrim($path, '/');
        if ($clean === '/') {
            return $base !== '' ? $base . '/' : '/';
        }
        return $base . $clean;
    }
}

if (!function_exists('kmk_active')) {
    function kmk_active(string $prefix, string $current): bool
    {
        if ($prefix === '/') {
            return in_array($current, ['/', '/dashboard'], true);
        }
        if ($current === $prefix) {
            return true;
        }
        return strpos($current, $prefix . '/') === 0;
    }
}

$rawUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
$parsedPath = parse_url($rawUri, PHP_URL_PATH);
$requestUri = (is_string($parsedPath) && $parsedPath !== '') ? $parsedPath : '/';
$relativePath = $requestUri;

if ($baseUrl !== '' && strpos($relativePath, $baseUrl) === 0) {
    $relativePath = substr($relativePath, strlen($baseUrl));
}

$relativePath = '/' . trim((string) $relativePath, '/');
if ($relativePath === '//') {
    $relativePath = '/';
}

$userName = 'Bule (Pemilik)';
$userHandle = '@admin';
if (class_exists('Auth') && method_exists('Auth', 'user')) {
    $u = Auth::user();
    if (is_array($u)) {
        if (!empty($u['nama'])) {
            $userName = (string) $u['nama'];
        } elseif (!empty($u['name'])) {
            $userName = (string) $u['name'];
        }
        if (!empty($u['username'])) {
            $userHandle = '@' . ltrim((string) $u['username'], '@');
        }
    }
}
$userInitial = strtoupper(substr(trim((string) $userName), 0, 1));
if ($userInitial === '') {
    $userInitial = 'B';
}

$navItems = [
    [
        'label' => 'Dashboard',
        'path'  => '/',
        'match' => '/',
        'bg'    => '#fef3c7',
        'fg'    => '#d97706',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none"><rect x="3" y="3" width="8" height="8" rx="2.2" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="1.8"/><rect x="13" y="3" width="8" height="5" rx="2" fill="currentColor" stroke="currentColor" stroke-width="1.5"/><rect x="13" y="10" width="8" height="11" rx="2.2" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="1.8"/><rect x="3" y="13" width="8" height="8" rx="2.2" fill="currentColor" fill-opacity="0.12" stroke="currentColor" stroke-width="1.8"/></svg>',
    ],
    [
        'label' => 'Transaksi',
        'path'  => '/transaksi',
        'match' => '/transaksi',
        'bg'    => '#f5efe6',
        'fg'    => '#7c583a',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none"><path d="M5 4.5A2.5 2.5 0 0 1 7.5 2h9A2.5 2.5 0 0 1 19 4.5v16.2a.8.8 0 0 1-1.26.65L15.5 19.8l-2.24 1.55a.8.8 0 0 1-.92 0L10.1 19.8l-2.24 1.55A.8.8 0 0 1 6.6 20.7V4.5Z" fill="currentColor" fill-opacity="0.18" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9 7.5h6M9 11.5h6M9 15.5h3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
    ],
    [
        'label' => 'Menu & Harga',
        'path'  => '/menu',
        'match' => '/menu',
        'bg'    => '#fff7ed',
        'fg'    => '#c26d1f',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none"><path d="M12 4.5c1.1 1.2 1.1 2.6 0 3.7-1.1-1.1-1.1-2.5 0-3.7Z" fill="currentColor"/><path d="M6 12.5A6 6 0 0 1 18 12.5v2H6v-2Z" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="1.8"/><rect x="4" y="14.5" width="16" height="4.5" rx="2" fill="currentColor" fill-opacity="0.14" stroke="currentColor" stroke-width="1.8"/><path d="M3 19h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
    ],
    [
        'label' => 'Pelanggan',
        'path'  => '/pelanggan',
        'match' => '/pelanggan',
        'bg'    => '#ecfdf5',
        'fg'    => '#15803d',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none"><circle cx="9.5" cy="8" r="3.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 19.2c0-3.2 2.7-5.7 6-5.7s6 2.5 6 5.7" fill="currentColor" fill-opacity="0.14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="17" cy="9" r="2.5" fill="currentColor" fill-opacity="0.18" stroke="currentColor" stroke-width="1.6"/><path d="M17 14c2.1 0 3.8 1.5 3.8 3.6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
    ],
    [
        'label' => 'Pengeluaran',
        'path'  => '/pengeluaran',
        'match' => '/pengeluaran',
        'bg'    => '#fdf2f4',
        'fg'    => '#be3e5b',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none"><rect x="3" y="5.5" width="18" height="13" rx="3" fill="currentColor" fill-opacity="0.18" stroke="currentColor" stroke-width="1.8"/><path d="M15 10.5h6v3h-6a1.5 1.5 0 0 1 0-3Z" fill="currentColor" fill-opacity="0.25" stroke="currentColor" stroke-width="1.6"/><circle cx="16.5" cy="12" r="0.9" fill="currentColor"/><path d="M6.5 9.5h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
    ],
    [
        'label' => 'Laporan Laba',
        'path'  => '/laporan',
        'match' => '/laporan',
        'bg'    => '#fef9e7',
        'fg'    => '#b45309',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none"><rect x="4" y="13" width="3.5" height="7" rx="1.2" fill="currentColor" fill-opacity="0.2" stroke="currentColor" stroke-width="1.6"/><rect x="10.25" y="9.5" width="3.5" height="10.5" rx="1.2" fill="currentColor" fill-opacity="0.28" stroke="currentColor" stroke-width="1.6"/><rect x="16.5" y="6" width="3.5" height="14" rx="1.2" fill="currentColor" fill-opacity="0.38" stroke="currentColor" stroke-width="1.6"/><path d="M4.5 9.5 10 5.5l4 2 5.5-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    ],
];

$currentSection = 'Dashboard';
foreach ($navItems as $item) {
    if (kmk_active($item['match'], $relativePath)) {
        $currentSection = $item['label'];
        break;
    }
}

$pageTitle = $currentSection . ' · Kue Mama Kembar';
if (isset($title) && (string) $title !== '') {
    $pageTitle = (string) $title;
}

$flashData = null;
if (isset($_SESSION['flash'])) {
    $flashData = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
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
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/app.css', ENT_QUOTES, 'UTF-8') ?>?v=3.4">
    <style>
        .brand-cake-mark {
            width: 58px;
            height: 58px;
            border-radius: 17px;
            background: linear-gradient(145deg, #ffffff 0%, #fef6e4 100%);
            border: 1.5px solid #f3dfba;
            color: #b45309;
            box-shadow: 0 8px 18px rgba(217, 119, 6, 0.14);
        }
        .brand-cake-mark svg {
            width: 36px;
            height: 36px;
        }
        .nav-icon-box {
            width: 36px;
            height: 36px;
            border-radius: 11px;
            background-color: var(--icon-bg, #f6f3ec);
            color: var(--icon-fg, #6e6359);
            border: 1px solid rgba(180, 83, 9, 0.08);
        }
        .nav-icon-box svg {
            width: 18px;
            height: 18px;
        }
        .nav-item:hover .nav-icon-box {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(217, 119, 6, 0.12);
        }
        .nav-item.is-active .nav-icon-box {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important;
            color: #ffffff !important;
            border-color: transparent !important;
            box-shadow: 0 6px 14px rgba(217, 119, 6, 0.28) !important;
        }
    </style>
</head>
<body class="app-body">
    <div class="app-shell">
        <aside class="sidebar" id="appSidebar">
            <div class="sidebar-top">
                <a href="<?= htmlspecialchars(kmk_url('/', $baseUrl), ENT_QUOTES, 'UTF-8') ?>" class="brand-box" title="Kue Mama Kembar">
                    <div class="brand-cake-mark" aria-hidden="true">
                        <svg viewBox="0 0 48 48" fill="none">
                            <path d="M24 6.5c2.2 2.3 2.2 4.8 0 7-2.2-2.2-2.2-4.7 0-7Z" fill="#f59e0b"/>
                            <path d="M24 13.5v4" stroke="#4a2e1b" stroke-width="2.2" stroke-linecap="round"/>
                            <circle cx="16.5" cy="15.5" r="1.4" fill="#fbbf24"/>
                            <circle cx="31.5" cy="15.5" r="1.4" fill="#fbbf24"/>
                            <rect x="13" y="17.5" width="22" height="8.5" rx="3.2" fill="#fde68a" stroke="#4a2e1b" stroke-width="2"/>
                            <path d="M13 21.5c2.2 2 4.4 2 6.6 0 2.2 2 4.4 2 6.6 0 2.2 2 4.4 2 6.6 0 1 .9 1.6 1.1 2.2.8" stroke="#d97706" stroke-width="2" stroke-linecap="round"/>
                            <rect x="9" y="26" width="30" height="11.5" rx="3.8" fill="#fef3c7" stroke="#4a2e1b" stroke-width="2"/>
                            <path d="M9 31c2.5 2 5 2 7.5 0s5 2 7.5 0 5 2 7.5 0 5 2 7.5 0" stroke="#d97706" stroke-width="2" stroke-linecap="round"/>
                            <path d="M6 38h36" stroke="#4a2e1b" stroke-width="2.2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="brand-text">
                        <span class="brand-name">Kue Mama Kembar</span>
                        <span class="brand-sub">Admin UMKM</span>
                    </div>
                </a>
            </div>

            <div class="sidebar-section-label">MENU UTAMA</div>

            <nav class="sidebar-nav" aria-label="Navigasi Utama">
                <?php foreach ($navItems as $item): ?>
                    <?php $active = kmk_active($item['match'], $relativePath); ?>
                    <a href="<?= htmlspecialchars(kmk_url($item['path'], $baseUrl), ENT_QUOTES, 'UTF-8') ?>"
                       class="nav-item<?= $active ? ' is-active' : '' ?>"
                       style="--icon-bg: <?= htmlspecialchars($item['bg'], ENT_QUOTES, 'UTF-8') ?>; --icon-fg: <?= htmlspecialchars($item['fg'], ENT_QUOTES, 'UTF-8') ?>;">
                        <span class="nav-icon-box"><?= $item['icon'] ?></span>
                        <span class="nav-label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <div class="user-avatar-circle"><?= htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="user-meta">
                        <div class="user-name"><?= htmlspecialchars((string) $userName, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="user-handle"><?= htmlspecialchars((string) $userHandle, ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>

                <form method="post" action="<?= htmlspecialchars(kmk_url('/logout', $baseUrl), ENT_QUOTES, 'UTF-8') ?>" class="logout-form">
                    <?php if (class_exists('Csrf')): ?>
                        <input type="hidden" name="_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <button type="submit" class="btn-logout">
                        <span class="logout-icon-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <path d="m16 17 5-5-5-5"/>
                                <path d="M21 12H9"/>
                            </svg>
                        </span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="main-area">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Buka menu">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                    </button>
                    <nav class="breadcrumb" aria-label="Breadcrumb">
                        <a href="<?= htmlspecialchars(kmk_url('/', $baseUrl), ENT_QUOTES, 'UTF-8') ?>" class="breadcrumb-home">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 10.5 12 3l9 7.5"/>
                                <path d="M5 9.5V20h14V9.5"/>
                            </svg>
                            <span>Home</span>
                        </a>
                        <span class="breadcrumb-sep">&rsaquo;</span>
                        <span class="breadcrumb-current"><?= htmlspecialchars($currentSection, ENT_QUOTES, 'UTF-8') ?></span>
                    </nav>
                </div>

                <div class="topbar-right">
                    <form method="get" action="<?= htmlspecialchars(kmk_url('/transaksi', $baseUrl), ENT_QUOTES, 'UTF-8') ?>" class="topbar-search">
                        <input type="text" name="q" placeholder="Search..." aria-label="Cari transaksi atau pelanggan">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="7"/>
                            <path d="m20 20-3.5-3.5"/>
                        </svg>
                    </form>

                    <a href="<?= htmlspecialchars(kmk_url('/transaksi', $baseUrl), ENT_QUOTES, 'UTF-8') ?>" class="topbar-icon-btn" title="Jadwal & Pengingat PO">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        <span class="notif-dot"></span>
                    </a>

                    <div class="topbar-profile">
                        <span class="topbar-profile-name"><?= htmlspecialchars((string) $userName, ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="topbar-profile-avatar"><?= htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
            </header>

            <main class="content-wrap">
                <?php if (!empty($flashData)): ?>
                    <?php
                    $flashType = 'info';
                    $flashMsg = '';
                    if (is_array($flashData)) {
                        if (!empty($flashData['type'])) {
                            $flashType = (string) $flashData['type'];
                        }
                        if (!empty($flashData['message'])) {
                            $flashMsg = (string) $flashData['message'];
                        } elseif (!empty($flashData['msg'])) {
                            $flashMsg = (string) $flashData['msg'];
                        }
                    } else {
                        $flashMsg = (string) $flashData;
                    }
                    ?>
                    <?php if ($flashMsg !== ''): ?>
                        <div class="alert alert-<?= htmlspecialchars($flashType, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($flashMsg, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?= $content ?? '' ?>
            </main>
        </div>
    </div>

    <script src="<?= htmlspecialchars($baseUrl . '/assets/app.js', ENT_QUOTES, 'UTF-8') ?>?v=3.4"></script>
</body>
</html>