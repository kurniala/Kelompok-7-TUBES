<?php
declare(strict_types=1);

class PelangganModel extends Model
{
    public function list(string $q = ''): array
    {
        return $this->table('PELANGGAN p')
            ->select('p.*')
            ->selectRaw(
                'COUNT(t.id_transaksi) AS jml_transaksi',
                'COALESCE(SUM(t.total_tagihan + t.biaya_antar), 0) AS total_belanja',
                "COALESCE(SUM(CASE WHEN t.status_bayar = 'Belum Lunas'
                                   THEN t.total_tagihan + t.biaya_antar - t.nominal_dp ELSE 0 END), 0) AS sisa_tagihan"
            )
            ->leftJoin('TRANSAKSI t', 't.id_pelanggan', '=', 'p.id_pelanggan')
            ->when($q !== '', fn ($b) => $b->whereLike(['p.nama_pelanggan', 'p.no_wa'], $q))
            ->groupBy('p.id_pelanggan')
            ->orderBy('p.nama_pelanggan')
            ->get();
    }

    public function options(): array
    {
        return $this->table('PELANGGAN')->select('id_pelanggan', 'nama_pelanggan', 'no_wa')->orderBy('nama_pelanggan')->get();
    }

    public function find(int $id): ?array
    {
        return $this->table('PELANGGAN')->where('id_pelanggan', $id)->first();
    }

    public function waExists(string $wa, int $exceptId = 0): bool
    {
        return $this->table('PELANGGAN')->where('no_wa', $wa)->where('id_pelanggan', '<>', $exceptId)->exists();
    }

    public function create(string $nama, string $wa): int
    {
        return $this->table('PELANGGAN')->insert(['nama_pelanggan' => $nama, 'no_wa' => $wa]);
    }

    public function update(int $id, string $nama, string $wa): void
    {
        $this->table('PELANGGAN')->where('id_pelanggan', $id)->update(['nama_pelanggan' => $nama, 'no_wa' => $wa]);
    }

    public function transaksiCount(int $id): int
    {
        return $this->table('TRANSAKSI')->where('id_pelanggan', $id)->count();
    }

    public function delete(int $id): void
    {
        $this->table('PELANGGAN')->where('id_pelanggan', $id)->delete();
    }

    public function riwayat(int $id, int $limit = 10): array
    {
        return $this->table('TRANSAKSI')
            ->select('id_transaksi', 'tgl_transaksi', 'jam_ambil', 'tipe_transaksi', 'status_bayar')
            ->selectRaw('(total_tagihan + biaya_antar) AS grand')
            ->where('id_pelanggan', $id)
            ->orderBy('tgl_transaksi', 'DESC')
            ->orderBy('id_transaksi', 'DESC')
            ->limit($limit)
            ->get();
    }
}