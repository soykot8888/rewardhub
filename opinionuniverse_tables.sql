-- OpinionUniverse transaction ledger and shared RewardHub offerwall wallet.
-- Run once in the RewardHub MySQL/MariaDB database.

CREATE TABLE IF NOT EXISTS offerwall_wallets (
    user_id VARCHAR(100) NOT NULL,
    balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS opinionuniverse_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_key CHAR(64) NOT NULL,
    app_id VARCHAR(128) NOT NULL,
    user_id VARCHAR(100) NOT NULL,
    offer_id VARCHAR(64) NOT NULL,
    sid2 VARCHAR(128) NOT NULL DEFAULT '',
    sid3 VARCHAR(128) NOT NULL DEFAULT '',
    sid4 VARCHAR(128) NOT NULL DEFAULT '',
    status TINYINT NOT NULL DEFAULT 0 COMMENT '0=pending, 1=credited, 2=reversed',
    reward DECIMAL(18,4) NOT NULL DEFAULT 0,
    publisher_payout DECIMAL(18,4) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    completed_at DATETIME NULL,
    reversed_at DATETIME NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ou_event_key (event_key),
    KEY idx_ou_user (user_id),
    KEY idx_ou_offer (offer_id),
    KEY idx_ou_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
