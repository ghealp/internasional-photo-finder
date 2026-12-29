<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Router sederhana: daftar GET/POST dengan pola {param}.
 * Handler boleh closure, [NamaKelas::class, 'method'], atau string "NamaKelas@method".
 */
final class Router
{
    /** @var array<string, list<array{regex:string, handler:mixed, params:list<string>}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    private string $basePath;

    public function __construct(?string $basePath = null)
    {
        $this->basePath = $basePath ?? self::detectBasePath();
    }

    public function get(string $pattern, callable|array|string $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable|array|string $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, callable|array|string $handler): void
    {
        $method = strtoupper($method);
        if (!isset($this->routes[$method])) {
            throw new \InvalidArgumentException("Method tidak didukung: {$method}");
        }

        $parts = preg_split('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE);
        $regex = '';
        $params = [];
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                $regex .= preg_quote($part, '#');
            } else {
                $params[] = $part;
                $regex .= '(?P<' . $part . '>[^/]+)';
            }
        }

        $this->routes[$method][] = [
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'params' => $params,
        ];
    }

    /** Cocokkan request lalu jalankan handler. Tanpa parameter: baca dari $_SERVER. */
    public function dispatch(?string $method = null, ?string $path = null): void
    {
        $method = strtoupper($method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        $path = $path ?? self::currentPath();
        $path = $this->stripBasePath($path);
        $path = '/' . trim($path, '/');

        $allowed = [];
        foreach ($this->routes as $routeMethod => $routes) {
            foreach ($routes as $route) {
                if (!preg_match($route['regex'], $path, $matches)) {
                    continue;
                }
                if ($routeMethod !== $method) {
                    $allowed[] = $routeMethod;
                    continue;
                }
                $params = [];
                foreach ($route['params'] as $name) {
                    $params[] = rawurldecode((string) ($matches[$name] ?? ''));
                }
                $this->invoke($route['handler'], $params);
                return;
            }
        }

        if ($allowed !== []) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_unique($allowed)));
            $this->renderError(405, 'Metode tidak diizinkan', 'Permintaan ini tidak didukung untuk halaman tersebut.');
            return;
        }

        http_response_code(404);
        $this->renderError(404, 'Halaman tidak ditemukan', 'Halaman yang Anda cari tidak ada atau sudah dipindahkan.');
    }

    /** @param list<string> $params */
    private function invoke(callable|array|string $handler, array $params): void
    {
        if (is_string($handler) && str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler, 2);
            $handler = [$class, $method];
        }

        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class();
            $result = $controller->$method(...$params);
        } else {
            $result = $handler(...$params);
        }

        if (is_string($result)) {
            echo $result;
        }
    }

    private function renderError(int $status, string $title, string $message): void
    {
        header('Content-Type: text/html; charset=UTF-8');
        try {
            View::render('public/error', [
                'title' => $title,
                'status' => $status,
                'message' => $message,
            ], 'layout');
        } catch (\Throwable $e) {
            echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>' . $status . '</title></head>'
                . '<body><h1>' . $status . ' - ' . e($title) . '</h1><p>' . e($message) . '</p>'
                . '<p><a href="' . e(url('/')) . '">Kembali ke beranda</a></p></body></html>';
        }
    }

    private static function currentPath(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        return is_string($path) && $path !== '' ? $path : '/';
    }

    /** Basis path bila aplikasi dipasang di subfolder, mis. /genco. */
    private static function detectBasePath(): string
    {
        if (PHP_SAPI === 'cli') {
            return '';
        }
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
        return $dir === '.' ? '' : $dir;
    }

    private function stripBasePath(string $path): string
    {
        if ($this->basePath === '' || $this->basePath === '/') {
            return $path;
        }
        if (str_starts_with($path, $this->basePath . '/')) {
            return substr($path, strlen($this->basePath));
        }
        if ($path === $this->basePath) {
            return '/';
        }
        return $path;
    }
}
