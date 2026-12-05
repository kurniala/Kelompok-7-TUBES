<?php
declare(strict_types=1);

function config(string $key, $default = null)
{
    $v = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) {
            return $default;
        }
        $v = $v[$part];
    }
    return $v;
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah($n): string
{
    $n = (int) $n;
    return ($n < 0 ? '-' : '') . 'Rp' . number_format(abs($n), 0, ',', '.');
}

function num($n): string
{
    return number_format((int) $n, 0, ',', '.');
}

const BULAN_PENDEK = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const BULAN_PANJANG = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

function tgl(?string $date, bool $long = false): string
{
    if (!$date) {
        return '-';
    }
    $t = strtotime($date);
    $m = (int) date('n', $t);
    return date('j', $t) . ' ' . ($long ? BULAN_PANJANG[$m] : BULAN_PENDEK[$m]) . ' ' . date('Y', $t);
}

function hari(string $date): string
{
    return HARI[(int) date('w', strtotime($date))];
}

function jam(?string $time): string
{
    return $time ? substr($time, 0, 5) : '-';
}

function valid_date(?string $d): bool
{
    if (!$d || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
        return false;
    }
    [$y, $m, $day] = array_map('intval', explode('-', $d));
    return checkdate($m, $day, $y);
}

function valid_time(?string $t): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', (string) $t);
}

function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    }
    return $base;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . $path) . '?v=' . $v;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_active(string $prefix): string
{
    $uri = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $base = trim(base_path(), '/');
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = trim(substr($uri, strlen($base)), '/');
    }
    $uri = $uri === '' ? 'dashboard' : $uri;
    return ($uri === $prefix || str_starts_with($uri, $prefix . '/')) ? 'is-active' : '';
}

function old(string $key, $default = '')
{
    return $_SESSION['_old'][$key] ?? $default;
}

function flash(string $type, string $msg): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $msg];
}

function pull_flash(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function badge_status(string $status): string
{
    $cls = $status === 'Lunas' ? 'badge-ok' : 'badge-warn';
    return '<span class="badge ' . $cls . '">' . e($status) . '</span>';
}

function badge_tipe(string $tipe): string
{
    $cls = $tipe === 'PO' ? 'badge-po' : 'badge-muted';
    return '<span class="badge ' . $cls . '">' . e($tipe) . '</span>';
}

function wa_link(string $no): string
{
    $d = preg_replace('/\D+/', '', $no);
    if (str_starts_with($d, '0')) {
        $d = '62' . substr($d, 1);
    }
    return 'https://wa.me/' . $d;
}

function icon(string $name): string
{
    static $paths = [
        'home'    => '<path d="M3 11l9-8 9 8M5 10v10h14V10"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/>',
        'cake'    => '<path d="M4 20h16M5 20v-7h14v7M5 13c2 0 2-2 4-2s2 2 3 2 2-2 4-2 2 2 3 2M12 8V5M12 5c-1-1-1-2 0-3 1 1 1 2 0 3z"/>',
        'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 3-6 6.500-6s6.500 2.400 6.500 6M16 4.500a3.500 3.500 0 010 7M18 14c2.200.800 3.500 2.700 3.500 6"/>',
        'wallet'  => '<path d="M3 7a2 2 0 012-2h13v4M3 7v11a2 2 0 002 2h15V9H5a2 2 0 01-2-2zM16 14h2"/>',
        'chart'   => '<path d="M4 20V4M4 20h16M8 16v-5M12 16V8M16 16v-3"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'edit'    => '<path d="M4 20h4L19 9l-4-4L4 16zM13 7l4 4"/>',
        'trash'   => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'print'   => '<path d="M7 9V3h10v6M7 17H4v-7h16v7h-3M7 14h10v7H7z"/>',
        'check'   => '<path d="M5 12.500l4.500 4.500L19 7.500"/>',
        'logout'  => '<path d="M9 4H5v16h4M15 8l4 4-4 4M19 12H9"/>',
        'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'download'=> '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>',
        'search'  => '<circle cx="11" cy="11" r="6.500"/><path d="M16 16l4.500 4.500"/>',
        'wa'      => '<path d="M4 20l1.300-4.300A8 8 0 1112 20a8 8 0 01-3.800-1z"/>',
        'fire'    => '<path d="M12 3c1 3 5 5 5 10a5 5 0 01-10 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3-1-6 1-9z"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function paginate(int $page, int $pages, array $query = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $link = function (int $p, string $label, string $cls = '') use ($query) {
        $q = http_build_query(array_filter(array_merge($query, ['page' => $p]), fn($v) => $v !== '' && $v !== null));
        return '<a class="page ' . $cls . '" href="?' . e($q) . '">' . $label . '</a>';
    };
    $out = '<nav class="pagination" aria-label="Halaman">';
    if ($page > 1) {
        $out .= $link($page - 1, '‹');
    }
    for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) {
        $out .= $link($i, (string) $i, $i === $page ? 'is-current' : '');
    }
    if ($page < $pages) {
        $out .= $link($page + 1, '›');
    }
    return $out . '</nav>';
}

function nice_step(float $raw): float
{
    if ($raw <= 0) {
        return 1;
    }
    $mag = 10 ** floor(log10($raw));
    foreach ([1, 2, 2.5, 5, 10] as $m) {
        if ($m * $mag >= $raw) {
            return $m * $mag;
        }
    }
    return 10 * $mag;
}

function short_rp(float $n): string
{
    if ($n >= 1000000) {
        return rtrim(rtrim(number_format($n / 1000000, 1, ',', ''), '0'), ',') . 'jt';
    }
    if ($n >= 1000) {
        return rtrim(rtrim(number_format($n / 1000, 1, ',', ''), '0'), ',') . 'rb';
    }
    return (string) (int) $n;
}

function svg_bars(array $rows): string
{
    $n = count($rows);
    if ($n === 0) {
        return '';
    }
    $W = 760; $H = 280; $pl = 46; $pr = 8; $pt = 12; $pb = 34;
    $max = 1;
    foreach ($rows as $r) {
        $max = max($max, (int) $r['omzet'], (int) $r['belanja']);
    }
    $step = nice_step($max / 4);
    $top = $step * 4;
    $ph = $H - $pt - $pb;
    $gw = ($W - $pl - $pr) / $n;
    $bw = max(3, min(18, $gw * 0.34));

    $s = '<svg class="chart" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Grafik pemasukan dan pengeluaran harian">';
    for ($i = 0; $i <= 4; $i++) {
        $y = $pt + $ph - ($ph * $i / 4);
        $s .= '<line class="grid" x1="' . $pl . '" x2="' . ($W - $pr) . '" y1="' . $y . '" y2="' . $y . '"/>';
        $s .= '<text class="axis" x="' . ($pl - 8) . '" y="' . ($y + 4) . '" text-anchor="end">' . short_rp($step * $i) . '</text>';
    }
    foreach ($rows as $i => $r) {
        $cx = $pl + $gw * $i + $gw / 2;
        $hi = $ph * ((int) $r['omzet']) / $top;
        $ho = $ph * ((int) $r['belanja']) / $top;
        $tip = e(tgl($r['tgl']) . ' — Pemasukan ' . rupiah($r['omzet']) . ', Pengeluaran ' . rupiah($r['belanja']));
        $s .= '<g><title>' . $tip . '</title>';
        $s .= '<rect class="hit" x="' . ($cx - $gw / 2) . '" y="' . $pt . '" width="' . $gw . '" height="' . $ph . '"/>';
        if ($hi > 0) {
            $s .= '<rect class="bar-in" x="' . ($cx - $bw - 1) . '" y="' . ($pt + $ph - $hi) . '" width="' . $bw . '" height="' . $hi . '" rx="2"/>';
        }
        if ($ho > 0) {
            $s .= '<rect class="bar-out" x="' . ($cx + 1) . '" y="' . ($pt + $ph - $ho) . '" width="' . $bw . '" height="' . $ho . '" rx="2"/>';
        }
                $t = strtotime($r['tgl']);
        $bulan = BULAN_PENDEK[(int) date('n', $t)];
        $label = '';
        if ($n > 62) {
            if (date('j', $t) === '1') {
                $jarak = max(1, (int) ceil($n / 30 / 12));
                if (((int) date('n', $t) - 1) % $jarak === 0) {
                    $label = $bulan . ' ' . date('y', $t);
                }
            }
        } else {
            $every = max(1, (int) ceil($n / 11));
            if ($i % $every === 0) {
                $label = date('j', $t) . ($i === 0 || date('j', $t) <= $every ? ' ' . $bulan : '');
            }
        }
        if ($label !== '') {
            $s .= '<text class="axis" x="' . $cx . '" y="' . ($H - 12) . '" text-anchor="middle">' . e($label) . '</text>';
        }
    }
    return $s . '</svg>';
}
