<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\PipelineStage;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use Core\Database;
use Core\TenantContext;

/** ساخت و مدیریت مستأجرها (سطح پلتفرم). ساخت مستأجر کاملاً اتمیک است. */
final class TenantService
{
    /** کدهایی که نباید به‌عنوان slug مستأجر استفاده شوند. */
    public const RESERVED = ['platform', 'admin', 'api', 'www', 'app', 'login', 'register', 'static', 'assets', 'public', 'system', 'default'];

    public const DEFAULT_STAGES = [
        ['NEW_LEAD', 'سرنخ جدید', 1, 0],
        ['CONTACTED', 'تماس گرفته شده', 2, 0],
        ['QUALIFIED', 'واجد شرایط', 3, 0],
        ['PROPOSAL_SENT', 'پیشنهاد قیمت ارسال شده', 4, 0],
        ['WON_LOST', 'برنده / از دست رفته', 5, 1],
    ];

    /**
     * @param array{name:string,slug:string,admin_name:string,admin_username:string,admin_password:string,admin_email?:?string} $d
     * داده‌ها باید پیش‌تر اعتبارسنجی شده باشند (اینجا قواعد کسب‌وکار دوباره بررسی می‌شود).
     * @return int شناسه‌ی مستأجر جدید
     */
    public function create(array $d, ?array $platformAdmin = null): int
    {
        $slug = mb_strtolower(trim($d['slug']));
        if (!preg_match('/^[a-z0-9][a-z0-9-]{2,29}$/', $slug)) {
            throw new BusinessException('کد شرکت باید ۳ تا ۳۰ کاراکتر از حروف کوچک انگلیسی، عدد و خط تیره باشد.', 'slug');
        }
        if (in_array($slug, self::RESERVED, true)) {
            throw new BusinessException('این کد شرکت رزرو شده است؛ کد دیگری انتخاب کنید.', 'slug');
        }
        if (strlen($d['admin_password']) < 8 || !preg_match('/[A-Za-z]/', $d['admin_password']) || !preg_match('/\d/', $d['admin_password'])) {
            throw new BusinessException('رمز عبور باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.', 'admin_password');
        }

        return (int)Database::getInstance()->transaction(function () use ($d, $slug, $platformAdmin) {
            $tenants = new Tenant();
            if ($tenants->slugExists($slug)) {
                throw new BusinessException('این کد شرکت قبلاً استفاده شده است.', 'slug');
            }
            $tenantId = $tenants->create(['name' => trim($d['name']), 'slug' => $slug, 'status' => 'active']);

            // همه‌ی داده‌های اولیه‌ی این مستأجر داخل زمینه‌ی خودش ساخته می‌شوند
            TenantContext::run($tenantId, function () use ($d, $tenantId) {
                $stages = new PipelineStage();
                foreach (self::DEFAULT_STAGES as [$key, $title, $order, $final]) {
                    $stages->create(['stage_key' => $key, 'title_fa' => $title, 'sort_order' => $order, 'is_final' => $final]);
                }
                (new TenantSetting())->set('company_name', trim($d['name']));
                (new User())->create([
                    'full_name' => trim($d['admin_name']), 'username' => $d['admin_username'], 'email' => ($d['admin_email'] ?? '') ?: null,
                    'password' => password_hash($d['admin_password'], PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1,
                ]);
            });

            AuditService::logPlatform('tenant.created', $tenantId, ['slug' => $slug, 'name' => $d['name']], $platformAdmin);
            return $tenantId;
        });
    }

    public function setStatus(int $tenantId, string $status, array $platformAdmin): void
    {
        if (!in_array($status, ['active', 'suspended'], true)) {
            throw new \InvalidArgumentException('Invalid status');
        }
        $tenants = new Tenant();
        $tenants->find($tenantId) ?? throw new BusinessException('مستأجر پیدا نشد.');
        $tenants->setStatus($tenantId, $status);
        AuditService::logPlatform($status === 'active' ? 'tenant.activated' : 'tenant.suspended', $tenantId, [], $platformAdmin);
    }
}
