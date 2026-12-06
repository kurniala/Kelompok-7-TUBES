<?php
declare(strict_types=1);

class MenuModel extends Model
{
    public function list(string $q = '', int $harga = 0): array
    {
        return $this->table('MENU m')
            ->select('m.*')
            ->selectRaw('COALESCE(SUM(d.qty), 0) AS terjual')
            ->leftJoin('DETAIL_TRANSAKSI d', 'd.id_menu', '=', 'm.id_menu')
            ->when($q !== '', fn ($b) => $b->where('m.nama_menu', 'LIKE', '%' . $q . '%'))
            ->when($harga > 0, fn ($b) => $b->where('m.harga', $harga))
            ->groupBy('m.id_menu')
            ->orderBy('m.harga')
            ->orderBy('m.nama_menu')
            ->get();
    }

    public function hargaOptions(): array
    {
        return array_column($this->table('MENU')->selectRaw('DISTINCT harga')->orderBy('harga')->get(), 'harga');
    }

    public function find(int $id): ?array
    {
        return $this->table('MENU')->where('id_menu', $id)->first();
    }

    /** @return array<int,array> map id_menu => row */
    public function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $rows = $this->table('MENU')->whereIn('id_menu', $ids)->get();
        return array_column($rows, null, 'id_menu');
    }

    public function create(string $nama, int $harga): int
    {
        return $this->table('MENU')->insert(['nama_menu' => $nama, 'harga' => $harga]);
    }

    public function update(int $id, string $nama, int $harga): void
    {
        $this->table('MENU')->where('id_menu', $id)->update(['nama_menu' => $nama, 'harga' => $harga]);
    }

    public function usageCount(int $id): int
    {
        return $this->table('DETAIL_TRANSAKSI')->where('id_menu', $id)->count();
    }

    public function delete(int $id): void
    {
        $this->table('MENU')->where('id_menu', $id)->delete();
    }
}