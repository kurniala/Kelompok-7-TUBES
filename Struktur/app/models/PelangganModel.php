<?php
declare(strict_types=1);

class PelangganModel extends Model
{
    public function list(string $q = ''): array
    {
        $sql = "SELECT p.*, COUNT(t.id_transaksi) AS jml_transaksi,
                       COALESCE(SUM(t.total_tagihan + t.biaya_antar), 0) AS total_belanja,
                       COALESCE(SUM(CASE WHEN t.status_bayar = 'Belum Lunas'
                                         THEN t.total_tagihan + t.biaya_antar - t.nominal_dp ELSE 0 END), 0) AS sisa_tagihan
                FROM PELANGGAN p LEFT JOIN TRANSAKSI t ON t.id_pelanggan = p.id_pelanggan
                WHERE p.dihapus = 0";
        $p = [];
        if ($q !== '') {
            $sql .= ' AND (p.nama_pelanggan LIKE :q OR p.no_wa LIKE :q2)';
            $p[':q'] = $p[':q2'] = '%' . $q . '%';
        }
        $sql .= ' GROUP BY p.id_pelanggan ORDER BY p.nama_pelanggan';
        return $this->all($sql, $p);
    }

    public function options(int $sertakan = 0): array
    {
        return $this->all('SELECT id_pelanggan, nama_pelanggan, no_wa FROM PELANGGAN WHERE dihapus = 0 OR id_pelanggan = :i ORDER BY nama_pelanggan', [':i' => $sertakan]);
    }

    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM PELANGGAN WHERE id_pelanggan = :id', [':id' => $id]);
    }

    public function waExists(string $wa, int $exceptId = 0, bool $termasukArsip = false): bool
    {
        return (bool) $this->value(
            'SELECT 1 FROM PELANGGAN WHERE no_wa = :w AND id_pelanggan <> :id' . ($termasukArsip ? '' : ' AND dihapus = 0'),
            [':w' => $wa, ':id' => $exceptId]
        );
    }

    public function create(string $nama, string $wa): int
    {
        $lama = $this->value('SELECT id_pelanggan FROM PELANGGAN WHERE no_wa = :w AND dihapus = 1', [':w' => $wa]);
        if ($lama !== null) {
            $this->run('UPDATE PELANGGAN SET nama_pelanggan = :n, dihapus = 0 WHERE id_pelanggan = :id', [':n' => $nama, ':id' => $lama]);
            return (int) $lama;
        }
        $this->run('INSERT INTO PELANGGAN (nama_pelanggan, no_wa) VALUES (:n, :w)', [':n' => $nama, ':w' => $wa]);
        return $this->lastId();
    }

    public function update(int $id, string $nama, string $wa): void
    {
        $this->run('UPDATE PELANGGAN SET nama_pelanggan = :n, no_wa = :w WHERE id_pelanggan = :id', [':n' => $nama, ':w' => $wa, ':id' => $id]);
    }

    public function transaksiCount(int $id): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM TRANSAKSI WHERE id_pelanggan = :id', [':id' => $id]);
    }

    public function arsipkan(int $id): void
    {
        $this->run('UPDATE PELANGGAN SET dihapus = 1 WHERE id_pelanggan = :id', [':id' => $id]);
    }
    public function delete(int $id): void
    {
        $this->run('DELETE FROM PELANGGAN WHERE id_pelanggan = :id', [':id' => $id]);
    }

    public function riwayat(int $id, int $limit = 10): array
    {
        return $this->all(
            "SELECT id_transaksi, tgl_transaksi, jam_ambil, tipe_transaksi, status_bayar,
                    (total_tagihan + biaya_antar) AS grand
             FROM TRANSAKSI WHERE id_pelanggan = :id ORDER BY tgl_transaksi DESC, id_transaksi DESC LIMIT $limit",
            [':id' => $id]
        );
    }
}