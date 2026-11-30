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
