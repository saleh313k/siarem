<?php
declare(strict_types=1);

/**
 * Global helper functions used mainly by views.
 * They only format / escape data — no database access.
 */

use App\Services\JalaliDateService;
use Core\App;
use Core\Auth;
use Core\Csrf;
use Core\Router;
use Core\Session;

if (!function_exists('e')) {
    /** HTML-escape (XSS protection). Every dynamic value in a view goes through this. */
    function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/** مقدار متغیر محیطی (.env). */
function env(string $key, mixed $default = null): mixed { return \Core\Env::get($key, $default); }

function is_saas(): bool { return config('app.deployment') === 'saas'; }

function config(string $key, mixed $default = null): mixed { return App::config($key, $default); }

/** Absolute URL path inside the app (handles sub-folder installs). */
function url(string $path = '/'): string
{
    return App::basePath() . '/' . ltrim($path, '/');
}

function asset(string $path): string { return url('assets/' . ltrim($path, '/')); }

function route(string $name, array $params = []): string { return Router::url($name, $params); }

function csrf_field(): string { return Csrf::field(); }
function csrf_token(): string { return Csrf::token(); }
function method_field(string $method): string { return '<input type="hidden" name="_method" value="' . e($method) . '">'; }

/** Old input after a failed validation. */
function old(string $key, mixed $default = ''): mixed
{
    $old = Session::flashed('_old', []);
    return array_key_exists($key, $old) ? $old[$key] : $default;
}

function error_for(string $key): ?string
{
    return Session::flashed('_errors', [])[$key] ?? null;
}

function has_error(string $key): bool { return error_for($key) !== null; }

/** CSS class + message block for an invalid field. */
function invalid_class(string $key): string { return has_error($key) ? ' is-invalid' : ''; }

function field_error(string $key): string
{
    $m = error_for($key);
    return $m ? '<div class="invalid-feedback d-block">' . e($m) . '</div>' : '';
}

function auth_user(): ?array { return Auth::user(); }
function can(string $permission): bool { return Auth::can($permission); }

// ---------------------------------------------------------------- digits/numbers
function dates(): JalaliDateService { return JalaliDateService::instance(); }

/** Latin digits -> Persian digits (for UI display). */
function fa_num(mixed $value): string { return dates()->persianDigits((string)($value ?? '')); }

/** 1234567 -> ۱٬۲۳۴٬۵۶۷ */
function number_fa(int|float|string|null $n, int $decimals = 0): string
{
    $s = number_format((float)($n ?? 0), $decimals, '.', ',');
    return fa_num(str_replace(',', '٬', $s));
}

function money(int|float|string|null $amount): string
{
    return number_fa($amount) . ' ' . \Core\App::runtime('currency', config('app.currency', 'تومان'));
}

/** Compact money for cards: 1.5 میلیارد / 45 میلیون. */
function money_short(int|float|string|null $amount): string
{
    $v = (float)($amount ?? 0);
    if ($v >= 1_000_000_000) {
        return fa_num(rtrim(rtrim(number_format($v / 1_000_000_000, 1, '.', ''), '0'), '.')) . ' میلیارد ' . \Core\App::runtime('currency', config('app.currency'));
    }
    if ($v >= 1_000_000) {
        return fa_num(rtrim(rtrim(number_format($v / 1_000_000, 1, '.', ''), '0'), '.')) . ' میلیون ' . \Core\App::runtime('currency', config('app.currency'));
    }
    return money($v);
}

// ------------------------------------------------------------------------ dates
function jdate(?string $gregorian): string { return dates()->format($gregorian, false); }
function jdatetime(?string $gregorian): string { return dates()->format($gregorian, true); }
function jdate_long(?string $gregorian, bool $weekday = false): string { return dates()->formatLong($gregorian, $weekday); }
function jdatetime_long(?string $gregorian): string { return dates()->formatLong($gregorian, false, true); }

/** Value for a Jalali text input (Persian digits) from a stored Gregorian value. */
function jinput(?string $gregorian, bool $withTime = false): string { return dates()->format($gregorian, $withTime); }

// ----------------------------------------------------------------------- labels
function labels(string $group): array { return (array)config('labels.' . $group, []); }
function label(string $group, ?string $key): string { return (string)(labels($group)[$key] ?? $key ?? ''); }

/** Coloured badge for priority / status / follow-up status / role. */
function badge(string $group, ?string $key): string
{
    $color = config('labels.colors.' . $group . '.' . $key, 'secondary');
    $soft  = in_array($color, ['warning', 'info'], true) ? 'text-dark' : '';
    return '<span class="badge rounded-pill bg-' . e($color) . '-subtle text-' . e($color) . '-emphasis border border-' . e($color) . '-subtle ' . $soft . '">'
        . e(label($group, $key)) . '</span>';
}

/** <option> list. $options = [value => text]. */
function options(array $options, mixed $selected = null, ?string $placeholder = null): string
{
    $html = $placeholder !== null ? '<option value="">' . e($placeholder) . '</option>' : '';
    foreach ($options as $value => $text) {
        $sel = ((string)$selected === (string)$value && $selected !== null && $selected !== '') ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $sel . '>' . e($text) . '</option>';
    }
    return $html;
}

// ---------------------------------------------------------------------- routing
/** True when the current request path starts with one of the given prefixes. */
function is_path(string ...$prefixes): bool
{
    $path = App::path();
    foreach ($prefixes as $p) {
        if ($p === '/' ? $path === '/' : ($path === $p || str_starts_with($path, rtrim($p, '/') . '/'))) {
            return true;
        }
    }
    return false;
}

/** Current URL with query overrides (null removes a key). Used for pagination / sorting. */
function query_url(array $overrides = [], ?string $path = null): string
{
    $params = array_merge($_GET, $overrides);
    $params = array_filter($params, static fn($v) => $v !== null && $v !== '');
    $base   = $path ?? (App::basePath() . App::path());
    return $base . ($params ? '?' . http_build_query($params) : '');
}

/** JSON for <script type="application/json"> data blocks (safe against </script> injection). */
function json_data(mixed $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

/** First letter(s) for avatar circles. */
function initials(?string $name): string
{
    $name = trim((string)$name);
    return $name === '' ? '؟' : mb_substr($name, 0, 1);
}

/** Sortable table header link (keeps current filters). */
function sort_link(string $key, string $label, string $current, string $dir): string
{
    $active = $current === $key;
    $next   = $active && $dir === 'asc' ? 'desc' : 'asc';
    $icon   = $active ? ($dir === 'asc' ? 'bi-sort-up' : 'bi-sort-down') : 'bi-chevron-expand text-muted opacity-50';
    return '<a class="text-decoration-none text-reset sort-link' . ($active ? ' fw-bold' : '') . '" href="'
        . e(query_url(['sort' => $key, 'dir' => $next, 'page' => null])) . '">' . e($label) . ' <i class="bi ' . $icon . '"></i></a>';
}

/** A one-shot flash toast message of the given type, or null. */
function toast(string $type): ?string
{
    $m = \Core\Session::flashed('toast_' . $type);
    return is_string($m) ? $m : null;
}
