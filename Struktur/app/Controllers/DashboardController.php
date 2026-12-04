<?php
declare(strict_types=1);

class DashboardController extends Controller
{
    public function index(): void
    {
        $m = new LaporanModel();

        $tanggal = $this->input('tanggal');
        if (!valid_date($tanggal)) {
            $tanggal = date('Y-m-d');
        }
        $awalSeri = date('Y-m-d', strtotime("$tanggal -13 days"));
        $awalBulan = date('Y-m-01', strtotime($tanggal));

        $this->render('dashboard/index', [
            'title'      => 'Dashboard',
            'tanggal'    => $tanggal,
            'ringkas'    => $m->ringkasanHarian($tanggal),
            'kemarin'    => $m->ringkasanHarian(date('Y-m-d', strtotime("$tanggal -1 day"))),
            'bulan'      => $m->totalRentang($awalBulan, $tanggal),
            'piutang'    => $m->piutang(),
            'seri'       => $m->deret($tanggal, 14),
            'terlaris'   => $m->menuTerlaris($awalSeri, $tanggal, 6),
            'komposisi'  => $m->komposisiTipe($awalSeri, $tanggal),
            'jadwal'     => $m->jadwalPo($tanggal, date('Y-m-d', strtotime("$tanggal +7 days"))),
            'terbaru'    => $m->transaksiTerbaru(6),
            'awalSeri'   => $awalSeri,
        ]);
    }
}