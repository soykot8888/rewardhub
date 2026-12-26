-- RewardHub TaskWall tables (MySQL 8+ / MariaDB)
-- Run once against the RewardHub database before enabling the postback.
-- offerwall_wallets is shared with the existing RewardHub offerwall starters.

CREATE TABLE IF NOT EXISTS offerwall_wallets (
    user_id VARCHAR(100) NOT NULL,
    balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS taskwall_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_key CHAR(64) NOT NULL,
    user_id VARCHAR(100) NOT NULL,
    offer_id VARCHAR(100) NOT NULL,
    offer_name VARCHAR(255) NOT NULL DEFAULT '',
    reward DECIMAL(18,4) NOT NULL,
    payout_usd DECIMAL(12,4) NOT NULL DEFAULT 0,
    currency_name VARCHAR(64) NOT NULL DEFAULT '',
    app_name VARCHAR(128) NOT NULL DEFAULT '',
    ip_address VARCHAR(45) NOT NULL DEFAULT '',
    callback_date VARCHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_taskwall_event_key (event_key),
    KEY idx_taskwall_user (user_id),
    KEY idx_taskwall_offer (offer_id),
    KEY idx_taskwall_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
