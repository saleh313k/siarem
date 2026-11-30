<?php
declare(strict_types=1);

namespace App\Services;

/**
 * The single place where Gregorian <-> Jalali (Persian / Solar Hijri) logic lives.
 *
 * Dates are ALWAYS stored in MySQL as Gregorian DATE / DATETIME. This service
 * converts them for display and converts Jalali form input back before saving.
 *
 * Conversion uses the Borkowski / "jalaali-js" break-table algorithm, which is
 * exact for Jalali years -61 .. 3177. It needs no external library or PHP
 * extension (shared-hosting friendly). The test-suite compares it against ICU's
 * Persian calendar for 200 years of dates.
 */
final class JalaliDateService
{
    private const BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

    private const MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    /** Index = PHP date('w') (0 = Sunday). */
    private const WEEKDAYS = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];

    private const FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    private const AR = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    // ------------------------------------------------------------------ digits
    public function persianDigits(string|int|float|null $s): string
    {
        return str_replace(range('0', '9'), self::FA, (string)$s);
    }

    public function latinDigits(string $s): string
    {
        return str_replace(self::AR, range('0', '9'), str_replace(self::FA, range('0', '9'), $s));
    }

    // -------------------------------------------------------------- conversion
    /** @return array{0:int,1:int,2:int} [jy, jm, jd] */
    public function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        return $this->d2j($this->g2d($gy, $gm, $gd));
    }

    /** @return array{0:int,1:int,2:int} [gy, gm, gd] */
    public function jalaliToGregorian(int $jy, int $jm, int $jd): array
    {
        return $this->d2g($this->j2d($jy, $jm, $jd));
    }

    public function isValidJalali(int $jy, int $jm, int $jd): bool
    {
        return $jy >= 1 && $jy <= 3000 && $jm >= 1 && $jm <= 12 && $jd >= 1 && $jd <= $this->monthLength($jy, $jm);
    }

    public function isLeapJalali(int $jy): bool
    {
        return $this->jalCal($jy)['leap'] === 0;
    }

    public function monthLength(int $jy, int $jm): int
    {
        if ($jm <= 6) {
            return 31;
        }
        if ($jm <= 11) {
            return 30;
        }
        return $this->isLeapJalali($jy) ? 30 : 29;
    }

    // ----------------------------------------------------------------- display
    /**
     * "2026-11-28" or "2026-11-28 14:30:00" -> "۱۴۰۵/۰۹/۰۷" [+ " ۱۴:۳۰"].
     * Returns '' for empty / invalid input.
     */
    public function format(?string $gregorian, bool $withTime = false, bool $persianDigits = true): string
    {
        $p = $this->parseGregorian($gregorian);
        if ($p === null) {
            return '';
        }
        [$jy, $jm, $jd] = $this->gregorianToJalali($p['y'], $p['m'], $p['d']);
        $out = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
        if ($withTime) {
            $out .= sprintf(' %02d:%02d', $p['h'], $p['i']);
        }
        return $persianDigits ? $this->persianDigits($out) : $out;
    }

    /** "۷ آذر ۱۴۰۵" (optionally with weekday name and time). */
    public function formatLong(?string $gregorian, bool $withWeekday = false, bool $withTime = false): string
    {
        $p = $this->parseGregorian($gregorian);
        if ($p === null) {
            return '';
        }
        [$jy, $jm, $jd] = $this->gregorianToJalali($p['y'], $p['m'], $p['d']);
        $out = $this->persianDigits($jd) . ' ' . self::MONTHS[$jm - 1] . ' ' . $this->persianDigits($jy);
        if ($withWeekday) {
            $out = self::WEEKDAYS[(int)date('w', mktime(0, 0, 0, $p['m'], $p['d'], $p['y']))] . '، ' . $out;
        }
        if ($withTime) {
            $out .= ' — ' . $this->persianDigits(sprintf('%02d:%02d', $p['h'], $p['i']));
        }
        return $out;
    }

    public function monthName(int $jm): string
    {
        return self::MONTHS[$jm - 1] ?? '';
    }

    // ------------------------------------------------------------------- input
    /**
     * Jalali user input -> Gregorian string for MySQL, or null if empty/invalid.
     *   "۱۴۰۵/۰۹/۰۷"        -> "2026-11-28"                (date only)
     *   "۱۴۰۵/۰۹/۰۷ ۱۴:۳۰"  -> "2026-11-28 14:30:00"        ($withTime = true)
     * Accepts Persian/Arabic digits and the separators / - .
     */
    public function parseJalaliInput(?string $input, bool $withTime = false): ?string
    {
        if ($input === null) {
            return null;
        }
        $s = trim($this->latinDigits($input));
        if ($s === '') {
            return null;
        }
        if (!preg_match('#^(\d{4})[/\-.](\d{1,2})[/\-.](\d{1,2})(?:[ T]+(\d{1,2}):(\d{2})(?::(\d{2}))?)?$#', $s, $m)) {
            return null;
        }
        $jy = (int)$m[1];
        $jm = (int)$m[2];
        $jd = (int)$m[3];
        if (!$this->isValidJalali($jy, $jm, $jd)) {
            return null;
        }
        $h = isset($m[4]) && $m[4] !== '' ? (int)$m[4] : null;
        $i = isset($m[5]) && $m[5] !== '' ? (int)$m[5] : null;
        if ($h !== null && ($h > 23 || $i > 59)) {
            return null;
        }
        if ($withTime && $h === null) {
            $h = 9; // a date without a time defaults to 09:00
            $i = 0;
        }
        [$gy, $gm, $gd] = $this->jalaliToGregorian($jy, $jm, $jd);
        $date = sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
        return $withTime ? sprintf('%s %02d:%02d:00', $date, $h, $i) : $date;
    }

    // --------------------------------------------------------------- "now" etc.
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone(date_default_timezone_get()));
    }

    public function nowString(): string { return $this->now()->format('Y-m-d H:i:s'); }
    public function todayString(): string { return $this->now()->format('Y-m-d'); }
    public function endOfTodayString(): string { return $this->now()->format('Y-m-d') . ' 23:59:59'; }

    /** @return array{0:int,1:int} [jy, jm] of today. */
    public function currentJalaliMonth(): array
    {
        $n = $this->now();
        [$jy, $jm] = $this->gregorianToJalali((int)$n->format('Y'), (int)$n->format('n'), (int)$n->format('j'));
        return [$jy, $jm];
    }

    /** Gregorian [start, endExclusive] ('Y-m-d') for a Jalali month. */
    public function monthRange(int $jy, int $jm): array
    {
        [$gy, $gm, $gd] = $this->jalaliToGregorian($jy, $jm, 1);
        $start = sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
        $ny = $jm === 12 ? $jy + 1 : $jy;
        $nm = $jm === 12 ? 1 : $jm + 1;
        [$gy2, $gm2, $gd2] = $this->jalaliToGregorian($ny, $nm, 1);
        return [$start, sprintf('%04d-%02d-%02d', $gy2, $gm2, $gd2)];
    }

    // ---------------------------------------------------------------- internals
    private function parseGregorian(?string $v): ?array
    {
        if ($v === null || $v === '' || str_starts_with($v, '0000')) {
            return null;
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/', $v, $m)) {
            return null;
        }
        return ['y' => (int)$m[1], 'm' => (int)$m[2], 'd' => (int)$m[3], 'h' => (int)($m[4] ?? 0), 'i' => (int)($m[5] ?? 0)];
    }

    private function div(int $a, int $b): int { return intdiv($a, $b); }
    private function mod(int $a, int $b): int { return $a - intdiv($a, $b) * $b; }

    /** Leap info + March date of Farvardin 1st for a Jalali year. */
    private function jalCal(int $jy): array
    {
        $bl = count(self::BREAKS);
        $gy = $jy + 621;
        $leapJ = -14;
        $jp = self::BREAKS[0];
        $jump = 0;
        if ($jy < $jp || $jy >= self::BREAKS[$bl - 1]) {
            throw new \InvalidArgumentException("Invalid Jalali year $jy");
        }
        for ($i = 1; $i < $bl; $i++) {
            $jm = self::BREAKS[$i];
            $jump = $jm - $jp;
            if ($jy < $jm) {
                break;
            }
            $leapJ += $this->div($jump, 33) * 8 + $this->div($this->mod($jump, 33), 4);
            $jp = $jm;
        }
        $n = $jy - $jp;
        $leapJ += $this->div($n, 33) * 8 + $this->div($this->mod($n, 33) + 3, 4);
        if ($this->mod($jump, 33) === 4 && $jump - $n === 4) {
            $leapJ++;
        }
        $leapG = $this->div($gy, 4) - $this->div(($this->div($gy, 100) + 1) * 3, 4) - 150;
        $march = 20 + $leapJ - $leapG;

        if ($jump - $n < 6) {
            $n = $n - $jump + $this->div($jump + 4, 33) * 33;
        }
        $leap = $this->mod($this->mod($n + 1, 33) - 1, 4);
        if ($leap === -1) {
            $leap = 4;
        }
        return ['leap' => $leap, 'gy' => $gy, 'march' => $march];
    }

    private function g2d(int $gy, int $gm, int $gd): int
    {
        $d = $this->div(($gy + $this->div($gm - 8, 6) + 100100) * 1461, 4)
            + $this->div(153 * $this->mod($gm + 9, 12) + 2, 5)
            + $gd - 34840408;
        return $d - $this->div($this->div($gy + 100100 + $this->div($gm - 8, 6), 100) * 3, 4) + 752;
    }

    private function d2g(int $jdn): array
    {
        $j = 4 * $jdn + 139361631;
        $j += $this->div($this->div(4 * $jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
        $i = $this->div($this->mod($j, 1461), 4) * 5 + 308;
        $gd = $this->div($this->mod($i, 153), 5) + 1;
        $gm = $this->mod($this->div($i, 153), 12) + 1;
        $gy = $this->div($j, 1461) - 100100 + $this->div(8 - $gm, 6);
        return [$gy, $gm, $gd];
    }

    private function j2d(int $jy, int $jm, int $jd): int
    {
        $r = $this->jalCal($jy);
        return $this->g2d($r['gy'], 3, $r['march']) + ($jm - 1) * 31 - $this->div($jm, 7) * ($jm - 7) + $jd - 1;
    }

    private function d2j(int $jdn): array
    {
        $gy = $this->d2g($jdn)[0];
        $jy = $gy - 621;
        $r = $this->jalCal($jy);
        $jdn1f = $this->g2d($gy, 3, $r['march']);
        $k = $jdn - $jdn1f;
        if ($k >= 0) {
            if ($k <= 185) {
                return [$jy, 1 + $this->div($k, 31), $this->mod($k, 31) + 1];
            }
            $k -= 186;
        } else {
            $jy--;
            $k += 179;
            if ($r['leap'] === 1) {
                $k++;
            }
        }
        return [$jy, 7 + $this->div($k, 30), $this->mod($k, 30) + 1];
    }
}
