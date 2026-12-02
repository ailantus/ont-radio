<?php
declare(strict_types=1);

/** Basit yönlendirici. */
final class Router
{
    /** @var array<int,array{method:string,pattern:string,handler:callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[] = ['method' => strtoupper($method), 'pattern' => $pattern, 'handler' => $handler];
    }

    public function get(string $pattern, callable $h): void { $this->add('GET', $pattern, $h); }
    public function post(string $pattern, callable $h): void { $this->add('POST', $pattern, $h); }
    public function any(string $pattern, callable $h): void { $this->add('*', $pattern, $h); }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        $allowedPath = false;
        foreach ($this->routes as $route) {
            $params = [];
            if (!self::match($route['pattern'], $path, $params)) continue;
            $allowedPath = true;
            if ($route['method'] !== '*' && $route['method'] !== $method && !($route['method'] === 'GET' && $method === 'HEAD')) {
                continue;
            }
            // CSRF koruması (GET/HEAD/OPTIONS hariç)
            if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
                Auth::verifyCsrf();
            }
            ($route['handler'])($params);
            return;
        }
        if ($method === 'OPTIONS') { http_response_code(204); return; }
        if ($allowedPath) json_error('Method Not Allowed', 405);
        self::notFound($path);
    }

    private static function match(string $pattern, string $path, array &$params): bool
    {
        $pattern = rtrim($pattern, '/');
        $path = rtrim($path, '/');
        if ($pattern === '') $pattern = '/';
        if ($path === '') $path = '/';
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', fn($m) => '(?P<' . $m[1] . '>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        if (!preg_match($regex, $path, $m)) return false;
        foreach ($m as $k => $v) if (!is_int($k)) $params[$k] = $v;
        return true;
    }

    private static function notFound(string $path): never
    {
        if (str_starts_with($path, '/api') || str_starts_with($path, '/stream')) {
            json_error('Bulunamadı', 404);
        }
        http_response_code(404);
        echo View::render('error', ['title' => 'Sayfa bulunamadı', 'message' => 'Aradığınız sayfa mevcut değil.', 'code' => 404], 'layout');
        exit;
    }
}
