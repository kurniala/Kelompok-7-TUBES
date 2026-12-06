<?php
declare(strict_types=1);

class PengeluaranModel extends Model
{
    private function filtered(string $dari, string $sampai, string $q): QueryBuilder
    {
        return $this->table('PENGELUARAN')
            ->when($dari !== '', fn ($b) => $b->where('tgl_pengeluaran', '>=', $dari))
            ->when($sampai !== '', fn ($b) => $b->where('tgl_pengeluaran', '<=', $sampai))
            ->when($q !== '', fn ($b) => $b->where('deskripsi', 'LIKE', '%' . $q . '%'));
    }

    public function paginate(string $dari, string $sampai, string $q, int $page, int $perPage): array
    {
        $sum = (int) $this->filtered($dari, $sampai, $q)->value('COALESCE(SUM(nominal),0)');
        $res = $this->filtered($dari, $sampai, $q)
            ->orderBy('tgl_pengeluaran', 'DESC')
            ->orderBy('id_pengeluaran', 'DESC')
            ->paginate($page, $perPage);
        return ['rows' => $res['rows'], 'total' => $res['total'], 'sum' => $sum, 'pages' => $res['pages']];
    }

    public function find(int $id): ?array
    {
        return $this->table('PENGELUARAN')->where('id_pengeluaran', $id)->first();
    }

    public function create(string $tgl, string $deskripsi, int $nominal): int
    {
        return $this->table('PENGELUARAN')->insert([
            'tgl_pengeluaran' => $tgl,
            'deskripsi'       => $deskripsi,
            'nominal'         => $nominal,
        ]);
    }

    public function update(int $id, string $tgl, string $deskripsi, int $nominal): void
    {
        $this->table('PENGELUARAN')->where('id_pengeluaran', $id)->update([
            'tgl_pengeluaran' => $tgl,
            'deskripsi'       => $deskripsi,
            'nominal'         => $nominal,
        ]);
    }

    public function delete(int $id): void
    {
        $this->table('PENGELUARAN')->where('id_pengeluaran', $id)->delete();
    }
}