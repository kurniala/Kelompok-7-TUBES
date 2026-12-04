<?php
declare(strict_types=1);

/**
 * Base Controller (C pada MVC): render view, guard login, validasi CSRF, helper input.
 */
abstract class Controller
{
    /** Action yang boleh diakses tanpa login. */
    protected array $publicActions = [];

    public function before(string $action): void
    {
        if (!in_array($action, $this->publicActions, true) && !Auth::check()) {
            redirect('login');
        }
    }

    protected function render(string $__view, array $__data = [], string $__layout = 'main'): void
    {
        // nama parameter diawali "__" agar tidak bentrok dengan variabel view (mis. $data, $title)
        extract($__data, EXTR_SKIP);
        $flashes = pull_flash();

        ob_start();
        require BASE_PATH . "/app/views/$__view.php";
        $content = ob_get_clean();

        // old input hanya berlaku untuk satu render
        unset($_SESSION['_old']);

        require BASE_PATH . "/app/views/layouts/$__layout.php";
    }

    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            $message = 'Metode tidak diizinkan.';
            require BASE_PATH . '/app/views/errors/error.php';
            exit;
        }
        Csrf::verify();
    }

    protected function notFound(string $message = 'Data tidak ditemukan.'): never
    {
        http_response_code(404);
        require BASE_PATH . '/app/views/errors/error.php';
        exit;
    }

    protected function back(string $path, array $old = []): never
    {
        $_SESSION['_old'] = $old;
        redirect($path);
    }

    protected function input(string $key, string $default = ''): string
    {
        $v = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    protected function intInput(string $key, int $default = 0): int
    {
        $v = $this->input($key);
        return preg_match('/^-?\d+$/', $v) ? (int) $v : $default;
    }

    protected function page(): int
    {
        return max(1, (int) ($_GET['page'] ?? 1));
    }
}