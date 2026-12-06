<?php
declare(strict_types=1);

class TransaksiController extends Controller
{
    private TransaksiModel $trx;
    private MenuModel $menu;
    private PelangganModel $pel;

    public function __construct()
    {
        $this->trx = new TransaksiModel();
        $this->menu = new MenuModel();
        $this->pel = new PelangganModel();
    }

    public function index(): void
    {
        $filter = [
            'tipe'   => $this->input('tipe'),
            'status' => $this->input('status'),
            'dari'   => valid_date($this->input('dari')) ? $this->input('dari') : '',
            'sampai' => valid_date($this->input('sampai')) ? $this->input('sampai') : '',
            'q'      => $this->input('q'),
        ];
        $page = $this->page();
        $data = $this->trx->paginate($filter, $page, (int) config('per_page'));
        $this->render('transaksi/index', ['title' => 'Transaksi', 'filter' => $filter, 'data' => $data, 'page' => $page]);
    }

    public function show(int $id): void
    {
        $t = $this->trx->find($id) ?? $this->notFound();
        $this->render('transaksi/show', ['title' => 'Transaksi #' . $id, 't' => $t, 'items' => $this->trx->details($id)]);
    }

    public function create(): void
    {
        $this->form(null, null);
    }

    public function edit(int $id): void
    {
        $t = $this->trx->find($id) ?? $this->notFound();
        $this->form($t, $this->trx->details($id));
    }

    public function store(): void
    {
        $this->requirePost();
        $this->persist(null);
    }

    public function update(int $id): void
    {
        $this->requirePost();
        $this->trx->find($id) ?? $this->notFound();
        $this->persist($id);
    }

    public function lunasi(int $id): void
    {
        $this->requirePost();
        $t = $this->trx->find($id) ?? $this->notFound();
        if ($t['status_bayar'] === 'Lunas') {
            flash('info', 'Transaksi ini sudah lunas.');
        } else {
            $this->trx->lunasi($id);
            flash('success', 'Pelunasan #' . $id . ' dicatat: ' . rupiah($t['sisa']) . ' diterima.');
        }
        redirect($this->input('next') === 'show' ? "transaksi/show/$id" : ($this->safeNext() ?? 'transaksi'));
    }

    public function delete(int $id): void
    {
        $this->requirePost();
        $t = $this->trx->find($id) ?? $this->notFound();
        if ($this->trx->deleteBelumLunas($id)) {
            flash('success', "Transaksi #$id dibatalkan dan dihapus.");
        } else {
            flash('error', "Transaksi #$id berstatus Lunas sehingga tidak dapat dihapus (arsip keuangan).");
            redirect("transaksi/show/$id");
        }
        redirect('transaksi');
    }

    public function minpo(): void
    {
        $this->requirePost();
        $min = $this->intInput('po_min_baru');
        if ($min < 1 || $min > 10000) {
            flash('error', 'Minimal PO harus berupa angka 1 sampai 10000.');
        } else {
            $this->trx->setPoMin($min);
            flash('success', "Minimal PO diubah menjadi $min pcs.");
        }
        $id = $this->intInput('trx_id');
        $this->back($id > 0 ? "transaksi/edit/$id" : 'transaksi/create', $_POST);
    }

    private function safeNext(): ?string
    {
        return $this->input('next') === 'dashboard' ? '' : null;
    }

    private function form(?array $t, ?array $items): void
    {
        $menus = $this->menu->list('', 0, array_column($items ?? [], 'id_menu'));
        $this->render('transaksi/form', [
            'title'    => $t ? 'Ubah Transaksi #' . $t['id_transaksi'] : 'Transaksi Baru',
            't'        => $t,
            'items'    => $items,
            'menus'    => $menus,
            'pelanggan' => $this->pel->options((int) ($t['id_pelanggan'] ?? 0)),
            'rules'    => ['min_qty' => $this->trx->poMin(), 'dp' => config('dp_threshold')],
        ]);
    }

    private function persist(?int $id): void
    {
        $back = $id ? "transaksi/edit/$id" : 'transaksi/create';

        $tipe = $this->input('tipe_transaksi');
        $tgl = $this->input('tgl_transaksi');
        $jam = $this->input('jam_ambil');
        $idPel = $this->intInput('id_pelanggan');
        $antar = max(0, $this->intInput('biaya_antar'));
        $dp = max(0, $this->intInput('nominal_dp'));
        $errors = [];

        if (!in_array($tipe, ['Harian', 'PO'], true)) {
            $errors[] = 'Tipe transaksi tidak valid.';
        }
        if (!valid_date($tgl)) {
            $errors[] = 'Tanggal tidak valid.';
        }

        $ids = (array) ($_POST['id_menu'] ?? []);
        $qtys = (array) ($_POST['qty'] ?? []);
        $merged = [];
        foreach ($ids as $i => $mid) {
            $mid = is_string($mid) && ctype_digit($mid) ? (int) $mid : 0;
            $q = isset($qtys[$i]) && is_string($qtys[$i]) && ctype_digit($qtys[$i]) ? (int) $qtys[$i] : 0;
            if ($mid > 0 && $q > 0) {
                $merged[$mid] = ($merged[$mid] ?? 0) + $q;
            }
        }
        if (!$merged) {
            $errors[] = 'Tambahkan minimal satu item kue dengan jumlah lebih dari 0.';
        }

        $prices = $this->menu->findMany(array_keys($merged));
        $items = [];
        $total = 0;
        $qtyTotal = 0;
        foreach ($merged as $mid => $q) {
            if (!isset($prices[$mid])) {
                $errors[] = 'Ada menu yang tidak dikenali.';
                continue;
            }
            $sub = (int) $prices[$mid]['harga'] * $q;
            $items[] = ['id_menu' => $mid, 'qty' => $q, 'subtotal' => $sub];
            $total += $sub;
            $qtyTotal += $q;
        }

        $pelId = null;
        $jamVal = null;
        if ($tipe === 'PO') {
            if ($idPel <= 0 || !$this->pel->find($idPel)) {
                $errors[] = 'Pesanan PO wajib memilih pelanggan.';
            } else {
                $pelId = $idPel;
            }
            if (!valid_time($jam)) {
                $errors[] = 'Jam pengambilan wajib diisi untuk PO.';
            } else {
                $jamVal = strlen($jam) === 5 ? $jam . ':00' : $jam;
            }
            $min = $this->trx->poMin();
            if ($qtyTotal < $min) {
                $errors[] = "Pesanan PO minimal $min pcs (saat ini $qtyTotal pcs).";
            }
        } else {
            $antar = 0;
            $dp = 0;
            if ($idPel > 0 && $this->pel->find($idPel)) {
                $pelId = $idPel;
            }
        }

        $grand = $total + $antar;
        $status = 'Lunas';
        if ($tipe === 'PO') {
            $thr = (int) config('dp_threshold');
            if ($grand > $thr && $dp <= 0) {
                $errors[] = 'Total pesanan di atas ' . rupiah($thr) . ' wajib membayar DP.';
            }
            if ($dp > $grand) {
                $errors[] = 'Nominal DP tidak boleh melebihi total tagihan (' . rupiah($grand) . ').';
            }
            if ($dp >= $grand && $grand > 0) {
                $status = 'Lunas';
                $dp = $grand;
            } else {
                $status = 'Belum Lunas';
            }
        }

        if ($errors) {
            foreach ($errors as $e) {
                flash('error', $e);
            }
            $this->back($back, $_POST);
        }

        $newId = $this->trx->save($id, [
            'id_pelanggan'   => $pelId,
            'tipe_transaksi' => $tipe,
            'tgl_transaksi'  => $tgl,
            'jam_ambil'      => $jamVal,
            'total_tagihan'  => $total,
            'biaya_antar'    => $antar,
            'nominal_dp'     => $dp,
            'status_bayar'   => $status,
        ], $items);

        flash('success', ($id ? 'Transaksi diperbarui' : 'Transaksi tersimpan') . ' — ' . rupiah($grand) . ' (' . $status . ').');
        redirect("transaksi/show/$newId");
    }
}
