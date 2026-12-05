<?php
/**
 * Persian display labels. Database values and internal keys stay English;
 * only these labels are shown in the interface.
 */
return [
    'lead_sources' => [
        'Website' => 'وب‌سایت', 'WhatsApp' => 'واتس‌اپ', 'Phone' => 'تماس تلفنی',
        'Instagram' => 'اینستاگرام', 'LinkedIn' => 'لینکدین', 'Referral' => 'معرفی مشتری',
        'Advertisement' => 'تبلیغات', 'Other' => 'سایر',
    ],
    'request_types' => [
        'Website Development' => 'طراحی و توسعه وب‌سایت', 'CRM Implementation' => 'پیاده‌سازی CRM',
        'Digital Marketing' => 'دیجیتال مارکتینگ', 'Business Automation' => 'اتوماسیون کسب‌وکار',
        'Mobile Application' => 'اپلیکیشن موبایل', 'Technical Support' => 'پشتیبانی فنی',
        'Consultation' => 'مشاوره', 'Other' => 'سایر',
    ],
    'priorities' => ['low' => 'کم', 'medium' => 'متوسط', 'high' => 'زیاد'],
    'lead_statuses' => ['active' => 'فعال', 'won' => 'برنده', 'lost' => 'از دست رفته'],
    'followup_statuses' => ['pending' => 'در انتظار', 'completed' => 'انجام‌شده', 'cancelled' => 'لغو‌شده'],
    'activity_types' => [
        'note' => 'یادداشت', 'call' => 'تماس', 'email' => 'ایمیل', 'meeting' => 'جلسه',
        'status_change' => 'تغییر وضعیت', 'follow_up' => 'پیگیری',
    ],
    'audit_actions' => [
        'login.success' => 'ورود موفق', 'login.failed' => 'ورود ناموفق', 'login.locked' => 'قفل موقت ورود', 'logout' => 'خروج',
        'lead.created' => 'ایجاد سرنخ', 'lead.updated' => 'ویرایش سرنخ', 'lead.deleted' => 'حذف سرنخ', 'lead.stage_changed' => 'تغییر مرحله سرنخ',
        'followup.deleted' => 'حذف پیگیری',
        'user.created' => 'ایجاد کاربر', 'user.updated' => 'ویرایش کاربر', 'user.toggled' => 'فعال/غیرفعال کردن کاربر', 'user.deleted' => 'حذف کاربر',
        'password.changed' => 'تغییر رمز عبور', 'profile.updated' => 'ویرایش پروفایل', 'stages.updated' => 'ویرایش عناوین مراحل', 'settings.updated' => 'ویرایش اطلاعات شرکت',
        'tenant.created' => 'ساخت مستأجر', 'tenant.suspended' => 'تعلیق مستأجر', 'tenant.activated' => 'فعال‌سازی مستأجر',
        'platform.login' => 'ورود مدیر پلتفرم', 'platform.login_failed' => 'ورود ناموفق مدیر پلتفرم', 'platform.logout' => 'خروج مدیر پلتفرم',
    ],
    'roles' => ['admin' => 'مدیر کل', 'manager' => 'مدیر فروش', 'sales' => 'کارشناس فروش'],

    // Bootstrap colour names used for badges
    'colors' => [
        'priorities'        => ['low' => 'secondary', 'medium' => 'warning', 'high' => 'danger'],
        'lead_statuses'     => ['active' => 'primary', 'won' => 'success', 'lost' => 'danger'],
        'followup_statuses' => ['pending' => 'warning', 'completed' => 'success', 'cancelled' => 'secondary'],
        'roles'             => ['admin' => 'dark', 'manager' => 'primary', 'sales' => 'info'],
    ],
    'activity_icons' => [
        'note' => 'bi-journal-text', 'call' => 'bi-telephone', 'email' => 'bi-envelope',
        'meeting' => 'bi-people', 'status_change' => 'bi-arrow-left-right', 'follow_up' => 'bi-bell',
    ],
];
