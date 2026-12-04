<?php
declare(strict_types=1);

class AuthController extends Controller
{
    protected array $publicActions = ['login', 'logout'];

    public function login(): void
    {
        if (Auth::check()) {
            redirect('');
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            Csrf::verify();
            $wait = Auth::lockedFor();
            if ($wait > 0) {
                flash('error', "Terlalu banyak percobaan. Coba lagi dalam $wait detik.");
                redirect('login');
            }
            if ($this->input('username') === '' || (string) ($_POST['password'] ?? '') === '') {
                flash('error', 'Username dan password wajib diisi.');
                $this->back('login', ['username' => $this->input('username')]);
            }
            if (Auth::attempt($this->input('username'), (string) ($_POST['password'] ?? ''))) {
                redirect('');
            }
            $wait = Auth::lockedFor();
            flash('error', $wait > 0 ? "Terlalu banyak percobaan. Coba lagi dalam $wait detik." : 'Username atau password salah.');
            $this->back('login', ['username' => $this->input('username')]);
        }
        $this->render('auth/login', ['title' => 'Masuk'], 'blank');
    }

    public function logout(): void
    {
        $this->requirePost();
        Auth::logout();
        header('Location: ' . url('login'));
        exit;
    }
}