<?php
declare(strict_types=1);

class TransaksiModel extends Model
{
    private const GRAND = '(t.total_tagihan + t.biaya_antar)';
    private const SISA  = "(CASE WHEN t.status_bayar = 'Lunas' THEN 0 ELSE t.total_tagihan + t.biaya_antar - t.nominal_dp END)";

    private function filtered(array $f): QueryBuilder
    {
        return $this->table('TRANSAKSI t')
            ->leftJoin('PELANGGAN p', 'p.id_pelanggan', '=', 't.id_pelanggan')
            ->when(!empty($f['tipe']) && in_array($f['tipe'], ['Harian', 'PO'], true),
                fn ($b) => $b->where('t.tipe_transaksi', $f['tipe']))
            ->when(!empty($f['status']) && in_array($f['status'], ['Lunas', 'Belum Lunas'], true),
                fn ($b) => $b->where('t.status_bayar', $f['status']))
            ->when(!empty($f['dari']), fn ($b) => $b->where('t.tgl_transaksi', '>=', $f['dari']))
            ->when(!empty($f['sampai']), fn ($b) => $b->where('t.tgl_transaksi', '<=', $f['sampai']))
            ->when(!empty($f['q']), fn ($b) => $b->whereLike(['p.nama_pelanggan', 'p.no_wa'], $f['q']));
    }

    public function paginate(array $filter, int $page, int $perPage): array
    {
        return $this->filtered($filter)
            ->select('t.*', 'p.nama_pelanggan', 'p.no_wa')
            ->selectRaw(
                self::GRAND . ' AS grand',
                self::SISA . ' AS sisa',
                '(SELECT COALESCE(SUM(qty),0) FROM DETAIL_TRANSAKSI d WHERE d.id_transaksi = t.id_transaksi) AS total_qty'
            )
            ->orderBy('t.tgl_transaksi', 'DESC')
            ->orderBy('t.jam_ambil', 'DESC')
            ->orderBy('t.id_transaksi', 'DESC')
            ->paginate($page, $perPage);
    }

    public function find(int $id): ?array
    {
        return $this->filtered([])
            ->select('t.*', 'p.nama_pelanggan', 'p.no_wa')
            ->selectRaw(self::GRAND . ' AS grand', self::SISA . ' AS sisa')
            ->where('t.id_transaksi', $id)
            ->first();
    }

    public function details(int $id): array
    {
        return $this->table('DETAIL_TRANSAKSI d')
            ->select('d.*', 'm.nama_menu', 'm.harga')
            ->join('MENU m', 'm.id_menu', '=', 'd.id_menu')
            ->where('d.id_transaksi', $id)
            ->orderBy('d.id_detail')
            ->get();
    }

    public function save(?int $id, array $h, array $items): int
    {
        return $this->transaction(function () use ($id, $h, $items) {
            $data = [
                'id_pelanggan'   => $h['id_pelanggan'],
                'tipe_transaksi' => $h['tipe_transaksi'],
                'tgl_transaksi'  => $h['tgl_transaksi'],
                'jam_ambil'      => $h['jam_ambil'],
                'total_tagihan'  => $h['total_tagihan'],
                'biaya_antar'    => $h['biaya_antar'],
                'nominal_dp'     => $h['nominal_dp'],
                'status_bayar'   => $h['status_bayar'],
            ];
            if ($id === null) {
                $id = $this->table('TRANSAKSI')->insert($data);
            } else {
                $this->table('TRANSAKSI')->where('id_transaksi', $id)->update($data);
                $this->table('DETAIL_TRANSAKSI')->where('id_transaksi', $id)->delete();
            }
            $stmt = $this->db->prepare('INSERT INTO DETAIL_TRANSAKSI (id_transaksi, id_menu, qty, subtotal) VALUES (?, ?, ?, ?)');
            foreach ($items as $it) {
                $stmt->execute([$id, $it['id_menu'], $it['qty'], $it['subtotal']]);
            }
            return $id;
        });
    }

    public function lunasi(int $id): void
    {
        $this->run(
            "UPDATE TRANSAKSI SET status_bayar = 'Lunas', nominal_dp = (total_tagihan + biaya_antar) WHERE id_transaksi = :id",
            [':id' => $id]
        );
    }

    public function deleteBelumLunas(int $id): bool
    {
        return $this->table('TRANSAKSI')
            ->where('id_transaksi', $id)
            ->where('status_bayar', 'Belum Lunas')
            ->delete() > 0;
    }

    public function poMin(): int
    {
        $v = $this->value("SELECT nilai FROM PENGATURAN WHERE nama = 'po_min_qty'");
        return $v === null ? (int) config('po_min_qty') : (int) $v;
    }

    public function setPoMin(int $qty): void
    {
        $this->run(
            "INSERT INTO PENGATURAN (nama, nilai) VALUES ('po_min_qty', ?)
             ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)",
            [$qty]
        );
    }
}