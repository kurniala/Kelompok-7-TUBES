<?php
declare(strict_types=1);

/**
 * Router: /controller/action/param1/param2  ->  ControllerController::action(param1, param2)
 * Default: /  -> DashboardController::index
 */
final class Router
{
    private const ALIASES = [
        'login'  => ['auth', 'login'],
        'logout' => ['auth', 'logout'],
    ];

    public function dispatch(): void
    {
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $base = base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $seg = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));
        if ($seg && $seg[0] === 'index.php') {
            array_shift($seg);
        }

        $controller = $seg[0] ?? 'dashboard';
        $action = $seg[1] ?? 'index';
        $params = array_slice($seg, 2);

        if (count($seg) === 1 && isset(self::ALIASES[$controller])) {
            [$controller, $action] = self::ALIASES[$controller];
        }

        if (!preg_match('/^[a-z]+$/', $controller) || !preg_match('/^[a-z]+$/', $action)) {
            $this->notFound();
        }

        $class = ucfirst($controller) . 'Controller';
        if (!class_exists($class) || !is_subclass_of($class, Controller::class)) {
            $this->notFound();
        }

        if (!method_exists($class, $action)) {
            $this->notFound();
        }
        $ref = new ReflectionMethod($class, $action);
        // hanya method public yang dideklarasikan di controller itu sendiri
        if (!$ref->isPublic() || $ref->getDeclaringClass()->getName() !== $class) {
            $this->notFound();
        }
        if (count($params) < $ref->getNumberOfRequiredParameters() || count($params) > $ref->getNumberOfParameters()) {
            $this->notFound();
        }
        foreach ($params as $p) {
            if (!ctype_digit($p)) {
                $this->notFound();
            }
        }

        $instance = new $class();
        $instance->before($action);
        $instance->$action(...array_map('intval', $params));
    }

    private function notFound(): never
    {
        http_response_code(404);
        $message = 'Halaman tidak ditemukan.';
        require BASE_PATH . '/app/views/errors/error.php';
        exit;
    }
}
