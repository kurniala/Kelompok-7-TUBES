<?php
declare(strict_types=1);

final class Auth
{
    private const MAX_FAILS = 5;
    private const LOCK_SECONDS = 60;

    public static function check(): bool
    {
        return !config('require_login') || !empty($_SESSION['admin']);
    }

    public static function user(): ?array
    {
        if (!config('require_login')) {
            return ['id' => 0, 'username' => 'admin', 'nama' => 'Bule (Pemilik)'];
        }
        return $_SESSION['admin'] ?? null;
    }

    public static function lockedFor(): int
    {
        $until = $_SESSION['_lock_until'] ?? 0;
        return max(0, $until - time());
    }

    /** @return bool true jika kredensial benar */
    public static function attempt(string $username, string $password): bool
    {
        if (self::lockedFor() > 0) {
            return false;
        }
        $user = (new UserModel())->findByUsername($username);
        // password_verify tetap dijalankan agar waktu respons seragam
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsaltuQpTbqQYLQ3e6x9pD1cXQ1m2h5hS6';
        $ok = password_verify($password, $hash) && $user !== null;

        if (!$ok) {
            $_SESSION['_fails'] = ($_SESSION['_fails'] ?? 0) + 1;
            if ($_SESSION['_fails'] >= self::MAX_FAILS) {
                $_SESSION['_lock_until'] = time() + self::LOCK_SECONDS;
                $_SESSION['_fails'] = 0;
            }
            return false;
        }

        session_regenerate_id(true);
        unset($_SESSION['_fails'], $_SESSION['_lock_until']);
        $_SESSION['admin'] = [
            'id'       => (int) $user['id_admin'],
            'username' => $user['username'],
            'nama'     => $user['nama_lengkap'],
        ];
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}