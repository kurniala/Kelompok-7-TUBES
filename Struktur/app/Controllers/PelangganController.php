<?php
declare(strict_types=1);

class PelangganController extends Controller
{
    private PelangganModel $pel;

    public function __construct()
    {
        $this->pel = new PelangganModel();
    }

    public function index(): void
    {
        $q = $this->input('q');
        $this->render('pelanggan/index', ['title' => 'Pelanggan', 'rows' => $this->pel->list($q), 'q' => $q]);
    }

    public function show(int $id): void
    {
        $row = $this->pel->find($id) ?? $this->notFound();
        $this->render('pelanggan/show', [
            'title'   => $row['nama_pelanggan'],
            'row'     => $row,
            'riwayat' => $this->pel->riwayat($id, 15),
        ]);
    }

    public function create(): void
    {
        $this->render('pelanggan/form', ['title' => 'Tambah Pelanggan', 'row' => null]);
    }

    public function store(): void
    {
        $this->requirePost();
        [$nama, $wa, $err] = $this->validated(0);
        if ($err) {
            flash('error', $err);
            $this->back('pelanggan/create', $_POST);
        }
        $this->pel->create($nama, $wa);
        flash('success', "Pelanggan \"$nama\" ditambahkan.");
        redirect('pelanggan');
    }

    public function edit(int $id): void
    {
        $row = $this->pel->find($id) ?? $this->notFound();
        $this->render('pelanggan/form', ['title' => 'Ubah Pelanggan', 'row' => $row]);
    }

    public function update(int $id): void
    {
        $this->requirePost();
        $this->pel->find($id) ?? $this->notFound();
        [$nama, $wa, $err] = $this->validated($id);
        if ($err) {
            flash('error', $err);
            $this->back("pelanggan/edit/$id", $_POST);
        }
        $this->pel->update($id, $nama, $wa);
        flash('success', 'Data pelanggan diperbarui.');
        redirect('pelanggan');
    }

    public function delete(int $id): void
    {
        $this->requirePost();
        $row = $this->pel->find($id) ?? $this->notFound();
        $n = $this->pel->transaksiCount($id);
        if ($n > 0) {
            // FK transaksi.id_pelanggan = ON DELETE SET NULL: PO lama akan kehilangan identitas pemesan.
            flash('error', "Pelanggan \"{$row['nama_pelanggan']}\" punya $n transaksi, jadi tidak dihapus agar identitas pemesan PO tetap tercatat.");
            redirect('pelanggan');
        }
        $this->pel->delete($id);
        flash('success', 'Pelanggan dihapus.');
        redirect('pelanggan');
    }

    private function validated(int $exceptId): array
    {
        $nama = $this->input('nama_pelanggan');
        $wa = preg_replace('/[\s\-]+/', '', $this->input('no_wa'));
        $err = null;
        if ($nama === '' || mb_strlen($nama) > 100) {
            $err = 'Nama pelanggan wajib diisi (maks. 100 karakter).';
        } elseif (!preg_match('/^\+?\d{8,15}$/', $wa) || strlen($wa) > 15) {
            $err = 'Nomor WhatsApp harus 8–15 digit angka.';
        } elseif ($this->pel->waExists($wa, $exceptId)) {
            $err = 'Nomor WhatsApp sudah terdaftar pada pelanggan lain.';
        }
        return [$nama, $wa, $err];
    }
}