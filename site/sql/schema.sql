-- ---------------------------------------------------------------------------
-- Схема БД: оплата парковочных мест
-- Кодировка utf8mb4, движок InnoDB (нужен для транзакций и блокировок строк).
-- ---------------------------------------------------------------------------

CREATE DATABASE IF NOT EXISTS `parking`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `parking`;

-- Парковочные места ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `spots` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `number`     VARCHAR(16)  NOT NULL COMMENT 'Номер места, который видит пользователь',
    `zone`       VARCHAR(32)  NOT NULL DEFAULT 'A' COMMENT 'Зона/сектор парковки',
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_spot_number` (`zone`, `number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Тарифы --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tariffs` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code`             VARCHAR(16)  NOT NULL COMMENT 'hour|day|week|month',
    `title`            VARCHAR(64)  NOT NULL,
    `duration_minutes` INT UNSIGNED NOT NULL,
    `price`            DECIMAL(10,2) NOT NULL COMMENT 'Цена в рублях',
    `sort`             SMALLINT     NOT NULL DEFAULT 0,
    `is_active`        TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_tariff_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Заказы --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `public_id`        CHAR(36)     NOT NULL COMMENT 'UUID для ссылок и вебхуков',
    `spot_id`          INT UNSIGNED NOT NULL,
    `tariff_code`      VARCHAR(16)  NOT NULL,
    `plate_number`     VARCHAR(16)  NOT NULL,
    `start_at`         DATETIME     NOT NULL,
    `end_at`           DATETIME     NOT NULL,
    `amount`           DECIMAL(10,2) NOT NULL,
    `currency`         CHAR(3)      NOT NULL DEFAULT 'RUB',
    `status`           ENUM('pending','paid','canceled','failed','expired') NOT NULL DEFAULT 'pending',
    `payment_provider` VARCHAR(32)  NOT NULL DEFAULT 'demo',
    `payment_id`       VARCHAR(64)  DEFAULT NULL COMMENT 'ID платежа во внешней системе',
    `payment_url`      VARCHAR(512) DEFAULT NULL,
    `paid_at`          DATETIME     DEFAULT NULL,
    `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_order_public_id` (`public_id`),
    -- Основной индекс для проверки пересечений интервалов.
    KEY `idx_spot_period` (`spot_id`, `start_at`, `end_at`),
    KEY `idx_payment_id` (`payment_provider`, `payment_id`),
    CONSTRAINT `fk_order_spot` FOREIGN KEY (`spot_id`) REFERENCES `spots` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Лог событий платежей (вебхуки, ответы шлюза) -------------------------------
CREATE TABLE IF NOT EXISTS `payment_events` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id`   INT UNSIGNED DEFAULT NULL,
    `provider`   VARCHAR(32)  NOT NULL,
    `event_type` VARCHAR(64)  NOT NULL,
    `payload`    MEDIUMTEXT   DEFAULT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_event_order` (`order_id`),
    CONSTRAINT `fk_event_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Демо-данные ---------------------------------------------------------------
INSERT INTO `spots` (`number`, `zone`) VALUES
    ('1','A'), ('2','A'), ('3','A'), ('4','A'), ('5','A'),
    ('6','A'), ('7','A'), ('8','A'), ('9','A'), ('10','A'),
    ('11','B'), ('12','B'), ('13','B'), ('14','B'), ('15','B')
ON DUPLICATE KEY UPDATE `number` = VALUES(`number`);

INSERT INTO `tariffs` (`code`, `title`, `duration_minutes`, `price`, `sort`) VALUES
    ('hour',  'Час',      60,     100.00, 10),
    ('day',   'Сутки',    1440,   500.00, 20),
    ('week',  'Неделя',   10080,  2500.00, 30),
    ('month', 'Месяц',    43200,  8000.00, 40)
ON DUPLICATE KEY UPDATE
    `title` = VALUES(`title`),
    `duration_minutes` = VALUES(`duration_minutes`),
    `price` = VALUES(`price`),
    `sort` = VALUES(`sort`);
