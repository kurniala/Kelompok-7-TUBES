<?php
declare(strict_types=1);

class PengeluaranController extends Controller
{
    private PengeluaranModel $model;

    public function __construct()
    {
        $this->model = new PengeluaranModel();
    }

    public function index(): void
    {
        $dari = $this->input('dari');
        $sampai = $this->input('sampai');
        $q = $this->input('q');
        $dari = valid_date($dari) ? $dari : '';
        $sampai = valid_date($sampai) ? $sampai : '';
        $page = $this->page();
        $data = $this->model->paginate($dari, $sampai, $q, $page, (int) config('per_page'));

        $this->render('pengeluaran/index', [
            'title' => 'Pengeluaran',
            'data' => $data, 'page' => $page,
            'dari' => $dari, 'sampai' => $sampai, 'q' => $q,
        ]);
    }

    public function create(): void
    {
        $this->render('pengeluaran/form', ['title' => 'Catat Pengeluaran', 'row' => null]);
    }

    public function store(): void
    {
        $this->requirePost();
        [$tgl, $desk, $nom, $err] = $this->validated();
        if ($err) {
            flash('error', $err);
            $this->back('pengeluaran/create', $_POST);
        }
        $this->model->create($tgl, $desk, $nom);
        flash('success', 'Pengeluaran dicatat: ' . rupiah($nom) . '.');
        redirect('pengeluaran');
    }

    public function edit(int $id): void
    {
        $row = $this->model->find($id) ?? $this->notFound();
        $this->render('pengeluaran/form', ['title' => 'Ubah Pengeluaran', 'row' => $row]);
    }

    public function update(int $id): void
    {
        $this->requirePost();
        $this->model->find($id) ?? $this->notFound();
        [$tgl, $desk, $nom, $err] = $this->validated();
        if ($err) {
            flash('error', $err);
            $this->back("pengeluaran/edit/$id", $_POST);
        }
        $this->model->update($id, $tgl, $desk, $nom);
        flash('success', 'Pengeluaran diperbarui.');
        redirect('pengeluaran');
    }

    public function delete(int $id): void
    {
        $this->requirePost();
        $this->model->find($id) ?? $this->notFound();
        $this->model->delete($id);
        flash('success', 'Pengeluaran dihapus.');
        redirect('pengeluaran');
    }

    private function validated(): array
    {
        $tgl = $this->input('tgl_pengeluaran');
        $desk = $this->input('deskripsi');
        $nom = $this->intInput('nominal', -1);
        $err = null;
        if (!valid_date($tgl)) {
            $err = 'Tanggal tidak valid.';
        } elseif ($desk === '' || mb_strlen($desk) > 255) {
            $err = 'Deskripsi wajib diisi (maks. 255 karakter).';
        } elseif ($nom <= 0 || $nom > 1000000000) {
            $err = 'Nominal harus lebih dari 0.';
        }
        return [$tgl, $desk, $nom, $err];
    }
}