<?php
$scriptName = isset($_SERVER['SCRIPT_NAME']) ? (string) $_SERVER['SCRIPT_NAME'] : '';
$scriptDir = str_replace('\\', '/', dirname($scriptName));
$baseUrl = rtrim($scriptDir, '/');
if (in_array($baseUrl, ['/', '.'], true)) {
    $baseUrl = '';
}

if (!function_exists('kmk_dash_url')) {
    function kmk_dash_url(string $path, string $base): string
    {
        $clean = '/' . ltrim($path, '/');
        if ($clean === '/') {
            return $base !== '' ? $base . '/' : '/';
        }
        return $base . $clean;
    }
}

if (!function_exists('kmk_rupiah')) {
    function kmk_rupiah($angka): string
    {
        $val = (float) $angka;
        $prefix = $val < 0 ? '-Rp' : 'Rp';
        return $prefix . number_format(abs($val), 0, ',', '.');
    }
}

if (!function_exists('kmk_tgl_indo')) {
    function kmk_tgl_indo(string $dateStr): string
    {
        $hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulanList = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        $ts = strtotime($dateStr);
        if ($ts === false) {
            $ts = time();
        }
        $hari = $hariList[(int) date('w', $ts)];
        $tgl = (int) date('j', $ts);
        $bln = $bulanList[(int) date('n', $ts)];
        $thn = date('Y', $ts);
        return $hari . ', ' . $tgl . ' ' . $bln . ' ' . $thn;
    }
}

$selectedDate = (isset($tanggal) && is_string($tanggal) && $tanggal !== '') ? $tanggal : date('Y-m-d');
$awalSeriDate = (isset($awalSeri) && is_string($awalSeri) && $awalSeri !== '')
    ? $awalSeri
    : date('Y-m-d', strtotime($selectedDate . ' -13 days'));

// 1. Data Ringkasan KPI dari DashboardController
$ringkasData  = (isset($ringkas) && is_array($ringkas)) ? $ringkas : [];
$kemarinData  = (isset($kemarin) && is_array($kemarin)) ? $kemarin : [];
$bulanData    = (isset($bulan) && is_array($bulan)) ? $bulan : [];
$piutangData  = (isset($piutang) && is_array($piutang)) ? $piutang : [];

$omzetMasuk   = (float) ($ringkasData['omzet'] ?? $ringkasData['pemasukan'] ?? 0);
$omzetKemarin = (float) ($kemarinData['omzet'] ?? $kemarinData['pemasukan'] ?? 0);
$belanjaBahan = (float) ($ringkasData['belanja'] ?? $ringkasData['pengeluaran'] ?? 0);
$labaHarian   = (float) ($ringkasData['laba'] ?? ($omzetMasuk - $belanjaBahan));
$labaBulanIni = (float) ($bulanData['laba'] ?? $labaHarian);

$sisaTagihanPo = (float) (
    $piutangData['sisa']
    ?? $piutangData['total']
    ?? $piutangData['nilai']
    ?? $piutangData['nominal']
    ?? $piutangData['piutang']
    ?? 0
);
$jumlahPoBelumLunas = (int) (
    $piutangData['jumlah']
    ?? $piutangData['count']
    ?? $piutangData['jml']
    ?? $piutangData['pesanan']
    ?? 0
);

// 2. Data Grafik 14 Hari ($seri)
$seriList = (isset($seri) && is_array($seri)) ? $seri : [];
$chartLabels = [];
$chartPemasukan = [];
$chartPengeluaran = [];
$totalIn14 = 0.0;
$totalOut14 = 0.0;

foreach ($seriList as $row) {
    if (!is_array($row)) {
        continue;
    }
    $lbl = (string) ($row['label'] ?? $row['tgl'] ?? $row['tanggal'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $lbl)) {
        $lbl = date('j M', strtotime($lbl));
    }
    $inVal = (float) ($row['in'] ?? $row['pemasukan'] ?? $row['omzet'] ?? $row['masuk'] ?? 0);
    $outVal = (float) ($row['out'] ?? $row['pengeluaran'] ?? $row['belanja'] ?? $row['keluar'] ?? 0);

    $chartLabels[] = $lbl;
    $chartPemasukan[] = $inVal;
    $chartPengeluaran[] = $outVal;
    $totalIn14 += $inVal;
    $totalOut14 += $outVal;
}

if (empty($chartLabels)) {
    $baseTs = strtotime($selectedDate);
    for ($i = 13; $i >= 0; $i--) {
        $dTs = strtotime('-' . $i . ' days', $baseTs);
        $chartLabels[] = date('j M', $dTs);
        $chartPemasukan[] = ($i === 0) ? $omzetMasuk : 0.0;
        $chartPengeluaran[] = ($i === 0) ? $belanjaBahan : 0.0;
    }
    $totalIn14 = $omzetMasuk;
    $totalOut14 = $belanjaBahan;
}

$chartJson = json_encode([
    'labels' => $chartLabels,
    'pemasukan' => $chartPemasukan,
    'pengeluaran' => $chartPengeluaran,
], JSON_UNESCAPED_UNICODE);
$chartPayload = htmlspecialchars((string) $chartJson, ENT_QUOTES, 'UTF-8');

// 3. Kue Terlaris ($terlaris) & Komposisi Saluran ($komposisi)
$terlarisList = (isset($terlaris) && is_array($terlaris)) ? $terlaris : [];
$maxQty = 1;
foreach ($terlarisList as $tRow) {
    if (is_array($tRow)) {
        $q = (int) ($tRow['qty'] ?? $tRow['total_qty'] ?? 0);
        if ($q > $maxQty) {
            $maxQty = $q;
        }
    }
}

$kompData = (isset($komposisi) && is_array($komposisi)) ? $komposisi : [];
$omzetEtalase = (float) ($kompData['Harian']['nilai'] ?? $kompData['harian']['nilai'] ?? 0);
$omzetPo      = (float) ($kompData['PO']['nilai'] ?? $kompData['po']['nilai'] ?? 0);
$totalSaluran = $omzetEtalase + $omzetPo;
$persenPo     = $totalSaluran > 0 ? round(($omzetPo / $totalSaluran) * 100) : ($omzetPo > 0 ? 100 : 0);
$persenHarian = $totalSaluran > 0 ? (100 - $persenPo) : ($omzetEtalase > 0 ? 100 : 0);

// 4. Jadwal Pre-Order ($jadwal) & Transaksi Terbaru ($terbaru)
$jadwalList  = (isset($jadwal) && is_array($jadwal)) ? $jadwal : [];
$terbaruList = (isset($terbaru) && is_array($terbaru)) ? $terbaru : [];

if ($jumlahPoBelumLunas === 0 && !empty($jadwalList)) {
    foreach ($jadwalList as $jItem) {
        $sCheck = (float) ($jItem['sisa'] ?? 0);
        if ($sCheck > 0) {
            $jumlahPoBelumLunas++;
        }
    }
}
?>

<style>
    .dashboard-controls {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .dashboard-controls input[type="date"] {
        height: 40px;
        padding: 0 14px;
        border-radius: 11px;
        border: 1.5px solid #e6d8be;
        background-color: #ffffff;
        color: #292018;
        font-size: 13.5px;
        font-weight: 600;
        box-shadow: 0 2px 6px rgba(92, 64, 24, 0.04);
        transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }

    .dashboard-controls input[type="date"]:hover {
        border-color: #f59e0b;
    }

    .dashboard-controls input[type="date"]:focus {
        outline: none;
        border-color: #d97706;
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.16);
    }

    .btn-lihat {
        height: 40px;
        padding: 0 16px;
        border-radius: 11px;
        border: 1.5px solid #f3d08a;
        background: linear-gradient(180deg, #ffffff 0%, #fffbeb 100%);
        color: #92400e;
        font-size: 13px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(217, 119, 6, 0.08);
        transition: transform 0.12s ease, background 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease, color 0.16s ease;
        user-select: none;
    }

    .btn-lihat svg {
        width: 15px;
        height: 15px;
        color: #d97706;
        transition: transform 0.24s ease;
    }

    .btn-lihat:hover {
        background: linear-gradient(180deg, #fef3c7 0%, #fde68a 100%);
        border-color: #f59e0b;
        color: #78350f;
        box-shadow: 0 5px 14px rgba(217, 119, 6, 0.18);
        transform: translateY(-1px);
    }

    .btn-lihat:hover svg {
        transform: rotate(65deg);
    }

    .btn-lihat:active {
        transform: translateY(1px) scale(0.96);
        background: #fcd34d;
        border-color: #d97706;
        color: #451a03;
        box-shadow: inset 0 2px 5px rgba(146, 64, 14, 0.22);
    }

    .btn-lihat:active svg {
        transform: rotate(180deg);
    }

    .dashboard-controls .btn-primary {
        height: 40px;
        padding: 0 18px;
        border-radius: 11px;
        font-weight: 700;
        transition: transform 0.12s ease, background-color 0.16s ease, box-shadow 0.16s ease;
    }

    .dashboard-controls .btn-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(217, 119, 6, 0.28);
    }

    .dashboard-controls .btn-primary:active {
        transform: translateY(1px) scale(0.97);
    }
</style>

<!-- HERO BANNER RINGKASAN HARIAN -->
<section class="card" style="background:linear-gradient(125deg, #ffffff 0%, #fffbf2 62%, #fef3c7 100%);border-color:#f5e6c4;padding:24px 28px;">
    <div class="dashboard-header-bar" style="margin-bottom:0;">
        <div>
            <div style="display:inline-flex;align-items:center;gap:8px;padding:4px 11px;border-radius:999px;background:#fef3c7;color:#b45309;font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;margin-bottom:8px;">
                <span style="width:7px;height:7px;border-radius:50%;background:#d97706;display:inline-block;"></span>
                RINGKASAN HARIAN &middot; <?= htmlspecialchars(date('j M', strtotime($awalSeriDate)) . ' – ' . date('j M Y', strtotime($selectedDate)), ENT_QUOTES, 'UTF-8') ?>
            </div>
            <h1 class="dashboard-date-title" style="font-size:26px;"><?= htmlspecialchars(kmk_tgl_indo($selectedDate), ENT_QUOTES, 'UTF-8') ?></h1>
            <p style="margin:4px 0 0;font-size:13px;color:var(--text-secondary);">
                Pantau omzet etalase, pesanan Pre-Order, belanja bahan, dan laba kotor Kue Mama Kembar.
            </p>
        </div>

        <form method="get" action="" class="dashboard-controls">
            <input
                type="date"
                name="tanggal"
                value="<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>"
                aria-label="Pilih tanggal laporan"
            >
            <button type="submit" class="btn btn-lihat" title="Segarkan dan muat laporan sesuai tanggal yang dipilih">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                    <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/>
                    <path d="M16 16h5v5"/>
                </svg>
                <span>Muat Tanggal</span>
            </button>
            <a href="<?= htmlspecialchars(kmk_dash_url('/transaksi/create', $baseUrl), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">
                <span>+ Transaksi baru</span>
            </a>
        </form>
    </div>
</section>

<!-- 4 KARTU METRIK UTAMA -->
<section class="kpi-grid" aria-label="Ringkasan Harian">
    <div class="kpi-card">
        <div class="kpi-icon-badge" style="width:50px;height:50px;border-radius:14px;background:#FEF3C7;color:#D97706;border:1px solid #FDE68A;" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" style="width:26px;height:26px;">
                <rect x="2.5" y="6" width="16" height="10" rx="2.5" fill="currentColor" fill-opacity="0.2" stroke="currentColor" stroke-width="1.8"/>
                <circle cx="10.5" cy="11" r="2.2" fill="currentColor" fill-opacity="0.35" stroke="currentColor" stroke-width="1.6"/>
                <path d="M5.5 9h.01M15.5 13h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <circle cx="18" cy="15.5" r="4" fill="#FFFBEB" stroke="currentColor" stroke-width="1.8"/>
                <path d="M18 13.7v3.6M16.8 14.8h2.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Omzet masuk</div>
            <div class="kpi-value"><?= htmlspecialchars(kmk_rupiah($omzetMasuk), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="kpi-meta">
                <?php if ($omzetKemarin > 0): ?>
                    Kemarin: <strong><?= htmlspecialchars(kmk_rupiah($omzetKemarin), ENT_QUOTES, 'UTF-8') ?></strong>
                <?php else: ?>
                    Kemarin belum ada pemasukan
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon-badge is-blue" style="width:50px;height:50px;border-radius:14px;background:#F5EFE6;color:#7C583A;border:1px solid #E7D8BE;" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" style="width:26px;height:26px;">
                <path d="M5 10h14l-1.3 8.2A2.2 2.2 0 0 1 15.5 20h-7a2.2 2.2 0 0 1-2.2-1.8L5 10Z" fill="currentColor" fill-opacity="0.2" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="M8.5 10 10.5 5M15.5 10 13.5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                <path d="M3.5 10h17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                <path d="M9.5 13.5v3M14.5 13.5v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Belanja bahan</div>
            <div class="kpi-value"><?= htmlspecialchars(kmk_rupiah($belanjaBahan), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="kpi-meta">
                <a href="<?= htmlspecialchars(kmk_dash_url('/pengeluaran', $baseUrl), ENT_QUOTES, 'UTF-8') ?>">Lihat catatan belanja &rarr;</a>
            </div>
        </div>
    </div>

    <div class="kpi-card is-highlight">
        <div class="kpi-icon-badge" style="width:50px;height:50px;border-radius:14px;background:#FFFFFF;color:#D97706;border:1px solid #FCD34D;box-shadow:0 6px 14px rgba(217,119,6,0.18);" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" style="width:26px;height:26px;">
                <rect x="3.5" y="13.5" width="3.5" height="6.5" rx="1.2" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="1.6"/>
                <rect x="10.25" y="10.5" width="3.5" height="9.5" rx="1.2" fill="currentColor" fill-opacity="0.32" stroke="currentColor" stroke-width="1.6"/>
                <rect x="17" y="7.5" width="3.5" height="12.5" rx="1.2" fill="currentColor" fill-opacity="0.45" stroke="currentColor" stroke-width="1.6"/>
                <path d="M4 9.5 9.5 5l4 2.5L20 3.5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M16.5 3.5H20V7" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Laba kotor harian</div>
            <div class="kpi-value" style="<?= $labaHarian < 0 ? 'color:var(--rose-soft-fg);' : '' ?>">
                <?= htmlspecialchars(kmk_rupiah($labaHarian), ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="kpi-meta">
                Bulan ini: <strong><?= htmlspecialchars(kmk_rupiah($labaBulanIni), ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon-badge is-mint" style="width:50px;height:50px;border-radius:14px;background:#ECFDF5;color:#15803D;border:1px solid #BBF7D0;" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" style="width:26px;height:26px;">
                <path d="M5 4.5A2 2 0 0 1 7 2.5h8A2 2 0 0 1 17 4.5v15l-2.5-1.5-2.5 1.5-2.5-1.5L7 19.5v-15Z" fill="currentColor" fill-opacity="0.18" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="M8.5 7h5M8.5 10.5h3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                <circle cx="17.5" cy="16.5" r="4.2" fill="#ECFDF5" stroke="currentColor" stroke-width="1.8"/>
                <path d="M17.5 14.5v2.2l1.4.9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Sisa tagihan PO</div>
            <div class="kpi-value"><?= htmlspecialchars(kmk_rupiah($sisaTagihanPo), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="kpi-meta"><?= $jumlahPoBelumLunas ?> pesanan belum lunas</div>
        </div>
    </div>
</section>

<!-- GRAFIK KURVA GANDA & KUE TERLARIS -->
<section class="charts-grid" aria-label="Analisis 14 Hari">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Pemasukan vs pengeluaran, 14 hari</h2>
                <p class="card-subtitle">
                    Total 14 hari: <strong style="color:#d97706;"><?= htmlspecialchars(kmk_rupiah($totalIn14), ENT_QUOTES, 'UTF-8') ?></strong> masuk &middot;
                    <strong style="color:var(--text-secondary);"><?= htmlspecialchars(kmk_rupiah($totalOut14), ENT_QUOTES, 'UTF-8') ?></strong> belanja
                </p>
            </div>
            <div class="chart-legend" style="display:flex;align-items:center;gap:14px;font-size:12px;color:var(--text-secondary);">
                <span style="display:inline-flex;align-items:center;gap:6px;">
                    <span style="width:9px;height:9px;border-radius:50%;background:#d97706;display:inline-block;"></span>
                    Pemasukan
                </span>
                <span style="display:inline-flex;align-items:center;gap:6px;">
                    <span style="width:9px;height:9px;border-radius:50%;background:#c4b59b;display:inline-block;"></span>
                    Pengeluaran
                </span>
            </div>
        </div>

        <div class="chart-canvas-wrap">
            <canvas id="cashflowChart" data-chart="<?= $chartPayload ?>"></canvas>
        </div>

        <p style="margin:12px 0 0;font-size:12px;color:var(--text-muted);">
            Pemasukan dihitung dari transaksi berstatus Lunas, sesuai definisi laba kotor pada laporan.
        </p>
    </div>

    <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;">
        <div>
            <div class="card-head">
                <h2 class="card-title">Kue terlaris <span style="font-weight:500;font-size:12.5px;color:var(--text-muted);">(14 hari)</span></h2>
                <a href="<?= htmlspecialchars(kmk_dash_url('/menu', $baseUrl), ENT_QUOTES, 'UTF-8') ?>" style="font-size:12px;font-weight:600;">Kelola menu</a>
            </div>

            <?php if (!empty($terlarisList)): ?>
                <?php foreach (array_slice($terlarisList, 0, 4) as $idx => $item): ?>
                    <?php
                    if (!is_array($item)) {
                        continue;
                    }
                    $namaKue = (string) ($item['nama_menu'] ?? $item['nama'] ?? 'Kue');
                    $qtyKue  = (int) ($item['qty'] ?? $item['total_qty'] ?? 0);
                    $pct     = $maxQty > 0 ? min(100, max(8, round(($qtyKue / $maxQty) * 100))) : 0;
                    ?>
                    <div style="margin-bottom:14px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:13.5px;">
                            <span style="display:inline-flex;align-items:center;gap:8px;font-weight:600;color:var(--text-primary);">
                                <span style="width:20px;height:20px;border-radius:6px;background:#fef3c7;color:#b45309;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;">
                                    <?= $idx + 1 ?>
                                </span>
                                <?= htmlspecialchars($namaKue, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span style="font-weight:700;color:#d97706;"><?= number_format($qtyKue, 0, ',', '.') ?> pcs</span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill" style="width:<?= $pct ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="padding:18px;border-radius:12px;background:var(--bg-input);text-align:center;color:var(--text-muted);font-size:13px;margin-bottom:16px;">
                    Belum ada penjualan kue dalam 14 hari terakhir.
                </div>
            <?php endif; ?>
        </div>

        <div style="padding-top:16px;border-top:1px solid var(--border-light);">
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:12.5px;color:var(--text-secondary);">
                <span>Pre-Order (<?= $persenPo ?>%)</span>
                <span>Etalase harian (<?= $persenHarian ?>%)</span>
            </div>
            <div class="progress-track" style="margin:8px 0 10px;">
                <div class="progress-fill" style="width:<?= $persenPo ?>%;"></div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:13.5px;font-weight:700;color:var(--text-primary);">
                <span><?= htmlspecialchars(kmk_rupiah($omzetPo), ENT_QUOTES, 'UTF-8') ?></span>
                <span><?= htmlspecialchars(kmk_rupiah($omzetEtalase), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
    </div>
</section>

<!-- TABEL JADWAL PRE-ORDER 7 HARI KE DEPAN -->
<section class="card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Jadwal Pre-Order 7 hari ke depan</h2>
            <p class="card-subtitle">Mulai menggoreng 2 jam sebelum jam ambil. Hubungi pelanggan lewat WhatsApp untuk penagihan sisa.</p>
        </div>
        <a href="<?= htmlspecialchars(kmk_dash_url('/transaksi?status=belum_lunas', $baseUrl), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary btn-sm">
            Semua PO belum lunas
        </a>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Ambil</th>
                    <th>Goreng</th>
                    <th>Pelanggan</th>
                    <th class="num">Qty</th>
                    <th class="num">Total</th>
                    <th class="num">DP</th>
                    <th class="num">Sisa</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($jadwalList)): ?>
                    <?php foreach ($jadwalList as $po): ?>
                        <?php
                        if (!is_array($po)) {
                            continue;
                        }
                        $poId = (int) ($po['id'] ?? $po['transaksi_id'] ?? 0);
                        $tglAmbil = (string) ($po['tanggal_ambil'] ?? $po['tgl_ambil'] ?? $po['tanggal'] ?? '');
                        $jamAmbil = (string) ($po['jam_ambil'] ?? $po['waktu_ambil'] ?? '');
                        if ($jamAmbil === '' && strlen($tglAmbil) > 10) {
                            $jamAmbil = date('H:i', strtotime($tglAmbil));
                        }
                        $jamGoreng = (string) ($po['jam_goreng'] ?? '');
                        if ($jamGoreng === '' && $jamAmbil !== '') {
                            $gTs = strtotime($jamAmbil . ' -2 hours');
                            $jamGoreng = ($gTs !== false) ? date('H:i', $gTs) : '';
                        }
                        $pelangganNama = (string) ($po['nama_pelanggan'] ?? $po['pelanggan'] ?? 'Pelanggan');
                        $rawHp = (string) ($po['no_hp'] ?? $po['wa'] ?? $po['telepon'] ?? '');
                        $noHp = (string) preg_replace('/[^0-9]/', '', $rawHp);
                        $waHp = (strpos($noHp, '0') === 0) ? ('62' . substr($noHp, 1)) : $noHp;
                        $qty = (int) ($po['total_qty'] ?? $po['qty'] ?? 0);
                        $total = (float) ($po['total'] ?? $po['total_tagihan'] ?? 0);
                        $dp = (float) ($po['dp'] ?? $po['dibayar'] ?? 0);
                        $sisa = (float) ($po['sisa'] ?? max(0, $total - $dp));
                        $statusRaw = (string) ($po['status'] ?? ($sisa <= 0 ? 'Lunas' : 'Belum Lunas'));
                        $isLunas = (stripos($statusRaw, 'lunas') !== false) && (stripos($statusRaw, 'belum') === false);
                        ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;"><?= $tglAmbil !== '' ? htmlspecialchars(date('j M Y', strtotime($tglAmbil)), ENT_QUOTES, 'UTF-8') : '-' ?></div>
                                <?php if ($jamAmbil !== ''): ?>
                                    <div style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars(substr($jamAmbil, 0, 5), ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($jamGoreng !== ''): ?>
                                    <span class="pill">
                                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                                        </svg>
                                        <?= htmlspecialchars(substr($jamGoreng, 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php else: ?>
                                    &mdash;
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight:600;"><?= htmlspecialchars($pelangganNama, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if ($noHp !== ''): ?>
                                    <a href="https://wa.me/<?= htmlspecialchars($waHp, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="font-size:12px;">
                                        <?= htmlspecialchars($noHp, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="num"><?= number_format($qty, 0, ',', '.') ?></td>
                            <td class="num"><?= htmlspecialchars(kmk_rupiah($total), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="num"><?= htmlspecialchars(kmk_rupiah($dp), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="num" style="font-weight:700;"><?= $sisa > 0 ? htmlspecialchars(kmk_rupiah($sisa), ENT_QUOTES, 'UTF-8') : '&mdash;' ?></td>
                            <td>
                                <span class="badge <?= $isLunas ? 'badge-success' : 'badge-warning' ?>">
                                    <?= htmlspecialchars($isLunas ? 'Lunas' : $statusRaw, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="num">
                                <?php if ($poId > 0): ?>
                                    <a href="<?= htmlspecialchars(kmk_dash_url('/transaksi/' . $poId, $baseUrl), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary btn-sm">Nota</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align:center;color:var(--text-muted);padding:24px;">
                            Tidak ada jadwal Pre-Order dalam 7 hari ke depan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- TABEL TRANSAKSI TERBARU -->
<section class="card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Transaksi terbaru</h2>
            <p class="card-subtitle">6 catatan penjualan harian dan Pre-Order terakhir.</p>
        </div>
        <a href="<?= htmlspecialchars(kmk_dash_url('/transaksi', $baseUrl), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary btn-sm">Lihat semua</a>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Jenis</th>
                    <th class="num">Qty</th>
                    <th class="num">Total</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($terbaruList)): ?>
                    <?php foreach ($terbaruList as $trx): ?>
                        <?php
                        if (!is_array($trx)) {
                            continue;
                        }
                        $trxId = (int) ($trx['id'] ?? 0);
                        $trxDate = (string) ($trx['tanggal'] ?? $trx['tgl'] ?? $trx['created_at'] ?? '');
                        $trxCustomer = (string) ($trx['nama_pelanggan'] ?? $trx['pelanggan'] ?? 'Walk-in / Umum');
                        $trxType = (string) ($trx['tipe'] ?? $trx['jenis'] ?? 'Harian');
                        $trxQty = (int) ($trx['total_qty'] ?? $trx['qty'] ?? 0);
                        $trxTotal = (float) ($trx['total'] ?? 0);
                        $trxStatus = (string) ($trx['status'] ?? 'Lunas');
                        $trxLunas = (stripos($trxStatus, 'lunas') !== false) && (stripos($trxStatus, 'belum') === false);
                        ?>
                        <tr>
                            <td><?= $trxDate !== '' ? htmlspecialchars(date('j M Y', strtotime($trxDate)), ENT_QUOTES, 'UTF-8') : '-' ?></td>
                            <td style="font-weight:600;"><?= htmlspecialchars($trxCustomer, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="pill"><?= htmlspecialchars(strtoupper($trxType) === 'PO' ? 'Pre-Order' : ucfirst($trxType), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="num"><?= $trxQty > 0 ? number_format($trxQty, 0, ',', '.') : '&mdash;' ?></td>
                            <td class="num" style="font-weight:600;"><?= htmlspecialchars(kmk_rupiah($trxTotal), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge <?= $trxLunas ? 'badge-success' : 'badge-warning' ?>">
                                    <?= htmlspecialchars($trxStatus, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="num">
                                <?php if ($trxId > 0): ?>
                                    <a href="<?= htmlspecialchars(kmk_dash_url('/transaksi/' . $trxId, $baseUrl), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-secondary btn-sm">Rincian</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align:center;color:var(--text-muted);padding:22px;">
                            Belum ada transaksi terbaru untuk ditampilkan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>