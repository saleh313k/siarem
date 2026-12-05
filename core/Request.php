<?php
declare(strict_types=1);

namespace Core;

final class Request
{
    private function __construct(
        private string $method,
        private string $path,
        private array $query,
        private array $body,
        private array $server
    ) {
    }

    public static function capture(): self
    {
        $server = $_SERVER;
        $method = strtoupper($server['REQUEST_METHOD'] ?? 'GET');

        $body = $_POST;
        $ctype = $server['CONTENT_TYPE'] ?? '';
        if (str_contains($ctype, 'application/json')) {
            $decoded = json_decode((string)file_get_contents('php://input'), true);
            if (is_array($decoded)) {
                $body = $decoded;
            }
        }

        // Method spoofing for HTML forms: <input name="_method" value="PUT|DELETE">
        if ($method === 'POST' && isset($body['_method'])) {
            $spoof = strtoupper((string)$body['_method']);
            if (in_array($spoof, ['PUT', 'DELETE', 'PATCH'], true)) {
                $method = $spoof;
            }
        }

        // Path relative to the application base path
        $uri  = (string)parse_url($server['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri  = rawurldecode($uri);
        $base = App::basePath();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        if (str_starts_with($uri, '/index.php')) {
            $uri = substr($uri, strlen('/index.php'));
        }
        $path = '/' . trim($uri, '/');

        return new self($method, $path, $_GET, $body, $server);
    }

    public function method(): string { return $this->method; }
    public function path(): string { return $this->path; }
    public function isPost(): bool { return $this->method !== 'GET'; }

    /** Request body value (POST form or JSON). */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    public function all(): array { return $this->body; }

    public function only(array $keys): array
    {
        return array_intersect_key($this->body, array_flip($keys));
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function queryAll(): array { return $this->query; }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$key] ?? null;
    }

    public function ip(): string
    {
        $ip = (string)($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
        if (App::config('app.trust_proxy', false) && !empty($this->server['HTTP_X_FORWARDED_FOR'])) {
            $first = trim(explode(',', (string)$this->server['HTTP_X_FORWARDED_FOR'])[0]);
            if (filter_var($first, FILTER_VALIDATE_IP)) {
                $ip = $first;
            }
        }
        return $ip;
    }

    public function wantsJson(): bool
    {
        return str_contains((string)($this->server['HTTP_ACCEPT'] ?? ''), 'application/json')
            || str_contains((string)($this->server['CONTENT_TYPE'] ?? ''), 'application/json')
            || strtolower((string)($this->server['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }
}
