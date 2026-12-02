<?php
declare(strict_types=1);

namespace Core;

/**
 * Small regex router: GET/POST/PUT/DELETE, named routes, groups and middleware.
 * Middleware aliases: 'auth', 'guest', 'role:admin,manager'.
 * CSRF is verified globally for every non-GET request.
 */
final class Router
{
    /** @var array<int,array> */
    private array $routes = [];
    /** @var array<string,string> name => path pattern */
    private static array $named = [];
    private array $groupStack = [];

    public function get(string $path, array $handler, ?string $name = null, array $mw = []): void { $this->add('GET', $path, $handler, $name, $mw); }
    public function post(string $path, array $handler, ?string $name = null, array $mw = []): void { $this->add('POST', $path, $handler, $name, $mw); }
    public function put(string $path, array $handler, ?string $name = null, array $mw = []): void { $this->add('PUT', $path, $handler, $name, $mw); }
    public function delete(string $path, array $handler, ?string $name = null, array $mw = []): void { $this->add('DELETE', $path, $handler, $name, $mw); }

    /** @param array{prefix?:string,middleware?:array} $options */
    public function group(array $options, callable $callback): void
    {
        $this->groupStack[] = $options;
        $callback($this);
        array_pop($this->groupStack);
    }

    private function add(string $method, string $path, array $handler, ?string $name, array $mw): void
    {
        $prefix = '';
        foreach ($this->groupStack as $g) {
            $prefix .= $g['prefix'] ?? '';
            $mw = array_merge($g['middleware'] ?? [], $mw);
        }
        $full = '/' . trim($prefix . $path, '/');
        // {id} / {xxxId} are digits only, other params match any segment
        $regex = preg_replace_callback('#\{(\w+)\}#', static function (array $m): string {
            $digits = $m[1] === 'id' || str_ends_with($m[1], 'Id');
            return '(?P<' . $m[1] . '>' . ($digits ? '\d+' : '[^/]+') . ')';
        }, $full);

        $this->routes[] = ['method' => $method, 'regex' => '#^' . $regex . '$#u', 'handler' => $handler, 'mw' => $mw];
        if ($name !== null) {
            self::$named[$name] = $full;
        }
    }

    /** Build a URL (path only, includes the base path) for a named route. */
    public static function url(string $name, array $params = []): string
    {
        if (!isset(self::$named[$name])) {
            throw new \InvalidArgumentException("Unknown route: $name");
        }
        $path = self::$named[$name];
        foreach ($params as $k => $v) {
            if (str_contains($path, '{' . $k . '}')) {
                $path = str_replace('{' . $k . '}', rawurlencode((string)$v), $path);
                unset($params[$k]);
            }
        }
        $url = App::basePath() . ($path === '/' ? '/' : $path);
        return $params ? $url . '?' . http_build_query($params) : $url;
    }

    public function dispatch(Request $request): void
    {
        $path    = $request->path();
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $request->method()) {
                $allowed[] = $route['method'];
                continue;
            }

            // Global CSRF protection for every state-changing request
            if ($request->isPost()) {
                $token = $request->input('_token') ?? $request->header('X-CSRF-Token');
                if (!Csrf::verify(is_string($token) ? $token : null)) {
                    Response::abort(419);
                }
            }

            foreach ($route['mw'] as $mw) {
                $this->runMiddleware($mw, $request);
            }

            $params = [];
            foreach ($m as $k => $v) {
                if (is_string($k)) {
                    $params[$k] = ctype_digit($v) ? (int)$v : $v;
                }
            }
            [$class, $action] = $route['handler'];
            $result = (new $class($request))->$action(...$params);
            if (is_string($result)) {
                header('Content-Type: text/html; charset=utf-8');
                echo $result;
            }
            return;
        }

        Response::abort($allowed ? 405 : 404);
    }

    private function runMiddleware(string $mw, Request $request): void
    {
        [$name, $arg] = array_pad(explode(':', $mw, 2), 2, '');

        switch ($name) {
            case 'auth':
                if (!Auth::check()) {
                    if ($request->wantsJson()) {
                        Response::json(['ok' => false, 'message' => 'نشست شما منقضی شده است؛ دوباره وارد شوید.'], 401);
                    }
                    if ($request->method() === 'GET') {
                        Session::set('intended', $request->path());
                    }
                    Session::flash('error', 'برای ادامه ابتدا وارد حساب کاربری خود شوید.');
                    Response::redirect(self::url('login'));
                }
                break;
            case 'guest':
                if (Auth::check()) {
                    Response::redirect(self::url('dashboard'));
                }
                break;
            case 'saas':
                if (App::config('app.deployment') !== 'saas') {
                    Response::abort(404);
                }
                break;
            case 'platform':
                if (!PlatformAuth::check()) {
                    if ($request->wantsJson()) {
                        Response::json(['ok' => false, 'message' => 'ورود مدیر پلتفرم لازم است.'], 401);
                    }
                    Response::redirect(self::url('platform.login'));
                }
                break;
            case 'role':
                if (!Auth::hasRole(...explode(',', $arg))) {
                    Response::abort(403);
                }
                break;
            default:
                throw new \InvalidArgumentException("Unknown middleware: $mw");
        }
    }
}
