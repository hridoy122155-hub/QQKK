<?php
declare(strict_types=1);

/**
 * QQKK Standalone Owner Admin Console (28 Full Controls)
 * Strictly isolated session (QQKK_ADMIN_SESS) scoped to /admin.
 */

define('QQKK_APP', true);
define('QQKK_SESSION_MODE', 'admin');
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$mod = strtolower(preg_replace('/[^a-z0-9-]/', '', (string) ($_GET['mod'] ?? 'dashboard')) ?? 'dashboard');

$modPermMap = [
    'dashboard'         => 'dashboard',
    'users'             => 'users',
    'user-details'      => 'users',
    'wallets'           => 'wallets',
    'deposits'          => 'deposits',
    'withdrawals'       => 'withdrawals',
    'transactions'      => 'transactions',
    'games'             => 'games',
    'game-categories'   => 'games',
    'game-providers'    => 'games',
    'betting-records'   => 'games',
    'banners'           => 'banners',
    'media-library'     => 'banners',
    'daily-bonus'       => 'bonuses',
    'jackpot'           => 'jackpot',
    'rewards'           => 'bonuses',
    'vip'               => 'vip',
    'referral'          => 'referral',
    'payment-methods'   => 'payments',
    'announcements'     => 'communications',
    'notifications'     => 'communications',
    'mailbox'           => 'communications',
    'support'           => 'support',
    'branding'          => 'branding',
    'site-settings'     => 'settings',
    'security-settings' => 'security',
    'audit-logs'        => 'logs',
    'compliance'        => '__owner__',
    'staff'             => '__owner__',
    'admin-profile'     => null,
];

if (!array_key_exists($mod, $modPermMap)) {
    $mod = 'dashboard';
}

$reqPerm = $modPermMap[$mod];
if ($reqPerm === '__owner__') {
    $admin = require_admin_page();
    if (($admin['role'] ?? '') !== 'owner') {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>403 Forbidden — QQKK Admin</title><link rel="stylesheet" href="' . e(asset_url('assets/css/admin.css')) . '"></head>';
        echo '<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;"><div class="adm-card" style="max-width:440px;text-align:center;">';
        echo '<h2 style="margin:0 0 8px;color:#f87171;">403 Forbidden</h2>';
        echo '<p style="margin:0 0 16px;color:var(--adm-muted);">Only the Owner Admin can manage Staff Accounts and Permissions.</p>';
        echo '<a class="adm-btn adm-btn-green" href="index.php?mod=dashboard">Back to Dashboard</a></div></body></html>';
        exit;
    }
} else {
    $admin = require_admin_page($reqPerm);
}

$adminId = (int) $admin['id'];
$adminLabel = (string) ($admin['email'] ?? $admin['username']);
$isOwner = (($admin['role'] ?? '') === 'owner');

$ok = flash_get('adm_ok') ?? '';
$err = flash_get('adm_err') ?? '';

$ensurePerm = static function (string $perm) use ($admin): void {
    if (!AuthService::adminHasPermission($admin, $perm)) {
        throw new RuntimeException('Forbidden: Your role lacks permission (' . $perm . ').');
    }
};

// ===== CENTRAL CSRF-VERIFIED POST ACTION HANDLER =====
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf_post('admin');
    $act = (string) ($_POST['action'] ?? '');
    try {
        switch ($act) {
            case 'deposit_approve':
                $ensurePerm('deposits');
                DepositService::approve((int) ($_POST['id'] ?? 0), (string) ($_POST['note'] ?? ''), $adminId, $adminLabel);
                flash_set('adm_ok', 'Deposit approved and wallet credited.');
                break;
            case 'deposit_reject':
                $ensurePerm('deposits');
                DepositService::reject((int) ($_POST['id'] ?? 0), (string) ($_POST['note'] ?? ''), $adminId, $adminLabel);
                flash_set('adm_ok', 'Deposit rejected.');
                break;
            case 'withdrawal_approve':
                $ensurePerm('withdrawals');
                WithdrawalService::approve((int) ($_POST['id'] ?? 0), (string) ($_POST['note'] ?? ''), $adminId, $adminLabel);
                flash_set('adm_ok', 'Withdrawal approved and held funds consumed.');
                break;
            case 'withdrawal_reject':
                $ensurePerm('withdrawals');
                WithdrawalService::reject((int) ($_POST['id'] ?? 0), (string) ($_POST['note'] ?? ''), $adminId, $adminLabel);
                flash_set('adm_ok', 'Withdrawal rejected and held funds returned to user.');
                break;
            case 'wallet_adjust':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can manually adjust wallet balances.');
                WalletService::adminAdjustBalance((int) ($_POST['user_id'] ?? 0), (float) ($_POST['new_balance'] ?? 0), (string) ($_POST['reason'] ?? ''), $adminId, $adminLabel);
                flash_set('adm_ok', 'Wallet balance updated and recorded in immutable ledger.');
                break;
            case 'user_restrictions':
                $ensurePerm('users');
                UserService::adminUpdateRestrictions(
                    (int) ($_POST['user_id'] ?? 0),
                    (string) ($_POST['account_status'] ?? 'active'),
                    !empty($_POST['withdraw_blocked']),
                    !empty($_POST['wallet_hold']),
                    (string) ($_POST['reason'] ?? ''),
                    $adminId,
                    $adminLabel
                );
                flash_set('adm_ok', 'User account restrictions updated.');
                break;
            case 'game_create':
                $ensurePerm('games');
                $uploaded = UploadService::handleImage('image_file', 'games');
                $imgUrl = $uploaded ?? trim((string) ($_POST['image_url'] ?? ''));
                $cats = isset($_POST['categories']) && is_array($_POST['categories'])
                    ? $_POST['categories']
                    : (string) ($_POST['categories_text'] ?? 'Slots');
                GameService::createGame([
                    'title' => (string) ($_POST['title'] ?? ''),
                    'slug' => (string) ($_POST['slug'] ?? ''),
                    'provider_code' => (string) ($_POST['provider_code'] ?? 'QQKK'),
                    'provider_name' => (string) ($_POST['provider_name'] ?? ''),
                    'categories' => $cats,
                    'sort_order' => (int) ($_POST['sort_order'] ?? 39),
                    'row_num' => (int) ($_POST['row_num'] ?? 14),
                    'col_num' => (int) ($_POST['col_num'] ?? 1),
                    'image_url' => $imgUrl,
                    'image_fit' => (string) ($_POST['image_fit'] ?? 'cover'),
                    'fallback_bg' => (string) ($_POST['fallback_bg'] ?? 'linear-gradient(145deg,#15803d,#064e3b)'),
                    'external_game_code' => (string) ($_POST['external_game_code'] ?? ''),
                    'description' => (string) ($_POST['description'] ?? ''),
                    'demo_enabled' => !empty($_POST['demo_enabled']),
                    'maintenance_mode' => !empty($_POST['maintenance_mode']),
                    'demo_min_bet' => (int) ($_POST['demo_min_bet'] ?? 10),
                    'demo_max_bet' => (int) ($_POST['demo_max_bet'] ?? 500),
                    'demo_mode' => (string) ($_POST['demo_mode'] ?? 'original_demo'),
                    'demo_launch_url' => (string) ($_POST['demo_launch_url'] ?? ''),
                    'background_url' => (string) ($_POST['background_url'] ?? ''),
                    'is_active' => !empty($_POST['is_active']),
                    'is_featured' => !empty($_POST['is_featured']),
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'New game added to catalog and synced to User Website.');
                break;
            case 'game_update':
                $ensurePerm('games');
                $uploaded = UploadService::handleImage('image_file', 'games');
                $patch = [
                    'is_active' => !empty($_POST['is_active']),
                    'is_featured' => !empty($_POST['is_featured']),
                    'demo_enabled' => !empty($_POST['demo_enabled']),
                    'maintenance_mode' => !empty($_POST['maintenance_mode']),
                    'external_game_code' => (string) ($_POST['external_game_code'] ?? ''),
                ];
                if (isset($_POST['description'])) $patch['description'] = (string) $_POST['description'];
                if (isset($_POST['demo_min_bet']) && $_POST['demo_min_bet'] !== '') $patch['demo_min_bet'] = (int) $_POST['demo_min_bet'];
                if (isset($_POST['demo_max_bet']) && $_POST['demo_max_bet'] !== '') $patch['demo_max_bet'] = (int) $_POST['demo_max_bet'];
                if (isset($_POST['demo_mode'])) $patch['demo_mode'] = (string) $_POST['demo_mode'];
                if (isset($_POST['demo_launch_url'])) $patch['demo_launch_url'] = (string) $_POST['demo_launch_url'];
                if (isset($_POST['background_url'])) $patch['background_url'] = (string) $_POST['background_url'];
                if (isset($_POST['title']) && trim((string) $_POST['title']) !== '') $patch['title'] = (string) $_POST['title'];
                if (isset($_POST['provider_code']) && trim((string) $_POST['provider_code']) !== '') $patch['provider_code'] = (string) $_POST['provider_code'];
                if (isset($_POST['provider_name'])) $patch['provider_name'] = (string) $_POST['provider_name'];
                if (isset($_POST['sort_order']) && $_POST['sort_order'] !== '') $patch['sort_order'] = (int) $_POST['sort_order'];
                if (isset($_POST['row_num']) && $_POST['row_num'] !== '') $patch['row_num'] = (int) $_POST['row_num'];
                if (isset($_POST['col_num']) && $_POST['col_num'] !== '') $patch['col_num'] = (int) $_POST['col_num'];
                if (isset($_POST['categories_text'])) $patch['categories'] = (string) $_POST['categories_text'];
                if (isset($_POST['image_fit'])) $patch['image_fit'] = (string) $_POST['image_fit'];
                if ($uploaded !== null) {
                    $patch['image_url'] = $uploaded;
                } elseif (isset($_POST['image_url']) && trim((string) $_POST['image_url']) !== '') {
                    $patch['image_url'] = trim((string) $_POST['image_url']);
                }
                if (!empty($_POST['clear_image'])) {
                    $patch['clear_image'] = true;
                }
                GameService::updateGame((int) ($_POST['id'] ?? 0), $patch, $adminId, $adminLabel);
                flash_set('adm_ok', 'Game updated and synced to User Website.');
                break;
            case 'game_quick_toggle':
                $ensurePerm('games');
                $field = (string) ($_POST['field'] ?? '');
                if (!in_array($field, ['is_active', 'demo_enabled', 'maintenance_mode'], true)) {
                    throw new InvalidArgumentException('Invalid toggle field.');
                }
                $val = ((string) ($_POST['value'] ?? '0')) === '1';
                GameService::updateGame((int) ($_POST['id'] ?? 0), [$field => $val], $adminId, $adminLabel);
                flash_set('adm_ok', 'Game status updated.');
                break;
            case 'game_delete':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can permanently delete games.');
                GameService::deleteGame((int) ($_POST['id'] ?? 0), $adminId, $adminLabel);
                flash_set('adm_ok', 'Game removed from catalog.');
                break;
            case 'category_save':
                $ensurePerm('games');
                GameService::saveCategory([
                    'id' => (int) ($_POST['id'] ?? 0),
                    'label' => (string) ($_POST['label'] ?? ''),
                    'slug' => (string) ($_POST['slug'] ?? ''),
                    'icon' => (string) ($_POST['icon'] ?? '●'),
                    'sort_order' => (int) ($_POST['sort_order'] ?? 10),
                    'is_active' => !empty($_POST['is_active']),
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'Game category saved.');
                break;
            case 'category_delete':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can delete game categories.');
                GameService::deleteCategory((int) ($_POST['id'] ?? 0), $adminId, $adminLabel);
                flash_set('adm_ok', 'Game category deleted.');
                break;
            case 'provider_create':
                $ensurePerm('games');
                GameService::createProvider((string) ($_POST['code'] ?? ''), (string) ($_POST['name'] ?? ''), !empty($_POST['is_active']), $adminId, $adminLabel);
                flash_set('adm_ok', 'Game provider added.');
                break;
            case 'provider_toggle':
                $ensurePerm('games');
                GameService::toggleProvider((int) ($_POST['id'] ?? 0), !empty($_POST['is_active']), $adminId, $adminLabel);
                flash_set('adm_ok', 'Provider status updated.');
                break;
            case 'provider_delete':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can delete providers.');
                GameService::deleteProvider((int) ($_POST['id'] ?? 0), $adminId, $adminLabel);
                flash_set('adm_ok', 'Provider deleted.');
                break;
            case 'provider_config_save':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can edit provider API adapter settings.');
                ProviderService::saveConfig([
                    'provider_code' => (string) ($_POST['provider_code'] ?? ''),
                    'api_base_url' => (string) ($_POST['api_base_url'] ?? ''),
                    'demo_launch_path' => (string) ($_POST['demo_launch_path'] ?? ''),
                    'env_secret_name' => (string) ($_POST['env_secret_name'] ?? ''),
                    'sandbox_mode' => !empty($_POST['sandbox_mode']),
                    'adapter_enabled' => !empty($_POST['adapter_enabled']),
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'Provider adapter metadata saved (no secrets stored).');
                break;
            case 'jurisdiction_save':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can manage compliance & jurisdiction records.');
                ComplianceService::saveJurisdiction([
                    'country_code' => (string) ($_POST['country_code'] ?? ''),
                    'country_name' => (string) ($_POST['country_name'] ?? ''),
                    'license_authority' => (string) ($_POST['license_authority'] ?? ''),
                    'license_reference' => (string) ($_POST['license_reference'] ?? ''),
                    'min_age' => (int) ($_POST['min_age'] ?? 18),
                    'real_money_enabled' => !empty($_POST['real_money_enabled']),
                    'notes' => (string) ($_POST['notes'] ?? ''),
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'Jurisdiction compliance record updated.');
                break;
            case 'reconciliation_run':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can trigger financial reconciliation snapshots.');
                ComplianceService::reconciliationSnapshot(true, $adminId, $adminLabel);
                flash_set('adm_ok', 'Real-vs-Demo financial reconciliation snapshot recorded.');
                break;
            case 'banner_create':
                $ensurePerm('banners');
                $uploaded = UploadService::handleImage('image_file', 'banners');
                $imgUrl = $uploaded ?? trim((string) ($_POST['image_url'] ?? ''));
                BannerService::createBanner([
                    'title' => (string) ($_POST['title'] ?? ''),
                    'image_url' => $imgUrl,
                    'link_url' => (string) ($_POST['link_url'] ?? ''),
                    'placement' => (string) ($_POST['placement'] ?? 'home'),
                    'sort_order' => (int) ($_POST['sort_order'] ?? 10),
                    'is_active' => !empty($_POST['is_active']),
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'Banner added and synced to User Website.');
                break;
            case 'banner_update':
                $ensurePerm('banners');
                $uploaded = UploadService::handleImage('image_file', 'banners');
                $patch = [
                    'title' => (string) ($_POST['title'] ?? ''),
                    'link_url' => (string) ($_POST['link_url'] ?? ''),
                    'placement' => (string) ($_POST['placement'] ?? 'home'),
                    'sort_order' => (int) ($_POST['sort_order'] ?? 10),
                    'is_active' => !empty($_POST['is_active']),
                ];
                if ($uploaded !== null) {
                    $patch['image_url'] = $uploaded;
                } elseif (trim((string) ($_POST['image_url'] ?? '')) !== '') {
                    $patch['image_url'] = trim((string) $_POST['image_url']);
                }
                BannerService::updateBanner((int) ($_POST['id'] ?? 0), $patch, $adminId, $adminLabel);
                flash_set('adm_ok', 'Banner updated.');
                break;
            case 'banner_delete':
                $ensurePerm('banners');
                BannerService::deleteBanner((int) ($_POST['id'] ?? 0), $adminId, $adminLabel);
                flash_set('adm_ok', 'Banner deleted.');
                break;
            case 'daily_bonus_save':
                $ensurePerm('bonuses');
                $rawAmounts = array_filter(array_map('trim', explode(',', (string) ($_POST['amounts'] ?? ''))), static fn(string $v): bool => $v !== '');
                $amounts = array_values(array_map(static fn(string $v): float => max(0.0, money($v)), $rawAmounts));
                if (empty($amounts)) throw new InvalidArgumentException('Provide at least one daily bonus amount.');
                $tz = trim((string) ($_POST['timezone'] ?? APP_TIMEZONE)) ?: APP_TIMEZONE;
                try {
                    new DateTimeZone($tz);
                } catch (Throwable) {
                    throw new InvalidArgumentException('Invalid timezone identifier (e.g., Asia/Dhaka or UTC).');
                }
                $winStart = trim((string) ($_POST['claim_window_start'] ?? ''));
                $winEnd = trim((string) ($_POST['claim_window_end'] ?? ''));
                if ($winStart !== '' && preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $winStart) !== 1) {
                    throw new InvalidArgumentException('Claim window start must be HH:MM (24-hour).');
                }
                if ($winEnd !== '' && preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $winEnd) !== 1) {
                    throw new InvalidArgumentException('Claim window end must be HH:MM (24-hour).');
                }
                $scope = (string) ($_POST['eligible_scope'] ?? 'all_active');
                if (!in_array($scope, ['all_active', 'deposited', 'vip_min'], true)) {
                    $scope = 'all_active';
                }
                $minDeposit = max(0.0, money($_POST['min_deposit'] ?? 0));
                $requireDeposit = !empty($_POST['require_deposit']) || $minDeposit > 0 || $scope === 'deposited';
                SettingsService::updateSection([
                    'daily_bonus' => [
                        'enabled' => !empty($_POST['enabled']),
                        'amounts' => $amounts,
                        'timezone' => $tz,
                        'reset_hour' => max(0, min(23, (int) ($_POST['reset_hour'] ?? 0))),
                        'claim_window_start' => $winStart,
                        'claim_window_end' => $winEnd,
                        'cooldown_hours' => max(0, min(168, (int) ($_POST['cooldown_hours'] ?? 0))),
                        'require_deposit' => $requireDeposit,
                        'min_deposit' => $minDeposit,
                        'min_vip_level' => max(0, min(20, (int) ($_POST['min_vip_level'] ?? 0))),
                        'eligible_scope' => $scope,
                        'starts_at' => trim((string) ($_POST['starts_at'] ?? '')),
                        'ends_at' => trim((string) ($_POST['ends_at'] ?? '')),
                        'rules' => trim((string) ($_POST['rules'] ?? '')),
                    ],
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'Automatic Daily Bonus configuration saved and active immediately.');
                break;
            case 'jackpot_config_save':
                $ensurePerm('jackpot');
                $currentJp = JackpotService::config();
                $jpLogoUrl = trim((string) ($_POST['logo_url'] ?? $currentJp['logo_url']));
                if (!empty($_POST['restore_default_logo'])) {
                    $jpLogoUrl = JackpotService::DEFAULT_LOGO;
                } else {
                    $uploadedJpLogo = UploadService::handleImage('logo_file', 'jackpot');
                    if ($uploadedJpLogo !== null) {
                        $jpLogoUrl = $uploadedJpLogo;
                    }
                }
                $jpBannerUrl = trim((string) ($_POST['banner_url'] ?? $currentJp['banner_url']));
                if (!empty($_POST['clear_banner'])) {
                    $jpBannerUrl = '';
                } else {
                    $uploadedJpBanner = UploadService::handleImage('banner_file', 'jackpot');
                    if ($uploadedJpBanner !== null) {
                        $jpBannerUrl = $uploadedJpBanner;
                    }
                }
                JackpotService::saveConfig([
                    'enabled' => !empty($_POST['enabled']),
                    'title' => (string) ($_POST['title'] ?? 'JACKPOT'),
                    'campaign_id' => (string) ($_POST['campaign_id'] ?? $currentJp['campaign_id']),
                    'logo_url' => $jpLogoUrl,
                    'banner_url' => $jpBannerUrl,
                    'description' => (string) ($_POST['description'] ?? ''),
                    'rules' => (string) ($_POST['rules'] ?? ''),
                    'prize_pool_display' => (string) ($_POST['prize_pool_display'] ?? ''),
                    'reward_amount' => (float) ($_POST['reward_amount'] ?? 0),
                    'min_deposit' => (float) ($_POST['min_deposit'] ?? 0),
                    'min_bet' => (float) ($_POST['min_bet'] ?? 0),
                    'min_vip_level' => (int) ($_POST['min_vip_level'] ?? 0),
                    'max_claims' => (int) ($_POST['max_claims'] ?? 0),
                    'starts_at' => (string) ($_POST['starts_at'] ?? ''),
                    'ends_at' => (string) ($_POST['ends_at'] ?? ''),
                    'claim_mode' => (string) ($_POST['claim_mode'] ?? 'manual_review'),
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'Jackpot campaign configuration saved.');
                break;
            case 'jackpot_claim_approve':
                $ensurePerm('jackpot');
                JackpotService::approveClaim((int) ($_POST['id'] ?? 0), (string) ($_POST['note'] ?? 'Approved by Admin'), $adminId, $adminLabel);
                flash_set('adm_ok', 'Jackpot claim approved and credited to user wallet.');
                break;
            case 'jackpot_claim_reject':
                $ensurePerm('jackpot');
                JackpotService::rejectClaim((int) ($_POST['id'] ?? 0), (string) ($_POST['note'] ?? 'Rejected by Admin'), $adminId, $adminLabel);
                flash_set('adm_ok', 'Jackpot claim rejected.');
                break;
            case 'promo_create':
                $ensurePerm('bonuses');
                BonusService::createPromotion((string) ($_POST['title'] ?? ''), (string) ($_POST['description'] ?? ''), (string) ($_POST['category'] ?? 'general'), (float) ($_POST['reward_amount'] ?? 0), !empty($_POST['is_active']), $adminId, $adminLabel);
                flash_set('adm_ok', 'Promotion published.');
                break;
            case 'promo_delete':
                $ensurePerm('bonuses');
                BonusService::deletePromotion((int) ($_POST['id'] ?? 0), $adminId, $adminLabel);
                flash_set('adm_ok', 'Promotion deleted.');
                break;
            case 'reward_grant':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can grant direct rewards.');
                BonusService::adminGrantReward((int) ($_POST['user_id'] ?? 0), (float) ($_POST['amount'] ?? 0), (string) ($_POST['title'] ?? ''), (string) ($_POST['note'] ?? ''), $adminId, $adminLabel);
                flash_set('adm_ok', 'Reward credited to user wallet.');
                break;
            case 'vip_config_save':
                $ensurePerm('vip');
                $decoded = json_decode((string) ($_POST['levels_json'] ?? '[]'), true);
                if (!is_array($decoded)) throw new InvalidArgumentException('VIP levels JSON is invalid.');
                SettingsService::updateSection([
                    'vip' => [
                        'enabled' => !empty($_POST['enabled']),
                        'unlock_period_days' => max(1, (int) ($_POST['unlock_period_days'] ?? 30)),
                        'rules' => trim((string) ($_POST['rules'] ?? '')),
                        'levels' => array_values($decoded),
                    ],
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'VIP configuration saved.');
                break;
            case 'vip_set_user':
                $ensurePerm('vip');
                VipService::adminSetLevel((int) ($_POST['user_id'] ?? 0), (int) ($_POST['vip_level'] ?? 0), (float) ($_POST['salary_bonus'] ?? 0), (string) ($_POST['note'] ?? ''), $adminId, $adminLabel);
                flash_set('adm_ok', 'User VIP level updated.');
                break;
            case 'referral_config_save':
                $ensurePerm('referral');
                SettingsService::updateSection([
                    'referral' => [
                        'enabled' => !empty($_POST['enabled']),
                        'invite_reward_amount' => max(0.0, money($_POST['invite_reward_amount'] ?? 0)),
                        'min_valid_deposit' => max(0.0, money($_POST['min_valid_deposit'] ?? 100)),
                        'deposit_rebate_pct' => max(0.0, money($_POST['deposit_rebate_pct'] ?? 0)),
                        'betting_rebate_pct' => max(0.0, money($_POST['betting_rebate_pct'] ?? 0)),
                        'rules' => trim((string) ($_POST['rules'] ?? '')),
                    ],
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'Referral rules saved.');
                break;
            case 'referral_reward_credit':
                $ensurePerm('referral');
                ReferralService::adminCreateReward((int) ($_POST['referrer_id'] ?? 0), (string) ($_POST['reward_type'] ?? 'invite'), (float) ($_POST['amount'] ?? 0), (string) ($_POST['note'] ?? ''), $adminId, $adminLabel);
                flash_set('adm_ok', 'Referral reward credited.');
                break;
            case 'payment_method_save':
                $ensurePerm('payments');
                $methods = SettingsService::paymentMethods();
                $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
                $uploadedLogo = UploadService::handleImage('logo_file', 'payments');
                $restoreDefault = !empty($_POST['restore_default_logo']);
                $oldUploadedToDelete = '';
                $updated = false;
                foreach ($methods as $i => $m) {
                    if (strtoupper((string) ($m['code'] ?? '')) === $code) {
                        $prevLogo = (string) ($m['logo_url'] ?? '');
                        $methods[$i]['receiving_number'] = preg_replace('/\s+/', '', trim((string) ($_POST['receiving_number'] ?? ''))) ?? '';
                        $methods[$i]['min_amount'] = max(1.0, money($_POST['min_amount'] ?? 100));
                        $methods[$i]['max_amount'] = max($methods[$i]['min_amount'], money($_POST['max_amount'] ?? 25000));
                        $methods[$i]['bonus_percent'] = max(0.0, min(100.0, (float) ($_POST['bonus_percent'] ?? 0)));
                        $methods[$i]['sort_order'] = max(1, min(99, (int) ($_POST['sort_order'] ?? ($m['sort_order'] ?? ($i + 1)))));
                        $methods[$i]['is_enabled'] = !empty($_POST['is_enabled']);
                        $methods[$i]['instructions_en'] = substr(trim((string) ($_POST['instructions_en'] ?? '')), 0, 500);
                        $methods[$i]['instructions_bn'] = substr(trim((string) ($_POST['instructions_bn'] ?? '')), 0, 500);
                        if ($restoreDefault) {
                            $methods[$i]['logo_url'] = SettingsService::defaultPaymentLogo($code);
                            if ($prevLogo !== '' && $prevLogo !== $methods[$i]['logo_url']) {
                                $oldUploadedToDelete = $prevLogo;
                            }
                        } elseif ($uploadedLogo !== null) {
                            $methods[$i]['logo_url'] = $uploadedLogo;
                            if ($prevLogo !== '' && $prevLogo !== $uploadedLogo) {
                                $oldUploadedToDelete = $prevLogo;
                            }
                        } elseif (isset($_POST['logo_url'])) {
                            $postedLogo = trim((string) $_POST['logo_url']);
                            if ($postedLogo !== '' && !is_safe_url($postedLogo)) {
                                throw new InvalidArgumentException('Logo URL must be an https:// URL or local assets/ path.');
                            }
                            $nextLogo = $postedLogo !== '' ? substr($postedLogo, 0, 400) : SettingsService::defaultPaymentLogo($code);
                            if ($prevLogo !== '' && $prevLogo !== $nextLogo) {
                                $oldUploadedToDelete = $prevLogo;
                            }
                            $methods[$i]['logo_url'] = $nextLogo;
                        }
                        $updated = true;
                        break;
                    }
                }
                if (!$updated) throw new RuntimeException('Payment method not found.');
                SettingsService::updateSection(['payment_methods' => $methods], $adminId, $adminLabel);
                if ($oldUploadedToDelete !== '') {
                    UploadService::deleteUploadedFile($oldUploadedToDelete);
                }
                flash_set('adm_ok', $code . ' payment method updated.');
                break;
            case 'merchant_api_save':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can manage authorized merchant API adapter settings.');
                PaymentGatewayService::saveMerchantConfig([
                    'provider_code' => (string) ($_POST['provider_code'] ?? ''),
                    'api_base_url' => (string) ($_POST['api_base_url'] ?? ''),
                    'merchant_id' => (string) ($_POST['merchant_id'] ?? ''),
                    'env_key_name' => (string) ($_POST['env_key_name'] ?? ''),
                    'env_secret_name' => (string) ($_POST['env_secret_name'] ?? ''),
                    'env_user_name' => (string) ($_POST['env_user_name'] ?? ''),
                    'sandbox_mode' => !empty($_POST['sandbox_mode']),
                    'adapter_enabled' => !empty($_POST['adapter_enabled']),
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'Merchant API adapter metadata saved (ENV variable names only — zero plaintext secrets stored).');
                break;
            case 'announcement_create':
                $ensurePerm('communications');
                NotificationService::createAnnouncement((string) ($_POST['title'] ?? ''), (string) ($_POST['body'] ?? ''), (string) ($_POST['category'] ?? 'general'), !empty($_POST['is_published']), $adminId, $adminLabel);
                flash_set('adm_ok', 'Announcement created.');
                break;
            case 'announcement_toggle':
                $ensurePerm('communications');
                NotificationService::toggleAnnouncement((int) ($_POST['id'] ?? 0), !empty($_POST['is_published']), $adminId, $adminLabel);
                flash_set('adm_ok', 'Announcement visibility updated.');
                break;
            case 'announcement_delete':
                $ensurePerm('communications');
                NotificationService::deleteAnnouncement((int) ($_POST['id'] ?? 0), $adminId, $adminLabel);
                flash_set('adm_ok', 'Announcement deleted.');
                break;
            case 'popup_save':
                $ensurePerm('communications');
                $up = UploadService::handleImage('popup_image_file', 'popups');
                $patch = [
                    'popup_enabled' => !empty($_POST['popup_enabled']),
                    'popup_title' => substr(trim((string) ($_POST['popup_title'] ?? '')), 0, 120),
                    'popup_body' => substr(trim((string) ($_POST['popup_body'] ?? '')), 0, 1000),
                    'popup_link_url' => trim((string) ($_POST['popup_link_url'] ?? '')),
                    'popup_cta_label' => substr(trim((string) ($_POST['popup_cta_label'] ?? 'View Offer')), 0, 40),
                ];
                if ($up !== null) {
                    $patch['popup_image_url'] = $up;
                } elseif (isset($_POST['popup_image_url'])) {
                    $patch['popup_image_url'] = trim((string) $_POST['popup_image_url']);
                }
                SettingsService::updateSection($patch, $adminId, $adminLabel);
                flash_set('adm_ok', 'Home popup campaign saved.');
                break;
            case 'notification_send':
                $ensurePerm('communications');
                NotificationService::sendNotification((int) ($_POST['user_id'] ?? 0), (string) ($_POST['type'] ?? 'system'), (string) ($_POST['title'] ?? ''), (string) ($_POST['message'] ?? ''), $adminId, $adminLabel);
                flash_set('adm_ok', 'Notification sent.');
                break;
            case 'notification_delete':
                $ensurePerm('communications');
                NotificationService::deleteNotification((int) ($_POST['id'] ?? 0), $adminId, $adminLabel);
                flash_set('adm_ok', 'Notification removed.');
                break;
            case 'mailbox_send':
                $ensurePerm('communications');
                NotificationService::sendMailboxMessage((int) ($_POST['user_id'] ?? 0), (string) ($_POST['subject'] ?? ''), (string) ($_POST['body'] ?? ''), $adminId, $adminLabel);
                flash_set('adm_ok', 'Mailbox message sent.');
                break;
            case 'mailbox_delete':
                $ensurePerm('communications');
                NotificationService::deleteMailboxMessage((int) ($_POST['id'] ?? 0), $adminId, $adminLabel);
                flash_set('adm_ok', 'Mailbox message removed.');
                break;
            case 'support_reply':
                $ensurePerm('support');
                $targetUid = (int) ($_POST['user_id'] ?? 0);
                NotificationService::sendSupportMessage($targetUid, 'admin', (string) ($_POST['message'] ?? ''), $adminId, (string) ($admin['display_name'] ?? 'QQKK Support'));
                NotificationService::markSupportRead($targetUid, 'admin');
                flash_set('adm_ok', 'Support reply sent.');
                break;
            case 'branding_save':
                $ensurePerm('branding');
                $siteLogo = UploadService::handleImage('site_logo_file', 'branding');
                $authLogo = UploadService::handleImage('auth_logo_file', 'branding');
                $splashImg = UploadService::handleImage('splash_image_file', 'branding');
                $patch = [
                    'site_name' => substr(trim((string) ($_POST['site_name'] ?? 'qqkk0.sbs')), 0, 80),
                    'site_tagline' => substr(trim((string) ($_POST['site_tagline'] ?? '')), 0, 120),
                    'footer_copyright' => substr(trim((string) ($_POST['footer_copyright'] ?? '')), 0, 160),
                    'jackpot_display' => substr(trim((string) ($_POST['jackpot_display'] ?? '')), 0, 40),
                ];
                if ($siteLogo !== null) $patch['site_logo_url'] = $siteLogo;
                elseif (trim((string) ($_POST['site_logo_url'] ?? '')) !== '') $patch['site_logo_url'] = trim((string) $_POST['site_logo_url']);
                if ($authLogo !== null) $patch['auth_logo_url'] = $authLogo;
                elseif (trim((string) ($_POST['auth_logo_url'] ?? '')) !== '') $patch['auth_logo_url'] = trim((string) $_POST['auth_logo_url']);
                if ($splashImg !== null) $patch['splash_image_url'] = $splashImg;
                elseif (trim((string) ($_POST['splash_image_url'] ?? '')) !== '') $patch['splash_image_url'] = trim((string) $_POST['splash_image_url']);
                SettingsService::updateSection($patch, $adminId, $adminLabel);
                flash_set('adm_ok', 'Site branding updated and applied to User Website.');
                break;
            case 'site_settings_save':
                $ensurePerm('settings');
                $minWd = max(1.0, money($_POST['min_withdraw'] ?? 100));
                $maxWd = max($minWd, money($_POST['max_withdraw'] ?? 25000));
                SettingsService::updateSection([
                    'site_name' => trim((string) ($_POST['site_name'] ?? 'qqkk0.sbs')),
                    'marquee_text' => trim((string) ($_POST['marquee_text'] ?? '')),
                    'jackpot_display' => trim((string) ($_POST['jackpot_display'] ?? '')),
                    'support_name' => trim((string) ($_POST['support_name'] ?? 'QQKK Support')),
                    'support_greeting' => trim((string) ($_POST['support_greeting'] ?? '')),
                    'support_telegram_label' => trim((string) ($_POST['support_telegram_label'] ?? '')),
                    'telegram_url' => trim((string) ($_POST['telegram_url'] ?? '')),
                    'support_url' => trim((string) ($_POST['support_url'] ?? '')),
                    'app_download_url' => trim((string) ($_POST['app_download_url'] ?? '')),
                    'ios_download_url' => trim((string) ($_POST['ios_download_url'] ?? '')),
                    'help_center_body' => trim((string) ($_POST['help_center_body'] ?? '')),
                    'min_withdraw' => $minWd,
                    'max_withdraw' => $maxWd,
                    'daily_withdraw_limit' => max(1, (int) ($_POST['daily_withdraw_limit'] ?? 99)),
                    'maintenance_mode' => !empty($_POST['maintenance_mode']),
                    'registration_enabled' => !empty($_POST['registration_enabled']),
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'Website settings saved.');
                break;
            case 'security_settings_save':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can modify security policies.');
                SettingsService::updateSection([
                    'security_max_upload_mb' => max(1, min(10, (int) ($_POST['security_max_upload_mb'] ?? 3))),
                    'security_min_admin_password' => max(8, min(32, (int) ($_POST['security_min_admin_password'] ?? 10))),
                    'security_audit_retention_days' => max(30, min(3650, (int) ($_POST['security_audit_retention_days'] ?? 365))),
                ], $adminId, $adminLabel);
                flash_set('adm_ok', 'Security settings updated.');
                break;
            case 'admin_profile_pwd':
                $cur = (string) ($_POST['current_password'] ?? '');
                $new = (string) ($_POST['new_password'] ?? '');
                $minPw = AuthService::minAdminPasswordLength();
                if (strlen($new) < $minPw) throw new InvalidArgumentException('New admin password must be at least ' . $minPw . ' characters.');
                $rl = rate_limit_check('admin_pwd_change', (string) $adminId, RATE_LIMIT_ADMIN_MAX, RATE_LIMIT_ADMIN_WINDOW);
                if (!$rl['allowed']) throw new RuntimeException('Too many password verification attempts. Try again in ' . $rl['retry_after'] . ' seconds.');
                DataService::store()->transaction(static function (StorageInterface $store) use ($adminId, $cur, $new): void {
                    $admins = $store->read('admins');
                    foreach ($admins as $i => $a) {
                        if ((int) ($a['id'] ?? 0) === $adminId) {
                            if (!verify_password_secure($cur, (string) ($a['password_hash'] ?? ''))) {
                                rate_limit_hit('admin_pwd_change', (string) $adminId, RATE_LIMIT_ADMIN_WINDOW);
                                throw new RuntimeException('Current password is incorrect.');
                            }
                            $admins[$i]['password_hash'] = hash_password_secure($new);
                            $admins[$i]['updated_at'] = now_iso();
                            $store->write('admins', $admins);
                            return;
                        }
                    }
                    throw new RuntimeException('Admin record not found.');
                });
                rate_limit_clear('admin_pwd_change', (string) $adminId);
                session_regenerate_id(true);
                AuditService::log('admin', $adminId, $adminLabel, 'admin_password_change', 'admin', (string) $adminId);
                flash_set('adm_ok', 'Admin password updated.');
                break;
            case 'admin_create_staff':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can create staff accounts.');
                $perms = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];
                AuthService::createStaffAdmin(
                    (string) ($_POST['username'] ?? ''),
                    (string) ($_POST['email'] ?? ''),
                    (string) ($_POST['display_name'] ?? 'Staff'),
                    (string) ($_POST['password'] ?? ''),
                    (string) ($_POST['role'] ?? 'admin'),
                    $perms,
                    $adminId,
                    $adminLabel
                );
                flash_set('adm_ok', 'Staff admin account created with selected permissions.');
                break;
            case 'admin_update_staff':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can update staff accounts.');
                $perms = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];
                AuthService::updateStaffAdmin(
                    (int) ($_POST['staff_id'] ?? 0),
                    (string) ($_POST['role'] ?? 'admin'),
                    $perms,
                    !empty($_POST['is_active']),
                    (string) ($_POST['new_password'] ?? ''),
                    $adminId,
                    $adminLabel
                );
                flash_set('adm_ok', 'Staff admin permissions updated.');
                break;
            case 'admin_delete_staff':
                if (!$isOwner) throw new RuntimeException('Only Owner Admin can delete staff accounts.');
                AuthService::deleteStaffAdmin((int) ($_POST['staff_id'] ?? 0), $adminId, $adminLabel);
                flash_set('adm_ok', 'Staff admin account removed.');
                break;
            default:
                throw new InvalidArgumentException('Unknown admin action.');
        }
    } catch (Throwable $e) {
        flash_set('adm_err', $e->getMessage());
    }
    $redir = 'index.php?mod=' . rawurlencode($mod);
    if (isset($_GET['user_id'])) $redir .= '&user_id=' . (int) $_GET['user_id'];
    if (isset($_GET['thread'])) $redir .= '&thread=' . (int) $_GET['thread'];
    if (isset($_GET['edit_id'])) $redir .= '&edit_id=' . (int) $_GET['edit_id'];
    redirect($redir);
}

$unreadSupport = NotificationService::unreadSupportCountForAdmin();
$allUsers = UserService::listAll();
$allDeps = DepositService::listAll();
$allWds = WithdrawalService::listAll();
$pendingDeps = count(array_filter($allDeps, static fn(array $d): bool => ($d['status'] ?? '') === 'pending'));
$pendingWds = count(array_filter($allWds, static fn(array $w): bool => ($w['status'] ?? '') === 'pending'));
$allGames = GameService::listGames('all', '', false);
$allBanners = BannerService::listBanners('all', false);
$settings = SettingsService::all();

$nav = [
    'Overview' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'perm' => 'dashboard'],
    ],
    'Members & Finance' => [
        ['key' => 'users', 'label' => 'Users', 'perm' => 'users'],
        ['key' => 'wallets', 'label' => 'Wallets & Balances', 'perm' => 'wallets'],
        ['key' => 'deposits', 'label' => 'Deposits', 'perm' => 'deposits', 'count' => $pendingDeps],
        ['key' => 'withdrawals', 'label' => 'Withdrawals', 'perm' => 'withdrawals', 'count' => $pendingWds],
        ['key' => 'transactions', 'label' => 'Transactions', 'perm' => 'transactions'],
    ],
    'Games & Media' => [
        ['key' => 'games', 'label' => 'Games (' . count($allGames) . ')', 'perm' => 'games'],
        ['key' => 'game-categories', 'label' => 'Game Categories', 'perm' => 'games'],
        ['key' => 'game-providers', 'label' => 'Game Providers', 'perm' => 'games'],
        ['key' => 'banners', 'label' => 'Home Banners (' . count($allBanners) . ')', 'perm' => 'banners'],
        ['key' => 'media-library', 'label' => 'Artwork & Thumbnails', 'perm' => 'banners'],
        ['key' => 'betting-records', 'label' => 'Betting Records', 'perm' => 'games'],
    ],
    'Bonuses & Growth' => [
        ['key' => 'daily-bonus', 'label' => 'Daily Bonus', 'perm' => 'bonuses'],
        ['key' => 'jackpot', 'label' => 'Jackpot', 'perm' => 'jackpot'],
        ['key' => 'rewards', 'label' => 'Promotions & Grants', 'perm' => 'bonuses'],
        ['key' => 'vip', 'label' => 'VIP Program', 'perm' => 'vip'],
        ['key' => 'referral', 'label' => 'Referral Program', 'perm' => 'referral'],
    ],
    'Payments & Comms' => [
        ['key' => 'payment-methods', 'label' => 'Payment Numbers', 'perm' => 'payments'],
        ['key' => 'announcements', 'label' => 'Announcements & Popup', 'perm' => 'communications'],
        ['key' => 'notifications', 'label' => 'Notifications', 'perm' => 'communications'],
        ['key' => 'mailbox', 'label' => 'Mailbox', 'perm' => 'communications'],
        ['key' => 'support', 'label' => 'Support Chat', 'perm' => 'support', 'count' => $unreadSupport],
    ],
    'Branding & System' => [
        ['key' => 'branding', 'label' => 'Logo & Branding', 'perm' => 'branding'],
        ['key' => 'site-settings', 'label' => 'Website Settings', 'perm' => 'settings'],
        ['key' => 'compliance', 'label' => 'Compliance & Licenses', 'perm' => '__owner__'],
        ['key' => 'staff', 'label' => 'Staff & Roles', 'perm' => '__owner__'],
        ['key' => 'security-settings', 'label' => 'Security Settings', 'perm' => 'security'],
        ['key' => 'audit-logs', 'label' => 'Activity Logs', 'perm' => 'logs'],
        ['key' => 'admin-profile', 'label' => 'My Password', 'perm' => null],
    ],
];
$modTitle = ucwords(str_replace('-', ' ', $mod));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($modTitle) ?> — <?= e($settings['site_name'] ?? 'QQKK') ?> Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
</head>
<body>
<div class="adm-shell">
  <aside class="adm-sidebar" id="adm-sidebar">
    <div class="adm-brand">
      <img src="<?= e(admin_asset_url((string) ($settings['site_logo_url'] ?? 'assets/images/header_logo_qqkk_1797700245661.jpg'))) ?>" alt="QQKK" onerror="this.style.display='none';">
      <div>
        <strong><?= e($settings['site_name'] ?? 'qqkk0.sbs') ?></strong>
        <span><?= $isOwner ? 'Owner Console' : 'Staff Admin' ?></span>
      </div>
    </div>

    <?php foreach ($nav as $grp => $links):
      $visibleLinks = array_filter($links, static function (array $lnk) use ($admin, $isOwner): bool {
          if ($lnk['perm'] === null) return true;
          if ($lnk['perm'] === '__owner__') return $isOwner;
          return AuthService::adminHasPermission($admin, $lnk['perm']);
      });
      if (empty($visibleLinks)) continue;
    ?>
      <div class="adm-nav-group"><?= e($grp) ?></div>
      <?php foreach ($visibleLinks as $lnk): ?>
        <a href="index.php?mod=<?= e($lnk['key']) ?>" class="adm-nav-link <?= $mod === $lnk['key'] ? 'active' : '' ?>">
          <span><?= e($lnk['label']) ?></span>
          <?php if (!empty($lnk['count'])): ?>
            <span class="adm-nav-count"><?= (int) $lnk['count'] ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>

    <div class="adm-sidebar-foot">
      <form method="post" action="logout.php">
        <?= csrf_field('admin') ?>
        <button type="submit" class="adm-btn adm-btn-red" style="width:100%;justify-content:center;">Sign Out</button>
      </form>
    </div>
  </aside>

  <div class="adm-main">
    <header class="adm-topbar">
      <div class="adm-breadcrumb">
        <button type="button" class="adm-mobile-toggle" id="adm-menu-toggle" aria-label="Toggle Menu">&#9776;</button>
        <span>Admin</span>
        <span>/</span>
        <strong><?= e($modTitle) ?></strong>
      </div>
      <div class="adm-topbar-right">
        <span><?= e($admin['display_name'] ?? $admin['username']) ?> · <strong><?= e(ucfirst((string) ($admin['role'] ?? 'admin'))) ?></strong></span>
        <a class="adm-btn adm-btn-dark adm-btn-sm" href="../index.php" target="_blank" rel="noopener">Open Site</a>
      </div>
    </header>

    <div class="adm-content">
      <?php if ($ok !== ''): ?><div class="adm-alert-ok"><?= e($ok) ?></div><?php endif; ?>
      <?php if ($err !== ''): ?><div class="adm-alert-err"><?= e($err) ?></div><?php endif; ?>

      <?php if ($mod === 'dashboard'):
        $totDep = array_sum(array_map(static fn(array $d): float => ($d['status'] ?? '') === 'approved' ? money($d['amount']) : 0.0, $allDeps));
        $totWd = array_sum(array_map(static fn(array $w): float => ($w['status'] ?? '') === 'approved' ? money($w['amount']) : 0.0, $allWds));
        $totUserBal = array_sum(array_map(static fn(array $u): float => money($u['wallet']['available_balance'] ?? 0), $allUsers));
        $totDaily = BonusService::totalDailyPaid();
        $recentLogs = AuditService::list(8, '');
      ?>
        <div class="adm-page-head">
          <div>
            <h1>Platform Overview</h1>
            <p>Live metrics from persistent storage · Mode: <?= e(strtoupper(DataService::mode())) ?></p>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if (AuthService::adminHasPermission($admin, 'games')): ?><a class="adm-btn adm-btn-dark" href="?mod=games">Manage Games</a><?php endif; ?>
            <?php if (AuthService::adminHasPermission($admin, 'banners')): ?><a class="adm-btn adm-btn-green" href="?mod=banners">Manage Banners</a><?php endif; ?>
          </div>
        </div>

        <div class="adm-kpi-grid">
          <div class="adm-kpi"><div class="lbl">Registered Users</div><div class="val"><?= count($allUsers) ?></div><div class="sub">Active accounts in storage</div></div>
          <div class="adm-kpi"><div class="lbl">Total User Balance</div><div class="val">৳ <?= fmt_money($totUserBal) ?></div><div class="sub">Available wallet funds</div></div>
          <div class="adm-kpi"><div class="lbl">Pending Deposits</div><div class="val"><?= $pendingDeps ?></div><div class="sub">Approved: ৳ <?= fmt_money($totDep) ?></div></div>
          <div class="adm-kpi"><div class="lbl">Pending Withdrawals</div><div class="val"><?= $pendingWds ?></div><div class="sub">Approved: ৳ <?= fmt_money($totWd) ?></div></div>
          <div class="adm-kpi"><div class="lbl">Games / Banners</div><div class="val"><?= count($allGames) ?> / <?= count($allBanners) ?></div><div class="sub">Catalog items live</div></div>
          <div class="adm-kpi"><div class="lbl">Daily Bonus Paid</div><div class="val">৳ <?= fmt_money($totDaily) ?></div><div class="sub">Server-verified claims</div></div>
        </div>

        <div class="adm-card">
          <div class="adm-card-head">
            <h3>Action Queues</h3>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if (AuthService::adminHasPermission($admin, 'deposits')): ?><a class="adm-btn adm-btn-gold" href="?mod=deposits">Deposits (<?= $pendingDeps ?> pending)</a><?php endif; ?>
            <?php if (AuthService::adminHasPermission($admin, 'withdrawals')): ?><a class="adm-btn adm-btn-green" href="?mod=withdrawals">Withdrawals (<?= $pendingWds ?> pending)</a><?php endif; ?>
            <?php if (AuthService::adminHasPermission($admin, 'support')): ?><a class="adm-btn adm-btn-dark" href="?mod=support">Support Inbox (<?= $unreadSupport ?> unread)</a><?php endif; ?>
            <?php if (AuthService::adminHasPermission($admin, 'payments')): ?><a class="adm-btn adm-btn-dark" href="?mod=payment-methods">bKash / Nagad / Rocket Numbers</a><?php endif; ?>
            <?php if (AuthService::adminHasPermission($admin, 'branding')): ?><a class="adm-btn adm-btn-dark" href="?mod=branding">Logo &amp; Branding</a><?php endif; ?>
          </div>
        </div>

        <div class="adm-card">
          <div class="adm-card-head">
            <h3>Recent Activity</h3>
            <?php if (AuthService::adminHasPermission($admin, 'logs')): ?><a class="adm-meta-line" href="?mod=audit-logs">View all logs &rarr;</a><?php endif; ?>
          </div>
          <?php if (empty($recentLogs)): ?><div class="adm-empty">No admin activity recorded yet.</div><?php else: ?>
            <div class="adm-table-wrap"><table class="adm-table">
              <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Target</th><th>IP</th></tr></thead>
              <tbody><?php foreach ($recentLogs as $l): ?>
                <tr>
                  <td class="tabular" style="color:var(--adm-muted);white-space:nowrap;"><?= e($l['created_at']) ?></td>
                  <td><?= e($l['actor_label']) ?> · <?= e($l['actor_role']) ?></td>
                  <td><strong><?= e($l['action']) ?></strong></td>
                  <td><?= e($l['target_type']) ?> <?= e($l['target_id']) ?></td>
                  <td class="tabular" style="color:var(--adm-muted);"><?= e($l['ip_address']) ?></td>
                </tr>
              <?php endforeach; ?></tbody>
            </table></div>
          <?php endif; ?>
        </div>

      <?php elseif ($mod === 'users'):
        $q = (string) ($_GET['q'] ?? '');
        $list = UserService::listAll($q);
      ?>
        <div class="adm-card">
          <div class="adm-card-head"><h3>Users (<?= count($list) ?>)</h3></div>
          <form method="get" style="display:flex;gap:8px;margin-bottom:14px;max-width:460px;">
            <input type="hidden" name="mod" value="users">
            <input class="adm-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search account ID, username, email...">
            <button type="submit" class="adm-btn adm-btn-green">Search</button>
          </form>
          <?php if (empty($list)): ?><div class="adm-empty">No registered users yet.</div><?php else: ?>
            <div class="adm-table-wrap"><table class="adm-table">
              <thead><tr><th>Account</th><th>Contact</th><th class="num">Available</th><th class="num">Held</th><th>Status</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($list as $u): $st = (string) ($u['account_status'] ?? 'active'); ?>
                  <tr>
                    <td><strong><?= e($u['account_id']) ?></strong><div class="adm-meta-line">@<?= e($u['username']) ?> · VIP<?= (int) ($u['vip_level'] ?? 0) ?></div></td>
                    <td><?= e($u['email'] ?: '—') ?><div class="adm-meta-line"><?= e($u['phone'] ?: '—') ?></div></td>
                    <td class="num">৳ <?= fmt_money($u['wallet']['available_balance'] ?? 0) ?></td>
                    <td class="num">৳ <?= fmt_money($u['wallet']['held_balance'] ?? 0) ?></td>
                    <td><span class="adm-state <?= $st === 'active' ? 'ok' : ($st === 'hold' ? 'warn' : 'bad') ?>"><?= e(ucfirst($st)) ?></span></td>
                    <td style="text-align:right;"><a class="adm-btn adm-btn-dark adm-btn-sm" href="?mod=user-details&user_id=<?= (int) $u['id'] ?>">Manage</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table></div>
          <?php endif; ?>
        </div>

      <?php elseif ($mod === 'user-details'):
        $tid = (int) ($_GET['user_id'] ?? ($allUsers[0]['id'] ?? 0));
        $tu = $tid > 0 ? UserService::findById($tid) : null;
      ?>
        <?php if (!$tu): ?><div class="adm-card"><div class="adm-empty">Select a user from the Users list.</div></div>
        <?php else: $tw = WalletService::getForUser($tid); $tp = UserService::getProfile($tid); ?>
          <div class="adm-card">
            <div class="adm-card-head">
              <div>
                <h3><?= e($tu['account_id']) ?> · @<?= e($tu['username']) ?></h3>
                <div class="adm-card-sub">Email: <?= e($tu['email'] ?: '—') ?> · Phone: <?= e($tu['phone'] ?: '—') ?> · Name: <?= e($tp['withdraw_name'] ?: '—') ?></div>
              </div>
              <a class="adm-btn adm-btn-dark adm-btn-sm" href="?mod=users">All Users</a>
            </div>
            <div class="adm-grid-3">
              <div><span class="adm-label">Available Balance</span><strong class="tabular" style="font-size:18px;">৳ <?= fmt_money($tw['available_balance']) ?></strong></div>
              <div><span class="adm-label">Held Balance</span><strong class="tabular" style="font-size:18px;">৳ <?= fmt_money($tw['held_balance']) ?></strong></div>
              <div><span class="adm-label">VIP Level</span><strong style="font-size:18px;">VIP<?= (int) $tu['vip_level'] ?></strong></div>
            </div>
          </div>
          <div class="adm-card">
            <h3>Restrictions &amp; Wallet Hold</h3>
            <form method="post">
              <?= csrf_field('admin') ?><input type="hidden" name="action" value="user_restrictions"><input type="hidden" name="user_id" value="<?= $tid ?>">
              <div class="adm-grid-2">
                <div class="adm-field">
                  <label class="adm-label">Account Status</label>
                  <select class="adm-select" name="account_status">
                    <option value="active" <?= $tu['account_status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="hold" <?= $tu['account_status'] === 'hold' ? 'selected' : '' ?>>Hold</option>
                    <option value="suspended" <?= $tu['account_status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                  </select>
                </div>
                <div class="adm-field">
                  <label class="adm-label">Reason / Note</label>
                  <input class="adm-input" type="text" name="reason" value="<?= e($tw['hold_reason']) ?>">
                </div>
              </div>
              <div style="display:flex;gap:18px;flex-wrap:wrap;margin-bottom:14px;">
                <label class="adm-check"><input type="checkbox" name="withdraw_blocked" <?= !empty($tu['withdraw_blocked']) ? 'checked' : '' ?>> Block Withdrawals</label>
                <label class="adm-check"><input type="checkbox" name="wallet_hold" <?= !empty($tw['is_on_hold']) ? 'checked' : '' ?>> Freeze / Hold Wallet</label>
              </div>
              <button type="submit" class="adm-btn adm-btn-green">Save Restrictions</button>
            </form>
          </div>
        <?php endif; ?>

      <?php elseif ($mod === 'wallets'): ?>
        <?php if ($isOwner): ?>
          <div class="adm-card">
            <div class="adm-card-head">
              <div>
                <h3>Manual Balance Adjustment</h3>
                <div class="adm-card-sub">Owner only. Writes an immutable entry to the transaction ledger and audit log.</div>
              </div>
            </div>
            <form method="post" class="adm-grid-3" data-confirm="Adjust this user's wallet balance? This writes an immutable ledger entry.">
              <?= csrf_field('admin') ?><input type="hidden" name="action" value="wallet_adjust">
              <div class="adm-field"><label class="adm-label">User ID</label><input class="adm-input" type="number" name="user_id" required></div>
              <div class="adm-field"><label class="adm-label">New Available Balance (BDT)</label><input class="adm-input" type="number" step="0.01" min="0" name="new_balance" required></div>
              <div class="adm-field"><label class="adm-label">Reason *</label><input class="adm-input" type="text" name="reason" required placeholder="Audit reason"></div>
              <div><button type="submit" class="adm-btn adm-btn-gold">Apply Adjustment</button></div>
            </form>
          </div>
        <?php endif; ?>
        <div class="adm-card">
          <h3>Member Wallets (<?= count($allUsers) ?>)</h3>
          <?php if (empty($allUsers)): ?><div class="adm-empty">No member wallets yet.</div><?php else: ?>
            <div class="adm-table-wrap"><table class="adm-table">
              <thead><tr><th>User</th><th class="num">Available</th><th class="num">Held</th><th class="num">Deposited</th><th class="num">Withdrawn</th><th>Hold</th></tr></thead>
              <tbody><?php foreach ($allUsers as $u): $w = $u['wallet']; ?>
                <tr>
                  <td><strong><?= e($u['account_id']) ?></strong> · #<?= (int) $u['id'] ?></td>
                  <td class="num">৳ <?= fmt_money($w['available_balance'] ?? 0) ?></td>
                  <td class="num">৳ <?= fmt_money($w['held_balance'] ?? 0) ?></td>
                  <td class="num">৳ <?= fmt_money($w['total_deposited'] ?? 0) ?></td>
                  <td class="num">৳ <?= fmt_money($w['total_withdrawn'] ?? 0) ?></td>
                  <td><span class="adm-state <?= !empty($w['is_on_hold']) ? 'warn' : 'ok' ?>"><?= !empty($w['is_on_hold']) ? 'Hold' : 'Normal' ?></span></td>
                </tr>
              <?php endforeach; ?></tbody>
            </table></div>
          <?php endif; ?>
        </div>

      <?php elseif ($mod === 'deposits'):
        $st = (string) ($_GET['status'] ?? 'all');
        $deps = DepositService::listAll($st, (string) ($_GET['q'] ?? ''));
        $recon = PaymentGatewayService::reconciliationStats();
      ?>
        <div class="adm-kpi-grid" style="margin-bottom:14px;">
          <div class="adm-kpi"><div class="lbl">Pending Review</div><div class="val"><?= (int) $recon['dep_pending'] ?></div><div class="sub">৳ <?= fmt_money($recon['dep_pending_amount']) ?> awaiting TrxID check</div></div>
          <div class="adm-kpi"><div class="lbl">Approved Deposits</div><div class="val"><?= (int) $recon['dep_approved'] ?></div><div class="sub">৳ <?= fmt_money($recon['dep_approved_amount']) ?> reconciled</div></div>
          <div class="adm-kpi"><div class="lbl">Rejected</div><div class="val"><?= (int) $recon['dep_rejected'] ?></div><div class="sub">Unique TrxID dups: <?= (int) $recon['duplicate_trx_detected'] ?></div></div>
          <div class="adm-kpi"><div class="lbl">Merchant API Mode</div><div class="val" style="font-size:15px;"><?= (int) $recon['gateway_configured_count'] ?> / <?= (int) $recon['gateway_total_count'] ?> ENV</div><div class="sub"><?= e($recon['gateway_mode_label']) ?></div></div>
        </div>
        <div class="adm-card">
          <div class="adm-card-head">
            <h3>Deposit Requests &amp; Reconciliation (<?= count($deps) ?>)</h3>
            <div class="adm-seg">
              <?php foreach (['all', 'pending', 'approved', 'rejected'] as $s): ?>
                <a class="<?= $st === $s ? 'active' : '' ?>" href="?mod=deposits&status=<?= $s ?>"><?= ucfirst($s) ?></a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php if (empty($deps)): ?><div class="adm-empty">No deposit requests match this filter.</div><?php else: ?>
            <div class="adm-table-wrap"><table class="adm-table">
              <thead><tr><th>Ref / User</th><th>Method / TrxID</th><th class="num">Amount</th><th>Status</th><th>Action / Receipt</th></tr></thead>
              <tbody><?php foreach ($deps as $d): $ds = (string) $d['status']; ?>
                <tr>
                  <td><strong><?= e($d['deposit_ref']) ?></strong><div class="adm-meta-line"><?= e($d['account_id']) ?> · <?= e($d['created_at']) ?></div></td>
                  <td><?= e($d['method_code']) ?> · <code><?= e($d['trx_id']) ?></code></td>
                  <td class="num">৳ <?= fmt_money($d['amount']) ?></td>
                  <td><span class="adm-state <?= $ds === 'approved' ? 'ok' : ($ds === 'pending' ? 'warn' : 'bad') ?>"><?= e(ucfirst($ds)) ?></span></td>
                  <td>
                    <?php if ($ds === 'pending'): ?>
                      <form method="post" style="display:inline-flex;gap:4px;align-items:center;flex-wrap:wrap;margin-bottom:4px;" data-lock-submit data-confirm="Approve deposit and credit wallet?"><?= csrf_field('admin') ?><input type="hidden" name="action" value="deposit_approve"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input class="adm-input" type="text" name="note" value="Verified" placeholder="Note" style="width:110px;padding:4px 6px;font-size:11px;"><button class="adm-btn adm-btn-green adm-btn-sm" type="submit">Approve</button></form>
                      <form method="post" style="display:inline-flex;gap:4px;align-items:center;flex-wrap:wrap;margin-bottom:4px;" data-lock-submit data-confirm="Reject this deposit?"><?= csrf_field('admin') ?><input type="hidden" name="action" value="deposit_reject"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input class="adm-input" type="text" name="note" value="TrxID mismatch" placeholder="Reason" style="width:110px;padding:4px 6px;font-size:11px;"><button class="adm-btn adm-btn-red adm-btn-sm" type="submit">Reject</button></form>
                    <?php else: ?><span class="adm-meta-line"><?= e($d['admin_note'] ?: 'Processed') ?></span> <?php endif; ?>
                    <div style="margin-top:3px;"><a class="adm-btn adm-btn-dark adm-btn-sm" href="receipt.php?type=deposit&ref=<?= rawurlencode((string) $d['deposit_ref']) ?>" target="_blank" rel="noopener">Receipt</a></div>
                  </td>
                </tr>
              <?php endforeach; ?></tbody>
            </table></div>
          <?php endif; ?>
        </div>

      <?php elseif ($mod === 'withdrawals'):
        $st = (string) ($_GET['status'] ?? 'all');
        $wds = WithdrawalService::listAll($st, (string) ($_GET['q'] ?? ''));
      ?>
        <div class="adm-card">
          <div class="adm-card-head">
            <h3>Withdrawal Requests (<?= count($wds) ?>)</h3>
            <div class="adm-seg">
              <?php foreach (['all', 'pending', 'approved', 'rejected', 'cancelled'] as $s): ?>
                <a class="<?= $st === $s ? 'active' : '' ?>" href="?mod=withdrawals&status=<?= $s ?>"><?= ucfirst($s) ?></a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php if (empty($wds)): ?><div class="adm-empty">No withdrawal requests match this filter.</div><?php else: ?>
            <div class="adm-table-wrap"><table class="adm-table">
              <thead><tr><th>Ref / User</th><th>Method / Number</th><th class="num">Amount</th><th>Status</th><th>Action / Receipt</th></tr></thead>
              <tbody><?php foreach ($wds as $w): $ws = (string) $w['status']; ?>
                <tr>
                  <td><strong><?= e($w['withdrawal_ref']) ?></strong><div class="adm-meta-line"><?= e($w['account_id']) ?> · <?= e($w['created_at']) ?></div></td>
                  <td><?= e($w['method_code']) ?> · <code><?= e($w['destination_number']) ?></code></td>
                  <td class="num">৳ <?= fmt_money($w['amount']) ?></td>
                  <td><span class="adm-state <?= $ws === 'approved' ? 'ok' : ($ws === 'pending' ? 'warn' : 'bad') ?>"><?= e(ucfirst($ws)) ?></span></td>
                  <td>
                    <?php if ($ws === 'pending'): ?>
                      <form method="post" style="display:inline-flex;gap:4px;align-items:center;flex-wrap:wrap;margin-bottom:4px;" data-lock-submit data-confirm="Approve withdrawal and permanently consume reserved funds?"><?= csrf_field('admin') ?><input type="hidden" name="action" value="withdrawal_approve"><input type="hidden" name="id" value="<?= (int) $w['id'] ?>"><input class="adm-input" type="text" name="note" value="Paid" placeholder="Tx ref / note" style="width:110px;padding:4px 6px;font-size:11px;"><button class="adm-btn adm-btn-green adm-btn-sm" type="submit">Approve</button></form>
                      <form method="post" style="display:inline-flex;gap:4px;align-items:center;flex-wrap:wrap;margin-bottom:4px;" data-lock-submit data-confirm="Reject withdrawal and refund reserved balance to user?"><?= csrf_field('admin') ?><input type="hidden" name="action" value="withdrawal_reject"><input type="hidden" name="id" value="<?= (int) $w['id'] ?>"><input class="adm-input" type="text" name="note" value="Rejected by Admin" placeholder="Reason" style="width:110px;padding:4px 6px;font-size:11px;"><button class="adm-btn adm-btn-red adm-btn-sm" type="submit">Reject &amp; Refund</button></form>
                    <?php else: ?><span class="adm-meta-line"><?= e($w['admin_note'] ?: 'Processed') ?></span> <?php endif; ?>
                    <div style="margin-top:3px;"><a class="adm-btn adm-btn-dark adm-btn-sm" href="receipt.php?type=withdrawal&ref=<?= rawurlencode((string) $w['withdrawal_ref']) ?>" target="_blank" rel="noopener">Receipt</a></div>
                  </td>
                </tr>
              <?php endforeach; ?></tbody>
            </table></div>
          <?php endif; ?>
        </div>

      <?php elseif ($mod === 'transactions'):
        $txs = TransactionService::listAll((string) ($_GET['type'] ?? 'all'), (string) ($_GET['q'] ?? ''));
      ?>
        <div class="adm-card">
          <div class="adm-card-head"><h3>Immutable Transaction Ledger (<?= count($txs) ?>)</h3></div>
          <?php if (empty($txs)): ?><div class="adm-empty">No transactions recorded yet.</div><?php else: ?>
            <div class="adm-table-wrap"><table class="adm-table">
              <thead><tr><th>Ref / Date</th><th>User</th><th>Type</th><th class="num">Amount</th><th class="num">Before &rarr; After</th><th>Status</th></tr></thead>
              <tbody><?php foreach (array_slice($txs, 0, 200) as $t): ?>
                <tr>
                  <td><strong><?= e($t['tx_ref']) ?></strong><div class="adm-meta-line tabular"><?= e($t['created_at']) ?></div></td>
                  <td>#<?= (int) $t['user_id'] ?></td>
                  <td><?= e($t['tx_type']) ?><div class="adm-meta-line"><?= e($t['description']) ?></div></td>
                  <td class="num"><?= $t['direction'] === 'credit' ? '+' : '-' ?>৳ <?= fmt_money($t['amount']) ?></td>
                  <td class="num">৳ <?= fmt_money($t['balance_before']) ?> &rarr; ৳ <?= fmt_money($t['balance_after']) ?></td>
                  <td><span class="adm-state <?= $t['status'] === 'approved' ? 'ok' : ($t['status'] === 'pending' ? 'warn' : 'muted') ?>"><?= e(ucfirst((string) $t['status'])) ?></span></td>
                </tr>
              <?php endforeach; ?></tbody>
            </table></div>
          <?php endif; ?>
        </div>

      <?php elseif (in_array($mod, ['games', 'game-categories', 'game-providers', 'banners', 'media-library', 'daily-bonus', 'jackpot', 'rewards', 'vip', 'referral', 'betting-records', 'compliance'], true)): ?>
        <?php require __DIR__ . '/views_ops.php'; ?>
      <?php else: ?>
        <?php require __DIR__ . '/views_cfg.php'; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="<?= e(asset_url('assets/js/admin.js')) ?>"></script>
</body>
</html>
