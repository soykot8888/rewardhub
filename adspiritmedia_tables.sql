-- RewardHub standalone AdSpiritMedia wallet tables (MySQL 8+ / MariaDB)
-- Run once in your RewardHub database before deploying adspiritmedia_postback.php.
-- This creates a separate offerwall balance, not your existing site balance.

CREATE TABLE IF NOT EXISTS offerwall_wallets (
    user_id VARCHAR(100) NOT NULL,
    balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS offerwall_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    trans_id VARCHAR(128) NOT NULL,
    user_id VARCHAR(100) NOT NULL,
    reward DECIMAL(18,4) NOT NULL,
    status TINYINT NOT NULL,
    offer_name VARCHAR(255) NOT NULL DEFAULT '',
    payout_usd DECIMAL(12,4) NOT NULL DEFAULT 0,
    country CHAR(2) NOT NULL DEFAULT '',
    debug_flag TINYINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_offerwall_trans_id (trans_id),
    KEY idx_offerwall_user (user_id),
    KEY idx_offerwall_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
