-- =====================================================================
-- مهاجرت ۰۰۰۳: چندمستأجری (Multi-Tenancy) با پایگاه‌داده و اسکیمای مشترک
--  * جدول tenants + تنظیمات مستأجر + مدیران پلتفرم (جدا از کاربران مستأجر)
--  * tenant_id روی همه‌ی جدول‌های متعلق به مستأجر (با پشتیبانی از داده‌ی موجود: همه به مستأجر ۱ = «default»)
--  * کلیدهای خارجی مرکب (id, tenant_id) تا ارجاع بین‌مستأجری در سطح پایگاه‌داده غیرممکن باشد
--  * نام کاربری/ایمیل یکتا «به‌ازای هر مستأجر»
-- نصب اختصاصی (dedicated) همان مستأجر ۱ را به‌کار می‌برد.
-- =====================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `tenants` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(150) NOT NULL,
    `slug`       VARCHAR(40)  NOT NULL COMMENT 'کد شرکت هنگام ورود',
    `status`     ENUM('active','suspended') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tenants_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tenants` (`id`, `name`, `slug`, `status`) VALUES (1, 'شرکت پیش‌فرض', 'default', 'active')
ON DUPLICATE KEY UPDATE `id` = `id`;

CREATE TABLE IF NOT EXISTS `tenant_settings` (
    `tenant_id`     INT UNSIGNED NOT NULL,
    `setting_key`   VARCHAR(60)  NOT NULL,
    `setting_value` TEXT NULL,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`tenant_id`, `setting_key`),
    CONSTRAINT `fk_tsettings_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `platform_admins` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name`     VARCHAR(120) NOT NULL,
    `username`      VARCHAR(50)  NOT NULL,
    `email`         VARCHAR(190) NULL,
    `password`      VARCHAR(255) NOT NULL,
    `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
    `last_login_at` DATETIME NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_platform_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- users
ALTER TABLE `users` ADD COLUMN `tenant_id` INT UNSIGNED NULL AFTER `id`;
UPDATE `users` SET `tenant_id` = 1 WHERE `tenant_id` IS NULL;
ALTER TABLE `users`
    MODIFY `tenant_id` INT UNSIGNED NOT NULL,
    DROP INDEX `uq_users_username`,
    DROP INDEX `uq_users_email`,
    ADD UNIQUE KEY `uq_users_tenant_username` (`tenant_id`, `username`),
    ADD UNIQUE KEY `uq_users_tenant_email` (`tenant_id`, `email`),
    ADD UNIQUE KEY `uq_users_id_tenant` (`id`, `tenant_id`),
    ADD KEY `idx_users_tenant_role` (`tenant_id`, `role`),
    ADD CONSTRAINT `fk_users_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE RESTRICT;

-- ------------------------------------------------------ pipeline_stages
ALTER TABLE `pipeline_stages` ADD COLUMN `tenant_id` INT UNSIGNED NULL AFTER `id`;
UPDATE `pipeline_stages` SET `tenant_id` = 1 WHERE `tenant_id` IS NULL;
ALTER TABLE `pipeline_stages`
    MODIFY `tenant_id` INT UNSIGNED NOT NULL,
    DROP INDEX `uq_stage_key`,
    ADD UNIQUE KEY `uq_stage_tenant_key` (`tenant_id`, `stage_key`),
    ADD UNIQUE KEY `uq_stage_id_tenant` (`id`, `tenant_id`),
    ADD KEY `idx_stage_tenant_sort` (`tenant_id`, `sort_order`),
    ADD CONSTRAINT `fk_stage_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE RESTRICT;

-- ----------------------------------------------------------------- leads
ALTER TABLE `leads` ADD COLUMN `tenant_id` INT UNSIGNED NULL AFTER `id`;
UPDATE `leads` SET `tenant_id` = 1 WHERE `tenant_id` IS NULL;
ALTER TABLE `leads` DROP FOREIGN KEY `fk_leads_stage`;
ALTER TABLE `leads`
    MODIFY `tenant_id` INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY `uq_leads_id_tenant` (`id`, `tenant_id`),
    ADD KEY `idx_leads_t_status` (`tenant_id`, `status`),
    ADD KEY `idx_leads_t_stage` (`tenant_id`, `pipeline_stage_id`),
    ADD KEY `idx_leads_t_assigned` (`tenant_id`, `assigned_to`),
    ADD KEY `idx_leads_t_next` (`tenant_id`, `next_follow_up_at`),
    ADD KEY `idx_leads_t_phone` (`tenant_id`, `phone`),
    ADD KEY `idx_leads_t_created` (`tenant_id`, `created_at`),
    ADD CONSTRAINT `fk_leads_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE RESTRICT,
    ADD CONSTRAINT `fk_leads_stage_tenant` FOREIGN KEY (`pipeline_stage_id`, `tenant_id`) REFERENCES `pipeline_stages` (`id`, `tenant_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

-- ------------------------------------------------------------ follow_ups
ALTER TABLE `follow_ups` ADD COLUMN `tenant_id` INT UNSIGNED NULL AFTER `id`;
UPDATE `follow_ups` f JOIN `leads` l ON l.id = f.lead_id SET f.tenant_id = l.tenant_id;
ALTER TABLE `follow_ups` DROP FOREIGN KEY `fk_fu_lead`;
ALTER TABLE `follow_ups`
    MODIFY `tenant_id` INT UNSIGNED NOT NULL,
    ADD KEY `idx_fu_t_status_at` (`tenant_id`, `status`, `follow_up_at`),
    ADD KEY `idx_fu_t_assigned` (`tenant_id`, `assigned_to`),
    ADD CONSTRAINT `fk_fu_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE RESTRICT,
    ADD CONSTRAINT `fk_fu_lead_tenant` FOREIGN KEY (`lead_id`, `tenant_id`) REFERENCES `leads` (`id`, `tenant_id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- ------------------------------------------------------------ activities
ALTER TABLE `activities` ADD COLUMN `tenant_id` INT UNSIGNED NULL AFTER `id`;
UPDATE `activities` a JOIN `leads` l ON l.id = a.lead_id SET a.tenant_id = l.tenant_id;
ALTER TABLE `activities` DROP FOREIGN KEY `fk_act_lead`;
ALTER TABLE `activities`
    MODIFY `tenant_id` INT UNSIGNED NOT NULL,
    ADD KEY `idx_act_t_lead` (`tenant_id`, `lead_id`, `created_at`),
    ADD CONSTRAINT `fk_act_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE RESTRICT,
    ADD CONSTRAINT `fk_act_lead_tenant` FOREIGN KEY (`lead_id`, `tenant_id`) REFERENCES `leads` (`id`, `tenant_id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- ------------------------------------------------------------ audit_logs
-- tenant_id می‌تواند NULL باشد (رویدادهای سطح پلتفرم). بدون FK تا سابقه با هر تغییری حفظ شود.
ALTER TABLE `audit_logs` ADD COLUMN `tenant_id` INT UNSIGNED NULL AFTER `id`, ADD KEY `idx_audit_tenant_created` (`tenant_id`, `created_at`);
UPDATE `audit_logs` SET `tenant_id` = 1 WHERE `tenant_id` IS NULL AND `username` IS NOT NULL AND `username` NOT LIKE 'platform:%';
