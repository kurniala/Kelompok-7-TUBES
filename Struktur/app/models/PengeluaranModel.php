<?php
declare(strict_types=1);

class PengeluaranModel extends Model
{
    private function where(string $dari, string $sampai, string $q, array &$p): string
    {
        $w = ' WHERE 1=1';
        if ($dari !== '') {
            $w .= ' AND tgl_pengeluaran >= :dari';
            $p[':dari'] = $dari;
        }
        if ($sampai !== '') {
            $w .= ' AND tgl_pengeluaran <= :sampai';
            $p[':sampai'] = $sampai;
        }
        if ($q !== '') {
            $w .= ' AND deskripsi LIKE :q';
            $p[':q'] = '%' . $q . '%';
        }
        return $w;
    }

    public function paginate(string $dari, string $sampai, string $q, int $page, int $perPage): array
    {
        $p = [];
        $w = $this->where($dari, $sampai, $q, $p);
        $total = (int) $this->value('SELECT COUNT(*) FROM PENGELUARAN' . $w, $p);
        $sum = (int) $this->value('SELECT COALESCE(SUM(nominal),0) FROM PENGELUARAN' . $w, $p);
        $p[':lim'] = $perPage;
        $p[':off'] = ($page - 1) * $perPage;
        $rows = $this->all('SELECT * FROM PENGELUARAN' . $w . ' ORDER BY tgl_pengeluaran DESC, id_pengeluaran DESC LIMIT :lim OFFSET :off', $p);
        return ['rows' => $rows, 'total' => $total, 'sum' => $sum, 'pages' => max(1, (int) ceil($total / $perPage))];
    }

    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM PENGELUARAN WHERE id_pengeluaran = :id', [':id' => $id]);
    }

    public function create(string $tgl, string $deskripsi, int $nominal): int
    {
        $this->run(
            'INSERT INTO PENGELUARAN (tgl_pengeluaran, deskripsi, nominal) VALUES (:t, :d, :n)',
            [':t' => $tgl, ':d' => $deskripsi, ':n' => $nominal]
        );
        return $this->lastId();
    }

    public function update(int $id, string $tgl, string $deskripsi, int $nominal): void
    {
        $this->run(
            'UPDATE PENGELUARAN SET tgl_pengeluaran = :t, deskripsi = :d, nominal = :n WHERE id_pengeluaran = :id',
            [':t' => $tgl, ':d' => $deskripsi, ':n' => $nominal, ':id' => $id]
        );
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM PENGELUARAN WHERE id_pengeluaran = :id', [':id' => $id]);
    }
}