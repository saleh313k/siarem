<?php
declare(strict_types=1);

use Core\Env;
use Core\Migrator;
use Core\Router;
use Core\Validator;

return function (TestRunner $t): void {
    $t->group('Env');
    $t->test('parse: نقل‌قول، توضیح و نوع', function (TestRunner $t) {
        $e = Env::parse("# c\nA=1\nB=\"x y\"\nC='q'\nD=val # tail\nbad line\nE=");
        $t->assertSame(['A' => '1', 'B' => 'x y', 'C' => 'q', 'D' => 'val', 'E' => ''], $e);
        Env::set('SIAREM_T_BOOL', 'true');
        $t->assertSame(true, Env::get('SIAREM_T_BOOL'));
        $t->assertSame('dflt', Env::get('SIAREM_NOT_SET', 'dflt'));
    });

    $t->group('Validator');
    $t->test('تلفن: ارقام فارسی، +98 و بدون صفر', function (TestRunner $t) {
        foreach (['۰۹۱۲۳۴۵۶۷۸۹', '+989123456789', '9123456789', '0912 345 6789', '0098 912 345 6789'] as $in) {
            $v = Validator::make(['p' => $in], ['p' => 'required|phone'], ['p' => 'تلفن']);
            $t->assertSame(false, $v->fails(), $in);
            $t->assertSame('09123456789', $v->validated()['p'], $in);
        }
        $t->assertTrue(Validator::make(['p' => '12345'], ['p' => 'required|phone'])->fails());
        $t->assertTrue(Validator::make(['p' => 'abc'], ['p' => 'required|phone'])->fails());
    });
    $t->test('رمز قوی، تأیید و نقش', function (TestRunner $t) {
        $t->assertTrue(Validator::make(['p' => 'abcdefgh'], ['p' => 'strong_password'])->fails());
        $t->assertSame(false, Validator::make(['p' => 'abc12345'], ['p' => 'strong_password'])->fails());
        $t->assertTrue(Validator::make(['p' => 'abc12345', 'p_confirmation' => 'zzz'], ['p' => 'confirmed'])->fails());
        $t->assertTrue(Validator::make(['r' => 'root'], ['r' => 'in:admin,manager,sales'])->fails());
    });
    $t->test('تاریخ و ساعت شمسی', function (TestRunner $t) {
        $t->assertSame(false, Validator::make(['d' => '۱۴۰۵/۰۹/۰۷ ۱۴:۳۰'], ['d' => 'jdatetime'])->fails());
        $t->assertTrue(Validator::make(['d' => '1405/13/01'], ['d' => 'jdatetime'])->fails());
        $t->assertTrue(Validator::make(['d' => '1405/12/30'], ['d' => 'jdate'])->fails()); // ۱۴۰۵ کبیسه نیست
    });
    $t->test('عدد با جداکننده‌ی هزارگان فارسی', function (TestRunner $t) {
        $v = Validator::make(['n' => '۱۲٬۵۰۰٬۰۰۰'], ['n' => 'numeric|min:0']);
        $t->assertSame('12500000', $v->validated()['n']);
    });

    $t->group('Router');
    $t->test('ساخت URL نام‌دار', function (TestRunner $t) {
        $r = new Router();
        (require BASE_PATH . '/routes/web.php')($r);
        $t->assertSame('/leads/5', Router::url('leads.show', ['id' => 5]));
        $t->assertSame('/followups?tab=overdue', Router::url('followups.index', ['tab' => 'overdue']));
    });

    $t->group('Migrator');
    $t->test('تقسیم دستورها: رشته‌ها و توضیح‌ها', function (TestRunner $t) {
        $s = Migrator::splitStatements("-- c; x\nCREATE TABLE a (x INT); /* ; */ INSERT INTO a VALUES ('a;b', 'it''s'); # note;\nSELECT 1");
        $t->assertSame(3, count($s));
        $t->assertTrue(str_contains($s[1], "'a;b'"));
    });
    $t->test('اجرای دوباره بدون مهاجرتِ جدید', function (TestRunner $t) {
        $m = new Migrator(Migrator::connect(), BASE_PATH . '/database/migrations');
        $t->assertSame([], $m->pending());
        $t->assertSame([], $m->migrate());
    });
    $t->test('schema.sql دستور مخرب ندارد', function (TestRunner $t) {
        foreach (['schema.sql', 'seed.sql', 'migrations/0001_baseline.sql', 'migrations/0002_audit_logs.sql'] as $f) {
            $sql = (string)file_get_contents(BASE_PATH . '/database/' . $f);
            $t->assertSame(0, preg_match('/^\s*(DROP\s+(TABLE|DATABASE)|DELETE\s+FROM|TRUNCATE)/im', $sql), $f);
        }
    });
};
