<?php
declare(strict_types=1);

namespace Core;

/** Synchronizer-token CSRF protection (token lives in the session). */
final class Csrf
{
    public static function token(): string
    {
        $t = Session::get('_csrf');
        if (!is_string($t) || $t === '') {
            $t = bin2hex(random_bytes(32));
            Session::set('_csrf', $t);
        }
        return $t;
    }

    public static function verify(?string $token): bool
    {
        $known = Session::get('_csrf');
        return is_string($known) && $known !== '' && is_string($token) && hash_equals($known, $token);
    }

    public static function regenerate(): void
    {
        Session::forget('_csrf');
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}
