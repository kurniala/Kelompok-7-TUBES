<?php
declare(strict_types=1);

class MenuModel extends Model
{
    public function list(string $q = '', int $harga = 0, array $sertakan = []): array
    {
        $sql = 'SELECT m.*, COALESCE(SUM(d.qty), 0) AS terjual
                FROM MENU m LEFT JOIN DETAIL_TRANSAKSI d ON d.id_menu = m.id_menu
                WHERE 1=1';
        $p = [];
        $sertakan = array_values(array_filter(array_map('intval', $sertakan)));
        $sql .= $sertakan ? ' AND (m.dihapus = 0 OR m.id_menu IN (' . implode(',', $sertakan) . '))' : ' AND m.dihapus = 0';
        if ($q !== '') {
            $sql .= ' AND m.nama_menu LIKE :q';
            $p[':q'] = '%' . $q . '%';
        }
        if ($harga > 0) {
            $sql .= ' AND m.harga = :h';
            $p[':h'] = $harga;
        }
        $sql .= ' GROUP BY m.id_menu ORDER BY m.harga, m.nama_menu';
        return $this->all($sql, $p);
    }

    public function hargaOptions(): array
    {
        return array_column($this->all('SELECT DISTINCT harga FROM MENU WHERE dihapus = 0 ORDER BY harga'), 'harga');
    }

    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM MENU WHERE id_menu = :id', [':id' => $id]);
    }

    /** @return array<int,array> map id_menu => row */
    public function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->all("SELECT * FROM MENU WHERE id_menu IN ($in)", $ids);
        return array_column($rows, null, 'id_menu');
    }

    public function create(string $nama, int $harga): int
    {
        $this->run('INSERT INTO MENU (nama_menu, harga) VALUES (:n, :h)', [':n' => $nama, ':h' => $harga]);
        return $this->lastId();
    }

    public function update(int $id, string $nama, int $harga): void
    {
        $this->run('UPDATE MENU SET nama_menu = :n, harga = :h WHERE id_menu = :id', [':n' => $nama, ':h' => $harga, ':id' => $id]);
    }

    public function usageCount(int $id): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM DETAIL_TRANSAKSI WHERE id_menu = :id', [':id' => $id]);
    }

    public function arsipkan(int $id): void
    {
        $this->run('UPDATE MENU SET dihapus = 1 WHERE id_menu = :id', [':id' => $id]);
    }
    public function delete(int $id): void
    {
        $this->run('DELETE FROM MENU WHERE id_menu = :id', [':id' => $id]);
    }
}