<?php
declare(strict_types=1);

class LaporanController extends Controller
{
    public function index(): void
    {
        [$dari, $sampai] = $this->range();
        $m = new LaporanModel();
        $rekap = $m->rekapHarian($dari, $sampai);

        $this->render('laporan/index', [
            'title'     => 'Laporan Laba Harian',
            'dari'      => $dari,
            'sampai'    => $sampai,
            'rekap'     => $rekap,
            'total'     => $m->totalRentang($dari, $sampai),
            'terlaris'  => $m->menuTerlaris($dari, $sampai, 10),
            'komposisi' => $m->komposisiTipe($dari, $sampai),
            'seri'      => $this->denseSeries($rekap, $dari, $sampai),
        ]);
    }

    /** Unduh rekap harian sebagai CSV (separator titik-koma agar rapi di Excel Indonesia). */
    public function export(): void
    {
        [$dari, $sampai] = $this->range();
        $rows = (new LaporanModel())->rekapHarian($dari, $sampai);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="laporan-laba-' . $dari . '_' . $sampai . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Tanggal', 'Jumlah Transaksi Lunas', 'Omzet Masuk', 'Belanja Bahan', 'Laba Kotor Harian'], ';');
        foreach ($rows as $r) {
            fputcsv($out, [$r['tgl'], $r['jml_transaksi'], $r['omzet'], $r['belanja'], $r['laba']], ';');
        }
        fclose($out);
        exit;
    }

    private function range(): array
    {
        $dari = $this->input('dari');
        $sampai = $this->input('sampai');
        if (!valid_date($dari)) {
            $dari = date('Y-m-01');
        }
        if (!valid_date($sampai)) {
            $sampai = date('Y-m-d');
        }
        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        // batasi rentang agar halaman tetap ringan (maks. 366 hari)
        if ((strtotime($sampai) - strtotime($dari)) / 86400 > 366) {
            $dari = date('Y-m-d', strtotime("$sampai -366 days"));
        }
        return [$dari, $sampai];
    }

    private function denseSeries(array $rekap, string $dari, string $sampai): array
    {
        $map = array_column($rekap, null, 'tgl');
        $days = (int) ((strtotime($sampai) - strtotime($dari)) / 86400) + 1;
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $d = date('Y-m-d', strtotime("$dari +$i days"));
            $out[] = ['tgl' => $d, 'omzet' => (int) ($map[$d]['omzet'] ?? 0), 'belanja' => (int) ($map[$d]['belanja'] ?? 0)];
        }
        return $out;
    }
}