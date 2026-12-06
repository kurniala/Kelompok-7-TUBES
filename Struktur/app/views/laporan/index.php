<?php
$q = http_build_query(['dari' => $dari, 'sampai' => $sampai]);
$maxMenu = max(1, (int) ($terlaris[0]['qty'] ?? 1));
$nilaiHarian = (float) ($komposisi['Harian']['nilai'] ?? 0);
$nilaiPo = (float) ($komposisi['PO']['nilai'] ?? 0);
$sumKomp = max(1, $nilaiHarian + $nilaiPo);
$pctPo = round(($nilaiPo / $sumKomp) * 100);

// Siapkan data grafik kurva ganda dari $seri
$chartLabels = [];
$chartIn = [];
$chartOut = [];
if (is_array($seri)) {
    foreach ($seri as $s) {
        if (!is_array($s)) {
            continue;
        }
        $rawLbl = (string) ($s['label'] ?? $s['tgl'] ?? $s['tanggal'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawLbl)) {
            $rawLbl = date('j M', strtotime($rawLbl));
        }
        $chartLabels[] = $rawLbl;
        $chartIn[] = (float) ($s['in'] ?? $s['pemasukan'] ?? $s['omzet'] ?? $s['masuk'] ?? 0);
        $chartOut[] = (float) ($s['out'] ?? $s['pengeluaran'] ?? $s['belanja'] ?? $s['keluar'] ?? 0);
    }
}
$laporanChartJson = htmlspecialchars((string) json_encode([
    'labels' => $chartLabels,
    'pemasukan' => $chartIn,
    'pengeluaran' => $chartOut,
], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
?>

<div class="dashboard-header-bar">
    <div>
        <div class="dashboard-kicker">OMZET &minus; BELANJA BAHAN</div>
        <h1 class="dashboard-date-title"><?= e(tgl($dari)) ?> &ndash; <?= e(tgl($sampai)) ?></h1>
    </div>

    <div class="dashboard-controls no-print">
        <a class="btn btn-secondary" href="<?= url('laporan/export?' . $q) ?>">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="7 10 12 15 17 10"/>
                <line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            <span>Unduh CSV</span>
        </a>
        <button class="btn btn-primary" type="button" onclick="window.print()">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"/>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                <rect x="6" y="14" width="12" height="8"/>
            </svg>
            <span>Cetak</span>
        </button>
    </div>
</div>

<!-- FILTER RENTANG TANGGAL -->
<section class="card no-print" style="padding:16px 20px;margin-bottom:20px;">
    <form class="filter-bar" method="get" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
            <label style="display:inline-flex;align-items:center;gap:8px;">
                <span>Dari</span>
                <input type="date" name="dari" value="<?= e($dari) ?>">
            </label>
            <label style="display:inline-flex;align-items:center;gap:8px;">
                <span>Sampai</span>
                <input type="date" name="sampai" value="<?= e($sampai) ?>">
            </label>
            <button class="btn btn-primary btn-sm" type="submit" style="height:38px;padding:0 16px;">Terapkan</button>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
            <?php $bln = date('Y-m-01'); ?>
            <a class="btn btn-secondary btn-sm" href="<?= url('laporan?dari=' . $bln . '&sampai=' . date('Y-m-d')) ?>">Bulan ini</a>
            <a class="btn btn-secondary btn-sm" href="<?= url('laporan?dari=' . date('Y-m-d', strtotime('-6 days')) . '&sampai=' . date('Y-m-d')) ?>">7 hari terakhir</a>
        </div>
    </form>
</section>

<!-- 3 KARTU RINGKASAN LABA -->
<section class="grid-3" aria-label="Ringkasan Laporan Laba">
    <article class="kpi-card">
        <div class="kpi-icon-badge" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Omzet masuk</div>
            <div class="kpi-value"><?= rupiah($total['omzet']) ?></div>
            <div class="kpi-meta"><?= num($total['hari']) ?> hari tercatat</div>
        </div>
    </article>

    <article class="kpi-card">
        <div class="kpi-icon-badge is-blue" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                <path d="M3 6h18"/>
                <path d="M16 10a4 4 0 0 1-8 0"/>
            </svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Belanja bahan</div>
            <div class="kpi-value"><?= rupiah($total['belanja']) ?></div>
            <div class="kpi-meta">Total pengeluaran bahan baku</div>
        </div>
    </article>

    <article class="kpi-card is-highlight">
        <div class="kpi-icon-badge" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/>
                <polyline points="16 7 22 7 22 13"/>
            </svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Laba kotor</div>
            <div class="kpi-value" style="<?= $total['laba'] < 0 ? 'color:var(--rose-soft-fg);' : '' ?>">
                <?= rupiah($total['laba']) ?>
            </div>
            <div class="kpi-meta">
                Rata-rata <strong><?= rupiah($total['hari'] ? intdiv((int) $total['laba'], (int) $total['hari']) : 0) ?>/hari</strong>
            </div>
        </div>
    </article>
</section>

<!-- GRAFIK HARIAN KURVA LEMBUT -->
<section class="card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Grafik harian</h2>
            <p class="card-subtitle">Perbandingan pemasukan lunas dan pengeluaran belanja pada rentang tanggal terpilih.</p>
        </div>
        <div style="display:flex;align-items:center;gap:14px;font-size:12px;color:var(--text-secondary);">
            <span style="display:inline-flex;align-items:center;gap:6px;">
                <span style="width:9px;height:9px;border-radius:50%;background:#755ce8;display:inline-block;"></span>
                Pemasukan
            </span>
            <span style="display:inline-flex;align-items:center;gap:6px;">
                <span style="width:9px;height:9px;border-radius:50%;background:#b8b0e8;display:inline-block;"></span>
                Pengeluaran
            </span>
        </div>
    </div>

    <div class="chart-canvas-wrap">
        <canvas id="cashflowChart" data-chart="<?= $laporanChartJson ?>"></canvas>
    </div>
</section>

<!-- REKAP HARIAN & KUE TERLARIS -->
<div class="charts-grid" style="margin-bottom:0;">
    <section class="card">
        <div class="card-head">
            <h2 class="card-title">Rekap harian</h2>
        </div>

        <?php if (!$rekap): ?>
            <p style="font-size:13.5px;color:var(--text-muted);padding:16px 0;margin:0;">Tidak ada data pada rentang ini.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th style="text-align:right;">Trx lunas</th>
                            <th style="text-align:right;">Omzet</th>
                            <th style="text-align:right;">Belanja</th>
                            <th style="text-align:right;">Laba kotor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rekap as $r): ?>
                            <tr>
                                <td style="font-weight:500;"><?= e(hari($r['tgl'])) ?>, <?= e(tgl($r['tgl'])) ?></td>
                                <td style="text-align:right;"><?= num($r['jml_transaksi']) ?></td>
                                <td style="text-align:right;"><?= rupiah($r['omzet']) ?></td>
                                <td style="text-align:right;"><?= rupiah($r['belanja']) ?></td>
                                <td style="text-align:right;">
                                    <strong style="<?= $r['laba'] < 0 ? 'color:var(--rose-soft-fg);' : 'color:var(--purple-700);' ?>">
                                        <?= rupiah($r['laba']) ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background-color:#fafbfe;font-weight:700;">
                            <td>Total</td>
                            <td></td>
                            <td style="text-align:right;"><?= rupiah($total['omzet']) ?></td>
                            <td style="text-align:right;"><?= rupiah($total['belanja']) ?></td>
                            <td style="text-align:right;color:var(--purple-900);"><?= rupiah($total['laba']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card" style="display:flex;flex-direction:column;justify-content:space-between;">
        <div>
            <div class="card-head">
                <h2 class="card-title">Kue terlaris</h2>
            </div>

            <?php if (!$terlaris): ?>
                <p style="font-size:13.5px;color:var(--text-muted);margin:8px 0 18px;">Belum ada penjualan pada rentang ini.</p>
            <?php else: ?>
                <?php foreach ($terlaris as $r): ?>
                    <?php $pctMenu = min(100, max(6, round(($r['qty'] / $maxMenu) * 100))); ?>
                    <div style="margin-bottom:14px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:13.5px;">
                            <span style="font-weight:600;color:var(--text-primary);"><?= e($r['nama_menu']) ?></span>
                            <span style="font-weight:700;color:var(--purple-700);"><?= num($r['qty']) ?> pcs</span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill" style="width:<?= $pctMenu ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div style="padding-top:16px;border-top:1px solid var(--border-light);">
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:12.5px;color:var(--text-secondary);">
                <span>Pre-Order</span>
                <span>Etalase harian</span>
            </div>
            <div class="progress-track" style="margin:8px 0 10px;">
                <div class="progress-fill" style="width:<?= $pctPo ?>%;"></div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:13.5px;font-weight:700;color:var(--text-primary);">
                <span><?= rupiah($nilaiPo) ?></span>
                <span><?= rupiah($nilaiHarian) ?></span>
            </div>
        </div>
    </section>
</div>