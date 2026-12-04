<?php
declare(strict_types=1);

class TransaksiModel extends Model
{
    /** Ekspresi SQL reusable */
    private const GRAND = '(t.total_tagihan + t.biaya_antar)';
    private const SISA  = "(CASE WHEN t.status_bayar = 'Lunas' THEN 0 ELSE t.total_tagihan + t.biaya_antar - t.nominal_dp END)";

    private function where(array $f, array &$p): string
    {
        $w = ' WHERE 1=1';
        if (!empty($f['tipe']) && in_array($f['tipe'], ['Harian', 'PO'], true)) {
            $w .= ' AND t.tipe_transaksi = :tipe';
            $p[':tipe'] = $f['tipe'];
        }
        if (!empty($f['status']) && in_array($f['status'], ['Lunas', 'Belum Lunas'], true)) {
            $w .= ' AND t.status_bayar = :status';
            $p[':status'] = $f['status'];
        }
        if (!empty($f['dari'])) {
            $w .= ' AND t.tgl_transaksi >= :dari';
            $p[':dari'] = $f['dari'];
        }
        if (!empty($f['sampai'])) {
            $w .= ' AND t.tgl_transaksi <= :sampai';
            $p[':sampai'] = $f['sampai'];
        }
        if (!empty($f['q'])) {
            $w .= ' AND (p.nama_pelanggan LIKE :q OR p.no_wa LIKE :q2)';
            $p[':q'] = $p[':q2'] = '%' . $f['q'] . '%';
        }
        return $w;
    }

    public function paginate(array $filter, int $page, int $perPage): array
    {
        $p = [];
        $w = $this->where($filter, $p);
        $from = ' FROM TRANSAKSI t LEFT JOIN PELANGGAN p ON p.id_pelanggan = t.id_pelanggan' . $w;

        $total = (int) $this->value('SELECT COUNT(*)' . $from, $p);
        $p[':lim'] = $perPage;
        $p[':off'] = ($page - 1) * $perPage;
        $rows = $this->all(
            'SELECT t.*, p.nama_pelanggan, p.no_wa, ' . self::GRAND . ' AS grand, ' . self::SISA . ' AS sisa,
                    (SELECT COALESCE(SUM(qty),0) FROM DETAIL_TRANSAKSI d WHERE d.id_transaksi = t.id_transaksi) AS total_qty'
            . $from . ' ORDER BY t.tgl_transaksi DESC, t.jam_ambil DESC, t.id_transaksi DESC LIMIT :lim OFFSET :off',
            $p
        );
        return ['rows' => $rows, 'total' => $total, 'pages' => max(1, (int) ceil($total / $perPage))];
    }

    public function find(int $id): ?array
    {
        return $this->one(
            'SELECT t.*, p.nama_pelanggan, p.no_wa, ' . self::GRAND . ' AS grand, ' . self::SISA . ' AS sisa
             FROM TRANSAKSI t LEFT JOIN PELANGGAN p ON p.id_pelanggan = t.id_pelanggan
             WHERE t.id_transaksi = :id',
            [':id' => $id]
        );
    }

    /** Rincian nota (Query E pada laporan: JOIN Transaksi-Detail-Menu). */
    public function details(int $id): array
    {
        return $this->all(
            'SELECT d.*, m.nama_menu, m.harga FROM DETAIL_TRANSAKSI d
             JOIN MENU m ON m.id_menu = d.id_menu WHERE d.id_transaksi = :id ORDER BY d.id_detail',
            [':id' => $id]
        );
    }

    /**
     * Simpan header + detail dalam satu transaksi database (atomik).
     * @param array $h  kolom TRANSAKSI
     * @param array $items list [id_menu, qty, subtotal]
     */
    public function save(?int $id, array $h, array $items): int
    {
        return $this->transaction(function () use ($id, $h, $items) {
            $params = [
                ':pel'  => $h['id_pelanggan'],
                ':tipe' => $h['tipe_transaksi'],
                ':tgl'  => $h['tgl_transaksi'],
                ':jam'  => $h['jam_ambil'],
                ':tot'  => $h['total_tagihan'],
                ':ant'  => $h['biaya_antar'],
                ':dp'   => $h['nominal_dp'],
                ':st'   => $h['status_bayar'],
            ];
            if ($id === null) {
                $this->run(
                    'INSERT INTO TRANSAKSI (id_pelanggan, tipe_transaksi, tgl_transaksi, jam_ambil, total_tagihan, biaya_antar, nominal_dp, status_bayar)
                     VALUES (:pel, :tipe, :tgl, :jam, :tot, :ant, :dp, :st)',
                    $params
                );
                $id = $this->lastId();
            } else {
                $params[':id'] = $id;
                $this->run(
                    'UPDATE TRANSAKSI SET id_pelanggan = :pel, tipe_transaksi = :tipe, tgl_transaksi = :tgl, jam_ambil = :jam,
                            total_tagihan = :tot, biaya_antar = :ant, nominal_dp = :dp, status_bayar = :st
                     WHERE id_transaksi = :id',
                    $params
                );
                $this->run('DELETE FROM DETAIL_TRANSAKSI WHERE id_transaksi = :id', [':id' => $id]);
            }
            $stmt = $this->db->prepare('INSERT INTO DETAIL_TRANSAKSI (id_transaksi, id_menu, qty, subtotal) VALUES (?, ?, ?, ?)');
            foreach ($items as $it) {
                $stmt->execute([$id, $it['id_menu'], $it['qty'], $it['subtotal']]);
            }
            return $id;
        });
    }

    /** Pelunasan (Query C): status Lunas dan nominal_dp = total + biaya antar. */
    public function lunasi(int $id): void
    {
        $this->run(
            "UPDATE TRANSAKSI SET status_bayar = 'Lunas', nominal_dp = (total_tagihan + biaya_antar) WHERE id_transaksi = :id",
            [':id' => $id]
        );
    }

    /** Pembatalan (Query D): hanya yang belum lunas. @return bool apakah ada baris terhapus */
    public function deleteBelumLunas(int $id): bool
    {
        return $this->run(
            "DELETE FROM TRANSAKSI WHERE id_transaksi = :id AND status_bayar = 'Belum Lunas'",
            [':id' => $id]
        )->rowCount() > 0;
    }
}