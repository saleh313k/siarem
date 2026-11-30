<?php
declare(strict_types=1);
/**
 * CLI test for JalaliDateService:   php tests/jalali_test.php
 * - known reference dates
 * - input parsing / validation (Persian digits, leap years, invalid dates)
 * - optional: compares 200 years of days against ICU's Persian calendar when ext-intl exists
 */
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/core/autoload.php';

use App\Services\JalaliDateService as J;

$j = J::instance();
$fail = 0;
$check = function (string $name, mixed $got, mixed $want) use (&$fail): void {
    $ok = $got === $want;
    echo ($ok ? '  PASS ' : '  FAIL ') . $name . ($ok ? '' : ' => got ' . var_export($got, true) . ', want ' . var_export($want, true)) . PHP_EOL;
    $fail += $ok ? 0 : 1;
};

echo "Reference conversions\n";
$check('2026-11-28 -> 1405/09/07', $j->format('2026-11-28', false, false), '1405/09/07');
$check('2025-03-21 -> 1404/01/01 (Nowruz)', $j->format('2025-03-21', false, false), '1404/01/01');
$check('2027-01-05 -> 1405/10/15', $j->format('2027-01-05', false, false), '1405/10/15');
$check('persian digits + time', $j->format('2026-11-28 14:30:00', true), '۱۴۰۵/۰۹/۰۷ ۱۴:۳۰');
$check('long format', $j->formatLong('2026-11-28', true), 'شنبه، ۷ آذر ۱۴۰۵');
$check('empty input', $j->format(null), '');

echo "Jalali input -> Gregorian\n";
$check('date', $j->parseJalaliInput('۱۴۰۵/۰۹/۰۷'), '2026-11-28');
$check('datetime', $j->parseJalaliInput('1405/09/07 14:30', true), '2026-11-28 14:30:00');
$check('arabic digits', $j->parseJalaliInput('١٤٠٥-٠٩-٠٧'), '2026-11-28');
$check('date-only defaults to 09:00 when time required', $j->parseJalaliInput('1405/09/07', true), '2026-11-28 09:00:00');
$check('leap day 1403/12/30 valid', $j->parseJalaliInput('1403/12/30'), '2025-03-20');
$check('1405/12/30 invalid (not leap)', $j->parseJalaliInput('1405/12/30'), null);
$check('month 13 invalid', $j->parseJalaliInput('1405/13/01'), null);
$check('Mehr has 30 days -> 1405/07/31 invalid', $j->parseJalaliInput('1405/07/31'), null);
$check('hour 25 invalid', $j->parseJalaliInput('1405/01/01 25:00', true), null);
$check('garbage invalid', $j->parseJalaliInput('hello'), null);

echo "Leap years\n";
$check('1403 leap', $j->isLeapJalali(1403), true);
$check('1404 not leap', $j->isLeapJalali(1404), false);
$check('1408 leap', $j->isLeapJalali(1408), true);

echo "Round trip 1300..1500 AP\n";
$bad = 0; $n = 0;
for ($t = gmmktime(0, 0, 0, 3, 21, 1921); $t < gmmktime(0, 0, 0, 3, 21, 2121); $t += 86400, $n++) {
    [$gy, $gm, $gd] = array_map('intval', explode('-', gmdate('Y-n-j', $t)));
    if ($j->jalaliToGregorian(...$j->gregorianToJalali($gy, $gm, $gd)) !== [$gy, $gm, $gd]) { $bad++; }
}
$check("$n days round-trip", $bad, 0);

if (class_exists('IntlDateFormatter')) {
    echo "ICU comparison\n";
    $fmt = new IntlDateFormatter('en_US@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'UTC', IntlDateFormatter::TRADITIONAL, 'yyyy-MM-dd');
    $bad = 0;
    for ($t = gmmktime(0, 0, 0, 3, 21, 1921); $t < gmmktime(0, 0, 0, 3, 21, 2121); $t += 86400) {
        [$gy, $gm, $gd] = array_map('intval', explode('-', gmdate('Y-n-j', $t)));
        if ($fmt->format($t) !== sprintf('%04d-%02d-%02d', ...$j->gregorianToJalali($gy, $gm, $gd))) { $bad++; }
    }
    $check('mismatches vs ICU', $bad, 0);
} else {
    echo "ICU comparison skipped (ext-intl not installed)\n";
}

echo ($fail === 0 ? "\nALL TESTS PASSED\n" : "\n$fail TEST(S) FAILED\n");
exit($fail === 0 ? 0 : 1);
