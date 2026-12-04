<?php
declare(strict_types=1);

/**
 * Query agregat untuk dashboard & laporan (turunan Query 1 dan Query 2 di Bab V).
 * Definisi mengikuti laporan: omzet = SUM(total_tagihan + biaya_antar) transaksi berstatus Lunas.
 */
class LaporanModel extends Model
{
    /** Ringkasan satu tanggal: omzet, belanja bahan, laba kotor (Query 1). */
    public function ringkasanHarian(string $tgl): array
    {
        $omzet = (int) $this->value(
            "SELECT COALESCE(SUM(total_tagihan + biaya_antar), 0) FROM TRANSAKSI WHERE tgl_transaksi = :t AND status_bayar = 'Lunas'",
            [':t' => $tgl]
        );
        $belanja = (int) $this->value('SELECT COALESCE(SUM(nominal), 0) FROM PENGELUARAN WHERE tgl_pengeluaran = :t', [':t' => $tgl]);
        $row = $this->one(
            "SELECT COUNT(*) AS jml,
                    COALESCE(SUM(CASE WHEN tipe_transaksi = 'PO' THEN 1 ELSE 0 END), 0) AS jml_po,
                    COALESCE(SUM(CASE WHEN status_bayar = 'Belum Lunas' THEN 1 ELSE 0 END), 0) AS jml_belum
             FROM TRANSAKSI WHERE tgl_transaksi = :t",
            [':t' => $tgl]
        );
        return [
            'omzet'   => $omzet,
            'belanja' => $belanja,
            'laba'    => $omzet - $belanja,
            'jml'     => (int) $row['jml'],
            'jml_po'  => (int) $row['jml_po'],
            'jml_belum' => (int) $row['jml_belum'],
        ];
    }

    /** Total sisa tagihan seluruh PO yang belum lunas (piutang). */
    public function piutang(): array
    {
        $r = $this->one(
            "SELECT COUNT(*) AS jml, COALESCE(SUM(total_tagihan + biaya_antar - nominal_dp), 0) AS sisa
             FROM TRANSAKSI WHERE status_bayar = 'Belum Lunas'"
        );
        return ['jml' => (int) $r['jml'], 'sisa' => (int) $r['sisa']];
    }

    /**
     * Rekap harian untuk rentang tanggal. Memakai gabungan tanggal transaksi & pengeluaran
     * sehingga hari yang hanya ada belanja (tanpa penjualan) tetap muncul.
     */
    public function rekapHarian(string $dari, string $sampai): array
    {
        return $this->all(
            "SELECT d.tgl,
                    COALESCE(o.omzet, 0)   AS omzet,
                    COALESCE(b.belanja, 0) AS belanja,
                    COALESCE(o.omzet, 0) - COALESCE(b.belanja, 0) AS laba,
                    COALESCE(o.jml, 0) AS jml_transaksi
             FROM (SELECT tgl_transaksi AS tgl FROM TRANSAKSI
                   UNION SELECT tgl_pengeluaran FROM PENGELUARAN) d
             LEFT JOIN (SELECT tgl_transaksi AS tgl, SUM(total_tagihan + biaya_antar) AS omzet, COUNT(*) AS jml
                        FROM TRANSAKSI WHERE status_bayar = 'Lunas' GROUP BY tgl_transaksi) o ON o.tgl = d.tgl
             LEFT JOIN (SELECT tgl_pengeluaran AS tgl, SUM(nominal) AS belanja
                        FROM PENGELUARAN GROUP BY tgl_pengeluaran) b ON b.tgl = d.tgl
             WHERE d.tgl BETWEEN :a AND :b
             ORDER BY d.tgl",
            [':a' => $dari, ':b' => $sampai]
        );
    }

    /** Deret N hari berakhir pada $akhir, hari kosong diisi 0 (untuk grafik). */
    public function deret(string $akhir, int $hari): array
    {
        $awal = date('Y-m-d', strtotime("$akhir -" . ($hari - 1) . ' days'));
        $map = array_column($this->rekapHarian($awal, $akhir), null, 'tgl');
        $out = [];
        for ($i = 0; $i < $hari; $i++) {
            $d = date('Y-m-d', strtotime("$awal +$i days"));
            $out[] = [
                'tgl'     => $d,
                'omzet'   => (int) ($map[$d]['omzet'] ?? 0),
                'belanja' => (int) ($map[$d]['belanja'] ?? 0),
            ];
        }
        return $out;
    }

    public function menuTerlaris(string $dari, string $sampai, int $limit = 6): array
    {
        return $this->all(
            "SELECT m.nama_menu, SUM(d.qty) AS qty, SUM(d.subtotal) AS nilai
             FROM DETAIL_TRANSAKSI d
             JOIN TRANSAKSI t ON t.id_transaksi = d.id_transaksi
             JOIN MENU m ON m.id_menu = d.id_menu
             WHERE t.tgl_transaksi BETWEEN :a AND :b
             GROUP BY m.id_menu, m.nama_menu ORDER BY qty DESC, m.nama_menu LIMIT $limit",
            [':a' => $dari, ':b' => $sampai]
        );
    }

    /** Pemasukan (lunas) dipisah per tipe: Harian vs PO. */
    public function komposisiTipe(string $dari, string $sampai): array
    {
        $rows = $this->all(
            "SELECT tipe_transaksi, SUM(total_tagihan + biaya_antar) AS nilai, COUNT(*) AS jml
             FROM TRANSAKSI WHERE status_bayar = 'Lunas' AND tgl_transaksi BETWEEN :a AND :b
             GROUP BY tipe_transaksi",
            [':a' => $dari, ':b' => $sampai]
        );
        $out = ['Harian' => ['nilai' => 0, 'jml' => 0], 'PO' => ['nilai' => 0, 'jml' => 0]];
        foreach ($rows as $r) {
            $out[$r['tipe_transaksi']] = ['nilai' => (int) $r['nilai'], 'jml' => (int) $r['jml']];
        }
        return $out;
    }

    /**
     * Jadwal PO (Query 2 diperluas): PO dari tanggal $dari s.d. $sampai beserta sisa tagihan,
     * pelanggan, dan jam mulai menggoreng (jam ambil dikurangi lead time).
     */
    public function jadwalPo(string $dari, string $sampai): array
    {
        $rows = $this->all(
            "SELECT t.id_transaksi, t.tgl_transaksi, t.jam_ambil, t.status_bayar, t.nominal_dp,
                    p.nama_pelanggan, p.no_wa,
                    (t.total_tagihan + t.biaya_antar) AS total_biaya,
                    (CASE WHEN t.status_bayar = 'Lunas' THEN 0 ELSE t.total_tagihan + t.biaya_antar - t.nominal_dp END) AS sisa,
                    (SELECT COALESCE(SUM(qty), 0) FROM DETAIL_TRANSAKSI d WHERE d.id_transaksi = t.id_transaksi) AS total_qty
             FROM TRANSAKSI t LEFT JOIN PELANGGAN p ON p.id_pelanggan = t.id_pelanggan
             WHERE t.tipe_transaksi = 'PO' AND t.tgl_transaksi BETWEEN :a AND :b
             ORDER BY t.tgl_transaksi, t.jam_ambil, t.id_transaksi",
            [':a' => $dari, ':b' => $sampai]
        );
        $lead = (int) config('goreng_lead_hours');
        foreach ($rows as &$r) {
            $r['mulai_goreng'] = $r['jam_ambil']
                ? date('H:i', strtotime($r['tgl_transaksi'] . ' ' . $r['jam_ambil'] . " -$lead hours"))
                : null;
        }
        return $rows;
    }

    public function transaksiTerbaru(int $limit = 6): array
    {
        return $this->all(
            "SELECT t.id_transaksi, t.tgl_transaksi, t.tipe_transaksi, t.status_bayar,
                    (t.total_tagihan + t.biaya_antar) AS grand, p.nama_pelanggan
             FROM TRANSAKSI t LEFT JOIN PELANGGAN p ON p.id_pelanggan = t.id_pelanggan
             ORDER BY t.tgl_transaksi DESC, t.id_transaksi DESC LIMIT $limit"
        );
    }

    public function totalRentang(string $dari, string $sampai): array
    {
        $rows = $this->rekapHarian($dari, $sampai);
        $omzet = array_sum(array_column($rows, 'omzet'));
        $belanja = array_sum(array_column($rows, 'belanja'));
        return ['omzet' => (int) $omzet, 'belanja' => (int) $belanja, 'laba' => (int) ($omzet - $belanja), 'hari' => count($rows)];
    }
}