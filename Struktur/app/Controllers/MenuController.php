<?php
declare(strict_types=1);

class MenuController extends Controller
{
    private MenuModel $menu;

    public function __construct()
    {
        $this->menu = new MenuModel();
    }

    public function index(): void
    {
        $q = $this->input('q');
        $harga = $this->intInput('harga');
        $this->render('menu/index', [
            'title'   => 'Menu & Harga',
            'rows'    => $this->menu->list($q, $harga),
            'hargaOp' => $this->menu->hargaOptions(),
            'q'       => $q,
            'harga'   => $harga,
        ]);
    }

    public function create(): void
    {
        $this->render('menu/form', ['title' => 'Tambah Menu', 'row' => null]);
    }

    public function store(): void
    {
        $this->requirePost();
        [$nama, $harga, $err] = $this->validated();
        if ($err) {
            flash('error', $err);
            $this->back('menu/create', $_POST);
        }
        $this->menu->create($nama, $harga);
        flash('success', "Menu \"$nama\" ditambahkan.");
        redirect('menu');
    }

    public function edit(int $id): void
    {
        $row = $this->menu->find($id) ?? $this->notFound();
        $this->render('menu/form', ['title' => 'Ubah Menu', 'row' => $row]);
    }

    public function update(int $id): void
    {
        $this->requirePost();
        $this->menu->find($id) ?? $this->notFound();
        [$nama, $harga, $err] = $this->validated();
        if ($err) {
            flash('error', $err);
            $this->back("menu/edit/$id", $_POST);
        }
        $this->menu->update($id, $nama, $harga);
        flash('success', 'Menu diperbarui. Transaksi lama tetap memakai subtotal yang sudah tercatat.');
        redirect('menu');
    }

    public function delete(int $id): void
    {
        $this->requirePost();
        $row = $this->menu->find($id) ?? $this->notFound();
        $used = $this->menu->usageCount($id);
        if ($used > 0) {
            // FK detail_transaksi -> menu memakai ON DELETE CASCADE; menghapus menu akan ikut menghapus riwayat penjualan.
            flash('error', "Menu \"{$row['nama_menu']}\" sudah dipakai di $used rincian transaksi dan tidak bisa dihapus (agar riwayat penjualan aman).");
            redirect('menu');
        }
        $this->menu->delete($id);
        flash('success', "Menu \"{$row['nama_menu']}\" dihapus.");
        redirect('menu');
    }

    private function validated(): array
    {
        $nama = $this->input('nama_menu');
        $harga = $this->intInput('harga', -1);
        $err = null;
        if ($nama === '' || mb_strlen($nama) > 100) {
            $err = 'Nama menu wajib diisi (maks. 100 karakter).';
        } elseif ($harga < 100 || $harga > 10000000) {
            $err = 'Harga tidak valid.';
        }
        return [$nama, $harga, $err];
    }
}