-- ============================================================================
-- QQKK Platform — Complete Future MySQL 8.0+ / MariaDB 10.6+ Database Schema
-- Charset: utf8mb4 / utf8mb4_unicode_ci | Engine: InnoDB
-- Contains ALL 30 normalized production tables with FKs, indexes, and checks.
-- ZERO fake users, balances, deposits, withdrawals, or betting records seeded.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+06:00';
SET FOREIGN_KEY_CHECKS = 0;

-- 1. users
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_id VARCHAR(32) NOT NULL UNIQUE,
    username VARCHAR(64) NOT NULL UNIQUE,
    email VARCHAR(160) NULL UNIQUE,
    phone VARCHAR(32) NULL,
    country_code VARCHAR(10) NOT NULL DEFAULT '+880',
    password_hash VARCHAR(255) NOT NULL,
    withdraw_password_hash VARCHAR(255) NULL,
    display_name VARCHAR(100) NOT NULL DEFAULT 'Member',
    invite_code VARCHAR(32) NOT NULL UNIQUE,
    referred_by_user_id BIGINT UNSIGNED NULL,
    referred_by_code VARCHAR(32) NULL,
    vip_level INT UNSIGNED NOT NULL DEFAULT 0,
    account_status ENUM('active', 'hold', 'suspended') NOT NULL DEFAULT 'active',
    withdraw_blocked TINYINT(1) NOT NULL DEFAULT 0,
    phone_verified TINYINT(1) NOT NULL DEFAULT 0,
    last_login_at DATETIME NULL,
    last_login_ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_users_status (account_status),
    KEY idx_users_referred_by (referred_by_user_id),
    CONSTRAINT fk_users_referred_by FOREIGN KEY (referred_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. admins (completely isolated from users)
CREATE TABLE IF NOT EXISTS admins (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(64) NOT NULL UNIQUE,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    role ENUM('owner', 'admin', 'finance', 'support') NOT NULL DEFAULT 'admin',
    permissions_json JSON NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    last_login_ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_admins_role (role),
    KEY idx_admins_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. wallets
CREATE TABLE IF NOT EXISTS wallets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    currency CHAR(3) NOT NULL DEFAULT 'BDT',
    available_balance DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    held_balance DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    total_deposited DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    total_withdrawn DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    total_bonus DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    total_bet DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    is_on_hold TINYINT(1) NOT NULL DEFAULT 0,
    hold_reason VARCHAR(255) NULL,
    version BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_wallets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT chk_wallets_avail_nonneg CHECK (available_balance >= 0),
    CONSTRAINT chk_wallets_held_nonneg CHECK (held_balance >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. transactions (immutable financial ledger)
CREATE TABLE IF NOT EXISTS transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tx_ref VARCHAR(64) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NOT NULL,
    tx_type ENUM('deposit', 'withdrawal', 'withdrawal_hold', 'withdrawal_release', 'bonus', 'daily_bonus', 'referral_reward', 'vip_salary', 'jackpot_reward', 'bet', 'payout', 'adjustment') NOT NULL,
    direction ENUM('credit', 'debit') NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    balance_before DECIMAL(18,2) NOT NULL,
    balance_after DECIMAL(18,2) NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled', 'settled') NOT NULL DEFAULT 'approved',
    reference_type VARCHAR(48) NULL,
    reference_id VARCHAR(64) NULL,
    description VARCHAR(255) NOT NULL,
    idempotency_key VARCHAR(128) NULL UNIQUE,
    created_by_admin_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_tx_user_created (user_id, created_at),
    KEY idx_tx_type_status (tx_type, status),
    KEY idx_tx_ref_entity (reference_type, reference_id),
    CONSTRAINT fk_tx_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tx_admin FOREIGN KEY (created_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
    CONSTRAINT chk_tx_amount_pos CHECK (amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. payment_methods (admin-controlled deposit & withdrawal channels)
CREATE TABLE IF NOT EXISTS payment_methods (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(80) NOT NULL,
    type ENUM('deposit', 'withdrawal', 'both') NOT NULL DEFAULT 'both',
    receiving_number VARCHAR(40) NULL,
    logo_url VARCHAR(400) NULL,
    brand_color VARCHAR(16) NULL,
    instructions_bn TEXT NULL,
    instructions_en TEXT NULL,
    bonus_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    min_amount DECIMAL(18,2) NOT NULL DEFAULT 100.00,
    max_amount DECIMAL(18,2) NOT NULL DEFAULT 25000.00,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    gateway_mode ENUM('manual', 'api') NOT NULL DEFAULT 'manual',
    gateway_status ENUM('not_connected', 'sandbox', 'live') NOT NULL DEFAULT 'not_connected',
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. deposits (global unique trx_id prevention)
CREATE TABLE IF NOT EXISTS deposits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    deposit_ref VARCHAR(64) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NOT NULL,
    payment_method_code VARCHAR(32) NOT NULL,
    channel VARCHAR(40) NOT NULL DEFAULT 'Manual',
    amount DECIMAL(18,2) NOT NULL,
    trx_id VARCHAR(80) NOT NULL UNIQUE,
    promo_code VARCHAR(64) NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(255) NULL,
    reviewed_by_admin_id BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    idempotency_key VARCHAR(128) NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_deposits_user_status (user_id, status),
    KEY idx_deposits_status_created (status, created_at),
    CONSTRAINT fk_deposits_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_deposits_method FOREIGN KEY (payment_method_code) REFERENCES payment_methods(code) ON DELETE RESTRICT,
    CONSTRAINT fk_deposits_admin FOREIGN KEY (reviewed_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
    CONSTRAINT chk_deposits_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. withdrawals
CREATE TABLE IF NOT EXISTS withdrawals (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    withdrawal_ref VARCHAR(64) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NOT NULL,
    payment_method_code VARCHAR(32) NOT NULL,
    wallet_number VARCHAR(40) NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    hold_id BIGINT UNSIGNED NULL,
    admin_note VARCHAR(255) NULL,
    reviewed_by_admin_id BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    idempotency_key VARCHAR(128) NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_wd_user_status (user_id, status),
    KEY idx_wd_status_created (status, created_at),
    CONSTRAINT fk_wd_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wd_method FOREIGN KEY (payment_method_code) REFERENCES payment_methods(code) ON DELETE RESTRICT,
    CONSTRAINT fk_wd_hold FOREIGN KEY (hold_id) REFERENCES wallet_holds(id) ON DELETE SET NULL,
    CONSTRAINT fk_wd_admin FOREIGN KEY (reviewed_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
    CONSTRAINT chk_wd_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. wallet_holds (atomic reservation ledger)
CREATE TABLE IF NOT EXISTS wallet_holds (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    wallet_id BIGINT UNSIGNED NOT NULL,
    reference_type VARCHAR(48) NOT NULL,
    reference_id VARCHAR(64) NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    status ENUM('active', 'consumed', 'released') NOT NULL DEFAULT 'active',
    note VARCHAR(255) NULL,
    resolved_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_hold_ref (reference_type, reference_id),
    KEY idx_holds_user_status (user_id, status),
    CONSTRAINT fk_holds_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_holds_wallet FOREIGN KEY (wallet_id) REFERENCES wallets(id) ON DELETE CASCADE,
    CONSTRAINT chk_holds_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. payment_transactions (external gateway callback/log storage)
CREATE TABLE IF NOT EXISTS payment_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_method_code VARCHAR(32) NOT NULL,
    reference_type ENUM('deposit', 'withdrawal') NOT NULL,
    reference_id VARCHAR(64) NOT NULL,
    gateway_tx_id VARCHAR(120) NULL UNIQUE,
    amount DECIMAL(18,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'BDT',
    gateway_status VARCHAR(48) NOT NULL,
    raw_payload_json JSON NULL,
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_paytx_ref (reference_type, reference_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. game_providers
CREATE TABLE IF NOT EXISTS game_providers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(80) NOT NULL,
    api_status ENUM('not_connected', 'connected', 'maintenance') NOT NULL DEFAULT 'not_connected',
    api_endpoint VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. games (38 preserved QQKK games)
CREATE TABLE IF NOT EXISTS games (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    title VARCHAR(120) NOT NULL,
    provider_id INT UNSIGNED NOT NULL,
    categories_json JSON NOT NULL,
    row_num INT UNSIGNED NOT NULL,
    col_num INT UNSIGNED NOT NULL,
    sort_order INT UNSIGNED NOT NULL,
    image_url VARCHAR(255) NULL,
    fallback_bg VARCHAR(160) NULL,
    external_game_code VARCHAR(100) NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_games_sort (sort_order),
    KEY idx_games_active (is_active),
    CONSTRAINT fk_games_provider FOREIGN KEY (provider_id) REFERENCES game_providers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. game_sessions
CREATE TABLE IF NOT EXISTS game_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_token VARCHAR(128) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NOT NULL,
    game_id INT UNSIGNED NOT NULL,
    provider_session_id VARCHAR(128) NULL,
    status ENUM('requested', 'active', 'closed', 'unavailable') NOT NULL DEFAULT 'unavailable',
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ended_at DATETIME NULL,
    KEY idx_gs_user (user_id),
    CONSTRAINT fk_gs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_gs_game FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. betting_records (populated ONLY from real provider API callbacks)
CREATE TABLE IF NOT EXISTS betting_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    round_id VARCHAR(120) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NOT NULL,
    game_id INT UNSIGNED NULL,
    provider_code VARCHAR(32) NOT NULL,
    game_title VARCHAR(120) NOT NULL,
    bet_amount DECIMAL(18,2) NOT NULL,
    payout_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    net_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    status ENUM('open', 'settled', 'void') NOT NULL DEFAULT 'settled',
    bet_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_bets_user_time (user_id, bet_at),
    KEY idx_bets_provider (provider_code),
    CONSTRAINT fk_bets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bets_game FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE SET NULL,
    CONSTRAINT fk_bets_provider FOREIGN KEY (provider_code) REFERENCES game_providers(code) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. vip_levels
CREATE TABLE IF NOT EXISTS vip_levels (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    level INT UNSIGNED NOT NULL UNIQUE,
    name VARCHAR(40) NOT NULL,
    min_deposit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    min_bet DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    upgrade_bonus DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    salary_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. vip_history
CREATE TABLE IF NOT EXISTS vip_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    event_type ENUM('upgrade', 'downgrade', 'salary', 'request') NOT NULL,
    from_level INT UNSIGNED NOT NULL DEFAULT 0,
    to_level INT UNSIGNED NOT NULL,
    amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    note VARCHAR(255) NULL,
    admin_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_viph_user (user_id, created_at),
    CONSTRAINT fk_viph_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_viph_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. vip_salary
CREATE TABLE IF NOT EXISTS vip_salary (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    vip_level INT UNSIGNED NOT NULL,
    period_key VARCHAR(20) NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    status ENUM('pending', 'paid', 'rejected') NOT NULL DEFAULT 'pending',
    paid_at DATETIME NULL,
    admin_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_vipsal_user_period (user_id, period_key),
    CONSTRAINT fk_vipsal_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_vipsal_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. referrals
CREATE TABLE IF NOT EXISTS referrals (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    referrer_id BIGINT UNSIGNED NOT NULL,
    invitee_id BIGINT UNSIGNED NOT NULL UNIQUE,
    status ENUM('registered', 'valid', 'deposited') NOT NULL DEFAULT 'registered',
    first_deposit_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    validated_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_ref_referrer (referrer_id, status),
    CONSTRAINT fk_ref_referrer FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ref_invitee FOREIGN KEY (invitee_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT chk_ref_no_self CHECK (referrer_id <> invitee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. referral_rewards
CREATE TABLE IF NOT EXISTS referral_rewards (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    referrer_id BIGINT UNSIGNED NOT NULL,
    referral_id BIGINT UNSIGNED NULL,
    reward_type ENUM('invitation', 'achievement', 'deposit_rebate', 'betting_rebate') NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    reference_key VARCHAR(100) NULL UNIQUE,
    note VARCHAR(255) NULL,
    reviewed_by_admin_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_refr_user (referrer_id, status),
    CONSTRAINT fk_refr_referrer FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_refr_ref FOREIGN KEY (referral_id) REFERENCES referrals(id) ON DELETE SET NULL,
    CONSTRAINT fk_refr_admin FOREIGN KEY (reviewed_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. bonuses (promotions, daily bonus configs, vouchers)
CREATE TABLE IF NOT EXISTS bonuses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(64) NOT NULL UNIQUE,
    bonus_type ENUM('daily', 'promotion', 'voucher', 'red_envelope', 'rescue_fund', 'campaign') NOT NULL,
    title VARCHAR(160) NOT NULL,
    description TEXT NULL,
    amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    min_deposit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    max_claims INT UNSIGNED NULL,
    claims_count INT UNSIGNED NOT NULL DEFAULT 0,
    config_json JSON NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. bonus_claims (unique deterministic period claim lock)
CREATE TABLE IF NOT EXISTS bonus_claims (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    claim_key VARCHAR(160) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NOT NULL,
    bonus_id INT UNSIGNED NULL,
    claim_type ENUM('daily', 'promotion', 'voucher', 'red_envelope', 'rescue_fund', 'vip_upgrade', 'milestone', 'campaign') NOT NULL,
    period_key VARCHAR(32) NOT NULL,
    day_number INT UNSIGNED NULL,
    amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(255) NULL,
    idempotency_key VARCHAR(128) NULL UNIQUE,
    reviewed_by_admin_id BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_bc_user_type (user_id, claim_type, period_key),
    KEY idx_bc_status (status, created_at),
    CONSTRAINT fk_bc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bc_bonus FOREIGN KEY (bonus_id) REFERENCES bonuses(id) ON DELETE SET NULL,
    CONSTRAINT fk_bc_admin FOREIGN KEY (reviewed_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. announcements
CREATE TABLE IF NOT EXISTS announcements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(40) NOT NULL DEFAULT 'general',
    title VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    banner_url VARCHAR(255) NULL,
    is_pinned TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by_admin_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ann_admin FOREIGN KEY (created_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. mailbox (per-user inbox & system notifications)
CREATE TABLE IF NOT EXISTS mailbox (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    category ENUM('system', 'finance', 'bonus', 'security', 'promotion') NOT NULL DEFAULT 'system',
    title VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_mail_user_read (user_id, is_read),
    CONSTRAINT fk_mail_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. support_messages
CREATE TABLE IF NOT EXISTS support_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    thread_user_id BIGINT UNSIGNED NOT NULL,
    sender_role ENUM('user', 'admin') NOT NULL,
    sender_id BIGINT UNSIGNED NOT NULL,
    sender_name VARCHAR(80) NOT NULL,
    message_text TEXT NOT NULL,
    is_read_by_user TINYINT(1) NOT NULL DEFAULT 0,
    is_read_by_admin TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sup_thread_created (thread_user_id, created_at),
    CONSTRAINT fk_sup_user FOREIGN KEY (thread_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 24. user_profiles
CREATE TABLE IF NOT EXISTS user_profiles (
    user_id BIGINT UNSIGNED PRIMARY KEY,
    real_name VARCHAR(100) NULL,
    withdraw_name VARCHAR(100) NULL,
    birthday DATE NULL,
    id_number VARCHAR(60) NULL,
    bkash_number VARCHAR(32) NULL,
    nagad_number VARCHAR(32) NULL,
    rocket_number VARCHAR(32) NULL,
    avatar_url VARCHAR(255) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_uprof_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 25. user_settings
CREATE TABLE IF NOT EXISTS user_settings (
    user_id BIGINT UNSIGNED PRIMARY KEY,
    language CHAR(5) NOT NULL DEFAULT 'en',
    daily_reminder TINYINT(1) NOT NULL DEFAULT 0,
    email_notifications TINYINT(1) NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_uset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 26. site_settings (key-value admin-controlled settings)
CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value_json JSON NOT NULL,
    updated_by_admin_id BIGINT UNSIGNED NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_sset_admin FOREIGN KEY (updated_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 27. audit_logs (immutable append-only)
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_role ENUM('admin', 'user', 'system') NOT NULL,
    actor_id BIGINT UNSIGNED NULL,
    actor_label VARCHAR(120) NOT NULL,
    action VARCHAR(80) NOT NULL,
    target_type VARCHAR(48) NOT NULL,
    target_id VARCHAR(128) NULL,
    details_json JSON NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_action_created (action, created_at),
    KEY idx_audit_actor (actor_role, actor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 28. password_resets
CREATE TABLE IF NOT EXISTS password_resets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pwr_user (user_id),
    CONSTRAINT fk_pwr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 29. auth_sessions (isolated tracking for user & admin sessions)
CREATE TABLE IF NOT EXISTS auth_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_hash VARCHAR(128) NOT NULL UNIQUE,
    subject_role ENUM('user', 'admin') NOT NULL,
    subject_id BIGINT UNSIGNED NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_asess_subject (subject_role, subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 30. idempotency_keys (duplicate-request protection across API endpoints)
CREATE TABLE IF NOT EXISTS idempotency_keys (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idem_key VARCHAR(128) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NULL,
    endpoint VARCHAR(120) NOT NULL,
    response_code INT NOT NULL DEFAULT 200,
    response_json JSON NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_idem_exp (expires_at),
    CONSTRAINT fk_idem_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 31. home_banners (admin-controlled home/promo/game banners)
CREATE TABLE IF NOT EXISTS home_banners (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    image_url VARCHAR(400) NOT NULL,
    link_url VARCHAR(400) NULL,
    placement ENUM('home', 'promo', 'game') NOT NULL DEFAULT 'home',
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_banners_place_order (placement, is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 32. game_categories (dynamic lobby categories managed from /admin)
CREATE TABLE IF NOT EXISTS game_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(48) NOT NULL UNIQUE,
    label VARCHAR(64) NOT NULL,
    icon VARCHAR(16) NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    KEY idx_gcat_active_order (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 33. popup_campaigns (welcome/bonus modal popup configuration)
CREATE TABLE IF NOT EXISTS popup_campaigns (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    body TEXT NULL,
    image_url VARCHAR(400) NULL,
    link_url VARCHAR(400) NULL,
    cta_label VARCHAR(60) NOT NULL DEFAULT 'View Offer',
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 34. jackpot_campaigns (Admin-configured Jackpot campaigns & eligibility rules)
CREATE TABLE IF NOT EXISTS jackpot_campaigns (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id VARCHAR(64) NOT NULL UNIQUE,
    title VARCHAR(80) NOT NULL DEFAULT 'JACKPOT',
    logo_url VARCHAR(400) NULL,
    banner_url VARCHAR(400) NULL,
    description TEXT NULL,
    rules TEXT NULL,
    prize_pool_display VARCHAR(48) NULL,
    reward_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    min_deposit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    min_bet DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    min_vip_level INT UNSIGNED NOT NULL DEFAULT 0,
    max_claims INT UNSIGNED NOT NULL DEFAULT 0,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    claim_mode ENUM('disabled', 'manual_review', 'instant_eligible') NOT NULL DEFAULT 'manual_review',
    provider_feed_status ENUM('not_connected', 'sandbox', 'live') NOT NULL DEFAULT 'not_connected',
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 35. jackpot_claims (one claim per user per campaign enforced by unique claim_key)
CREATE TABLE IF NOT EXISTS jackpot_claims (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    claim_key VARCHAR(120) NOT NULL UNIQUE,
    campaign_id VARCHAR(64) NOT NULL,
    campaign_title VARCHAR(80) NOT NULL DEFAULT 'JACKPOT',
    user_id BIGINT UNSIGNED NOT NULL,
    account_id VARCHAR(32) NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    snapshot_deposit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    snapshot_bet DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    snapshot_vip INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(240) NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_jpc_campaign_status (campaign_id, status),
    KEY idx_jpc_user (user_id),
    CONSTRAINT fk_jpc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 36. daily_bonus_logs (immutable monitoring log for BOTH successful and rejected Daily Bonus claim attempts)
CREATE TABLE IF NOT EXISTS daily_bonus_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    account_id VARCHAR(32) NOT NULL,
    claim_date DATE NOT NULL,
    claim_key VARCHAR(120) NOT NULL,
    day_number INT UNSIGNED NOT NULL DEFAULT 1,
    amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    balance_before DECIMAL(18,2) NULL,
    balance_after DECIMAL(18,2) NULL,
    tx_ref VARCHAR(120) NULL,
    status ENUM('approved', 'rejected') NOT NULL,
    reason_code VARCHAR(48) NOT NULL DEFAULT 'ok',
    reason VARCHAR(255) NOT NULL DEFAULT '',
    rule_snapshot_json JSON NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_dbl_status_created (status, created_at),
    KEY idx_dbl_user_created (user_id, created_at),
    KEY idx_dbl_date (claim_date),
    CONSTRAINT fk_dbl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 37. demo_wallets (strictly isolated Virtual DEMO PTS wallets — zero relation to real wallets)
CREATE TABLE IF NOT EXISTS demo_wallets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_key VARCHAR(96) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NULL,
    balance DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    total_rounds INT UNSIGNED NOT NULL DEFAULT 0,
    total_wagered DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    total_won DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    reset_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_dw_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 38. demo_game_history (isolated round history for DEMO VERSION games)
CREATE TABLE IF NOT EXISTS demo_game_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_key VARCHAR(96) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    game_id BIGINT UNSIGNED NOT NULL,
    slug VARCHAR(80) NOT NULL,
    game_title VARCHAR(120) NOT NULL,
    provider_code VARCHAR(32) NOT NULL,
    bet_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    payout_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    net_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    balance_before DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    balance_after DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    result_summary VARCHAR(160) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_dgh_actor_created (actor_key, created_at),
    KEY idx_dgh_slug (slug),
    KEY idx_dgh_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* Optional migration for existing MySQL `games` table (run once if columns are missing):
ALTER TABLE games
  ADD COLUMN description VARCHAR(400) NULL,
  ADD COLUMN demo_enabled TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN maintenance_mode TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN demo_min_bet INT UNSIGNED NOT NULL DEFAULT 10,
  ADD COLUMN demo_max_bet INT UNSIGNED NOT NULL DEFAULT 500,
  ADD COLUMN demo_mode ENUM('original_demo', 'official_url') NOT NULL DEFAULT 'original_demo',
  ADD COLUMN demo_launch_url VARCHAR(400) NULL;
*/

-- 39. provider_connections (server-side provider adapter metadata — NEVER stores plaintext API keys)
CREATE TABLE IF NOT EXISTS provider_connections (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider_code VARCHAR(32) NOT NULL UNIQUE,
    api_base_url VARCHAR(300) NOT NULL DEFAULT '',
    demo_launch_path VARCHAR(200) NOT NULL DEFAULT '',
    env_secret_name VARCHAR(64) NOT NULL DEFAULT '',
    sandbox_mode TINYINT(1) NOT NULL DEFAULT 1,
    adapter_enabled TINYINT(1) NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 40. jurisdiction_records (future legal compliance registry — BD real-money strictly DISABLED by default)
CREATE TABLE IF NOT EXISTS jurisdiction_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    country_code CHAR(2) NOT NULL UNIQUE,
    country_name VARCHAR(80) NOT NULL,
    status ENUM('prohibited_disabled', 'disabled', 'licensed_review') NOT NULL DEFAULT 'disabled',
    real_money_enabled TINYINT(1) NOT NULL DEFAULT 0,
    demo_only_allowed TINYINT(1) NOT NULL DEFAULT 1,
    min_age TINYINT UNSIGNED NOT NULL DEFAULT 18,
    license_authority VARCHAR(120) NOT NULL DEFAULT '',
    license_reference VARCHAR(120) NOT NULL DEFAULT '',
    kyc_required TINYINT(1) NOT NULL DEFAULT 1,
    aml_required TINYINT(1) NOT NULL DEFAULT 1,
    notes VARCHAR(400) NOT NULL DEFAULT '',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 41. compliance_checks (disabled-by-default KYC/AML & age verification audit records)
CREATE TABLE IF NOT EXISTS compliance_checks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    check_type ENUM('kyc', 'aml', 'age', 'jurisdiction') NOT NULL,
    status ENUM('disabled', 'pending', 'rejected', 'verified') NOT NULL DEFAULT 'disabled',
    provider_name VARCHAR(64) NOT NULL DEFAULT 'none',
    reason VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_cc_user_type (user_id, check_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 42. reconciliation_snapshots (immutable financial separation audits: Real vs Virtual Demo PTS)
CREATE TABLE IF NOT EXISTS reconciliation_snapshots (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    real_wallet_count INT UNSIGNED NOT NULL DEFAULT 0,
    real_available_total DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    real_held_total DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    real_approved_deposits DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    real_approved_withdrawals DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    real_tx_count INT UNSIGNED NOT NULL DEFAULT 0,
    demo_wallet_count INT UNSIGNED NOT NULL DEFAULT 0,
    demo_virtual_pts_total DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    demo_rounds_total INT UNSIGNED NOT NULL DEFAULT 0,
    real_money_wagering_enabled TINYINT(1) NOT NULL DEFAULT 0,
    isolation_status VARCHAR(32) NOT NULL DEFAULT 'strictly_isolated',
    checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* Optional v2 migrations for existing MySQL tables (run once if columns are missing):
ALTER TABLE games ADD COLUMN background_url VARCHAR(400) NULL;
ALTER TABLE demo_game_history ADD COLUMN idempotency_key VARCHAR(80) NULL, ADD UNIQUE KEY uq_dgh_actor_key (actor_key, idempotency_key);
*/

INSERT INTO jurisdiction_records (country_code, country_name, status, real_money_enabled, demo_only_allowed, min_age, notes)
VALUES ('BD', 'Bangladesh', 'prohibited_disabled', 0, 1, 18, 'Real-money wagering endpoints strictly disabled by default. Virtual demo mode only.')
ON DUPLICATE KEY UPDATE real_money_enabled = real_money_enabled;

-- 43. payment_merchant_configs (authorized merchant API adapter metadata — NEVER stores plaintext API secrets)
CREATE TABLE IF NOT EXISTS payment_merchant_configs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider_code VARCHAR(16) NOT NULL UNIQUE,
    api_base_url VARCHAR(300) NOT NULL DEFAULT '',
    merchant_id VARCHAR(80) NOT NULL DEFAULT '',
    env_key_name VARCHAR(64) NOT NULL DEFAULT '',
    env_secret_name VARCHAR(64) NOT NULL DEFAULT '',
    env_user_name VARCHAR(64) NOT NULL DEFAULT '',
    sandbox_mode TINYINT(1) NOT NULL DEFAULT 1,
    adapter_enabled TINYINT(1) NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 44. payment_receipts (immutable receipt snapshots for deposits & withdrawals)
CREATE TABLE IF NOT EXISTS payment_receipts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    receipt_no VARCHAR(40) NOT NULL UNIQUE,
    receipt_type ENUM('deposit', 'withdrawal') NOT NULL,
    reference_id VARCHAR(64) NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    method_code VARCHAR(16) NOT NULL,
    trx_id VARCHAR(64) NULL,
    amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    bonus_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    currency CHAR(3) NOT NULL DEFAULT 'BDT',
    status VARCHAR(24) NOT NULL,
    verification_mode VARCHAR(120) NOT NULL DEFAULT 'manual',
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pr_type_ref (receipt_type, reference_id),
    KEY idx_pr_user (user_id),
    CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 45. payment_verifications (unique TrxID & idempotency audit trail for merchant/manual verification)
CREATE TABLE IF NOT EXISTS payment_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference_id VARCHAR(64) NOT NULL,
    method_code VARCHAR(16) NOT NULL,
    trx_id VARCHAR(64) NOT NULL UNIQUE,
    idempotency_key VARCHAR(80) NULL UNIQUE,
    expected_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    verification_source ENUM('manual_admin', 'merchant_api') NOT NULL DEFAULT 'manual_admin',
    verification_status ENUM('not_connected', 'pending', 'verified', 'rejected', 'configured_unverified') NOT NULL DEFAULT 'pending',
    reviewed_by_admin_id BIGINT UNSIGNED NULL,
    gateway_response_code VARCHAR(64) NULL,
    note VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_pv_ref (reference_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO payment_merchant_configs (provider_code, env_key_name, env_secret_name, env_user_name, sandbox_mode, adapter_enabled)
VALUES
  ('BKASH', 'BKASH_APP_KEY', 'BKASH_APP_SECRET', 'BKASH_USERNAME', 1, 0),
  ('NAGAD', 'NAGAD_MERCHANT_ID', 'NAGAD_PRIVATE_KEY', 'NAGAD_PG_PUBLIC_KEY', 1, 0),
  ('ROCKET', 'ROCKET_MERCHANT_ID', 'ROCKET_API_SECRET', 'ROCKET_API_USER', 1, 0)
ON DUPLICATE KEY UPDATE adapter_enabled = adapter_enabled;

-- 46. qqkk_storage_collections (Primary InnoDB ACID collection store backing MysqlCollectionStore)
CREATE TABLE IF NOT EXISTS qqkk_storage_collections (
    collection_name VARCHAR(64) NOT NULL PRIMARY KEY,
    payload_json LONGTEXT NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_qsc_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
