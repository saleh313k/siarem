-- =====================================================================
-- Siarem CRM — ساختار کامل برای «نصب تازه» (تولیدشده از database/migrations با: php bin/migrate.php build)
-- غیرمخرب: DROP/DELETE ندارد. در هاست اشتراکی ابتدا پایگاه‌داده را در پنل بسازید و در phpMyAdmin انتخاب کنید، سپس این فایل را Import کنید.
-- =====================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `schema_migrations` (
    `version` VARCHAR(100) NOT NULL PRIMARY KEY,
    `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- >>> 0001_baseline
-- =====================================================================
-- Siarem CRM — مهاجرت ۰۰۰۱: ساختار پایه (غیرمخرب و idempotent)
-- هیچ DROP/DELETE ندارد؛ اجرای دوباره روی پایگاه‌داده‌ی دارای داده بی‌خطر است.
-- =====================================================================
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- users
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name`     VARCHAR(120) NOT NULL,
    `username`      VARCHAR(50)  NOT NULL,
    `email`         VARCHAR(190) NULL,
    `password`      VARCHAR(255) NOT NULL COMMENT 'password_hash() output',
    `phone`         VARCHAR(20)  NULL,
    `role`          ENUM('admin','manager','sales') NOT NULL DEFAULT 'sales',
    `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
    `last_login_at` DATETIME     NULL,
    `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role` (`role`),
    KEY `idx_users_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- pipeline_stages  (stage_key stays English; title_fa is what the UI shows)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pipeline_stages` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `stage_key`  VARCHAR(40)  NOT NULL,
    `title_fa`   VARCHAR(100) NOT NULL,
    `sort_order` SMALLINT UNSIGNED NOT NULL,
    `is_final`   TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_stage_key` (`stage_key`),
    KEY `idx_stage_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- leads
--   Business rule (enforced in LeadService, inside a transaction):
--     stage.is_final = 0  <=>  status = 'active'
--     stage.is_final = 1  <=>  status IN ('won','lost')
--   lost_reason / closed_at are only filled for closed leads.
--   next_follow_up_at always mirrors the earliest *pending* follow_ups row.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `leads` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `customer_name`     VARCHAR(150) NOT NULL,
    `phone`             VARCHAR(20)  NOT NULL,
    `email`             VARCHAR(190) NULL,
    `company_name`      VARCHAR(150) NULL,
    `lead_source`       ENUM('Website','WhatsApp','Phone','Instagram','LinkedIn','Referral','Advertisement','Other') NOT NULL DEFAULT 'Other',
    `request_type`      ENUM('Website Development','CRM Implementation','Digital Marketing','Business Automation','Mobile Application','Technical Support','Consultation','Other') NOT NULL DEFAULT 'Other',
    `description`       TEXT NULL,
    `pipeline_stage_id` INT UNSIGNED NOT NULL,
    `assigned_to`       INT UNSIGNED NULL,
    `next_follow_up_at` DATETIME NULL,
    `estimated_value`   DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `priority`          ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    `status`            ENUM('active','won','lost') NOT NULL DEFAULT 'active',
    `lost_reason`       VARCHAR(255) NULL,
    `closed_at`         DATETIME NULL,
    `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_leads_phone` (`phone`),
    KEY `idx_leads_stage` (`pipeline_stage_id`),
    KEY `idx_leads_assigned` (`assigned_to`),
    KEY `idx_leads_next_follow_up` (`next_follow_up_at`),
    KEY `idx_leads_status` (`status`),
    KEY `idx_leads_created` (`created_at`),
    KEY `idx_leads_source` (`lead_source`),
    CONSTRAINT `fk_leads_stage` FOREIGN KEY (`pipeline_stage_id`) REFERENCES `pipeline_stages` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_leads_user`  FOREIGN KEY (`assigned_to`)       REFERENCES `users` (`id`)           ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- follow_ups
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `follow_ups` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_id`      INT UNSIGNED NOT NULL,
    `assigned_to`  INT UNSIGNED NULL,
    `follow_up_at` DATETIME NOT NULL,
    `description`  TEXT NULL,
    `status`       ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'pending',
    `completed_at` DATETIME NULL,
    `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_fu_lead` (`lead_id`),
    KEY `idx_fu_assigned` (`assigned_to`),
    KEY `idx_fu_at` (`follow_up_at`),
    KEY `idx_fu_status` (`status`),
    KEY `idx_fu_status_at` (`status`, `follow_up_at`),
    CONSTRAINT `fk_fu_lead` FOREIGN KEY (`lead_id`)     REFERENCES `leads` (`id`) ON DELETE CASCADE  ON UPDATE CASCADE,
    CONSTRAINT `fk_fu_user` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- activities (timeline)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activities` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_id`       INT UNSIGNED NOT NULL,
    `user_id`       INT UNSIGNED NULL,
    `activity_type` ENUM('note','call','email','meeting','status_change','follow_up') NOT NULL DEFAULT 'note',
    `description`   TEXT NOT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_act_lead` (`lead_id`, `created_at`),
    KEY `idx_act_user` (`user_id`),
    KEY `idx_act_type` (`activity_type`),
    CONSTRAINT `fk_act_lead` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE  ON UPDATE CASCADE,
    CONSTRAINT `fk_act_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- The five initial pipeline stages (reference data, required by the app)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `pipeline_stages` (`stage_key`, `title_fa`, `sort_order`, `is_final`) VALUES
    ('NEW_LEAD',      'سرنخ جدید',               1, 0),
    ('CONTACTED',     'تماس گرفته شده',          2, 0),
    ('QUALIFIED',     'واجد شرایط',              3, 0),
    ('PROPOSAL_SENT', 'پیشنهاد قیمت ارسال شده',  4, 0),
    ('WON_LOST',      'برنده / از دست رفته',     5, 1);

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('0001_baseline');

-- >>> 0002_audit_logs
-- =====================================================================
-- مهاجرت ۰۰۰۲: لاگ ممیزی (Audit Log)
-- عمداً کلید خارجی به users ندارد تا با حذف کاربر، سابقه‌ی رویدادها حفظ شود.
-- =====================================================================
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NULL,
    `username`    VARCHAR(50)  NULL COMMENT 'نام کاربری لحظه‌ی رویداد (یا نام تلاش‌شده در ورود ناموفق)',
    `action`      VARCHAR(60)  NOT NULL COMMENT 'مثل login.failed, lead.deleted',
    `entity_type` VARCHAR(40)  NULL,
    `entity_id`   INT UNSIGNED NULL,
    `ip_address`  VARCHAR(45)  NULL,
    `user_agent`  VARCHAR(255) NULL,
    `details`     TEXT NULL COMMENT 'JSON',
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_created` (`created_at`),
    KEY `idx_audit_user` (`user_id`),
    KEY `idx_audit_action` (`action`),
    KEY `idx_audit_entity` (`entity_type`, `entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('0002_audit_logs');

